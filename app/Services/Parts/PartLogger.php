<?php

namespace App\Services\Parts;

use App\Models\PartAlternative;
use App\Models\PartLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PartLogger
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function log(string $partNumber, string $action, ?string $message = null, ?array $meta = null, ?string $actorEmail = null): PartLog
    {
        return PartLog::query()->create([
            'part_number' => $partNumber,
            'action' => $action,
            'message' => $message,
            'meta' => $meta,
            'actor_email' => $actorEmail,
            'created_at' => now(),
        ]);
    }

    public function logAlternativeLink(string $partNumber, string $otherPartNumber, ?string $actorEmail = null): void
    {
        $this->log($partNumber, 'alternative.linked', "Linked alternative part {$otherPartNumber}", [
            'alternative_part_number' => $otherPartNumber,
        ], $actorEmail);

        $this->log($otherPartNumber, 'alternative.linked', "Linked alternative part {$partNumber}", [
            'alternative_part_number' => $partNumber,
        ], $actorEmail);
    }

    public function logAlternativeUnlink(string $partNumber, string $otherPartNumber, ?string $actorEmail = null): void
    {
        $this->log($partNumber, 'alternative.unlinked', "Unlinked alternative part {$otherPartNumber}", [
            'alternative_part_number' => $otherPartNumber,
        ], $actorEmail);

        $this->log($otherPartNumber, 'alternative.unlinked', "Unlinked alternative part {$partNumber}", [
            'alternative_part_number' => $partNumber,
        ], $actorEmail);
    }

    /** @return Collection<int, PartAlternative> */
    public function alternativesFor(string $partNumber): Collection
    {
        return PartAlternative::query()
            ->where('part_number_a', $partNumber)
            ->orWhere('part_number_b', $partNumber)
            ->orderBy('part_number_a')
            ->orderBy('part_number_b')
            ->get();
    }

    public function alternativePartNumbers(string $partNumber): array
    {
        return $this->alternativesFor($partNumber)
            ->map(fn (PartAlternative $link) => $link->part_number_a === $partNumber ? $link->part_number_b : $link->part_number_a)
            ->values()
            ->all();
    }

    public function linkAlternative(string $partNumber, string $otherPartNumber, ?string $actorEmail = null): PartAlternative
    {
        [$a, $b] = PartAlternative::canonicalPair($partNumber, $otherPartNumber);

        return DB::transaction(function () use ($a, $b, $partNumber, $otherPartNumber, $actorEmail): PartAlternative {
            $link = PartAlternative::query()->create([
                'part_number_a' => $a,
                'part_number_b' => $b,
                'created_by' => $actorEmail,
                'created_at' => now(),
            ]);

            $this->logAlternativeLink($partNumber, $otherPartNumber, $actorEmail);

            return $link;
        });
    }

    public function unlinkAlternative(string $partNumber, string $otherPartNumber, ?string $actorEmail = null): bool
    {
        [$a, $b] = PartAlternative::canonicalPair($partNumber, $otherPartNumber);

        return (bool) DB::transaction(function () use ($a, $b, $partNumber, $otherPartNumber, $actorEmail): int {
            $deleted = PartAlternative::query()
                ->where('part_number_a', $a)
                ->where('part_number_b', $b)
                ->delete();

            if ($deleted > 0) {
                $this->logAlternativeUnlink($partNumber, $otherPartNumber, $actorEmail);
            }

            return $deleted;
        });
    }
}
