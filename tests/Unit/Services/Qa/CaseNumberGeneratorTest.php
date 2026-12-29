<?php

namespace Tests\Unit\Services\Qa;

use App\Services\Qa\CaseNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseNumberGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_allocates_transactional_daily_product_scoped_case_numbers(): void
    {
        $generator = new CaseNumberGenerator;

        $this->assertSame('CASE-20261201-PAR-001', $generator->generate('Parts', '2026-12-01'));
        $this->assertSame('CASE-20261201-PAR-002', $generator->generate('Parts', '2026-12-01'));
        $this->assertSame('CASE-20261202-PAR-001', $generator->generate('Parts', '2026-12-02'));
        $this->assertSame('CASE-20261201-CAR-001', $generator->generate('Cars', '2026-12-01'));
        $this->assertSame('CASE-20261201-QA-001', $generator->generate('!!!', '2026-12-01'));

        $this->assertDatabaseHas('qa_case_sequences', [
            'product' => 'Parts',
            'sequence_date' => '2026-12-01',
            'last_no' => 2,
        ]);
    }
}
