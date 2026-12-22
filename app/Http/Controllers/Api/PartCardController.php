<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\StorePartCardRequest;
use App\Http\Requests\UpdatePartCardRequest;
use App\Http\Resources\PartCardResource;
use App\Models\PartCard;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartCardController extends ResponseController
{
    public function __construct(private readonly ActorResolver $actorResolver) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));

        $cards = PartCard::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('card_id', 'like', "%{$term}%")
                        ->orWhere('category_id', 'like', "%{$term}%")
                        ->orWhere('name_id', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('is_active'), function ($query) use ($request): void {
                $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return $this->paginated($cards->through(fn (PartCard $card) => (new PartCardResource($card))->resolve()));
    }

    public function store(StorePartCardRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->requireEmail($request);
        $data['is_active'] = $data['is_active'] ?? true;

        $card = PartCard::query()->create($data);

        return $this->created((new PartCardResource($card))->resolve(), 'Part card created successfully');
    }

    public function show(PartCard $partCard): JsonResponse
    {
        return $this->success((new PartCardResource($partCard))->resolve(), 'Part card fetched successfully');
    }

    public function update(UpdatePartCardRequest $request, PartCard $partCard): JsonResponse
    {
        $partCard->update($request->validated());

        return $this->success((new PartCardResource($partCard->refresh()))->resolve(), 'Part card updated successfully');
    }

    public function destroy(PartCard $partCard): JsonResponse
    {
        $partCount = $partCard->parts()->count();
        if ($partCount > 0) {
            return $this->error("Card is assigned to {$partCount} parts. Reassign or detach them first.", 409, [
                'part_count' => $partCount,
            ]);
        }

        $partCard->delete();

        return $this->success(null, 'Part card deleted successfully');
    }

    public function parts(Request $request, PartCard $partCard): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));
        $parts = $partCard->parts()->orderBy('part_number')->paginate($perPage);

        return $this->paginated($parts);
    }
}
