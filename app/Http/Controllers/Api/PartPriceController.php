<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\StorePartPriceRequest;
use App\Http\Requests\UpdatePartPriceRequest;
use App\Http\Resources\PartPriceResource;
use App\Models\Part;
use App\Models\PartPrice;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartPriceController extends ResponseController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

    public function index(Request $request, Part $part): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));
        $prices = $part->prices()->orderByDesc('effective_date')->orderByDesc('price_id')->paginate($perPage);

        return $this->paginated($prices->through(fn (PartPrice $price) => (new PartPriceResource($price))->resolve()));
    }

    public function store(StorePartPriceRequest $request, Part $part): JsonResponse
    {
        $data = $request->validated();
        $data['part_number'] = $part->part_number;
        $data['currency_code'] = strtoupper((string) ($data['currency_code'] ?? 'SAR'));
        $data['created_by'] = $this->actorResolver->requireEmail($request);
        $data['created_at'] = now();

        $exists = PartPrice::query()
            ->where('part_number', $part->part_number)
            ->whereDate('effective_date', $data['effective_date'])
            ->exists();

        if ($exists) {
            return $this->error('A price already exists for this part and effective date.', 422, [
                'effective_date' => ['A price already exists for this part and effective date.'],
            ]);
        }

        $price = PartPrice::query()->create($data);
        $this->logger->log($part->part_number, 'price.created', 'Price added', ['price_id' => $price->price_id, 'price_amount' => $price->price_amount, 'currency_code' => $price->currency_code, 'effective_date' => $price->effective_date?->toDateString(), 'source' => $price->source], $data['created_by']);

        return $this->created((new PartPriceResource($price))->resolve(), 'Part price created successfully');
    }

    public function update(UpdatePartPriceRequest $request, Part $part, PartPrice $price): JsonResponse
    {
        $this->ensureBelongsToPart($part, $price);

        $data = $request->validated();
        if (array_key_exists('currency_code', $data)) {
            $data['currency_code'] = strtoupper((string) $data['currency_code']);
        }

        $effectiveDate = $data['effective_date'] ?? $price->effective_date?->toDateString();
        $duplicate = PartPrice::query()
            ->where('part_number', $part->part_number)
            ->whereDate('effective_date', $effectiveDate)
            ->where('price_id', '!=', $price->price_id)
            ->exists();

        if ($duplicate) {
            return $this->error('A price already exists for this part and effective date.', 422, [
                'effective_date' => ['A price already exists for this part and effective date.'],
            ]);
        }

        $before = $price->only(array_keys($data));
        $price->update($data);
        $changes = [];
        foreach ($data as $key => $value) {
            if (($before[$key] ?? null) != $value) {
                $changes[$key] = ['from' => $before[$key] ?? null, 'to' => $value];
            }
        }
        if ($changes !== []) {
            $this->logger->log($part->part_number, 'price.updated', 'Price updated', ['price_id' => $price->price_id, 'changes' => $changes], $this->actorResolver->requireEmail($request));
        }

        return $this->success((new PartPriceResource($price->refresh()))->resolve(), 'Part price updated successfully');
    }

    public function destroy(Request $request, Part $part, PartPrice $price): JsonResponse
    {
        $this->ensureBelongsToPart($part, $price);
        $meta = ['price_id' => $price->price_id, 'price_amount' => $price->price_amount, 'effective_date' => $price->effective_date?->toDateString()];
        $price->delete();
        $this->logger->log($part->part_number, 'price.deleted', 'Price deleted', $meta, $this->actorResolver->requireEmail($request));

        return $this->success(null, 'Part price deleted successfully');
    }

    private function ensureBelongsToPart(Part $part, PartPrice $price): void
    {
        abort_unless($price->part_number === $part->part_number, 404);
    }
}
