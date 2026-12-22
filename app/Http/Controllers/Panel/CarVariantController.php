<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\Car\StoreCarVariantRequest;
use App\Http\Requests\Car\UpdateCarVariantRequest;
use App\Models\CarMarketPrice;
use App\Models\CarModel;
use App\Models\CarVariant;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarVariantController extends PanelController
{
    public function __construct(private readonly ActorResolver $actorResolver) {}

    public function index(Request $request): View
    {
        $variants = CarVariant::query()
            ->with('carModel.make')
            ->when($request->filled('model_id'), fn ($q) => $q->where('model_id', $request->string('model_id')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('engine', 'like', "%{$term}%")
                        ->orWhere('trim', 'like', "%{$term}%")
                        ->orWhereHas('carModel', fn ($q) => $q->where('name_en', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('is_active'), function ($query) use ($request): void {
                $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.cars.variants.index', [
            'variants' => $variants,
            'models' => CarModel::query()->with('make')->orderBy('name_en')->get(),
            'filters' => $request->only(['search', 'is_active', 'model_id']),
        ]);
    }

    public function create(): View
    {
        return view('admin.cars.variants.form', [
            'variant' => new CarVariant(['is_active' => true]),
            'mode' => 'create',
            'models' => CarModel::query()->with('make')->where('is_active', true)->orderBy('name_en')->get(),
        ]);
    }

    public function store(StoreCarVariantRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->optionalEmail($request);
        $data['is_active'] = $request->boolean('is_active', true);

        $variant = CarVariant::query()->create($data);
        $this->audit('car_variant.create', 'car_variant', $variant->car_id);

        return redirect()->route('panel.car-variants.edit', $variant)->with('status', 'Car variant created.');
    }

    public function edit(CarVariant $carVariant): View
    {
        $carVariant->load(['carModel.make', 'marketPrices' => fn ($q) => $q->orderByDesc('priced_at')->orderByDesc('id')]);

        return view('admin.cars.variants.form', [
            'variant' => $carVariant,
            'mode' => 'edit',
            'models' => CarModel::query()->with('make')->orderBy('name_en')->get(),
        ]);
    }

    public function update(UpdateCarVariantRequest $request, CarVariant $carVariant): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $before = $carVariant->only(['year_from', 'year_to', 'engine', 'trim', 'is_active']);
        $carVariant->update($data);
        $this->audit('car_variant.update', 'car_variant', $carVariant->car_id, ['before' => $before, 'after' => $carVariant->only(array_keys($before))]);

        return redirect()->route('panel.car-variants.edit', $carVariant)->with('status', 'Car variant updated.');
    }

    public function destroy(CarVariant $carVariant): RedirectResponse
    {
        $fitmentCount = $carVariant->fitments()->count();
        $priceCount = $carVariant->marketPrices()->count();
        if ($fitmentCount > 0 || $priceCount > 0) {
            return back()->withErrors(['variant' => "Variant has {$fitmentCount} fitment(s) and {$priceCount} price(s). Remove them first."]);
        }
        $id = $carVariant->car_id;
        $carVariant->delete();
        $this->audit('car_variant.delete', 'car_variant', $id);

        return redirect()->route('panel.car-variants.index')->with('status', 'Car variant deleted.');
    }

    public function storeMarketPrice(Request $request, CarVariant $carVariant): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'price_amount' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
            'priced_at' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:50'],
        ]);
        $data['car_id'] = $carVariant->car_id;
        $data['created_by'] = $this->actorResolver->optionalEmail($request);
        $data['currency_code'] = $data['currency_code'] ?? 'SAR';
        $data['created_at'] = now();
        $price = CarMarketPrice::query()->create($data);
        $this->audit('car_market_price.create', 'car_variant', $carVariant->car_id, ['price_id' => $price->id, 'amount' => $price->price_amount]);

        return redirect()->route('panel.car-variants.edit', $carVariant)->with('status', 'Market price added.');
    }

    public function destroyMarketPrice(CarVariant $carVariant, CarMarketPrice $marketPrice): RedirectResponse
    {
        abort_unless($marketPrice->car_id === $carVariant->car_id, 404);
        $id = $marketPrice->id;
        $marketPrice->delete();
        $this->audit('car_market_price.delete', 'car_variant', $carVariant->car_id, ['price_id' => $id]);

        return redirect()->route('panel.car-variants.edit', $carVariant)->with('status', 'Market price deleted.');
    }
}
