<?php

namespace App\Http\Controllers\Panel\Cms;

use App\Http\Controllers\Panel\PanelController;
use App\Http\Requests\Cms\ReorderSectionsRequest;
use App\Http\Requests\Cms\StoreCmsNodeRequest;
use App\Http\Requests\Cms\StoreTemplateDataRequest;
use App\Http\Requests\Cms\UpdateCmsNodeRequest;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class CmsController extends PanelController
{
    private const LEVELS = [
        'products' => CmsProduct::class,
        'pages' => CmsPage::class,
        'sections' => CmsSection::class,
        'templates' => CmsTemplate::class,
    ];

    public function __construct(
        private readonly CmsTreeQuery $treeQuery,
        private readonly CreateCmsNode $createNode,
        private readonly UpdateCmsNode $updateNode,
        private readonly SaveTemplateData $saveTemplateData,
        private readonly ReorderSections $reorderSections,
    ) {}

    public function index(Request $request): View
    {
        $tree = ($this->treeQuery)($request->query('product_id'));

        return view('admin.cms.index', [
            'tree' => $tree,
            'products' => CmsProduct::query()->orderBy('name_en')->get(),
            'pages' => CmsPage::query()->orderBy('name_en')->get(),
            'sections' => CmsSection::query()->orderBy('position')->orderBy('name_en')->get(),
            'auditLogs' => CmsAuditLog::query()->orderByDesc('occurred_at')->limit(15)->get(),
            'filters' => $request->only(['product_id']),
        ]);
    }

    public function storeNode(StoreCmsNodeRequest $request, string $level): RedirectResponse
    {
        $this->assertLevel($level);
        $node = ($this->createNode)(Str::singular($level), $request->validated(), $this->actor());
        $this->audit('cms.'.Str::singular($level).'.create', Str::singular($level), (string) $node->getKey());

        return $this->back('CMS node created.');
    }

    public function updateNode(UpdateCmsNodeRequest $request, string $level, string $node): RedirectResponse
    {
        $model = $this->findNode($level, $node);
        ($this->updateNode)($model, $request->validated(), $this->actor());
        $this->audit('cms.'.Str::singular($level).'.update', Str::singular($level), $node);

        return $this->back('CMS node updated.');
    }

    public function destroyNode(string $level, string $node): RedirectResponse
    {
        $model = $this->findNode($level, $node);
        $children = match ($level) {
            'products' => $model->pages()->count(),
            'pages' => $model->sections()->count(),
            'sections' => $model->templates()->count(),
            'templates' => $model->data()->count(),
        };

        if ($children > 0) {
            return back()->withErrors(['cms' => "Node has {$children} child record(s). Delete them first."]);
        }

        DB::transaction(function () use ($model, $node, $level): void {
            $model->delete();
            CmsAuditLog::query()->create([
                'action' => Str::singular($level).'.delete',
                'entity' => Str::singular($level),
                'entity_id' => $node,
                'changes' => [],
                'actor' => $this->actor(),
                'occurred_at' => now(),
            ]);
        });
        $this->audit('cms.'.Str::singular($level).'.delete', Str::singular($level), $node);

        return $this->back('CMS node deleted.');
    }

    public function reorderSections(ReorderSectionsRequest $request, CmsPage $page): RedirectResponse
    {
        $data = $request->validated();
        ($this->reorderSections)($page, $data['section_ids'], $this->actor());
        $this->audit('cms.sections.reorder', 'page', $page->page_id, $data);

        return $this->back('Sections reordered.');
    }

    public function storeData(StoreTemplateDataRequest $request, CmsTemplate $template): RedirectResponse
    {
        $datum = ($this->saveTemplateData)($template, $request->validated(), $this->actor());
        $this->audit('cms.template_data.save', 'template_data', $datum->data_id, ['version' => $datum->version]);

        return $this->back('Template data saved.');
    }

    private function assertLevel(string $level): void
    {
        if (! isset(self::LEVELS[$level])) {
            throw new InvalidArgumentException("Unsupported CMS level: {$level}");
        }
    }

    private function findNode(string $level, string $key): Model
    {
        $this->assertLevel($level);

        return self::LEVELS[$level]::query()->findOrFail($key);
    }
}
