<?php

namespace App\Services\Qa;

use App\Models\Qa\QaCaseSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CaseNumberGenerator
{
    /**
     * Allocates a daily, product-scoped case number under a row lock.
     * Format: CASE-{YYYYMMDD}-{PRODUCT3}-{###}
     */
    public function generate(string $product, ?string $date = null): string
    {
        $sequenceDate = $date !== null ? Str::substr($date, 0, 10) : now()->toDateString();
        $productCode = Str::upper(Str::substr(Str::slug($product), 0, 3)) ?: 'QA';

        return DB::transaction(function () use ($product, $sequenceDate, $productCode): string {
            $initial = QaCaseSequence::query()->firstOrCreate([
                'product' => $product,
                'sequence_date' => $sequenceDate,
            ], ['last_no' => 0]);

            $sequence = QaCaseSequence::query()
                ->whereKey($initial->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $sequence->last_no = $sequence->last_no + 1;
            $sequence->save();

            return sprintf(
                'CASE-%s-%s-%03d',
                str_replace('-', '', $sequenceDate),
                $productCode,
                $sequence->last_no
            );
        });
    }
}
