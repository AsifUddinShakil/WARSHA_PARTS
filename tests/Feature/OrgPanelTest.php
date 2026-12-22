<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrgPanelTest extends TestCase
{
    use RefreshDatabase;

    private string $orgId;

    private int $packageId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedService('part-pricing.request');
        $this->packageId = $this->makePackage('Starter');
        $this->orgId = $this->makeOrg('Panel Org');
    }

    private function adminUser(): User
    {
        $now = now()->toDateTimeString();

        $roleId = DB::table('roles')->insertGetId([
            'code' => 'super_admin',
            'name' => 'Super Admin',
            'priority' => 500,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $userId = DB::table('users')->insertGetId([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'name_en' => 'Panel Admin',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('account_roles')->insert([
            'email' => 'admin@example.com',
            'role_id' => $roleId,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return User::query()->findOrFail($userId);
    }

    private function seedService(string $key): void
    {
        DB::table('api_services')->insertOrIgnore([
            'service_key' => $key,
            'service_name' => Str::headline($key),
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    private function makePackage(string $name): int
    {
        return DB::table('packages')->insertGetId([
            'name' => $name,
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    private function makeOrg(string $name, string $state = 'active'): string
    {
        $orgId = (string) Str::uuid();
        $now = now()->toDateTimeString();

        DB::table('orgs')->insert([
            'org_id' => $orgId,
            'name' => $name,
            'state' => $state,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $orgId;
    }

    private function makeSubscription(): int
    {
        $now = now()->toDateTimeString();

        $id = DB::table('org_subscriptions')->insertGetId([
            'org_id' => $this->orgId,
            'package_id' => $this->packageId,
            'token' => 'PANEL-TOKEN-PKG'.$this->packageId,
            'status' => 'active',
            'dt_start' => now()->subDay()->toDateString(),
            'dt_expire' => now()->addYear()->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('org_subscription_services')->insert([
            'org_subscription_id' => $id,
            'service_key' => 'part-pricing.request',
            'quota_total' => 100,
            'quota_used' => 0,
            'counts_against_quota' => 1,
            'status' => 'active',
            'dt_start' => now()->subDay()->toDateString(),
            'dt_expire' => now()->addYear()->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    public function test_organization_pages_render_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->makeSubscription();
        DB::table('org_accounts')->insert([
            'email' => 'member@example.com',
            'org_id' => $this->orgId,
            'name' => 'Member',
            'enable' => 1,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->actingAs($admin)->get('/admin/organizations')->assertOk()->assertSee('Organizations');
        $this->actingAs($admin)->get('/admin/organizations/create')->assertOk()->assertSee('New organization');
        $this->actingAs($admin)->get('/admin/organizations/'.$this->orgId)->assertOk()->assertSee('Panel Org');
        $this->actingAs($admin)->get('/admin/organizations/'.$this->orgId.'/edit')->assertOk();
        $this->actingAs($admin)->get('/admin/packages')->assertOk()->assertSee('Starter');
        $this->actingAs($admin)->get('/admin/packages/create')->assertOk();
        $this->actingAs($admin)->get('/admin/packages/'.$this->packageId.'/edit')->assertOk();
        $this->actingAs($admin)->get('/admin/org-subscriptions')->assertOk();
    }

    public function test_panel_can_create_and_update_an_organization(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->post('/admin/organizations', [
            'name' => 'Created From Panel',
            'name_ar' => 'من اللوحة',
            'state' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('orgs', ['name' => 'Created From Panel']);

        $this->actingAs($admin)->patch('/admin/organizations/'.$this->orgId, [
            'name' => 'Renamed Panel Org',
            'state' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('orgs', ['org_id' => $this->orgId, 'name' => 'Renamed Panel Org']);

        $this->actingAs($admin)->patch('/admin/organizations/'.$this->orgId.'/toggle-active')->assertRedirect();
        $this->assertDatabaseHas('orgs', ['org_id' => $this->orgId, 'state' => 'inactive']);
    }

    public function test_panel_can_add_members_and_subscriptions(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->post('/admin/organizations/'.$this->orgId.'/accounts', [
            'email' => 'panel-member@example.com',
            'name' => 'Panel Member',
            'enable' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('org_accounts', [
            'email' => 'panel-member@example.com',
            'org_id' => $this->orgId,
            'enable' => 1,
        ]);

        $this->actingAs($admin)->post('/admin/organizations/'.$this->orgId.'/subscriptions', [
            'package_id' => $this->packageId,
            'dt_start' => now()->toDateString(),
            'dt_expire' => now()->addYear()->toDateString(),
        ])->assertRedirect();

        $subscription = DB::table('org_subscriptions')->where('org_id', $this->orgId)->first();
        $this->assertNotNull($subscription);
        $this->assertStringEndsWith('PKG'.$this->packageId, $subscription->token);
    }

    public function test_panel_can_update_and_reset_service_quota(): void
    {
        $admin = $this->adminUser();
        $subscriptionId = $this->makeSubscription();

        $this->actingAs($admin)->patch(
            '/admin/organizations/'.$this->orgId.'/subscriptions/'.$subscriptionId.'/services/part-pricing.request',
            ['quota_total' => 25, 'counts_against_quota' => 1, 'status' => 'active']
        )->assertRedirect();

        $this->assertSame(25, (int) DB::table('org_subscription_services')
            ->where('org_subscription_id', $subscriptionId)
            ->where('service_key', 'part-pricing.request')
            ->value('quota_total'));

        $this->actingAs($admin)->post(
            '/admin/organizations/'.$this->orgId.'/subscriptions/'.$subscriptionId.'/services/part-pricing.request/reset'
        )->assertRedirect();

        $this->assertSame(0, (int) DB::table('org_subscription_services')
            ->where('org_subscription_id', $subscriptionId)
            ->where('service_key', 'part-pricing.request')
            ->value('quota_used'));
    }
}
