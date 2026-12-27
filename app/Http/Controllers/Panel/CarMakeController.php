<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\Car\StoreAlternativeNameRequest;
use App\Http\Requests\Car\StoreCarMakeRequest;
use App\Http\Requests\Car\UpdateCarMakeRequest;
use App\Models\CarMake;
use App\Models\CarMakeAlternativeName;
use App\Models\CarMakeConditionFactor;
use App\Models\CarMakeRegionFactor;
use App\Models\CarMakeValuationSetting;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CarMakeController extends PanelController
{
    public function __construct(private readonly ActorResolver $actorResolver) {}

    public function index(Request $request): View
    {
        $makes = CarMake::query()
            ->with('valuationSetting')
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
            ->paginate(20)
            ->withQueryString();

        return view('admin.cars.makes.index', [
            'makes' => $makes,
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    public function create(): View
    {
        return view('admin.cars.makes.form', [
            'make' => new CarMake(['is_active' => true]),
            'mode' => 'create',
        ]);
    }

    public function store(StoreCarMakeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->optionalEmail($request);
        $data['is_active'] = $request->boolean('is_active', true);

        $make = CarMake::query()->create($data);
        $this->audit('car_make.create', 'car_make', $make->make_id, ['name_en' => $make->name_en]);

        return redirect()->route('panel.car-makes.edit', $make)->with('status', 'Car make created.');
    }

    public function edit(CarMake $carMake): View
    {
        $carMake->load(['alternativeNames' => fn ($q) => $q->orderBy('locale')->orderBy('name'), 'valuationSetting', 'regionFactors', 'conditionFactors']);

        return view('admin.cars.makes.form', [
            'make' => $carMake,
            'mode' => 'edit',
            'regionCodes' => ['east', 'west', 'central', 'north', 'south'],
            'conditionCodes' => ['accident_none', 'accident_front', 'accident_rear', 'accident_side', 'accident_sides', 'paint_full', 'paint_sides', 'paint_bumper'],
        ]);
    }

    public function update(UpdateCarMakeRequest $request, CarMake $carMake): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $before = $carMake->only(['name_en', 'name_ar', 'is_active']);
        $carMake->update($data);
        $this->audit('car_make.update', 'car_make', $carMake->make_id, ['before' => $before, 'after' => $carMake->only(array_keys($before))]);

        return redirect()->route('panel.car-makes.edit', $carMake)->with('status', 'Car make updated.');
    }

    public function destroy(CarMake $carMake): RedirectResponse
    {
        $count = $carMake->models()->count();
        if ($count > 0) {
            return back()->withErrors(['make' => "Make has {$count} model(s). Delete or reassign them first."]);
        }

        $id = $carMake->make_id;
        $carMake->delete();
        $this->audit('car_make.delete', 'car_make', $id);

        return redirect()->route('panel.car-makes.index')->with('status', 'Car make deleted.');
    }

    public function storeAlternativeName(StoreAlternativeNameRequest $request, CarMake $carMake): RedirectResponse
    {
        $data = $request->validated();
        $exists = CarMakeAlternativeName::query()
            ->where('make_id', $carMake->make_id)
            ->where('locale', $data['locale'])
            ->where('name', $data['name'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['alternative_name' => 'This alternative name already exists.'])->withInput();
        }

        $alt = CarMakeAlternativeName::query()->create([
            'make_id' => $carMake->make_id,
            'locale' => $data['locale'],
            'name' => $data['name'],
            'created_by' => $this->actorResolver->optionalEmail($request),
        ]);
        $this->audit('car_make.alt_name.create', 'car_make', $carMake->make_id, ['alt_id' => $alt->id, 'locale' => $alt->locale, 'name' => $alt->name]);

        return redirect()->route('panel.car-makes.edit', $carMake)->with('status', 'Alternative name added.');
    }

    public function destroyAlternativeName(CarMake $carMake, CarMakeAlternativeName $alternativeName): RedirectResponse
    {
        abort_unless($alternativeName->make_id === $carMake->make_id, 404);
        $meta = ['alt_id' => $alternativeName->id, 'locale' => $alternativeName->locale, 'name' => $alternativeName->name];
        $alternativeName->delete();
        $this->audit('car_make.alt_name.delete', 'car_make', $carMake->make_id, $meta);

        return redirect()->route('panel.car-makes.edit', $carMake)->with('status', 'Alternative name deleted.');
    }

    public function updateValuation(Request $request, CarMake $carMake): RedirectResponse
    {
        $data = $request->validate([
            'taqdeer_discount' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'region_factors' => ['sometimes', 'array'],
            'region_factors.*' => ['nullable', 'numeric'],
            'condition_factors' => ['sometimes', 'array'],
            'condition_factors.*' => ['nullable', 'numeric'],
        ]);
        if (array_key_exists('taqdeer_discount', $data) && $data['taqdeer_discount'] !== null && $data['taqdeer_discount'] !== '') {
            $data['taqdeer_discount'] = (float) $data['taqdeer_discount'] / 100;
        }
        $actor = $this->actorResolver->optionalEmail($request);

        DB::transaction(function () use ($carMake, $data, $actor): void {
            if (array_key_exists('taqdeer_discount', $data) && $data['taqdeer_discount'] !== null && $data['taqdeer_discount'] !== '') {
                CarMakeValuationSetting::query()->updateOrCreate(
                    ['make_id' => $carMake->make_id],
                    ['taqdeer_discount' => $data['taqdeer_discount'], 'created_by' => $actor]
                );
            }

            foreach (($data['region_factors'] ?? []) as $code => $factor) {
                if ($factor === null || $factor === '') {
                    continue;
                }
                CarMakeRegionFactor::query()->updateOrCreate(
                    ['make_id' => $carMake->make_id, 'region_code' => $code],
                    ['factor' => $factor, 'created_by' => $actor]
                );
            }

            foreach (($data['condition_factors'] ?? []) as $code => $factor) {
                if ($factor === null || $factor === '') {
                    continue;
                }
                CarMakeConditionFactor::query()->updateOrCreate(
                    ['make_id' => $carMake->make_id, 'condition_code' => $code],
                    ['factor' => $factor, 'created_by' => $actor]
                );
            }
        });

        $this->audit('car_make.valuation.update', 'car_make', $carMake->make_id);

        return redirect()->route('panel.car-makes.edit', $carMake)->with('status', 'Valuation settings saved.');
    }
}
