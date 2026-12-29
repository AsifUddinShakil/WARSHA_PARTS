<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\StorePartPriceWithPartRequest;
use App\Models\Part;
use App\Models\PartCard;
use App\Models\PartPrice;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartPriceListController extends PanelController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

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

    public function create(): View
    {
        return view('admin.part-prices.create', [
            'part' => new Part(['is_active' => true]),
            'price' => new PartPrice(['currency_code' => 'SAR', 'effective_date' => now()->toDateString()]),
            'cards' => PartCard::query()->orderBy('card_id')->get(['card_id', 'category_id']),
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $partNumber = trim((string) $request->query('part_number', ''));
        if ($partNumber === '') {
            return response()->json(['found' => false]);
        }

        $part = Part::query()->where('part_number', $partNumber)->first(['part_number', 'name_en', 'name_ar', 'is_active']);

        if (! $part) {
            return response()->json(['found' => false, 'part_number' => $partNumber]);
        }

        return response()->json([
            'found' => true,
            'part' => [
                'part_number' => $part->part_number,
                'name_en' => $part->name_en,
                'name_ar' => $part->name_ar,
                'is_active' => (bool) $part->is_active,
            ],
        ]);
    }

    public function store(StorePartPriceWithPartRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $partNumber = trim((string) $data['part_number']);
        $actor = $this->actorResolver->requireEmail($request);
        $part = Part::query()->where('part_number', $partNumber)->first();
        $creatingPart = ! $part;

        $result = DB::transaction(function () use ($data, $partNumber, $actor, $part, $creatingPart): array {
            $status = 'Price created.';

            if (! $part) {
                $part = Part::query()->create([
                    'part_number' => $partNumber,
                    'card_id' => $data['card_id'] ?? null,
                    'name_en' => $data['name_en'],
                    'name_ar' => $data['name_ar'] ?? null,
                    'origin' => $data['origin'] ?? null,
                    'weight' => $data['weight'] ?? null,
                    'length' => $data['length'] ?? null,
                    'width' => $data['width'] ?? null,
                    'height' => $data['height'] ?? null,
                    'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
                    'created_by' => $actor,
                ]);

                $this->logger->log($part->part_number, 'part.created', 'Part created', ['part_number' => $part->part_number, 'card_id' => $part->card_id], $actor);
                if ($part->card_id !== null) {
                    $this->logger->log($part->part_number, 'card.linked', 'Card added', ['card_id' => $part->card_id], $actor);
                }
                $this->audit('part.create', 'part', $part->part_number, ['part_number' => $part->part_number, 'card_id' => $part->card_id, 'source' => 'part_price.create']);
                $status = 'Part and price created.';
            }

            $exists = PartPrice::query()->where('part_number', $part->part_number)->whereDate('effective_date', $data['effective_date'])->exists();
            if ($exists) {
                return ['error' => 'A price already exists for this part and effective date.', 'part' => $part];
            }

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
            $this->audit('part_price.create', 'part_price', $part->part_number, ['part_number' => $part->part_number, 'effective_date' => $data['effective_date'], 'created_part' => $creatingPart]);

            return ['status' => $status, 'part' => $part];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['effective_date' => $result['error']])->withInput();
        }

        return redirect()->route('panel.parts.prices.index', $result['part'])->with('status', $result['status']);
    }
}
