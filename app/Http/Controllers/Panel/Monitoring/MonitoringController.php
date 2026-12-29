<?php

namespace App\Http\Controllers\Panel\Monitoring;

use App\Http\Controllers\Panel\PanelController;
use App\Http\Requests\Monitoring\RunCheckRequest;
use App\Http\Requests\Monitoring\StoreAlertRequest;
use App\Models\Monitoring\MonitorAlert;
use App\Models\Monitoring\MonitorCheckSnapshot;
use App\Services\Monitoring\Actions\ResolveAlert;
use App\Services\Monitoring\Actions\RunCheck;
use App\Services\Monitoring\CheckRegistry;
use App\Services\Monitoring\Queries\CheckSampleQuery;
use App\Services\Monitoring\Queries\OverviewQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class MonitoringController extends PanelController
{
    public function __construct(
        private readonly CheckRegistry $registry,
        private readonly OverviewQuery $overviewQuery,
        private readonly CheckSampleQuery $sampleQuery,
        private readonly RunCheck $runCheck,
        private readonly ResolveAlert $resolveAlert,
    ) {}

    public function index(Request $request): View
    {
        $selectedCode = (string) $request->query('check', '');
        $sample = null;
        if ($selectedCode !== '' && $this->registry->has($selectedCode)) {
            $sample = ($this->sampleQuery)($selectedCode, $request->query());
        }

        return view('admin.monitoring.index', [
            'overview' => ($this->overviewQuery)(),
            'snapshots' => MonitorCheckSnapshot::query()->orderByDesc('checked_at')->limit(20)->get(),
            'sample' => $sample,
            'filters' => $request->only(['check']),
        ]);
    }

    public function run(string $code, RunCheckRequest $request): RedirectResponse
    {
        try {
            ($this->runCheck)($code, $this->actor(), $request->query());
        } catch (InvalidArgumentException) {
            return back()->withErrors(['check' => 'Unknown monitoring check.']);
        }
        $this->audit('monitoring.check.run', 'monitor_check', $code);

        return $this->back('Monitoring check completed.');
    }

    public function storeAlert(StoreAlertRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $alert = MonitorAlert::query()->create([
            'alert_id' => (string) Str::uuid(),
            'service' => $data['service'],
            'type' => $data['type'],
            'priority' => $data['priority'] ?? 'M',
            'status' => 'open',
            'dt_logged' => now(),
            'created_by' => $this->actor(),
        ]);
        $this->audit('monitoring.alert.create', 'monitor_alert', $alert->alert_id);

        return $this->back('Alert created.');
    }

    public function resolveAlert(MonitorAlert $alert, Request $request): RedirectResponse
    {
        ($this->resolveAlert)($alert, $this->actor(), $request->boolean('is_resolved', true));
        $this->audit('monitoring.alert.resolve', 'monitor_alert', $alert->alert_id);

        return $this->back('Alert updated.');
    }
}
