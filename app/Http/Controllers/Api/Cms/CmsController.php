<?php

namespace App\Http\Controllers\Api\Cms;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\Cms\ReorderSectionsRequest;
use App\Http\Requests\Cms\StoreCmsNodeRequest;
use App\Http\Requests\Cms\StoreTemplateDataRequest;
use App\Http\Requests\Cms\UpdateCmsNodeRequest;
use App\Http\Resources\Cms\CmsNodeResource;
use App\Http\Resources\Cms\CmsTreeResource;
use App\Models\Cms\CmsAuditLog;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsSection;
use App\Models\Cms\CmsTemplate;
use App\Services\Cms\Actions\CreateCmsNode;
use App\Services\Cms\Actions\ReorderSections;
use App\Services\Cms\Actions\SaveTemplateData;
use App\Services\Cms\Actions\UpdateCmsNode;
use App\Services\Cms\Queries\CmsTreeQuery;
use App\Services\Parts\ActorResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CmsController extends ResponseController
{
    private const LEVELS = [
        'products' => CmsProduct::class,
        'pages' => CmsPage::class,
        'sections' => CmsSection::class,
        'templates' => CmsTemplate::class,
    ];

    public function __construct(
        private readonly ActorResolver $actorResolver,
        private readonly CmsTreeQuery $treeQuery,
        private readonly CreateCmsNode $createNode,
        private readonly UpdateCmsNode $updateNode,
        private readonly SaveTemplateData $saveTemplateData,
        private readonly ReorderSections $reorderSections,
    ) {}

    public function tree(Request $request): JsonResponse
    {
        $tree = ($this->treeQuery)(
            $request->query('product_id'),
            $request->boolean('only_active')
        );

        return $this->success(CmsTreeResource::collection($tree)->resolve(), 'CMS tree fetched successfully');
    }

    public function index(string $level, Request $request): JsonResponse
    {
        $model = $this->modelFor($level);
        $perPage = max(1, min($request->integer('per_page', 15), 100));
        $search = trim((string) $request->query('search', ''));

        $query = $model::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($inner) => $inner
                ->where('name_en', 'like', "%{$search}%")
                ->orWhere('name_ar', 'like', "%{$search}%")))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')));

        foreach (['product_id', 'page_id', 'section_id'] as $parentKey) {
            if ($request->filled($parentKey)) {
                $query->where($parentKey, $request->query($parentKey));
            }
        }

        $paginator = $query->orderBy('name_en')->paginate($perPage);

        return $this->paginated(
            $paginator->through(fn (Model $node) => (new CmsNodeResource($node))->resolve()),
            'CMS nodes fetched successfully'
        );
    }

    public function store(StoreCmsNodeRequest $request, string $level): JsonResponse
    {
        $node = ($this->createNode)(
            Str::singular($level),
            $request->validated(),
            $this->actorResolver->requireEmail($request)
        );

        return $this->created((new CmsNodeResource($node))->resolve(), 'CMS node created successfully');
    }

    public function show(string $level, string $node): JsonResponse
    {
        return $this->success(
            (new CmsNodeResource($this->findNode($level, $node)))->resolve(),
            'CMS node fetched successfully'
        );
    }

    public function update(UpdateCmsNodeRequest $request, string $level, string $node): JsonResponse
    {
        $model = $this->findNode($level, $node);
        $model = ($this->updateNode)($model, $request->validated(), $this->actorResolver->requireEmail($request));

        return $this->success((new CmsNodeResource($model))->resolve(), 'CMS node updated successfully');
    }

    public function destroy(string $level, string $node, Request $request): JsonResponse
    {
        $model = $this->findNode($level, $node);
        $children = match ($level) {
            'products' => $model->pages()->count(),
            'pages' => $model->sections()->count(),
            'sections' => $model->templates()->count(),
            'templates' => $model->data()->count(),
        };

        if ($children > 0) {
            return $this->error("Node has {$children} child record(s). Delete them first.", 409, ['child_count' => $children]);
        }

        $actor = $this->actorResolver->requireEmail($request);
        $nodeId = (string) $model->getKey();

        DB::transaction(function () use ($model, $actor, $nodeId, $level): void {
            $model->delete();
            CmsAuditLog::query()->create([
                'action' => Str::singular($level).'.delete',
                'entity' => Str::singular($level),
                'entity_id' => $nodeId,
                'changes' => [],
                'actor' => $actor,
                'occurred_at' => now(),
            ]);
        });

        return $this->success(null, 'CMS node deleted successfully');
    }

    public function reorderSections(ReorderSectionsRequest $request, CmsPage $page): JsonResponse
    {
        $data = $request->validated();
        ($this->reorderSections)($page, $data['section_ids'], $this->actorResolver->requireEmail($request));

        return $this->success(['section_ids' => $data['section_ids']], 'Sections reordered successfully');
    }

    public function storeData(StoreTemplateDataRequest $request, CmsTemplate $template): JsonResponse
    {
        $datum = ($this->saveTemplateData)($template, $request->validated(), $this->actorResolver->requireEmail($request));

        return $this->created([
            'data_id' => $datum->data_id,
            'template_id' => $datum->template_id,
            'previous_data' => $datum->previous_data,
            'present_data' => $datum->present_data,
            'version' => $datum->version,
            'created_by' => $datum->created_by ?? 'system',
            'created_at' => optional($datum->created_at)?->toDateTimeString(),
        ], 'Template data saved successfully');
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));
        $paginator = CmsAuditLog::query()
            ->when($request->filled('entity'), fn ($q) => $q->where('entity', $request->query('entity')))
            ->when($request->filled('entity_id'), fn ($q) => $q->where('entity_id', $request->query('entity_id')))
            ->orderByDesc('occurred_at')
            ->paginate($perPage);

        return $this->paginated($paginator, 'CMS audit logs fetched successfully');
    }

    /** @return class-string<Model> */
    private function modelFor(string $level): string
    {
        return self::LEVELS[$level] ?? throw new InvalidArgumentException("Unsupported CMS level: {$level}");
    }

    private function findNode(string $level, string $key): Model
    {
        $model = $this->modelFor($level);

        return $model::query()->findOrFail($key);
    }
}
