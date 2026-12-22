<?php

namespace App\Services\Parts;

use App\Models\CarMake;
use App\Models\CarModel;
use App\Models\CarVariant;
use App\Models\PartFitment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartFitmentService
{
    public function __construct(private readonly PartLogger $logger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function link(string $partNumber, array $data, ?string $actorEmail = null): PartFitment
    {
        $level = (string) ($data['fitment_level'] ?? '');
        $resolved = $this->resolveTargets($level, $data);
        $targetKey = $this->targetKey($level, $resolved);

        $exists = PartFitment::query()
            ->where('part_number', $partNumber)
            ->where('target_key', $targetKey)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'target' => ['This fitment already exists for the part.'],
            ]);
        }

        return DB::transaction(function () use ($partNumber, $level, $resolved, $targetKey, $data, $actorEmail): PartFitment {
            $fitment = PartFitment::query()->create([
                'part_number' => $partNumber,
                'fitment_level' => $level,
                'make_id' => $resolved['make_id'],
                'model_id' => $resolved['model_id'],
                'car_variant_id' => $resolved['car_variant_id'],
                'target_key' => $targetKey,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actorEmail,
                'created_at' => now(),
            ]);

            $fitment->load(['make', 'carModel', 'variant.carModel.make']);

            $this->logger->log($partNumber, 'car.linked', 'Linked car fitment', [
                'fitment_id' => $fitment->id,
                'fitment_level' => $level,
                'make_id' => $resolved['make_id'],
                'model_id' => $resolved['model_id'],
                'car_variant_id' => $resolved['car_variant_id'],
                'target_key' => $targetKey,
            ], $actorEmail);

            return $fitment;
        });
    }

    public function unlink(string $partNumber, PartFitment $fitment, ?string $actorEmail = null): void
    {
        if ($fitment->part_number !== $partNumber) {
            abort(404);
        }

        DB::transaction(function () use ($partNumber, $fitment, $actorEmail): void {
            $meta = [
                'fitment_id' => $fitment->id,
                'fitment_level' => $fitment->fitment_level,
                'make_id' => $fitment->make_id,
                'model_id' => $fitment->model_id,
                'car_variant_id' => $fitment->car_variant_id,
                'target_key' => $fitment->target_key,
            ];

            $fitment->delete();

            $this->logger->log($partNumber, 'car.unlinked', 'Unlinked car fitment', $meta, $actorEmail);
        });
    }

    /** @return Collection<int, PartFitment> */
    public function listForPart(string $partNumber): Collection
    {
        return PartFitment::query()
            ->with(['make', 'carModel.make', 'variant.carModel.make'])
            ->where('part_number', $partNumber)
            ->orderBy('fitment_level')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{make_id: ?string, model_id: ?string, car_variant_id: ?string}
     */
    public function resolveTargets(string $level, array $data): array
    {
        $makeId = isset($data['make_id']) ? (string) $data['make_id'] : null;
        $modelId = isset($data['model_id']) ? (string) $data['model_id'] : null;
        $variantId = isset($data['car_variant_id']) ? (string) $data['car_variant_id'] : null;

        if ($level === 'make') {
            if (! $makeId || $modelId || $variantId) {
                throw ValidationException::withMessages(['make_id' => ['make_id is required for make-level fitment.']]);
            }
            CarMake::query()->where('make_id', $makeId)->firstOrFail();

            return ['make_id' => $makeId, 'model_id' => null, 'car_variant_id' => null];
        }

        if ($level === 'model') {
            if (! $makeId || ! $modelId || $variantId) {
                throw ValidationException::withMessages(['model_id' => ['make_id and model_id are required for model-level fitment.']]);
            }
            $model = CarModel::query()->where('model_id', $modelId)->firstOrFail();
            if ($model->make_id !== $makeId) {
                throw ValidationException::withMessages(['model_id' => ['Selected model does not belong to the selected make.']]);
            }

            return ['make_id' => $makeId, 'model_id' => $modelId, 'car_variant_id' => null];
        }

        if ($level === 'variant') {
            if (! $makeId || ! $modelId || ! $variantId) {
                throw ValidationException::withMessages(['car_variant_id' => ['make_id, model_id and car_variant_id are required for variant-level fitment.']]);
            }
            $model = CarModel::query()->where('model_id', $modelId)->firstOrFail();
            if ($model->make_id !== $makeId) {
                throw ValidationException::withMessages(['model_id' => ['Selected model does not belong to the selected make.']]);
            }
            $variant = CarVariant::query()->where('car_id', $variantId)->firstOrFail();
            if ($variant->model_id !== $modelId) {
                throw ValidationException::withMessages(['car_variant_id' => ['Selected variant does not belong to the selected model.']]);
            }

            return ['make_id' => $makeId, 'model_id' => $modelId, 'car_variant_id' => $variantId];
        }

        throw ValidationException::withMessages(['fitment_level' => ['fitment_level must be one of: make, model, variant.']]);
    }

    /**
     * @param  array{make_id: ?string, model_id: ?string, car_variant_id: ?string}  $resolved
     */
    public function targetKey(string $level, array $resolved): string
    {
        return match ($level) {
            'make' => 'make:'.$resolved['make_id'],
            'model' => 'model:'.$resolved['model_id'],
            'variant' => 'variant:'.$resolved['car_variant_id'],
            default => throw ValidationException::withMessages(['fitment_level' => ['Invalid fitment level.']]),
        };
    }
}
