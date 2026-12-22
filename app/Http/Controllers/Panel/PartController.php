<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\StorePartRequest;
use App\Http\Requests\UpdatePartRequest;
use App\Models\Part;
use App\Models\PartCard;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartController extends PanelController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

    public function index(Request $request): View
    {
        $parts = Part::query()
            ->with([
                'card.category',
                'card.name',
                'card.feature',
                'card.option',
                'card.alias',
                'card.location',
                'prices' => fn ($query) => $query->orderByDesc('effective_date')->orderByDesc('price_id'),
                'alternativeLinksA.partB.card.category',
                'alternativeLinksA.partB.card.name',
                'alternativeLinksA.partB.card.feature',
                'alternativeLinksA.partB.card.option',
                'alternativeLinksA.partB.card.alias',
                'alternativeLinksA.partB.card.location',
                'alternativeLinksB.partA.card.category',
                'alternativeLinksB.partA.card.name',
                'alternativeLinksB.partA.card.feature',
                'alternativeLinksB.partA.card.option',
                'alternativeLinksB.partA.card.alias',
                'alternativeLinksB.partA.card.location',
                'fitments.make',
                'fitments.carModel.make',
                'fitments.variant.carModel.make',
                'logs' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id')->limit(10),
            ])
            ->withCount(['prices', 'fitments'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('part_number', 'like', "%{$term}%")
                        ->orWhere('name_en', 'like', "%{$term}%")
                        ->orWhere('name_ar', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('card_id'), fn ($query) => $query->where('card_id', $request->string('card_id')))
            ->when($request->filled('is_active'), function ($query) use ($request): void {
                $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.parts.index', [
            'parts' => $parts,
            'filters' => $request->only(['search', 'card_id', 'is_active']),
            'allParts' => Part::query()->orderBy('part_number')->get(['part_number', 'name_en']),
        ]);
    }

    public function create(): View
    {
        return view('admin.parts.form', [
            'part' => new Part(['is_active' => true]),
            'cards' => PartCard::query()->orderBy('card_id')->get(['card_id', 'category_id']),
            'mode' => 'create',
        ]);
    }

    public function store(StorePartRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->requireEmail($request);
        $data['is_active'] = $request->boolean('is_active', true);

        $part = Part::query()->create($data);
        $this->logger->log($part->part_number, 'part.created', 'Part created', ['part_number' => $part->part_number, 'card_id' => $part->card_id], $data['created_by']);
        if ($part->card_id !== null) {
            $this->logger->log($part->part_number, 'card.linked', 'Card added', ['card_id' => $part->card_id], $data['created_by']);
        }
        $this->audit('part.create', 'part', $part->part_number, ['part_number' => $part->part_number, 'card_id' => $part->card_id]);

        return redirect()->route('panel.parts.index')->with('status', 'Part created.');
    }

    public function edit(Part $part): View
    {
        return view('admin.parts.form', [
            'part' => $part,
            'cards' => PartCard::query()->orderBy('card_id')->get(['card_id', 'category_id']),
            'mode' => 'edit',
        ]);
    }

    public function update(UpdatePartRequest $request, Part $part): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $before = $part->only(['card_id', 'name_en', 'name_ar', 'origin', 'is_active']);
        $part->update($data);
        $changes = [];
        foreach ($part->only(array_keys($before)) as $key => $value) {
            if (($before[$key] ?? null) != $value) {
                $changes[$key] = ['from' => $before[$key] ?? null, 'to' => $value];
            }
        }
        $actor = $this->actorResolver->requireEmail($request);
        if ($changes !== []) {
            $this->logger->log($part->part_number, 'part.updated', 'Part updated', ['changes' => $changes], $actor);
        }
        if (array_key_exists('card_id', $changes)) {
            $linked = $part->card_id !== null;
            $this->logger->log($part->part_number, $linked ? 'card.linked' : 'card.unlinked', $linked ? 'Card added' : 'Card removed', ['card_id' => $part->card_id], $actor);
        }
        $this->audit('part.update', 'part', $part->part_number, ['before' => $before, 'after' => $part->only(array_keys($before))]);

        return redirect()->route('panel.parts.index')->with('status', 'Part updated.');
    }

    public function destroy(Request $request, Part $part): RedirectResponse
    {
        $partNumber = $part->part_number;
        DB::transaction(function () use ($request, $part, $partNumber): void {
            $this->logger->log($partNumber, 'part.deleted', 'Part deleted', ['part_number' => $partNumber], $this->actorResolver->requireEmail($request));
            $part->delete();
        });
        $this->audit('part.delete', 'part', $partNumber);

        return redirect()->route('panel.parts.index')->with('status', 'Part deleted.');
    }
}
