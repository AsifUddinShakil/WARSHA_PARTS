<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\StorePartRequest;
use App\Http\Requests\UpdatePartRequest;
use App\Http\Resources\PartResource;
use App\Models\Part;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartController extends ResponseController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));

        $parts = Part::query()
            ->with(['card'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('part_number', 'like', "%{$term}%")
                        ->orWhere('name_en', 'like', "%{$term}%")
                        ->orWhere('name_ar', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('card_id'), fn ($query) => $query->where('card_id', $request->string('card_id')))
            ->when($request->filled('origin'), fn ($query) => $query->where('origin', $request->string('origin')))
            ->when($request->filled('is_active'), function ($query) use ($request): void {
                $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->when($request->filled('has_price'), function ($query) use ($request): void {
                $hasPrice = filter_var($request->query('has_price'), FILTER_VALIDATE_BOOLEAN);
                $query->{$hasPrice ? 'whereHas' : 'whereDoesntHave'}('prices');
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return $this->paginated($parts->through(fn (Part $part) => (new PartResource($part))->resolve()));
    }

    public function store(StorePartRequest $request): JsonResponse
    {
        $data = $request->validated();
        $actor = $this->actorResolver->requireEmail($request);
        $data['created_by'] = $actor;
        $data['is_active'] = $data['is_active'] ?? true;

        $part = Part::query()->create($data);
        $this->logger->log($part->part_number, 'part.created', 'Part created', ['part_number' => $part->part_number], $actor);
        if ($part->card_id !== null) {
            $this->logger->log($part->part_number, 'card.linked', 'Card added', ['card_id' => $part->card_id], $actor);
        }
        $part->load('card');

        return $this->created((new PartResource($part))->resolve(), 'Part created successfully');
    }

    public function show(Part $part): JsonResponse
    {
        $part->load([
            'card',
            'prices' => fn ($query) => $query->orderByDesc('effective_date')->orderByDesc('price_id'),
            'alternativeLinksA.partB',
            'alternativeLinksB.partA',
            'fitments.make',
            'fitments.carModel.make',
            'fitments.variant.carModel.make',
        ]);

        return $this->success((new PartResource($part))->resolve(), 'Part fetched successfully');
    }

    public function update(UpdatePartRequest $request, Part $part): JsonResponse
    {
        $before = $part->only(array_keys($request->validated()));
        $part->update($request->validated());
        $changes = [];
        foreach ($request->validated() as $key => $value) {
            if (($before[$key] ?? null) != $value) {
                $changes[$key] = ['from' => $before[$key] ?? null, 'to' => $value];
            }
        }
        $actor = $this->actorResolver->requireEmail($request);
        if ($changes !== []) {
            $this->logger->log($part->part_number, 'part.updated', 'Part updated', ['changes' => $changes], $actor);
        }
        if (array_key_exists('card_id', $changes)) {
            $linked = $part->card_id !== null;
            $this->logger->log($part->part_number, $linked ? 'card.linked' : 'card.unlinked', $linked ? 'Card added' : 'Card removed', ['card_id' => $part->card_id], $actor);
        }
        $part->load('card');

        return $this->success((new PartResource($part->refresh()))->resolve(), 'Part updated successfully');
    }

    public function destroy(Request $request, Part $part): JsonResponse
    {
        DB::transaction(function () use ($request, $part): void {
            $this->logger->log($part->part_number, 'part.deleted', 'Part deleted', ['part_number' => $part->part_number], $this->actorResolver->requireEmail($request));
            $part->delete();
        });

        return $this->success(null, 'Part deleted successfully');
    }
}
