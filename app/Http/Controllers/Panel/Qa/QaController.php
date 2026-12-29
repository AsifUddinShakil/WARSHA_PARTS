<?php

namespace App\Http\Controllers\Panel\Qa;

use App\Http\Controllers\Panel\PanelController;
use App\Http\Requests\Qa\StoreCaseRequest;
use App\Http\Requests\Qa\StoreTestRunRequest;
use App\Http\Requests\Qa\StoreTicketRequest;
use App\Http\Requests\Qa\UpdateCaseRequest;
use App\Models\Qa\QaTestCase;
use App\Models\Qa\QaTestLog;
use App\Services\Qa\Actions\CreateCase;
use App\Services\Qa\Actions\DeleteCase;
use App\Services\Qa\Actions\RaiseTicket;
use App\Services\Qa\Actions\RecordTestRun;
use App\Services\Qa\Actions\ResolveCaseNumber;
use App\Services\Qa\Actions\UpdateCase;
use App\Services\Qa\Queries\QaCaseIndexQuery;
use App\Services\Qa\Queries\QaDashboardQuery;
use App\Services\Qa\Queries\QaFilterOptionsQuery;
use App\Services\Qa\Queries\QaViewSummaryQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QaController extends PanelController
{
    public function __construct(
        private readonly QaCaseIndexQuery $indexQuery,
        private readonly QaDashboardQuery $dashboardQuery,
        private readonly QaViewSummaryQuery $viewSummaryQuery,
        private readonly QaFilterOptionsQuery $filterOptionsQuery,
        private readonly CreateCase $createCase,
        private readonly UpdateCase $updateCase,
        private readonly DeleteCase $deleteCase,
        private readonly RecordTestRun $recordTestRun,
        private readonly RaiseTicket $raiseTicket,
        private readonly ResolveCaseNumber $resolveCaseNumber,
    ) {}

    public function index(Request $request): View
    {
        $options = ($this->filterOptionsQuery)();
        $query = $request->query();
        $selectedProduct = (string) ($query['product'] ?? '');

        if ($selectedProduct === '__all__') {
            unset($query['product']);
        } elseif ($selectedProduct === '') {
            $topProduct = DB::table('qa_test_cases')
                ->select('product')
                ->selectRaw('COUNT(*) AS cases_count')
                ->groupBy('product')
                ->orderByDesc('cases_count')
                ->value('product');

            if ($topProduct !== null) {
                $query['product'] = $topProduct;
                $selectedProduct = (string) $topProduct;
            }
        }

        $cases = ($this->indexQuery)($query)->appends(Arr::except($query, ['page']));
        $dashboard = ($this->dashboardQuery)($query);
        $viewSummary = ($this->viewSummaryQuery)($query);

        return view('admin.qa.index', [
            'cases' => $cases,
            'dashboard' => $dashboard,
            'viewSummary' => $viewSummary,
            'options' => $options,
            'filters' => [
                'search' => $query['search'] ?? '',
                'product' => $selectedProduct,
                'priority' => $query['priority'] ?? '',
                'release_version' => $query['release_version'] ?? '',
                'top_view' => $query['top_view'] ?? '',
                'status' => $query['status'] ?? '',
                'from' => $query['from'] ?? '',
                'to' => $query['to'] ?? '',
                'per_page' => $query['per_page'] ?? 10,
            ],
        ]);
    }

    public function logs(Request $request): View
    {
        $logs = QaTestLog::query()
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->query('method')))
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('admin.qa.logs', [
            'logs' => $logs,
            'filters' => $request->only(['method']),
        ]);
    }

    public function create(): View
    {
        return view('admin.qa.form', [
            'case' => new QaTestCase(['priority' => 'M']),
            'mode' => 'create',
        ]);
    }

    public function store(StoreCaseRequest $request): RedirectResponse
    {
        $case = ($this->createCase)($request->validated(), $this->actor());
        $this->audit('qa.case.create', 'qa_case', $case->test_id, ['case_no' => $case->case_no]);

        return redirect()->route('panel.qa.edit', $case)->with('status', 'QA case created.');
    }

    public function edit(QaTestCase $case): View
    {
        $case->load(['runs', 'tickets'])->loadCount(['runs', 'runs as passed_runs_count' => fn ($q) => $q->where('is_passed', true)]);

        return view('admin.qa.form', [
            'case' => $case,
            'mode' => 'edit',
        ]);
    }

    public function update(UpdateCaseRequest $request, QaTestCase $case): RedirectResponse
    {
        ($this->updateCase)($case, $request->validated(), $this->actor());
        $this->audit('qa.case.update', 'qa_case', $case->test_id);

        return redirect()->route('panel.qa.edit', $case)->with('status', 'QA case updated.');
    }

    public function destroy(QaTestCase $case): RedirectResponse
    {
        $id = $case->test_id;
        ($this->deleteCase)($case, $this->actor());
        $this->audit('qa.case.delete', 'qa_case', $id);

        return redirect()->route('panel.qa.index')->with('status', 'QA case deleted.');
    }

    public function storeRun(StoreTestRunRequest $request, QaTestCase $case): RedirectResponse
    {
        ($this->recordTestRun)($case, $request->validated(), $this->actor(), $request->file('evidence'));
        $this->audit('qa.run.create', 'qa_case', $case->test_id);

        return $this->back('Test run recorded.');
    }

    public function storeTicket(StoreTicketRequest $request, QaTestCase $case): RedirectResponse
    {
        ($this->raiseTicket)($case, $request->validated(), $this->actor());
        $this->audit('qa.ticket.create', 'qa_case', $case->test_id);

        return $this->back('Ticket raised.');
    }

    public function resolveNumber(QaTestCase $case): RedirectResponse
    {
        ($this->resolveCaseNumber)($case, $this->actor());
        $this->audit('qa.case.resolve_number', 'qa_case', $case->test_id);

        return $this->back('Case number resolved.');
    }
}
