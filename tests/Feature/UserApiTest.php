<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toDateTimeString();
        DB::table('country_policies')->insert(['code' => 'SA', 'name_en' => 'Saudi Arabia', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('users')->insert([
            'email' => 'test@warshaplus.com',
            'name_en' => 'Test Actor',
            'is_active' => 1,
            'org_id' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        foreach (['users.list', 'users.create', 'users.show', 'users.update', 'users.delete', 'users.toggle_active'] as $key) {
            DB::table('api_services')->insert(['service_key' => $key, 'service_name' => $key, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('subscriptions')->insert(['account' => 'test@warshaplus.com', 'service_key' => $key, 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'test@warshaplus.com',
        ]);
    }

    public function test_users_index_returns_the_api_envelope(): void
    {
        User::factory()->count(3)->create();

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [['id', 'email', 'name_en', 'name_ar', 'is_active', 'org_id']],
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ])
            ->assertJsonPath('meta.total', 4);
    }

    public function test_per_page_is_capped(): void
    {
        $this->getJson('/api/users?per_page=1000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_user_can_be_created(): void
    {
        $this->postJson('/api/users', [
            'email' => 'new.user@example.com',
            'name_en' => 'New User',
            'name_ar' => 'مستخدم جديد',
            'is_active' => true,
            'org_id' => '7',
        ])
            ->assertCreated()
            ->assertJsonPath('status', 201)
            ->assertJsonPath('data.email', 'new.user@example.com');

        $this->assertDatabaseHas('users', ['email' => 'new.user@example.com', 'deleted_at' => null]);
    }

    public function test_validation_errors_use_the_api_envelope(): void
    {
        $this->postJson('/api/users', ['name_en' => 'No Email'])
            ->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['data' => ['email']]);
    }

    public function test_user_can_be_updated_and_toggled(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->putJson("/api/users/{$user->id}", ['name_en' => 'Updated User'])
            ->assertOk()
            ->assertJsonPath('data.name_en', 'Updated User');

        $this->patchJson("/api/users/{$user->id}/toggle-active")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_missing_user_returns_the_api_envelope(): void
    {
        $this->getJson('/api/users/99999999')
            ->assertNotFound()
            ->assertJsonPath('status', 404)
            ->assertJsonPath('message', 'Resource not found');
    }

    public function test_user_can_be_deleted(): void
    {
        $user = User::factory()->create();

        $this->deleteJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('message', 'User deleted successfully');

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }
}
