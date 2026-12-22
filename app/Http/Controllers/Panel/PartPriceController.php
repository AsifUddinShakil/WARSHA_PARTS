<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\StorePartPriceRequest;
use App\Http\Requests\UpdatePartPriceRequest;
use App\Models\Part;
use App\Models\PartPrice;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartPriceController extends PanelController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

    public function index(Part $part): View
    {
        return view('admin.parts.prices.index', [
            'part' => $part,
            'prices' => $part->prices()->orderByDesc('effective_date')->orderByDesc('price_id')->paginate(20),
        ]);
    }

    public function create(Part $part): View
    {
        return view('admin.parts.prices.form', [
            'part' => $part,
            'price' => new PartPrice(['currency_code' => 'SAR', 'effective_date' => now()->toDateString()]),
            'mode' => 'create',
        ]);
    }

    public function store(StorePartPriceRequest $request, Part $part): RedirectResponse
    {
        $data = $request->validated();
        $exists = PartPrice::query()->where('part_number', $part->part_number)->whereDate('effective_date', $data['effective_date'])->exists();
        if ($exists) {
            return back()->withErrors(['effective_date' => 'A price already exists for this part and effective date.'])->withInput();
        }

        $actor = $this->actorResolver->requireEmail($request);
        $price = PartPrice::query()->create([
            'part_number' => $part->part_number,
            'price_amount' => $data['price_amount'],
            'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'SAR')),
            'effective_date' => $data['effective_date'],
            'source' => $data['source'] ?? null,
            'created_by' => $actor,
            'created_at' => now(),
        ]);
        $this->logger->log($part->part_number, 'price.created', 'Price added', ['price_id' => $price->price_id, 'price_amount' => $price->price_amount, 'currency_code' => $price->currency_code, 'effective_date' => $price->effective_date?->toDateString(), 'source' => $price->source], $actor);

        $this->audit('part_price.create', 'part_price', $part->part_number, ['part_number' => $part->part_number, 'effective_date' => $data['effective_date']]);

        return redirect()->route('panel.parts.prices.index', $part)->with('status', 'Price created.');
    }

    public function edit(Part $part, PartPrice $price): View
    {
        abort_unless($price->part_number === $part->part_number, 404);

        return view('admin.parts.prices.form', [
            'part' => $part,
            'price' => $price,
            'mode' => 'edit',
        ]);
    }

    public function update(UpdatePartPriceRequest $request, Part $part, PartPrice $price): RedirectResponse
    {
        abort_unless($price->part_number === $part->part_number, 404);
        $data = $request->validated();
        $effectiveDate = $data['effective_date'] ?? $price->effective_date?->toDateString();
        $duplicate = PartPrice::query()->where('part_number', $part->part_number)->whereDate('effective_date', $effectiveDate)->where('price_id', '!=', $price->price_id)->exists();
        if ($duplicate) {
            return back()->withErrors(['effective_date' => 'A price already exists for this part and effective date.'])->withInput();
        }

        if (array_key_exists('currency_code', $data)) {
            $data['currency_code'] = strtoupper((string) $data['currency_code']);
        }
        $before = $price->only(array_keys($data));
        $price->update($data);
        $changes = [];
        foreach ($data as $key => $value) {
            if (($before[$key] ?? null) != $value) {
                $changes[$key] = ['from' => $before[$key] ?? null, 'to' => $value];
            }
        }
        if ($changes !== []) {
            $this->logger->log($part->part_number, 'price.updated', 'Price updated', ['price_id' => $price->price_id, 'changes' => $changes], $this->actorResolver->requireEmail($request));
        }
        $this->audit('part_price.update', 'part_price', (string) $price->price_id, ['part_number' => $part->part_number]);

        return redirect()->route('panel.parts.prices.index', $part)->with('status', 'Price updated.');
    }

    public function destroy(Request $request, Part $part, PartPrice $price): RedirectResponse
    {
        abort_unless($price->part_number === $part->part_number, 404);
        $meta = ['price_id' => $price->price_id, 'price_amount' => $price->price_amount, 'effective_date' => $price->effective_date?->toDateString()];
        $price->delete();
        $this->logger->log($part->part_number, 'price.deleted', 'Price deleted', $meta, $this->actorResolver->requireEmail($request));
        $this->audit('part_price.delete', 'part_price', (string) $price->price_id, ['part_number' => $part->part_number]);

        return redirect()->route('panel.parts.prices.index', $part)->with('status', 'Price deleted.');
    }
}
