<?php

declare(strict_types=1);

namespace App\Logging;

use Illuminate\Log\Logger;
use LogicException;
use Monolog\Logger as MonologLogger;

final class SensitiveLogRedactionTap
{
    public function __invoke(Logger $logger): void
    {
        $monologLogger = $logger->getLogger();

        if (! $monologLogger instanceof MonologLogger) {
            throw new LogicException('Sensitive log redaction requires a Monolog logger.');
        }

        $monologLogger->pushProcessor(new SensitiveDataRedactor);
    }
}
