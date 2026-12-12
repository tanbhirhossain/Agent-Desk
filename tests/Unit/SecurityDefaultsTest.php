<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;

final class SecurityDefaultsTest extends TestCase
{
    public function test_environment_example_uses_approved_non_redis_defaults_without_sample_credentials(): void
    {
        $contents = file_get_contents(base_path('.env.example'));

        $this->assertIsString($contents);

        foreach ([
            'APP_DEBUG=false',
            'DB_CONNECTION=pgsql',
            'CACHE_STORE=database',
            'SESSION_DRIVER=database',
            'SESSION_ENCRYPT=true',
            'QUEUE_CONNECTION=database',
            'FILESYSTEM_DISK=s3',
            'AWS_DEFAULT_REGION=us-east-1',
            'AWS_BUCKET=agentdesk-private',
            'AWS_ENDPOINT=http://127.0.0.1:8333',
            'AWS_USE_PATH_STYLE_ENDPOINT=true',
            'BROADCAST_CONNECTION=reverb',
            'REVERB_HOST=127.0.0.1',
            'REVERB_PORT=8081',
            'REVERB_SCHEME=http',
            'REVERB_SERVER_HOST=127.0.0.1',
            'REVERB_SERVER_PORT=8081',
            'REVERB_ALLOWED_ORIGINS=localhost,127.0.0.1',
            'MAIL_MAILER=log',
        ] as $requiredSetting) {
            $this->assertStringContainsString($requiredSetting, $contents);
        }

        foreach (['REDIS_HOST=', 'REDIS_PASSWORD=', 'MINIO_', 'local-minio-secret-change-me', 'local-secret-change-me'] as $unsafeSetting) {
            $this->assertStringNotContainsString($unsafeSetting, $contents);
        }

        $this->assertMatchesRegularExpression('/^DB_PASSWORD=\s*$/m', $contents);
        $this->assertMatchesRegularExpression('/^AWS_ACCESS_KEY_ID=\s*$/m', $contents);
        $this->assertMatchesRegularExpression('/^AWS_SECRET_ACCESS_KEY=\s*$/m', $contents);
        $this->assertMatchesRegularExpression('/^REVERB_APP_KEY=\s*$/m', $contents);
        $this->assertMatchesRegularExpression('/^REVERB_APP_SECRET=\s*$/m', $contents);
    }

    public function test_reverb_configuration_is_loopback_only_and_does_not_allow_every_origin(): void
    {
        $reverb = file_get_contents(base_path('config/reverb.php'));
        $broadcasting = file_get_contents(base_path('config/broadcasting.php'));

        $this->assertIsString($reverb);
        $this->assertIsString($broadcasting);
        $this->assertStringContainsString("'host' => env('REVERB_SERVER_HOST', '127.0.0.1')", $reverb);
        $this->assertStringContainsString("'port' => env('REVERB_SERVER_PORT', 8081)", $reverb);
        $this->assertStringContainsString("'driver' => 'reverb'", $broadcasting);
        $this->assertStringContainsString("env('REVERB_ALLOWED_ORIGINS', 'localhost,127.0.0.1')", $reverb);
        $this->assertStringNotContainsString("'allowed_origins' => ['*']", $reverb);
    }
}
