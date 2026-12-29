<?php

namespace App\Services\Qa\Queries;

use App\Models\Qa\QaTestCase;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class QaCaseIndexQuery
{
    /** @param array<string, mixed> $filters */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        $perPage = max(1, min((int) ($filters['per_page'] ?? 15), 100));
        $search = trim((string) ($filters['search'] ?? ''));

        return QaTestCase::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('case_no', 'like', "%{$search}%")
                        ->orWhere('test', 'like', "%{$search}%")
                        ->orWhere('view', 'like', "%{$search}%")
                        ->orWhere('feature_name', 'like', "%{$search}%");
                });
            })
            ->when(($filters['product'] ?? '') !== '', fn ($query) => $query->where('product', $filters['product']))
            ->when(($filters['view'] ?? '') !== '', fn ($query) => $query->where('view', 'like', '%'.$filters['view'].'%'))
            ->when(($filters['top_view'] ?? '') !== '', function ($query) use ($filters): void {
                $topView = (string) $filters['top_view'];
                $query->where(function ($inner) use ($topView): void {
                    $inner->where('view', $topView)
                        ->orWhere('view', 'like', $topView.' - %');
                });
            })
            ->when(($filters['priority'] ?? '') !== '', fn ($query) => $query->where('priority', $filters['priority']))
            ->when(($filters['release_version'] ?? '') !== '', fn ($query) => $query->where('release_version', $filters['release_version']))
            ->when(($filters['from'] ?? '') !== '', fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(($filters['to'] ?? '') !== '', fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->when(($filters['status'] ?? '') === 'untested', fn ($query) => $query->doesntHave('runs'))
            ->when(($filters['status'] ?? '') === 'passed', fn ($query) => $query->has('runs'))
            ->withCount([
                'runs',
                'runs as passed_runs_count' => fn ($query) => $query->where('is_passed', true),
            ])
            ->with('tickets')
            ->orderByDesc('case_no')
            ->orderByDesc('created_at')
            ->orderByDesc('test_id')
            ->paginate($perPage);
    }
}
