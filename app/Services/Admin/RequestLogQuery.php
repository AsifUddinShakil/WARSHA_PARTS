<?php

namespace App\Services\Admin;

use App\Models\ApiRequestLog;
use Illuminate\Pagination\LengthAwarePaginator;

class RequestLogQuery
{
    public function paginate(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage ?? (int) config('panel.pagination', 25), 100));
        $f = fn (string $key) => trim((string) ($filters[$key] ?? ''));

        return ApiRequestLog::query()
            ->when($f('request_id') !== '', fn ($query) => $query->where('request_id', 'like', '%'.$f('request_id').'%'))
            ->when($f('account') !== '', fn ($query) => $query->where('account', 'like', '%'.$f('account').'%'))
            ->when($f('service_key') !== '', fn ($query) => $query->where('service_key', $f('service_key')))
            ->when($f('status_code') !== '', fn ($query) => $query->where('status_code', (int) $f('status_code')))
            ->when($f('denied_by') !== '', fn ($query) => $query->where('denied_by', $f('denied_by')))
            ->when($f('country_code') !== '', fn ($query) => $query->where('country_code', strtoupper($f('country_code'))))
            ->when($f('from') !== '', fn ($query) => $query->where('created_at', '>=', $f('from').' 00:00:00'))
            ->when($f('to') !== '', fn ($query) => $query->where('created_at', '<=', $f('to').' 23:59:59'))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $id): ApiRequestLog
    {
        return ApiRequestLog::query()->findOrFail($id);
    }

    public function summary(): array
    {
        $since = now()->subDay();

        return [
            'total_24h' => ApiRequestLog::query()->where('created_at', '>=', $since)->count(),
            'denied_24h' => ApiRequestLog::query()->where('created_at', '>=', $since)->whereNotNull('denied_by')->count(),
            'errors_24h' => ApiRequestLog::query()->where('created_at', '>=', $since)->where('status_code', '>=', 500)->count(),
        ];
    }
}
