<?php

declare(strict_types=1);

namespace App\Logging;

use Illuminate\Log\Logger as IlluminateLogger;
use Illuminate\Log\LogManager;
use LogicException;
use Monolog\Logger as MonologLogger;

/**
 * Applies the same data redaction to Laravel's last-resort logger as to normal channels.
 */
final class RedactingLogManager extends LogManager
{
    protected function createEmergencyLogger()
    {
        $logger = parent::createEmergencyLogger();

        if (! $logger instanceof IlluminateLogger) {
            throw new LogicException('Emergency log redaction requires a Laravel logger.');
        }

        $monologLogger = $logger->getLogger();

        if (! $monologLogger instanceof MonologLogger) {
            throw new LogicException('Emergency log redaction requires a Monolog logger.');
        }

        $monologLogger->pushProcessor(new SensitiveDataRedactor);

        return $logger;
    }
}
