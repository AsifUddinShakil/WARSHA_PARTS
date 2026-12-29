<?php

namespace App\Services\Monitoring\Checks;

interface MonitorCheck
{
    public function code(): string;

    public function labelEn(): string;

    public function labelAr(): string;

    public function domain(): string;

    /** @param array<string, mixed> $filters @return list<array<string, mixed>> */
    public function sample(array $filters = [], int $limit = 50): array;

    /** @param array<string, mixed> $filters */
    public function total(array $filters = []): int;
}
