<?php

namespace Tests\Feature;

use App\Models\Monitoring\MonitorCounter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MonitoringApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toDateTimeString();
        DB::table('country_policies')->insert(['code' => 'SA', 'name_en' => 'Saudi Arabia', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('users')->insert(['email' => 'actor@warshaplus.com', 'name_en' => 'Actor', 'is_active' => 1, 'org_id' => '1', 'created_at' => $now, 'updated_at' => $now]);

        foreach (['monitoring.read', 'monitoring.checks.run', 'monitoring.alerts.create', 'monitoring.alerts.resolve'] as $key) {
            DB::table('api_services')->insert(['service_key' => $key, 'service_name' => $key, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('subscriptions')->insert(['account' => 'actor@warshaplus.com', 'service_key' => $key, 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'actor@warshaplus.com',
        ]);
    }

    public function test_registry_checks_samples_and_snapshots(): void
    {
        $this->getJson('/api/monitoring/checks')
            ->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.0.code', 'parts_without_description')
            ->assertJsonCount(4, 'data');

        $this->getJson('/api/monitoring/checks/parts_without_photos/sample?limit=10')
            ->assertOk()
            ->assertJsonPath('data.code', 'parts_without_photos')
            ->assertJsonPath('data.domain', 'parts')
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.sample', []);

        $this->getJson('/api/monitoring/checks/unknown_check/sample')
            ->assertNotFound()
            ->assertJsonPath('status', 404);

        $this->postJson('/api/monitoring/checks/parts_without_description/run')
            ->assertCreated()
            ->assertJsonPath('status', 201)
            ->assertJsonPath('data.check_code', 'parts_without_description')
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.checked_by', 'actor@warshaplus.com');

        $this->assertDatabaseCount('monitor_check_snapshots', 1);

        $this->getJson('/api/monitoring/overview')
            ->assertOk()
            ->assertJsonPath('data.checks.0.total', 0)
            ->assertJsonPath('data.checks.0.last_checked_at', now()->toDateTimeString())
            ->assertJsonPath('data.open_count', 0);

        $this->getJson('/api/monitoring/counters')
            ->assertOk()
            ->assertJsonPath('status', 200);
    }

    public function test_alerts_use_open_resolved_status_and_risk_issue_grouping(): void
    {
        MonitorCounter::query()->create(['counter_key' => 'parts_fitted', 'value' => 42]);

        $risk = $this->postJson('/api/monitoring/alerts', [
            'service' => 'taqdeer',
            'type' => 'risk',
            'priority' => 'H',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.priority', 'H')
            ->assertJsonPath('data.created_by', 'actor@warshaplus.com')
            ->assertJsonPath('data.dt_resolved', null);

        $riskId = $risk->json('data.alert_id');
        $this->assertTrue(Str::isUuid($riskId));

        $this->postJson('/api/monitoring/alerts', [
            'service' => 'parts',
            'type' => 'issue',
        ])->assertCreated()->assertJsonPath('data.status', 'open');

        $this->getJson('/api/monitoring/risks-issues?type=risk&status=open')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'risk')
            ->assertJsonPath('data.0.list.0.alert_id', $riskId);

        $resolved = $this->postJson('/api/monitoring/alerts/'.$riskId.'/resolve')
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.resolved_by', 'actor@warshaplus.com');
        $this->assertNotNull($resolved->json('data.dt_resolved'));

        $this->postJson('/api/monitoring/alerts/'.$riskId.'/resolve', ['is_resolved' => false])
            ->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.resolved_by', null)
            ->assertJsonPath('data.dt_resolved', null);

        $this->getJson('/api/monitoring/overview')
            ->assertOk()
            ->assertJsonPath('data.open_count', 2)
            ->assertJsonPath('data.counters.0.counter_key', 'parts_fitted')
            ->assertJsonPath('data.counters.0.value', 42)
            ->assertJsonCount(1, 'data.risks')
            ->assertJsonCount(1, 'data.issues');
    }

    public function test_alert_validation_and_unknown_check_envelopes(): void
    {
        $this->postJson('/api/monitoring/alerts', ['service' => 'parts', 'type' => 'invalid'])
            ->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['data' => ['type']]);

        $this->postJson('/api/monitoring/alerts', [
            'service' => 'parts',
            'type' => 'risk',
            'alert_id' => 'forged',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['alert_id']]);

        $this->postJson('/api/monitoring/checks/no_such_check/run')
            ->assertNotFound()
            ->assertJsonPath('status', 404);

        $this->postJson('/api/monitoring/alerts', [
            'service' => 'parts',
            'type' => 'risk',
            'created_by' => 'spoof@example.com',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['created_by']]);

        $this->assertDatabaseCount('monitor_alerts', 0);
    }
}
