<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ResponseController;
use App\Http\Resources\PartAlternativeResource;
use App\Models\Part;
use App\Models\PartAlternative;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartAlternativeController extends ResponseController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

    public function index(Part $part): JsonResponse
    {
        $links = $this->loadLinks($part);

        return $this->success(PartAlternativeResource::collection($links)->toArray(request()), 'Alternative parts fetched successfully');
    }

    public function store(Request $request, Part $part): JsonResponse
    {
        $data = $request->validate([
            'alternative_part_number' => ['required', 'string', 'max:255', 'exists:parts,part_number'],
        ]);

        $otherNumber = (string) $data['alternative_part_number'];

        if ($otherNumber === $part->part_number) {
            return $this->error('A part cannot be an alternative of itself.', 422, [
                'alternative_part_number' => ['A part cannot be an alternative of itself.'],
            ]);
        }

        [$a, $b] = PartAlternative::canonicalPair($part->part_number, $otherNumber);
        $exists = PartAlternative::query()->where('part_number_a', $a)->where('part_number_b', $b)->exists();
        if ($exists) {
            return $this->error('These parts are already linked as alternatives.', 422, [
                'alternative_part_number' => ['These parts are already linked as alternatives.'],
            ]);
        }

        $link = $this->logger->linkAlternative($part->part_number, $otherNumber, $this->actorResolver->requireEmail($request));
        $link->load(['partA', 'partB']);

        return $this->created((new PartAlternativeResource($link))->toArray($request), 'Alternative part linked successfully');
    }

    public function destroy(Request $request, Part $part, string $alternative): JsonResponse
    {
        $other = Part::query()->where('part_number', $alternative)->firstOrFail();
        if ($other->part_number === $part->part_number) {
            abort(404);
        }

        $deleted = $this->logger->unlinkAlternative($part->part_number, $other->part_number, $this->actorResolver->requireEmail($request));
        if (! $deleted) {
            abort(404);
        }

        return $this->success(null, 'Alternative part unlinked successfully');
    }

    private function loadLinks(Part $part)
    {
        return PartAlternative::query()
            ->with(['partA', 'partB'])
            ->where('part_number_a', $part->part_number)
            ->orWhere('part_number_b', $part->part_number)
            ->orderBy('part_number_a')
            ->orderBy('part_number_b')
            ->get();
    }
}
