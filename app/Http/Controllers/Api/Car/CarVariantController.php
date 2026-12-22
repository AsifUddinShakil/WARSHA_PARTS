<?php

namespace App\Http\Controllers\Api\Car;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\Car\StoreCarVariantRequest;
use App\Http\Requests\Car\UpdateCarVariantRequest;
use App\Http\Resources\Car\CarVariantResource;
use App\Models\CarVariant;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarVariantController extends ResponseController
{
    public function __construct(private readonly ActorResolver $actorResolver) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));

        $variants = CarVariant::query()
            ->with('carModel.make')
            ->when($request->filled('model_id'), fn ($q) => $q->where('model_id', $request->string('model_id')))
            ->when($request->filled('is_active'), function ($query) use ($request): void {
                $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return $this->paginated($variants->through(fn (CarVariant $variant) => (new CarVariantResource($variant))->resolve()));
    }

    public function store(StoreCarVariantRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->requireEmail($request);
        $data['is_active'] = $data['is_active'] ?? true;

        $variant = CarVariant::query()->create($data);
        $variant->load('carModel.make');

        return $this->created((new CarVariantResource($variant))->resolve(), 'Car variant created successfully');
    }

    public function show(CarVariant $carVariant): JsonResponse
    {
        $carVariant->load('carModel.make');

        return $this->success((new CarVariantResource($carVariant))->resolve(), 'Car variant fetched successfully');
    }

    public function update(UpdateCarVariantRequest $request, CarVariant $carVariant): JsonResponse
    {
        $carVariant->update($request->validated());
        $carVariant->load('carModel.make');

        return $this->success((new CarVariantResource($carVariant->refresh()))->resolve(), 'Car variant updated successfully');
    }

    public function destroy(CarVariant $carVariant): JsonResponse
    {
        $fitmentCount = $carVariant->fitments()->count();
        $priceCount = $carVariant->marketPrices()->count();
        if ($fitmentCount > 0 || $priceCount > 0) {
            return $this->error('Variant has linked fitments or prices. Remove them first.', 409, [
                'fitment_count' => $fitmentCount,
                'price_count' => $priceCount,
            ]);
        }

        $carVariant->delete();

        return $this->success(null, 'Car variant deleted successfully');
    }
}
