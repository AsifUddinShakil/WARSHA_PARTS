<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\StorePartCardRequest;
use App\Http\Requests\UpdatePartCardRequest;
use App\Models\PartAlias;
use App\Models\PartCard;
use App\Models\PartCategory;
use App\Models\PartFeature;
use App\Models\PartLocation;
use App\Models\PartName;
use App\Models\PartOption;
use App\Services\Parts\ActorResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartCardController extends PanelController
{
    /** @var array<int, string> */
    private const POSITION_ORDER = ['FR', 'FL', 'FC', 'MR', 'MC', 'ML', 'RR', 'RC', 'RL'];

    public function __construct(private readonly ActorResolver $actorResolver) {}

    public function index(Request $request): View
    {
        $cards = PartCard::query()
            ->with(['category', 'name', 'location'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('card_id', 'like', "%{$term}%")
                        ->orWhere('category_id', 'like', "%{$term}%")
                        ->orWhere('name_id', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('is_active'), function ($query) use ($request): void {
                $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.part-cards.index', [
            'cards' => $cards,
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    public function create(): View
    {
        return view('admin.part-cards.form', [
            'card' => new PartCard(['is_active' => true]),
            'mode' => 'create',
            'categories' => $this->taxonomyOptions(PartCategory::query()),
            'names' => $this->taxonomyOptions(PartName::query()),
            'features' => $this->taxonomyOptions(PartFeature::query()),
            'options' => $this->taxonomyOptions(PartOption::query()),
            'aliases' => $this->taxonomyOptions(PartAlias::query()),
            'locations' => $this->taxonomyOptions(PartLocation::query(), self::POSITION_ORDER),
        ]);
    }

    public function store(StorePartCardRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $this->actorResolver->requireEmail($request);
        $data['is_active'] = $request->boolean('is_active', true);

        $card = PartCard::query()->create($data);
        $this->audit('part_card.create', 'part_card', $card->card_id, ['card_id' => $card->card_id]);

        return redirect()->route('panel.part-cards.index')->with('status', 'Part card created.');
    }

    public function edit(PartCard $partCard): View
    {
        return view('admin.part-cards.form', [
            'card' => $partCard,
            'mode' => 'edit',
            'categories' => $this->taxonomyOptions(PartCategory::query()),
            'names' => $this->taxonomyOptions(PartName::query()),
            'features' => $this->taxonomyOptions(PartFeature::query()),
            'options' => $this->taxonomyOptions(PartOption::query()),
            'aliases' => $this->taxonomyOptions(PartAlias::query()),
            'locations' => $this->taxonomyOptions(PartLocation::query(), self::POSITION_ORDER),
        ]);
    }

    public function update(UpdatePartCardRequest $request, PartCard $partCard): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $before = $partCard->only(['category_id', 'name_id', 'feature_id', 'option_id', 'alias_id', 'location_id', 'is_electrical', 'is_active']);
        $partCard->update($data);

        $this->audit('part_card.update', 'part_card', $partCard->card_id, ['before' => $before, 'after' => $partCard->only(array_keys($before))]);

        return redirect()->route('panel.part-cards.index')->with('status', 'Part card updated.');
    }

    /**
     * @param  Builder<PartAlias|PartCategory|PartFeature|PartLocation|PartName|PartOption>  $query
     * @param  array<int, string>|null  $preferredOrder
     * @return array<int, array{key: string, label: string}>
     */
    private function taxonomyOptions(Builder $query, ?array $preferredOrder = null): array
    {
        $options = $query->where('is_active', 1)
            ->get()
            ->map(fn (PartAlias|PartCategory|PartFeature|PartLocation|PartName|PartOption $model): array => [
                'key' => (string) $model->getKey(),
                'label' => ($model->getAttribute('name_en') ?: $model->getKey()).' ('.$model->getKey().')',
            ])
            ->all();

        usort($options, function (array $left, array $right) use ($preferredOrder): int {
            if ($preferredOrder === null) {
                return strcmp($left['label'], $right['label']);
            }

            $leftIndex = array_search($left['key'], $preferredOrder, true);
            $rightIndex = array_search($right['key'], $preferredOrder, true);
            $leftRank = $leftIndex === false ? count($preferredOrder) : $leftIndex;
            $rightRank = $rightIndex === false ? count($preferredOrder) : $rightIndex;

            return $leftRank <=> $rightRank ?: strcmp($left['key'], $right['key']);
        });

        return $options;
    }

    public function destroy(PartCard $partCard): RedirectResponse
    {
        $partCount = $partCard->parts()->count();
        if ($partCount > 0) {
            return back()->withErrors(['card' => "Card is assigned to {$partCount} parts. Reassign or detach them first."]);
        }

        $cardId = $partCard->card_id;
        $partCard->delete();
        $this->audit('part_card.delete', 'part_card', $cardId);

        return redirect()->route('panel.part-cards.index')->with('status', 'Part card deleted.');
    }
}
