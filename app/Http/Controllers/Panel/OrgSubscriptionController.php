<?php

namespace App\Http\Controllers\Panel;

use App\Models\OrgSubscription;
use App\Services\Org\PackageCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrgSubscriptionController extends PanelController
{
    public function __construct(private readonly PackageCatalogService $packages) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $orgId = trim((string) $request->query('org_id', ''));

        $rows = OrgSubscription::query()
            ->with(['org', 'package'])
            ->withCount('services')
            ->when($orgId !== '', fn ($q) => $q->where('org_id', 'like', "%{$orgId}%"))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.org-subscriptions.index', [
            'subscriptions' => $rows,
            'filters' => ['status' => $status, 'org_id' => $orgId],
            'statuses' => OrgSubscription::statuses(),
            'packages' => $this->packages->allActive(),
        ]);
    }
}
