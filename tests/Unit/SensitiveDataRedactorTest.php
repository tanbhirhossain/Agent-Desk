<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Logging\SensitiveDataRedactor;
use App\Logging\SensitiveLogRedactionTap;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;
use Monolog\Level;
use Monolog\LogRecord;
use RuntimeException;
use Tests\TestCase;

final class SensitiveDataRedactorTest extends TestCase
{
    public function test_redacts_credentials_private_payloads_and_exception_arguments(): void
    {
        $record = new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'agentdesk-security-test',
            level: Level::Warning,
            message: 'Authorization: Bearer dummy-bearer-token; password=dummy-password; contact user@example.test',
            context: [
                'password' => 'dummy-context-password',
                'refresh_token' => 'dummy-refresh-token',
                'app_key' => 'base64:dummy-application-key',
                'customer_email' => 'private@example.test',
                'request_body' => 'private customer message',
                'exception' => new RuntimeException('SQLSTATE error with dummy-secret-value'),
                'tenant_id' => 42,
                'safe_status' => 'queued',
            ],
            extra: [
                'cookie' => 'dummy-session-cookie',
                'request_id' => 'req-123',
            ],
        );

        $redacted = (new SensitiveDataRedactor)($record);

        $this->assertStringContainsString('Authorization: [REDACTED]', $redacted->message);
        $this->assertStringNotContainsString('dummy-bearer-token', $redacted->message);
        $this->assertStringNotContainsString('dummy-password', $redacted->message);
        $this->assertStringNotContainsString('user@example.test', $redacted->message);
        $this->assertSame('[REDACTED]', $redacted->context['password']);
        $this->assertSame('[REDACTED]', $redacted->context['refresh_token']);
        $this->assertSame('[REDACTED]', $redacted->context['app_key']);
        $this->assertSame('[REDACTED]', $redacted->context['customer_email']);
        $this->assertSame('[REDACTED]', $redacted->context['request_body']);
        $this->assertSame(42, $redacted->context['tenant_id']);
        $this->assertSame('queued', $redacted->context['safe_status']);
        $this->assertSame('[REDACTED]', $redacted->extra['cookie']);
        $this->assertSame('req-123', $redacted->extra['request_id']);
        $this->assertIsArray($redacted->context['exception']);
        $this->assertSame(RuntimeException::class, $redacted->context['exception']['class']);
        $this->assertArrayNotHasKey('message', $redacted->context['exception']);
    }

    public function test_emergency_logger_redacts_before_writing_to_fallback_file(): void
    {
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0770, true);
        }

        $path = $directory.'/emergency-'.bin2hex(random_bytes(6)).'.log';
        $logger = null;

        config([
            'logging.channels.foundation-failure-test' => ['driver' => 'unsupported-foundation-test-driver'],
            'logging.channels.emergency.path' => $path,
        ]);
        Log::forgetChannel('foundation-failure-test');

        try {
            $logger = Log::channel('foundation-failure-test');
            $logger->error('Authorization: Bearer dummy-emergency-token', [
                'access_token' => 'dummy-emergency-token',
                'request_body' => 'private emergency customer message',
            ]);
            unset($logger);
            Log::forgetChannel('foundation-failure-test');
            gc_collect_cycles();

            $this->assertFileExists($path);
            $contents = file_get_contents($path);
            $this->assertIsString($contents);
            $this->assertStringContainsString('[REDACTED]', $contents);
            $this->assertStringNotContainsString('dummy-emergency-token', $contents);
            $this->assertStringNotContainsString('private emergency customer message', $contents);
        } finally {
            unset($logger);
            Log::forgetChannel('foundation-failure-test');
            gc_collect_cycles();

            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_default_daily_stack_redacts_before_writing_to_file(): void
    {
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0770, true);
        }

        $path = $directory.'/redacted-'.bin2hex(random_bytes(6)).'.log';
        $filePattern = $directory.'/'.pathinfo($path, PATHINFO_FILENAME).'-*.log';
        $logger = null;

        config([
            'logging.channels.daily.path' => $path,
            'logging.channels.stack.channels' => ['daily'],
        ]);
        $this->assertContains(SensitiveLogRedactionTap::class, config('logging.channels.daily.tap'));
        Log::forgetChannel('stack');
        Log::forgetChannel('daily');

        try {
            $logger = Log::channel('stack');
            $logger->warning('Credential {token}', ['token' => 'dummy-do-not-persist-token']);
            unset($logger);
            Log::forgetChannel('stack');
            Log::forgetChannel('daily');
            gc_collect_cycles();

            $files = glob($filePattern) ?: [];
            $this->assertCount(1, $files);
            $contents = file_get_contents($files[0]);
            $this->assertIsString($contents);
            $this->assertStringContainsString('[REDACTED]', $contents);
            $this->assertStringNotContainsString('dummy-do-not-persist-token', $contents);
        } finally {
            unset($logger);
            Log::forgetChannel('stack');
            Log::forgetChannel('daily');
            gc_collect_cycles();

            foreach (glob($filePattern) ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }
}
