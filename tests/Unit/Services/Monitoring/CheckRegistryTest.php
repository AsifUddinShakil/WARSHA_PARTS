<?php

namespace Tests\Unit\Services\Monitoring;

use App\Services\Monitoring\CheckRegistry;
use App\Services\Monitoring\Checks\MonitorCheck;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CheckRegistryTest extends TestCase
{
    public function test_it_indexes_checks_by_code_and_rejects_unknown_codes(): void
    {
        $check = new class implements MonitorCheck
        {
            public function code(): string
            {
                return 'sample.check';
            }

            public function labelEn(): string
            {
                return 'Sample check';
            }

            public function labelAr(): string
            {
                return 'فحص تجريبي';
            }

            public function domain(): string
            {
                return 'parts';
            }

            /** @param array<string, mixed> $filters */
            public function total(array $filters = []): int
            {
                return 7;
            }

            /** @return list<array<string, mixed>> */
            public function sample(array $filters = [], int $limit = 50): array
            {
                return [];
            }
        };

        $registry = new CheckRegistry([$check]);

        $this->assertCount(1, $registry->all());
        $this->assertTrue($registry->has('sample.check'));
        $this->assertFalse($registry->has('missing.check'));
        $this->assertSame($check, $registry->get('sample.check'));
        $this->assertSame(7, $registry->get('sample.check')->total());

        $this->expectException(InvalidArgumentException::class);
        $registry->get('missing.check');
    }
}
