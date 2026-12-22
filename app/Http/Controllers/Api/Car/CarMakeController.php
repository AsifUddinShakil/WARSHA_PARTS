<?php

namespace App\Http\Controllers\Api\Car;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\Car\StoreAlternativeNameRequest;
use App\Http\Requests\Car\StoreCarMakeRequest;
use App\Http\Requests\Car\UpdateCarMakeRequest;
use App\Http\Requests\Car\UpdateCarMakeValuationRequest;
use App\Http\Resources\Car\CarMakeAlternativeNameResource;
use App\Http\Resources\Car\CarMakeResource;
use App\Models\CarMake;
use App\Models\CarMakeAlternativeName;
use App\Models\CarMakeConditionFactor;
use App\Models\CarMakeRegionFactor;
use App\Models\CarMakeValuationSetting;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CarMakeController extends ResponseController
{
    public function __construct(private readonly ActorResolver $actorResolver) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));

        $makes = CarMake::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('name_en', 'like', "%{$term}%")
                        ->orWhere('name_ar', 'like', "%{$term}%")
                        ->orWhereHas('alternativeNames', fn ($q) => $q->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('is_active'), function ($query) use ($request): void {
                $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->withCount('models')
            ->orderBy('name_en')
            ->paginate($perPage);

        return $this->paginated($makes->through(fn (CarMake $make) => (new CarMakeResource($make))->resolve()));
    }

    public function store(StoreCarMakeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->requireEmail($request);
        $data['is_active'] = $data['is_active'] ?? true;

        $make = CarMake::query()->create($data);

        return $this->created((new CarMakeResource($make))->resolve(), 'Car make created successfully');
    }

    public function show(CarMake $carMake): JsonResponse
    {
        $carMake->load(['alternativeNames', 'valuationSetting', 'regionFactors', 'conditionFactors']);

        return $this->success((new CarMakeResource($carMake))->resolve(), 'Car make fetched successfully');
    }

    public function update(UpdateCarMakeRequest $request, CarMake $carMake): JsonResponse
    {
        $carMake->update($request->validated());

        return $this->success((new CarMakeResource($carMake->refresh()))->resolve(), 'Car make updated successfully');
    }

    public function destroy(CarMake $carMake): JsonResponse
    {
        $modelCount = $carMake->models()->count();
        if ($modelCount > 0) {
            return $this->error("Make has {$modelCount} model(s). Delete or reassign them first.", 409, ['model_count' => $modelCount]);
        }

        $carMake->delete();

        return $this->success(null, 'Car make deleted successfully');
    }

    public function storeAlternativeName(StoreAlternativeNameRequest $request, CarMake $carMake): JsonResponse
    {
        $data = $request->validated();
        $exists = CarMakeAlternativeName::query()
            ->where('make_id', $carMake->make_id)
            ->where('locale', $data['locale'])
            ->where('name', $data['name'])
            ->exists();

        if ($exists) {
            return $this->error('This alternative name already exists.', 422, [
                'name' => ['This alternative name already exists.'],
            ]);
        }

        $alt = CarMakeAlternativeName::query()->create([
            'make_id' => $carMake->make_id,
            'locale' => $data['locale'],
            'name' => $data['name'],
            'created_by' => $this->actorResolver->requireEmail($request),
        ]);

        return $this->created((new CarMakeAlternativeNameResource($alt))->resolve(), 'Alternative name created successfully');
    }

    public function destroyAlternativeName(CarMake $carMake, CarMakeAlternativeName $alternativeName): JsonResponse
    {
        if ($alternativeName->make_id !== $carMake->make_id) {
            abort(404);
        }

        $alternativeName->delete();

        return $this->success(null, 'Alternative name deleted successfully');
    }

    public function updateValuation(UpdateCarMakeValuationRequest $request, CarMake $carMake): JsonResponse
    {
        $data = $request->validated();
        $actor = $this->actorResolver->requireEmail($request);

        DB::transaction(function () use ($carMake, $data, $actor): void {
            if (array_key_exists('taqdeer_discount', $data)) {
                CarMakeValuationSetting::query()->updateOrCreate(
                    ['make_id' => $carMake->make_id],
                    ['taqdeer_discount' => $data['taqdeer_discount'], 'created_by' => $actor]
                );
            }

            if (array_key_exists('region_factors', $data)) {
                foreach ($data['region_factors'] as $row) {
                    CarMakeRegionFactor::query()->updateOrCreate(
                        ['make_id' => $carMake->make_id, 'region_code' => $row['region_code']],
                        ['factor' => $row['factor'], 'created_by' => $actor]
                    );
                }
            }

            if (array_key_exists('condition_factors', $data)) {
                foreach ($data['condition_factors'] as $row) {
                    CarMakeConditionFactor::query()->updateOrCreate(
                        ['make_id' => $carMake->make_id, 'condition_code' => $row['condition_code']],
                        ['factor' => $row['factor'], 'created_by' => $actor]
                    );
                }
            }
        });

        $carMake->load(['valuationSetting', 'regionFactors', 'conditionFactors']);

        return $this->success((new CarMakeResource($carMake))->resolve(), 'Car make valuation updated successfully');
    }
}
