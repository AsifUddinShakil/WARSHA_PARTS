<?php

namespace Tests\Feature;

use App\Models\Monitoring\MonitorAlert;

class MonitoringPanelTest extends ContentQaPanelTestCase
{
    public function test_index_checks_alerts_and_arabic_render(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->get('/admin/monitoring')
            ->assertOk()
            ->assertSee('Open alerts')
            ->assertSee('parts_without_description');

        $this->actingAs($user)->get('/admin/monitoring?check=parts_without_photos')
            ->assertOk()
            ->assertSee('Sample: Carded parts without photos');

        $this->actingAs($user)->get('/admin/monitoring?lang=ar')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee('المراقبة');
    }

    public function test_run_check_create_alert_and_resolve(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/monitoring/checks/parts_without_description/run')
            ->assertRedirect();
        $this->assertDatabaseHas('monitor_check_snapshots', [
            'check_code' => 'parts_without_description',
            'checked_by' => $user->email,
        ]);

        $this->actingAs($user)->from('/admin/monitoring')->post('/admin/monitoring/alerts', [
            'service' => 'parts',
            'type' => 'unknown',
        ])->assertSessionHasErrors('type');

        $this->actingAs($user)->post('/admin/monitoring/alerts', [
            'service' => 'parts',
            'type' => 'issue',
            'priority' => 'H',
        ])->assertRedirect();

        $alert = MonitorAlert::query()->firstOrFail();
        $this->assertSame('open', $alert->status);
        $this->assertSame($user->email, $alert->created_by);

        $this->actingAs($user)->post('/admin/monitoring/alerts/'.$alert->alert_id.'/resolve')
            ->assertRedirect();
        $this->assertSame('resolved', $alert->fresh()->status);
        $this->assertSame($user->email, $alert->fresh()->resolved_by);

        $this->actingAs($user)->get('/admin/monitoring')
            ->assertOk()
            ->assertSee('Reopen');
    }
}
