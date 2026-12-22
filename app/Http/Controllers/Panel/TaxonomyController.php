<?php

namespace App\Http\Controllers\Panel;

use App\Models\PartAlias;
use App\Models\PartCategory;
use App\Models\PartFeature;
use App\Models\PartLocation;
use App\Models\PartName;
use App\Models\PartOption;
use App\Models\PhotoType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaxonomyController extends PanelController
{
    /**
     * @var array<string, array{table: string, key: string, model: class-string<Model>, title: string, references: array<int, array{table: string, column: string}>}>
     */
    private const TYPES = [
        'categories' => [
            'table' => 'part_categories',
            'key' => 'category_id',
            'model' => PartCategory::class,
            'title' => 'Part categories',
            'references' => [['table' => 'part_cards', 'column' => 'category_id']],
        ],
        'names' => [
            'table' => 'part_names',
            'key' => 'name_id',
            'model' => PartName::class,
            'title' => 'Part names',
            'references' => [['table' => 'part_cards', 'column' => 'name_id']],
        ],
        'features' => [
            'table' => 'part_features',
            'key' => 'feature_id',
            'model' => PartFeature::class,
            'title' => 'Part features',
            'references' => [['table' => 'part_cards', 'column' => 'feature_id']],
        ],
        'options' => [
            'table' => 'part_options',
            'key' => 'option_id',
            'model' => PartOption::class,
            'title' => 'Part options',
            'references' => [['table' => 'part_cards', 'column' => 'option_id']],
        ],
        'aliases' => [
            'table' => 'part_aliases',
            'key' => 'alias_id',
            'model' => PartAlias::class,
            'title' => 'Part aliases',
            'references' => [['table' => 'part_cards', 'column' => 'alias_id']],
        ],
        'locations' => [
            'table' => 'part_locations',
            'key' => 'location_id',
            'model' => PartLocation::class,
            'title' => 'Part positions',
            'references' => [['table' => 'part_cards', 'column' => 'location_id']],
        ],
        'photo-types' => [
            'table' => 'photo_types',
            'key' => 'photo_code',
            'model' => PhotoType::class,
            'title' => 'Photo types',
            'references' => [['table' => 'part_photos', 'column' => 'photo_code']],
        ],
    ];

    public function index(Request $request, string $type): View
    {
        $definition = $this->definition($type);
        $modelClass = $definition['model'];
        $keyName = $definition['key'];

        $rows = $modelClass::query()
            ->when($request->filled('search'), function ($query) use ($request, $keyName): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term, $keyName): void {
                    $inner->where($keyName, 'like', "%{$term}%")
                        ->orWhere('name_en', 'like', "%{$term}%")
                        ->orWhere('name_ar', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('is_active'), function ($query) use ($request): void {
                $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->orderBy($keyName)
            ->paginate(50)
            ->withQueryString();

        return view('admin.taxonomies.index', [
            'type' => $type,
            'title' => $definition['title'],
            'keyName' => $keyName,
            'rows' => $rows,
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    public function create(string $type): View
    {
        $definition = $this->definition($type);
        $modelClass = $definition['model'];

        return view('admin.taxonomies.form', [
            'type' => $type,
            'title' => $definition['title'],
            'keyName' => $definition['key'],
            'row' => new $modelClass(['is_active' => true]),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $definition = $this->definition($type);
        $data = $request->validate($this->rules($definition));
        unset($data[$definition['key']]);
        $data['is_active'] = $request->boolean('is_active', true);

        $modelClass = $definition['model'];
        $row = $modelClass::query()->create($data);

        $this->audit('taxonomy.create', 'taxonomy', $type.':'.$row->getKey(), ['type' => $type, 'key' => $row->getKey()]);

        return redirect()->route('panel.taxonomies.index', $type)
            ->with('status', 'Reference entry created.');
    }

    public function edit(string $type, string $key): View
    {
        $definition = $this->definition($type);

        return view('admin.taxonomies.form', [
            'type' => $type,
            'title' => $definition['title'],
            'keyName' => $definition['key'],
            'row' => $this->find($type, $key),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, string $type, string $key): RedirectResponse
    {
        $definition = $this->definition($type);
        $row = $this->find($type, $key);
        $data = $request->validate($this->rules($definition, $row));

        unset($data[$definition['key']]);
        $data['is_active'] = $request->boolean('is_active');
        $before = $row->only([$definition['key'], 'name_en', 'name_ar', 'is_active']);

        $row->update($data);

        $this->audit('taxonomy.update', 'taxonomy', $type.':'.$row->getKey(), [
            'before' => $before,
            'after' => $row->only(array_keys($before)),
        ]);

        return redirect()->route('panel.taxonomies.index', $type)
            ->with('status', 'Reference entry updated.');
    }

    public function destroy(string $type, string $key): RedirectResponse
    {
        $definition = $this->definition($type);
        $row = $this->find($type, $key);

        foreach ($definition['references'] as $reference) {
            $count = DB::table($reference['table'])
                ->where($reference['column'], $row->getKey())
                ->count();

            if ($count > 0) {
                return back()->withErrors([
                    'delete' => "This entry is used by {$count} record(s) in {$reference['table']}. Reassign or delete them first.",
                ]);
            }
        }

        $entityId = $type.':'.$row->getKey();
        $row->delete();
        $this->audit('taxonomy.delete', 'taxonomy', $entityId);

        return redirect()->route('panel.taxonomies.index', $type)
            ->with('status', 'Reference entry deleted.');
    }

    /**
     * @return array{table: string, key: string, model: class-string<Model>, title: string, references: array<int, array{table: string, column: string}>}
     */
    private function definition(string $type): array
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type];
    }

    private function find(string $type, string $key): Model
    {
        $definition = $this->definition($type);

        return $definition['model']::query()
            ->where($definition['key'], $key)
            ->firstOrFail();
    }

    /**
     * @param  array{table: string, key: string, model: class-string<Model>, title: string, references: array<int, array{table: string, column: string}>}  $definition
     * @return array<string, array<int, mixed>>
     */
    private function rules(array $definition, ?Model $model = null): array
    {
        $unique = Rule::unique($definition['table'], $definition['key']);

        if ($model !== null) {
            $unique->ignore($model->getKey(), $definition['key']);
        }

        $keyRule = $model === null
            ? ['prohibited']
            : ['required', 'uuid', $unique];

        return [
            $definition['key'] => $keyRule,
            'name_en' => ['nullable', 'string', 'max:150'],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'is_active' => ['boolean'],
        ];
    }
}
