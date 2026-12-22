<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\OrgActivityLog;
use App\Services\Org\OrgActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrgActivityAdminApiController extends ResponseController
{
    public function __construct(private readonly OrgActivityLogger $activity) {}

    public function index(Request $request): JsonResponse
    {
        $orgId = trim((string) $request->query('org_id', ''));
        abort_if($orgId === '', 422, 'org_id is required');

        $perPage = max(1, min($request->integer('per_page', 50), 100));

        $rows = $this->activity->paginateForOrg($orgId, [
            'service_key' => $request->query('service_key', ''),
            'event' => $request->query('event', ''),
            'result' => $request->query('result', ''),
            'account' => $request->query('account', ''),
            'from' => $request->query('from', ''),
            'to' => $request->query('to', ''),
        ], $perPage);

        return $this->paginated($rows);
    }

    public function show(int $id): JsonResponse
    {
        return $this->success(OrgActivityLog::query()->findOrFail($id));
    }
}
