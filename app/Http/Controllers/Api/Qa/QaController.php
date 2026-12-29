<?php

namespace App\Http\Controllers\Api\Qa;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\Qa\StoreCaseRequest;
use App\Http\Requests\Qa\StoreTestRunRequest;
use App\Http\Requests\Qa\StoreTicketRequest;
use App\Http\Requests\Qa\UpdateCaseRequest;
use App\Http\Resources\Qa\QaCaseResource;
use App\Http\Resources\Qa\QaDashboardResource;
use App\Http\Resources\Qa\QaTestRunResource;
use App\Models\Qa\QaTestCase;
use App\Models\Qa\QaTestLog;
use App\Services\Parts\ActorResolver;
use App\Services\Qa\Actions\CreateCase;
use App\Services\Qa\Actions\DeleteCase;
use App\Services\Qa\Actions\RaiseTicket;
use App\Services\Qa\Actions\RecordTestRun;
use App\Services\Qa\Actions\ResolveCaseNumber;
use App\Services\Qa\Actions\UpdateCase;
use App\Services\Qa\Queries\QaCaseIndexQuery;
use App\Services\Qa\Queries\QaDashboardQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QaController extends ResponseController
{
    public function __construct(
        private readonly ActorResolver $actorResolver,
        private readonly QaCaseIndexQuery $indexQuery,
        private readonly QaDashboardQuery $dashboardQuery,
        private readonly CreateCase $createCase,
        private readonly UpdateCase $updateCase,
        private readonly DeleteCase $deleteCase,
        private readonly RecordTestRun $recordTestRun,
        private readonly RaiseTicket $raiseTicket,
        private readonly ResolveCaseNumber $resolveCaseNumber,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = ($this->indexQuery)($request->query());

        return $this->paginated(
            $paginator->through(fn (QaTestCase $case) => (new QaCaseResource($case))->resolve()),
            'QA cases fetched successfully'
        );
    }

    public function store(StoreCaseRequest $request): JsonResponse
    {
        $case = ($this->createCase)($request->validated(), $this->actorResolver->requireEmail($request));

        return $this->created((new QaCaseResource($case))->resolve(), 'QA case created successfully');
    }

    public function show(QaTestCase $case): JsonResponse
    {
        $case->load('tickets')->loadCount(['runs', 'runs as passed_runs_count' => fn ($q) => $q->where('is_passed', true)]);

        return $this->success((new QaCaseResource($case))->resolve(), 'QA case fetched successfully');
    }

    public function update(UpdateCaseRequest $request, QaTestCase $case): JsonResponse
    {
        $case = ($this->updateCase)($case, $request->validated(), $this->actorResolver->requireEmail($request));

        return $this->success((new QaCaseResource($case))->resolve(), 'QA case updated successfully');
    }

    public function destroy(QaTestCase $case, Request $request): JsonResponse
    {
        ($this->deleteCase)($case, $this->actorResolver->requireEmail($request));

        return $this->success(null, 'QA case deleted successfully');
    }

    public function storeRun(StoreTestRunRequest $request, QaTestCase $case): JsonResponse
    {
        $run = ($this->recordTestRun)(
            $case,
            $request->validated(),
            $this->actorResolver->requireEmail($request),
            $request->file('evidence')
        );

        return $this->created((new QaTestRunResource($run))->resolve(), 'Test run recorded successfully');
    }

    public function storeTicket(StoreTicketRequest $request, QaTestCase $case): JsonResponse
    {
        $ticket = ($this->raiseTicket)($case, $request->validated(), $this->actorResolver->requireEmail($request));

        return $this->created([
            'ticket_id' => $ticket->ticket_id,
            'test_id' => $ticket->test_id,
            'provider' => $ticket->provider,
            'url' => $ticket->url,
            'created_by' => $ticket->created_by ?? 'system',
        ], 'Ticket raised successfully');
    }

    public function resolveNumber(QaTestCase $case, Request $request): JsonResponse
    {
        $case = ($this->resolveCaseNumber)($case, $this->actorResolver->requireEmail($request));

        return $this->success((new QaCaseResource($case))->resolve(), 'Case number resolved successfully');
    }

    public function dashboard(Request $request): JsonResponse
    {
        $dashboard = ($this->dashboardQuery)($request->query());

        return $this->success((new QaDashboardResource($dashboard))->resolve(), 'QA dashboard fetched successfully');
    }

    public function logs(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));
        $paginator = QaTestLog::query()
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->query('method')))
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return $this->paginated($paginator, 'QA logs fetched successfully');
    }
}
