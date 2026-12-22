<?php

namespace App\Http\Controllers\Api\Car;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\Car\StoreAlternativeNameRequest;
use App\Http\Requests\Car\StoreCarModelRequest;
use App\Http\Requests\Car\UpdateCarModelRequest;
use App\Http\Resources\Car\CarModelAlternativeNameResource;
use App\Http\Resources\Car\CarModelResource;
use App\Models\CarModel;
use App\Models\CarModelAlternativeName;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarModelController extends ResponseController
{
    public function __construct(private readonly ActorResolver $actorResolver) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));

        $models = CarModel::query()
            ->with('make')
            ->when($request->filled('make_id'), fn ($q) => $q->where('make_id', $request->string('make_id')))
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
            ->orderBy('name_en')
            ->paginate($perPage);

        return $this->paginated($models->through(fn (CarModel $model) => (new CarModelResource($model))->resolve()));
    }

    public function store(StoreCarModelRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->requireEmail($request);
        $data['is_active'] = $data['is_active'] ?? true;

        $model = CarModel::query()->create($data);
        $model->load('make');

        return $this->created((new CarModelResource($model))->resolve(), 'Car model created successfully');
    }

    public function show(CarModel $carModel): JsonResponse
    {
        $carModel->load(['make', 'alternativeNames']);

        return $this->success((new CarModelResource($carModel))->resolve(), 'Car model fetched successfully');
    }

    public function update(UpdateCarModelRequest $request, CarModel $carModel): JsonResponse
    {
        $carModel->update($request->validated());
        $carModel->load('make');

        return $this->success((new CarModelResource($carModel->refresh()))->resolve(), 'Car model updated successfully');
    }

    public function destroy(CarModel $carModel): JsonResponse
    {
        $variantCount = $carModel->variants()->count();
        if ($variantCount > 0) {
            return $this->error("Model has {$variantCount} variant(s). Delete or reassign them first.", 409, ['variant_count' => $variantCount]);
        }

        $carModel->delete();

        return $this->success(null, 'Car model deleted successfully');
    }

    public function storeAlternativeName(StoreAlternativeNameRequest $request, CarModel $carModel): JsonResponse
    {
        $data = $request->validated();
        $exists = CarModelAlternativeName::query()
            ->where('model_id', $carModel->model_id)
            ->where('locale', $data['locale'])
            ->where('name', $data['name'])
            ->exists();

        if ($exists) {
            return $this->error('This alternative name already exists.', 422, [
                'name' => ['This alternative name already exists.'],
            ]);
        }

        $alt = CarModelAlternativeName::query()->create([
            'model_id' => $carModel->model_id,
            'locale' => $data['locale'],
            'name' => $data['name'],
            'created_by' => $this->actorResolver->requireEmail($request),
        ]);

        return $this->created((new CarModelAlternativeNameResource($alt))->resolve(), 'Alternative name created successfully');
    }

    public function destroyAlternativeName(CarModel $carModel, CarModelAlternativeName $alternativeName): JsonResponse
    {
        if ($alternativeName->model_id !== $carModel->model_id) {
            abort(404);
        }

        $alternativeName->delete();

        return $this->success(null, 'Alternative name deleted successfully');
    }
}
