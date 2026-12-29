<?php

namespace App\Services\Monitoring;

use App\Services\Monitoring\Checks\MonitorCheck;
use InvalidArgumentException;

class CheckRegistry
{
    /** @var array<string, MonitorCheck> */
    private array $checks = [];

    /** @param iterable<MonitorCheck> $checks */
    public function __construct(iterable $checks)
    {
        foreach ($checks as $check) {
            $this->checks[$check->code()] = $check;
        }
    }

    /** @return list<MonitorCheck> */
    public function all(): array
    {
        return array_values($this->checks);
    }

    public function get(string $code): MonitorCheck
    {
        return $this->checks[$code] ?? throw new InvalidArgumentException("Unknown monitoring check: {$code}");
    }

    public function has(string $code): bool
    {
        return isset($this->checks[$code]);
    }
}
