<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ResponseController;
use App\Http\Resources\PartFitmentResource;
use App\Models\Part;
use App\Models\PartFitment;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartFitmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PartFitmentController extends ResponseController
{
    public function __construct(
        private readonly ActorResolver $actorResolver,
        private readonly PartFitmentService $fitments,
    ) {}

    public function index(Part $part): JsonResponse
    {
        $items = $this->fitments->listForPart($part->part_number);

        return $this->success(PartFitmentResource::collection($items)->toArray(request()), 'Part fitments fetched successfully');
    }

    public function store(Request $request, Part $part): JsonResponse
    {
        $data = $request->validate([
            'fitment_level' => ['required', 'string', 'in:make,model,variant'],
            'make_id' => ['nullable', 'uuid', 'exists:car_makes,make_id'],
            'model_id' => ['nullable', 'uuid', 'exists:car_models,model_id'],
            'car_variant_id' => ['nullable', 'uuid', 'exists:car_variants,car_id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $fitment = $this->fitments->link($part->part_number, $data, $this->actorResolver->requireEmail($request));
        } catch (ValidationException $e) {
            return $this->error(collect($e->errors())->flatten()->first() ?? 'Validation failed', 422, $e->errors());
        }

        return $this->created((new PartFitmentResource($fitment))->toArray($request), 'Part fitment linked successfully');
    }

    public function destroy(Request $request, Part $part, PartFitment $fitment): JsonResponse
    {
        $this->fitments->unlink($part->part_number, $fitment, $this->actorResolver->requireEmail($request));

        return $this->success(null, 'Part fitment unlinked successfully');
    }
}
