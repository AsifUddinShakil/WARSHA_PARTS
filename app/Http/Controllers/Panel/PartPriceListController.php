<?php

namespace App\Http\Controllers\Panel;

use App\Models\PartPrice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartPriceListController extends PanelController
{
    public function index(Request $request): View
    {
        $prices = PartPrice::query()
            ->with('part')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('part_number', 'like', "%{$term}%")
                        ->orWhere('source', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('effective_date')
            ->orderByDesc('price_id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.part-prices.index', [
            'prices' => $prices,
            'filters' => $request->only(['search']),
        ]);
    }
}
