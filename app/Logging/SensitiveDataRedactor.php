<?php

declare(strict_types=1);

namespace App\Logging;

use Monolog\LogRecord;
use Throwable;

final class SensitiveDataRedactor
{
    private const REDACTED = '[REDACTED]';

    private const SENSITIVE_KEY_PATTERN = '/(?:password|passwd|passphrase|secret|token|authorization|cookie|api[_-]?key|access[_-]?key|client[_-]?secret|private[_-]?key|signature|otp|mfa|(?:^|[_-])key(?:$|[_-]))/i';

    private const PRIVATE_CONTENT_KEY_PATTERN = '/(?:body|payload|content|prompt|message|email|phone|mobile|address|headers)/i';

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->redactString($record->message),
            context: $this->redactArray($record->context),
            extra: $this->redactArray($record->extra),
        );
    }

    /** @param array<array-key, mixed> $values
     * @return array<array-key, mixed>
     */
    private function redactArray(array $values, int $depth = 0): array
    {
        if ($depth > 12) {
            return ['[REDACTED: maximum context depth]'];
        }

        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $values[$key] = self::REDACTED;

                continue;
            }

            if (is_string($key) && $this->isPrivateContentKey($key)) {
                $values[$key] = self::REDACTED;

                continue;
            }

            $values[$key] = $this->redactValue($value, $depth + 1);
        }

        return $values;
    }

    private function redactValue(mixed $value, int $depth): mixed
    {
        if ($depth > 12) {
            return '[REDACTED: maximum context depth]';
        }

        if (is_array($value)) {
            return $this->redactArray($value, $depth);
        }

        if ($value instanceof Throwable) {
            return $this->redactThrowable($value);
        }

        if (is_string($value)) {
            return $this->redactString($value);
        }

        if (is_object($value)) {
            return ['class' => $value::class];
        }

        if (is_resource($value)) {
            return '[RESOURCE]';
        }

        return $value;
    }

    /** @return array<string, mixed> */
    private function redactThrowable(Throwable $exception): array
    {
        $trace = [];

        foreach (array_slice($exception->getTrace(), 0, 8) as $frame) {
            $safeFrame = [];

            foreach (['class', 'type', 'function', 'line'] as $field) {
                if (isset($frame[$field])) {
                    $safeFrame[$field] = $frame[$field];
                }
            }

            if (isset($frame['file'])) {
                $safeFrame['file'] = basename((string) $frame['file']);
            }

            $trace[] = $safeFrame;
        }

        return [
            'class' => $exception::class,
            'code' => $exception->getCode(),
            'file' => basename($exception->getFile()),
            'line' => $exception->getLine(),
            'trace' => $trace,
        ];
    }

    private function redactString(string $value): string
    {
        if (strlen($value) > 8192) {
            return '[REDACTED: oversized log value]';
        }

        $patterns = [
            '/\bAuthorization\b\s*[:=]\s*(?:Bearer|Basic)\s+[^\s,;]+/i' => 'Authorization: [REDACTED]',
            '/\bBearer\s+[A-Za-z0-9._~+\/-]+=*/i' => 'Bearer [REDACTED]',
            '/\b(password|passwd|passphrase|secret|token|cookie|app[_-]?key|api[_-]?key|access[_-]?key|signature|email|phone|mobile|address)\b(\s*[:=]\s*)(?:"[^"]*"|\'[^\']*\'|[^\s,;]+)/i' => '$1$2[REDACTED]',
            '/([?&](?:password|passwd|secret|token|access[_-]?token|refresh[_-]?token|app[_-]?key|api[_-]?key|signature)=)[^&#\s]*/i' => '$1[REDACTED]',
            '/(https?:\/\/[^\/\s:@]+:)[^@\/\s]+@/i' => '$1[REDACTED]@',
            '/\b(?:eyJ[A-Za-z0-9_-]{10,}\.){2}[A-Za-z0-9._-]+\b/' => '[REDACTED_JWT]',
            '/\b(?:AKIA|ASIA)[A-Z0-9]{16}\b/' => '[REDACTED_AWS_KEY]',
            '/\bSQL:\s*.*$/is' => 'SQL: [REDACTED]',
            '/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i' => '[REDACTED_EMAIL]',
        ];

        foreach ($patterns as $pattern => $replacement) {
            $redacted = preg_replace($pattern, $replacement, $value);

            if (is_string($redacted)) {
                $value = $redacted;
            }
        }

        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        return preg_match(self::SENSITIVE_KEY_PATTERN, $key) === 1;
    }

    private function isPrivateContentKey(string $key): bool
    {
        return in_array(strtolower($key), ['request', 'response', 'headers'], true)
            || preg_match(self::PRIVATE_CONTENT_KEY_PATTERN, $key) === 1;
    }
}
