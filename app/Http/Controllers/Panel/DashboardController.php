<?php

namespace App\Http\Controllers\Panel;

use App\Models\AccessOverride;
use App\Models\ApiRequestLog;
use App\Models\ApiService;
use App\Models\Org;
use App\Models\OrgActivityLog;
use App\Models\OrgSubscription;
use App\Models\Package;
use App\Models\Subscription;
use App\Services\Admin\CountryPolicyService;
use App\Services\Admin\RequestLogQuery;
use App\Services\Admin\RoleAssignmentService;
use App\Services\Admin\ServiceCatalogService;
use App\Services\Admin\SubscriptionService;
use Illuminate\View\View;

class DashboardController extends PanelController
{
    public function __invoke(
        CountryPolicyService $countries,
        SubscriptionService $subscriptions,
        ServiceCatalogService $services,
        RoleAssignmentService $roles,
        RequestLogQuery $logs,
    ): View {
        $countryCounts = $countries->counts();

        return view('admin.dashboard', [
            'countries' => $countryCounts,
            'subscriptions' => [
                'active' => Subscription::query()->where('is_active', 1)->where('dt_expire', '>=', now()->toDateString())->count(),
                'expiring' => Subscription::query()->where('is_active', 1)->whereBetween('dt_expire', [now()->toDateString(), now()->addDays(30)->toDateString()])->count(),
                'expired' => Subscription::query()->where('dt_expire', '<', now()->toDateString())->count(),
            ],
            'overrides' => [
                'total' => AccessOverride::query()->count(),
                'active' => AccessOverride::query()->where('is_active', 1)->count(),
            ],
            'services' => [
                'total' => ApiService::query()->count(),
                'active' => ApiService::query()->where('is_active', 1)->count(),
            ],
            'roles' => $roles->roles(),
            'logs' => $logs->summary(),
            'recentLogs' => ApiRequestLog::query()->orderByDesc('id')->limit(8)->get(),
            'organizations' => [
                'total' => Org::query()->count(),
                'active' => Org::query()->where('state', 'active')->count(),
                'expiring' => OrgSubscription::query()
                    ->where('status', 'active')
                    ->whereBetween('dt_expire', [now()->toDateString(), now()->addDays(30)->toDateString()])
                    ->count(),
                'activity_24h' => OrgActivityLog::query()->where('created_at', '>=', now()->subDay()->toDateTimeString())->count(),
                'packages' => Package::query()->where('is_active', 1)->count(),
            ],
            'orgSubscriptions' => OrgSubscription::query()
                ->with(['org', 'package'])
                ->where('status', 'active')
                ->orderBy('dt_expire')
                ->limit(6)
                ->get(),
        ]);
    }
}
