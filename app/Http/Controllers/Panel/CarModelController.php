<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\Car\StoreAlternativeNameRequest;
use App\Http\Requests\Car\StoreCarModelRequest;
use App\Http\Requests\Car\UpdateCarModelRequest;
use App\Models\CarMake;
use App\Models\CarModel;
use App\Models\CarModelAlternativeName;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarModelController extends PanelController
{
    public function __construct(private readonly ActorResolver $actorResolver) {}

    public function index(Request $request): View
    {
        $models = CarModel::query()
            ->with(['make.valuationSetting'])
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
            ->paginate(20)
            ->withQueryString();

        return view('admin.cars.models.index', [
            'models' => $models,
            'makes' => CarMake::query()->orderBy('name_en')->get(['make_id', 'name_en']),
            'filters' => $request->only(['search', 'is_active', 'make_id']),
        ]);
    }

    public function create(): View
    {
        return view('admin.cars.models.form', [
            'model' => new CarModel(['is_active' => true]),
            'mode' => 'create',
            'makes' => CarMake::query()->where('is_active', true)->orderBy('name_en')->get(['make_id', 'name_en']),
        ]);
    }

    public function store(StoreCarModelRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->optionalEmail($request);
        $data['is_active'] = $request->boolean('is_active', true);

        $model = CarModel::query()->create($data);
        $this->audit('car_model.create', 'car_model', $model->model_id, ['name_en' => $model->name_en]);

        return redirect()->route('panel.car-models.edit', $model)->with('status', 'Car model created.');
    }

    public function edit(CarModel $carModel): View
    {
        $carModel->load(['make', 'alternativeNames' => fn ($q) => $q->orderBy('locale')->orderBy('name')]);

        return view('admin.cars.models.form', [
            'model' => $carModel,
            'mode' => 'edit',
            'makes' => CarMake::query()->orderBy('name_en')->get(['make_id', 'name_en']),
        ]);
    }

    public function update(UpdateCarModelRequest $request, CarModel $carModel): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $before = $carModel->only(['name_en', 'name_ar', 'class', 'taqdeer_discount', 'is_active']);
        $carModel->update($data);
        $this->audit('car_model.update', 'car_model', $carModel->model_id, ['before' => $before, 'after' => $carModel->only(array_keys($before))]);

        return redirect()->route('panel.car-models.edit', $carModel)->with('status', 'Car model updated.');
    }

    public function destroy(CarModel $carModel): RedirectResponse
    {
        $count = $carModel->variants()->count();
        if ($count > 0) {
            return back()->withErrors(['model' => "Model has {$count} variant(s). Delete or reassign them first."]);
        }
        $id = $carModel->model_id;
        $carModel->delete();
        $this->audit('car_model.delete', 'car_model', $id);

        return redirect()->route('panel.car-models.index')->with('status', 'Car model deleted.');
    }

    public function storeAlternativeName(StoreAlternativeNameRequest $request, CarModel $carModel): RedirectResponse
    {
        $data = $request->validated();
        $exists = CarModelAlternativeName::query()
            ->where('model_id', $carModel->model_id)
            ->where('locale', $data['locale'])
            ->where('name', $data['name'])
            ->exists();
        if ($exists) {
            return back()->withErrors(['alternative_name' => 'This alternative name already exists.'])->withInput();
        }

        $alt = CarModelAlternativeName::query()->create([
            'model_id' => $carModel->model_id,
            'locale' => $data['locale'],
            'name' => $data['name'],
            'created_by' => $this->actorResolver->optionalEmail($request),
        ]);
        $this->audit('car_model.alt_name.create', 'car_model', $carModel->model_id, ['alt_id' => $alt->id, 'locale' => $alt->locale, 'name' => $alt->name]);

        return redirect()->route('panel.car-models.edit', $carModel)->with('status', 'Alternative name added.');
    }

    public function destroyAlternativeName(CarModel $carModel, CarModelAlternativeName $alternativeName): RedirectResponse
    {
        abort_unless($alternativeName->model_id === $carModel->model_id, 404);
        $meta = ['alt_id' => $alternativeName->id, 'locale' => $alternativeName->locale, 'name' => $alternativeName->name];
        $alternativeName->delete();
        $this->audit('car_model.alt_name.delete', 'car_model', $carModel->model_id, $meta);

        return redirect()->route('panel.car-models.edit', $carModel)->with('status', 'Alternative name deleted.');
    }
}
