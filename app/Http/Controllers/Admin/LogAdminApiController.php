<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\ApiRequestLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogAdminApiController extends ResponseController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));

        $rows = ApiRequestLog::query()
            ->when($request->filled('request_id'), fn ($q) => $q->where('request_id', $request->query('request_id')))
            ->when($request->filled('account'), fn ($q) => $q->where('account', 'like', '%'.$request->query('account').'%'))
            ->when($request->filled('service_key'), fn ($q) => $q->where('service_key', $request->query('service_key')))
            ->when($request->filled('status_code'), fn ($q) => $q->where('status_code', (int) $request->query('status_code')))
            ->when($request->filled('denied_by'), fn ($q) => $q->where('denied_by', $request->query('denied_by')))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', $request->query('to')))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($rows);
    }

    public function show(int $id): JsonResponse
    {
        return $this->success(ApiRequestLog::query()->findOrFail($id));
    }
}
