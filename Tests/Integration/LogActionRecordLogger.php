<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Integration;

use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;

class LogActionRecordLogger extends AbstractLogger
{
    protected array $logEntries = [
        LogLevel::EMERGENCY => [],
        LogLevel::ALERT => [],
        LogLevel::CRITICAL => [],
        LogLevel::ERROR => [],
        LogLevel::WARNING => [],
        LogLevel::NOTICE => [],
        LogLevel::INFO => [],
        LogLevel::DEBUG => [],
    ];

    public function log($level, $message, array $context = []): void
    {
        $this->logEntries[$level][] = [
            'message' => $message,
            'context' => $context,
        ];
    }

    public function getLogEntries(): array
    {
        return $this->logEntries;
    }

    public function getLogEntriesByLevel($level): array
    {
        return $this->getLogEntries()[$level];
    }
}
