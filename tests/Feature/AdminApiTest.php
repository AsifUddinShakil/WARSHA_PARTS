<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'access.admin_user' => 'admin',
            'access.admin_password' => 'admin123',
        ]);
    }

    private function admin(): array
    {
        return ['Authorization' => 'Basic '.base64_encode('admin:admin123')];
    }

    public function test_admin_api_requires_basic_auth(): void
    {
        $this->getJson('/api/admin/countries')
            ->assertStatus(401)
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_admin_api_rejects_wrong_credentials(): void
    {
        $this->withHeaders(['Authorization' => 'Basic '.base64_encode('admin:wrong')])
            ->getJson('/api/admin/countries')
            ->assertStatus(401);
    }

    public function test_countries_can_be_listed_and_updated(): void
    {
        DB::table('country_policies')->insert([
            'code' => 'SA',
            'name_en' => 'Saudi Arabia',
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->withHeaders($this->admin())
            ->getJson('/api/admin/countries?status=active')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'SA');

        $this->withHeaders($this->admin())
            ->patchJson('/api/admin/countries/SA', ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(0, (int) DB::table('country_policies')->where('code', 'SA')->value('is_active'));
    }

    public function test_access_override_crud(): void
    {
        $create = $this->withHeaders($this->admin())->postJson('/api/admin/access-overrides', [
            'email' => 'demo@warshaplus.com',
            'rules' => ['subscription' => true, 'country' => false],
            'is_active' => true,
            'reason' => 'test',
        ])->assertCreated()->assertJsonPath('data.email', 'demo@warshaplus.com');

        $id = $create->json('data.id');

        $this->withHeaders($this->admin())
            ->patchJson('/api/admin/access-overrides/'.$id, ['rules' => ['country' => true]])
            ->assertOk()
            ->assertJsonPath('data.rules.country', true)
            ->assertJsonPath('data.rules.subscription', true);

        $this->withHeaders($this->admin())
            ->deleteJson('/api/admin/access-overrides/'.$id)
            ->assertOk();

        $this->assertDatabaseMissing('access_overrides', ['id' => $id]);
    }

    public function test_subscription_crud(): void
    {
        DB::table('api_services')->insert([
            'service_key' => 'parts.list',
            'service_name' => 'List Parts',
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $create = $this->withHeaders($this->admin())->postJson('/api/admin/subscriptions', [
            'account' => 'sub@warshaplus.com',
            'service_key' => 'parts.list',
            'dt_start' => now()->toDateString(),
            'dt_expire' => now()->addYear()->toDateString(),
            'is_active' => true,
        ])->assertCreated();

        $id = $create->json('data.id');

        $this->withHeaders($this->admin())
            ->patchJson('/api/admin/subscriptions/'.$id, ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_service_and_dependency_crud(): void
    {
        DB::table('api_services')->insert([
            ['service_key' => 'parent_svc', 'service_name' => 'Parent', 'is_active' => 1, 'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()],
            ['service_key' => 'child_svc', 'service_name' => 'Child', 'is_active' => 1, 'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()],
        ]);

        $dep = $this->withHeaders($this->admin())->postJson('/api/admin/service-dependencies', [
            'parent_service_key' => 'parent_svc',
            'child_service_key' => 'child_svc',
        ])->assertCreated();

        $this->withHeaders($this->admin())
            ->getJson('/api/admin/service-dependencies?parent=parent_svc')
            ->assertOk()
            ->assertJsonPath('data.0.child_service_key', 'child_svc');

        $this->withHeaders($this->admin())
            ->deleteJson('/api/admin/service-dependencies/'.$dep->json('data.id'))
            ->assertOk();
    }

    public function test_roles_and_account_roles(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'code' => 'operation',
            'name' => 'Operation',
            'priority' => 100,
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->withHeaders($this->admin())
            ->getJson('/api/admin/roles')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'operation');

        $assign = $this->withHeaders($this->admin())->postJson('/api/admin/account-roles', [
            'email' => 'user@warshaplus.com',
            'role_code' => 'operation',
        ])->assertCreated()->assertJsonPath('data.role.code', 'operation');

        $this->withHeaders($this->admin())
            ->getJson('/api/admin/account-roles?email=user@warshaplus.com')
            ->assertOk()
            ->assertJsonPath('data.0.role_id', $roleId);

        $this->withHeaders($this->admin())
            ->patchJson('/api/admin/roles/'.$roleId, ['priority' => 150])
            ->assertOk()
            ->assertJsonPath('data.priority', 150);

        $this->withHeaders($this->admin())
            ->deleteJson('/api/admin/account-roles/'.$assign->json('data.id'))
            ->assertOk();
    }

    public function test_logs_can_be_listed_and_viewed(): void
    {
        $id = DB::table('api_request_logs')->insertGetId([
            'request_id' => '22222222-2222-2222-2222-222222222222',
            'service_key' => 'parts.list',
            'method' => 'GET',
            'path' => 'api/parts',
            'status_code' => 200,
            'duration_ms' => 5,
            'created_at' => now()->toDateTimeString(),
        ]);

        $this->withHeaders($this->admin())
            ->getJson('/api/admin/logs?service_key=parts.list')
            ->assertOk()
            ->assertJsonPath('data.0.service_key', 'parts.list');

        $this->withHeaders($this->admin())
            ->getJson('/api/admin/logs/'.$id)
            ->assertOk()
            ->assertJsonPath('data.request_id', '22222222-2222-2222-2222-222222222222');
    }

    public function test_admin_validation_uses_the_api_envelope(): void
    {
        $this->withHeaders($this->admin())
            ->postJson('/api/admin/access-overrides', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['data' => ['email']]);
    }
}
