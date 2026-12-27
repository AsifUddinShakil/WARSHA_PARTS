<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email, string $password = 'secret123', bool $active = true): User
    {
        $now = now()->toDateTimeString();

        $id = DB::table('users')->insertGetId([
            'email' => $email,
            'password' => Hash::make($password),
            'name_en' => 'Test User',
            'is_active' => $active ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return User::query()->findOrFail($id);
    }

    private function makeRole(string $code, int $priority = 100, bool $active = true): int
    {
        $now = now()->toDateTimeString();

        return DB::table('roles')->insertGetId([
            'code' => $code,
            'name' => ucfirst(str_replace('_', ' ', $code)),
            'description' => null,
            'priority' => $priority,
            'is_active' => $active ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function assignRole(User $user, int $roleId, bool $active = true): void
    {
        DB::table('account_roles')->insert([
            'email' => strtolower($user->email),
            'role_id' => $roleId,
            'is_active' => $active ? 1 : 0,
            'assigned_by' => 'test',
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    private function adminUser(): User
    {
        $user = $this->makeUser('admin@example.com');
        $this->assignRole($user, $this->makeRole('super_admin', 500));

        return $user;
    }

    private function makeService(string $key, string $name = 'Service'): void
    {
        $now = now()->toDateTimeString();

        DB::table('api_services')->insert([
            'service_key' => $key,
            'service_name' => $name,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_login_page_renders(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Sign in');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_active_admin_can_login(): void
    {
        $user = $this->adminUser();

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $user = $this->makeUser('blocked@example.com', 'secret123', false);
        $this->assignRole($user, $this->makeRole('super_admin', 500));

        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'blocked@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_non_admin_cannot_login(): void
    {
        $user = $this->makeUser('ops@example.com');
        $this->assignRole($user, $this->makeRole('operation', 100));

        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'ops@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_non_admin_gets_forbidden(): void
    {
        $user = $this->makeUser('ops@example.com');
        $this->assignRole($user, $this->makeRole('operation', 100));

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_country_can_be_updated_and_toggled(): void
    {
        DB::table('country_policies')->insert([
            'code' => 'SA',
            'name_en' => 'Saudi Arabia',
            'name_ar' => 'Ø§Ù„Ø³Ø¹ÙˆØ¯ÙŠØ©',
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
        ]);

        $user = $this->adminUser();

        $this->actingAs($user)->patch('/admin/countries/SA', [
            'name_en' => 'Kingdom of Saudi Arabia',
            'name_ar' => 'Ø§Ù„Ù…Ù…Ù„ÙƒØ© Ø§Ù„Ø¹Ø±Ø¨ÙŠØ© Ø§Ù„Ø³Ø¹ÙˆØ¯ÙŠØ©',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('country_policies', [
            'code' => 'SA',
            'name_en' => 'Kingdom of Saudi Arabia',
            'is_active' => 1,
        ]);

        $this->actingAs($user)->patch('/admin/countries/SA/toggle')->assertRedirect();

        $this->assertDatabaseHas('country_policies', ['code' => 'SA', 'is_active' => 0]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'country.toggle', 'entity_id' => 'SA']);
    }

    public function test_access_override_crud(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/access-overrides', [
            'email' => 'vip@example.com',
            'rules' => ['subscription' => '1', 'country' => '1'],
            'reason' => 'VIP',
            'is_active' => '1',
        ])->assertRedirect(route('panel.access-overrides.index'));

        $row = DB::table('access_overrides')->where('email', 'vip@example.com')->first();
        $this->assertNotNull($row);
        $this->assertTrue((bool) $row->is_active);

        $this->actingAs($user)->patch('/admin/access-overrides/'.$row->id, [
            'email' => 'vip@example.com',
            'rules' => ['subscription' => '1'],
            'reason' => 'Updated',
            'is_active' => '0',
        ])->assertRedirect(route('panel.access-overrides.index'));

        $this->assertDatabaseHas('access_overrides', ['id' => $row->id, 'is_active' => 0, 'reason' => 'Updated']);

        $this->actingAs($user)->delete('/admin/access-overrides/'.$row->id)
            ->assertRedirect(route('panel.access-overrides.index'));

        $this->assertDatabaseMissing('access_overrides', ['id' => $row->id]);
    }

    public function test_service_crud(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/services', [
            'service_key' => 'demo.list',
            'service_name' => 'Demo list',
            'route_name' => 'demo.index',
            'method' => 'GET',
            'is_active' => '1',
        ])->assertRedirect(route('panel.services.index'));

        $this->assertDatabaseHas('api_services', ['service_key' => 'demo.list', 'is_active' => 1]);

        $this->actingAs($user)->patch('/admin/services/demo.list', [
            'service_name' => 'Demo list updated',
            'route_name' => 'demo.index',
            'method' => 'GET',
        ])->assertRedirect(route('panel.services.index'));

        $this->assertDatabaseHas('api_services', ['service_key' => 'demo.list', 'service_name' => 'Demo list updated', 'is_active' => 0]);

        $this->actingAs($user)->delete('/admin/services/demo.list')->assertRedirect(route('panel.services.index'));

        $this->assertDatabaseMissing('api_services', ['service_key' => 'demo.list']);
    }

    public function test_dependency_cycle_is_rejected(): void
    {
        $this->makeService('a');
        $this->makeService('b');

        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/service-dependencies', [
            'parent_service_key' => 'a',
            'child_service_key' => 'b',
            'is_active' => '1',
        ])->assertRedirect(route('panel.dependencies.index'));

        $this->actingAs($user)->from('/admin/service-dependencies')->post('/admin/service-dependencies', [
            'parent_service_key' => 'b',
            'child_service_key' => 'a',
            'is_active' => '1',
        ])->assertRedirect('/admin/service-dependencies')
            ->assertSessionHasErrors('child_service_key');

        $this->assertDatabaseCount('api_service_dependencies', 1);
    }

    public function test_subscription_can_be_created(): void
    {
        $this->makeService('parts.list', 'List parts');
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/subscriptions', [
            'account' => 'user@example.com',
            'service_key' => 'parts.list',
            'dt_start' => now()->toDateString(),
            'dt_expire' => now()->addYear()->toDateString(),
            'is_active' => '1',
            'note' => 'test',
        ])->assertRedirect(route('panel.subscriptions.index'));

        $this->assertDatabaseHas('subscriptions', [
            'account' => 'user@example.com',
            'service_key' => 'parts.list',
            'is_active' => 1,
        ]);
    }

    public function test_account_role_can_be_assigned_and_removed(): void
    {
        $roleId = $this->makeRole('operation_admin', 200);
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/account-roles', [
            'email' => 'staff@example.com',
            'role_code' => 'operation_admin',
            'is_active' => '1',
            'reason' => 'test',
        ])->assertRedirect(route('panel.account-roles.index'));

        $row = DB::table('account_roles')->where('email', 'staff@example.com')->where('role_id', $roleId)->first();
        $this->assertNotNull($row);

        $this->actingAs($user)->delete('/admin/account-roles/'.$row->id)
            ->assertRedirect(route('panel.account-roles.index'));

        $this->assertDatabaseMissing('account_roles', ['id' => $row->id]);
    }

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $user = $this->adminUser();
        $row = DB::table('account_roles')->where('email', 'admin@example.com')->first();

        $this->actingAs($user)->from('/admin/account-roles')
            ->delete('/admin/account-roles/'.$row->id)
            ->assertRedirect('/admin/account-roles')
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('account_roles', ['id' => $row->id]);
    }

    public function test_logs_can_be_listed_and_opened(): void
    {
        DB::table('api_request_logs')->insert([
            'request_id' => (string) Str::uuid(),
            'service_name' => 'List parts',
            'service_key' => 'parts.list',
            'method' => 'GET',
            'path' => '/api/parts',
            'account' => 'user@example.com',
            'status_code' => 200,
            'duration_ms' => 12,
            'created_at' => now()->toDateTimeString(),
        ]);

        $user = $this->adminUser();

        $this->actingAs($user)->get('/admin/logs')->assertOk()->assertSee('List parts');

        $id = DB::table('api_request_logs')->value('id');
        $this->actingAs($user)->get('/admin/logs/'.$id)->assertOk()->assertSee('List parts');
    }

    public function test_response_fields_and_matrix_can_be_saved(): void
    {
        $this->makeService('parts.list', 'List parts');
        $this->makeRole('operation', 100);
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/response-fields/parts.list/fields', [
            'field_key' => 'engine_number',
            'label' => 'Engine number',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('api_response_fields', [
            'service_key' => 'parts.list',
            'field_key' => 'engine_number',
        ]);

        $this->actingAs($user)->put('/admin/response-fields/parts.list/matrix', [
            'visible' => ['engine_number' => ['operation' => '1']],
        ])->assertRedirect();

        $this->assertDatabaseHas('api_response_role_fields', [
            'service_key' => 'parts.list',
            'role_code' => 'operation',
            'field_key' => 'engine_number',
            'is_visible' => 1,
        ]);
    }

    public function test_profile_password_can_be_changed(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->patch('/admin/profile/password', [
            'current_password' => 'secret123',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));
    }

    public function test_logout_clears_session(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/logout')->assertRedirect('/admin/login');

        $this->assertGuest();
    }

    public function test_all_panel_pages_render(): void
    {
        $this->makeService('parts.list', 'List parts');
        $this->makeRole('operation', 100);

        DB::table('country_policies')->insert([
            'code' => 'SA',
            'name_en' => 'Saudi Arabia',
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
        ]);

        DB::table('subscriptions')->insert([
            'account' => 'user@example.com',
            'service_key' => 'parts.list',
            'dt_start' => now()->toDateString(),
            'dt_expire' => now()->addYear()->toDateString(),
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
        ]);

        DB::table('access_overrides')->insert([
            'email' => 'vip@example.com',
            'rules' => json_encode(['subscription' => true]),
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
        ]);

        DB::table('api_service_dependencies')->insert([
            'parent_service_key' => 'parts.list',
            'child_service_key' => 'parts.list',
            'is_active' => 1,
            'created_at' => now()->toDateTimeString(),
        ]);

        DB::table('api_request_logs')->insert([
            'request_id' => (string) Str::uuid(),
            'service_name' => 'List parts',
            'service_key' => 'parts.list',
            'method' => 'GET',
            'path' => '/api/parts',
            'account' => 'user@example.com',
            'status_code' => 200,
            'created_at' => now()->toDateTimeString(),
        ]);

        $user = $this->adminUser();

        $pages = [
            '/admin',
            '/admin/countries',
            '/admin/access-overrides',
            '/admin/access-overrides/create',
            '/admin/services',
            '/admin/services/create',
            '/admin/services/parts.list/edit',
            '/admin/service-dependencies',
            '/admin/subscriptions',
            '/admin/subscriptions/create',
            '/admin/roles',
            '/admin/account-roles',
            '/admin/logs',
            '/admin/logs/'.DB::table('api_request_logs')->value('id'),
            '/admin/response-fields',
            '/admin/response-fields/parts.list',
            '/admin/car-makes',
            '/admin/car-makes/create',
            '/admin/car-models',
            '/admin/car-models/create',
            '/admin/car-variants',
            '/admin/car-variants/create',
            '/admin/profile',
        ];

        foreach ($pages as $page) {
            $this->actingAs($user)->get($page)->assertOk();
        }

        $this->actingAs($user)->get('/admin/access-overrides/'.DB::table('access_overrides')->value('id').'/edit')->assertOk();
        $this->actingAs($user)->get('/admin/subscriptions/'.DB::table('subscriptions')->value('id').'/edit')->assertOk();
    }

    public function test_panel_sidebar_off_canvas_transform_is_scoped_to_mobile(): void
    {
        $response = $this->actingAs($this->adminUser())->get('/admin');

        $response->assertOk()
            ->assertSee('max-lg:-translate-x-full', false)
            ->assertSee('max-lg:rtl:translate-x-full', false)
            ->assertSee('max-lg:translate-x-0', false)
            ->assertSee(":class=\"sidebar ? 'max-lg:translate-x-0' : 'max-lg:-translate-x-full max-lg:rtl:translate-x-full'\"", false)
            ->assertDontSee("'rtl:translate-x-full'", false);
    }

    public function test_panel_can_switch_between_arabic_and_english(): void
    {
        $user = $this->adminUser();

        $this->post('/admin/language', ['locale' => 'ar'])
            ->assertRedirect()
            ->assertCookie('panel_locale', 'ar');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('تسجيل الدخول');

        $this->post('/admin/language', ['locale' => 'en'])->assertRedirect();

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('Sign in');

        $this->actingAs($user)->get('/admin')
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('Dashboard')
            ->assertSee('name="locale" value="ar"', false)
            ->assertSee('name="locale" value="en"', false);

        $this->actingAs($user)->post('/admin/language', ['locale' => 'ar'])
            ->assertRedirect()
            ->assertCookie('panel_locale', 'ar');
        $this->assertSame('ar', session('panel_locale'));

        $this->actingAs($user)->get('/admin')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('لوحة التحكم')
            ->assertSee('بطاقات القطع')
            ->assertSee('الخدمات')
            ->assertDontSee('>Dashboard<', false);

        $this->actingAs($user)->post('/admin/language', ['locale' => 'en'])->assertRedirect();

        $this->actingAs($user)->get('/admin')
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('Dashboard');

        $this->actingAs($user)->get('/admin?lang=ar')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('لوحة التحكم');

        $this->actingAs($user)->from('/admin')->post('/admin/language', ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }

    public function test_panel_can_link_unlink_alternatives_and_view_part_log(): void
    {
        $user = $this->adminUser();
        $now = now()->toDateTimeString();

        foreach ([['PN-A', 'Oil Filter'], ['PN-B', 'Air Filter']] as [$number, $name]) {
            DB::table('parts')->insert([
                'part_number' => $number,
                'name_en' => $name,
                'is_active' => 1,
                'created_by' => 'admin@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->actingAs($user)->post('/admin/parts/PN-A/alternatives', ['alternative_part_number' => 'PN-B'])
            ->assertRedirect();

        $this->assertDatabaseHas('part_alternatives', ['part_number_a' => 'PN-A', 'part_number_b' => 'PN-B']);

        $this->actingAs($user)->get('/admin/parts')
            ->assertOk()
            ->assertSee('Alternative parts (1)')
            ->assertSee('/admin/parts/PN-B/edit', false)
            ->assertSee('Linked alternative part PN-B');

        $this->actingAs($user)->get('/admin/parts/PN-B/alternatives')
            ->assertOk()
            ->assertSee('PN-A')
            ->assertSee('Unlink');

        $this->actingAs($user)->get('/admin/parts/PN-A/logs')
            ->assertOk()
            ->assertSee('alternative.linked')
            ->assertSee('Linked alternative part PN-B');

        $this->actingAs($user)->get('/admin/part-logs')
            ->assertOk()
            ->assertSee('alternative.linked')
            ->assertSee('Linked alternative part PN-B');

        $this->actingAs($user)->delete('/admin/parts/PN-B/alternatives/PN-A')->assertRedirect();
        $this->assertDatabaseMissing('part_alternatives', ['part_number_a' => 'PN-A', 'part_number_b' => 'PN-B']);
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-A', 'action' => 'alternative.unlinked']);
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-B', 'action' => 'alternative.unlinked']);
    }

    public function test_parts_index_groups_prices_and_shows_card_details(): void
    {
        $user = $this->adminUser();
        $now = now()->toDateTimeString();
        $categoryId = (string) Str::uuid();
        $nameId = (string) Str::uuid();
        $featureId = (string) Str::uuid();
        $optionId = (string) Str::uuid();
        $aliasId = (string) Str::uuid();
        $locationId = (string) Str::uuid();
        $cardId = (string) Str::uuid();

        foreach ([
            ['part_categories', 'category_id', $categoryId, 'Filters', 'فلاتر'],
            ['part_names', 'name_id', $nameId, 'Oil Filter', 'فلتر زيت'],
            ['part_features', 'feature_id', $featureId, 'Standard', 'قياسي'],
            ['part_options', 'option_id', $optionId, 'OEM', 'الشركة المصنعة'],
            ['part_aliases', 'alias_id', $aliasId, 'filter', 'فلتر'],
            ['part_locations', 'location_id', $locationId, 'Front Center', 'أمامي وسط'],
        ] as [$table, $key, $id, $nameEn, $nameAr]) {
            DB::table($table)->insert([
                $key => $id,
                'name_en' => $nameEn,
                'name_ar' => $nameAr,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('part_cards')->insert([
            'card_id' => $cardId,
            'category_id' => $categoryId,
            'name_id' => $nameId,
            'feature_id' => $featureId,
            'option_id' => $optionId,
            'alias_id' => $aliasId,
            'location_id' => $locationId,
            'is_active' => 1,
            'created_by' => 'admin@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('parts')->insert([
            'part_number' => 'PN-100',
            'card_id' => $cardId,
            'name_en' => 'Oil Filter 1JZ',
            'name_ar' => '???? ???',
            'is_active' => 1,
            'created_by' => 'admin@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('part_prices')->insert([
            [
                'part_number' => 'PN-100',
                'price_amount' => 28.50,
                'currency_code' => 'SAR',
                'effective_date' => '2026-01-01',
                'source' => 'import',
                'created_by' => 'admin@example.com',
                'created_at' => $now,
            ],
            [
                'part_number' => 'PN-100',
                'price_amount' => 31.00,
                'currency_code' => 'SAR',
                'effective_date' => '2026-03-01',
                'source' => 'manual',
                'created_by' => 'admin@example.com',
                'created_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user)->get('/admin/parts');

        $response->assertOk()
            ->assertSee('PN-100')
            ->assertSee('Filters - Oil Filter - Standard - OEM - filter - Front Center')
            ->assertSee('فلاتر - فلتر زيت - قياسي - الشركة المصنعة - فلتر - أمامي وسط')
            ->assertSee('2 prices')
            ->assertSee('Latest 31.00 SAR')
            ->assertSee('2026-03-01')
            ->assertSee('2026-01-01')
            ->assertDontSee('>"'.$cardId.'"<', false);
    }

    public function test_part_card_form_lists_car_location_options(): void
    {
        $now = now()->toDateTimeString();
        $fr = (string) Str::uuid();
        $fl = (string) Str::uuid();
        $mc = (string) Str::uuid();
        $categoryId = (string) Str::uuid();
        $nameId = (string) Str::uuid();

        foreach ([$fr => 'Front Right', $fl => 'Front Left', $mc => 'Middle Center'] as $id => $nameEn) {
            DB::table('part_locations')->insert([
                'location_id' => $id,
                'name_en' => $nameEn,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('part_categories')->insert([
            'category_id' => $categoryId,
            'name_en' => 'Filters',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('part_names')->insert([
            'name_id' => $nameId,
            'name_en' => 'Oil Filter',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $user = $this->adminUser();

        $this->actingAs($user)->get('/admin/part-cards/create')
            ->assertOk()
            ->assertSee('Filters ('.$categoryId.')')
            ->assertSee('Oil Filter ('.$nameId.')')
            ->assertSee('Part position')
            ->assertSee('Front Right ('.$fr.')')
            ->assertSee('Front Left ('.$fl.')')
            ->assertSee('Middle Center ('.$mc.')')
            ->assertSee('value="'.$fr.'"', false);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->adminUser();

        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/admin/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $this->adminUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/admin/login')->post('/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/admin/login')->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Too many login attempts',
            (string) session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_successful_login_records_last_login(): void
    {
        $user = $this->adminUser();

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/admin');

        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_panel_mutations_are_audited(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/services', [
            'service_key' => 'audit.demo',
            'service_name' => 'Audit demo',
            'method' => 'GET',
            'is_active' => '1',
        ])->assertRedirect(route('panel.services.index'));

        $this->assertDatabaseHas('admin_audit_logs', [
            'user_email' => 'admin@example.com',
            'action' => 'service.create',
            'entity' => 'api_service',
            'entity_id' => 'audit.demo',
        ]);
    }

    public function test_part_taxonomy_can_be_created_updated_and_deleted(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->post('/admin/taxonomies/categories', [
            'name_en' => 'Demo',
            'name_ar' => '?????',
            'is_active' => '1',
        ])->assertRedirect(route('panel.taxonomies.index', 'categories'));

        $row = DB::table('part_categories')->where('name_en', 'Demo')->first();
        $this->assertNotNull($row);
        $this->assertTrue(Str::isUuid((string) $row->category_id));

        $this->actingAs($user)->patch('/admin/taxonomies/categories/'.$row->category_id, [
            'category_id' => $row->category_id,
            'name_en' => 'Demo Updated',
            'name_ar' => '?????',
            'is_active' => '0',
        ])->assertRedirect(route('panel.taxonomies.index', 'categories'));

        $this->assertDatabaseHas('part_categories', [
            'category_id' => $row->category_id,
            'name_en' => 'Demo Updated',
            'is_active' => 0,
        ]);

        $this->actingAs($user)->delete('/admin/taxonomies/categories/'.$row->category_id)
            ->assertRedirect(route('panel.taxonomies.index', 'categories'));

        $this->assertDatabaseMissing('part_categories', ['category_id' => $row->category_id]);
    }

    public function test_part_taxonomy_delete_is_blocked_when_referenced(): void
    {
        $user = $this->adminUser();
        $now = now()->toDateTimeString();
        $categoryId = (string) Str::uuid();
        $cardId = (string) Str::uuid();

        DB::table('part_categories')->insert([
            'category_id' => $categoryId,
            'name_en' => 'Engine',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('part_cards')->insert([
            'card_id' => $cardId,
            'category_id' => $categoryId,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($user)->from('/admin/taxonomies/categories')
            ->delete('/admin/taxonomies/categories/'.$categoryId)
            ->assertRedirect('/admin/taxonomies/categories')
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('part_categories', ['category_id' => $categoryId]);
    }

    public function test_super_admin_role_cannot_be_deactivated(): void
    {
        $user = $this->adminUser();
        $roleId = (int) DB::table('roles')->where('code', 'super_admin')->value('id');

        $this->actingAs($user)->patch('/admin/roles/'.$roleId, [
            'name' => 'Super Admin',
            'description' => 'Full access',
            'priority' => 500,
            'is_active' => '0',
        ])->assertRedirect();

        $this->assertDatabaseHas('roles', ['id' => $roleId, 'is_active' => 1]);
    }

    public function test_panel_can_manage_car_catalog_valuation_and_part_fitments(): void
    {
        $user = $this->adminUser();
        $now = now()->toDateTimeString();

        DB::table('parts')->insert([
            'part_number' => 'PN-CAR-1',
            'name_en' => 'Brake Pad',
            'is_active' => 1,
            'created_by' => 'admin@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($user)->post('/admin/car-makes', [
            'name_en' => 'Toyota',
            'name_ar' => '??????',
            'is_active' => '1',
        ])->assertRedirect();

        $make = DB::table('car_makes')->where('name_en', 'Toyota')->first();
        $this->assertNotNull($make);
        $this->assertTrue(Str::isUuid((string) $make->make_id));

        $this->actingAs($user)->post('/admin/car-makes/'.$make->make_id.'/alternative-names', [
            'locale' => 'en',
            'name' => 'TOYOTA ALT',
        ])->assertRedirect();
        $this->assertDatabaseHas('car_make_alternative_names', ['make_id' => $make->make_id, 'locale' => 'en', 'name' => 'TOYOTA ALT']);

        $this->actingAs($user)->patch('/admin/car-makes/'.$make->make_id.'/valuation', [
            'taqdeer_discount' => '25',
            'region_factors' => ['east' => '0.2000', 'west' => '0.1000'],
            'condition_factors' => ['accident_none' => '0.0000', 'paint_bumper' => '-0.2000'],
        ])->assertRedirect();

        $this->assertDatabaseHas('car_make_valuation_settings', ['make_id' => $make->make_id, 'taqdeer_discount' => 0.2500]);
        $this->assertDatabaseHas('car_make_region_factors', ['make_id' => $make->make_id, 'region_code' => 'east', 'factor' => 0.2000]);
        $this->assertDatabaseHas('car_make_condition_factors', ['make_id' => $make->make_id, 'condition_code' => 'paint_bumper', 'factor' => -0.2000]);

        $this->actingAs($user)->post('/admin/car-models', [
            'make_id' => $make->make_id,
            'name_en' => 'Camry',
            'name_ar' => '?????',
            'class' => 'SE',
            'taqdeer_discount' => '10',
            'is_active' => '1',
        ])->assertRedirect();

        $model = DB::table('car_models')->where('name_en', 'Camry')->where('make_id', $make->make_id)->first();
        $this->assertNotNull($model);
        $this->assertTrue(Str::isUuid((string) $model->model_id));

        $this->actingAs($user)->post('/admin/car-models/'.$model->model_id.'/alternative-names', [
            'locale' => 'ar',
            'name' => '????',
        ])->assertRedirect();
        $this->assertDatabaseHas('car_model_alternative_names', ['model_id' => $model->model_id, 'locale' => 'ar', 'name' => '????']);

        $this->actingAs($user)->post('/admin/car-variants', [
            'model_id' => $model->model_id,
            'year_from' => '2018',
            'year_to' => '2020',
            'engine' => '2.5L',
            'trim' => 'SE',
            'is_active' => '1',
        ])->assertRedirect();

        $variant = DB::table('car_variants')->where('model_id', $model->model_id)->first();
        $this->assertNotNull($variant);
        $this->assertTrue(Str::isUuid((string) $variant->car_id));

        $this->actingAs($user)->post('/admin/car-variants/'.$variant->car_id.'/market-prices', [
            'year' => '2020',
            'price_amount' => '10000.00',
            'currency_code' => 'SAR',
            'priced_at' => '2026-01-01T10:00',
            'source' => 'manual',
        ])->assertRedirect();
        $this->assertDatabaseHas('car_market_prices', ['car_id' => $variant->car_id, 'year' => 2020]);

        $this->actingAs($user)->post('/admin/parts/PN-CAR-1/fitments', [
            'fitment_level' => 'make',
            'make_id' => $make->make_id,
        ])->assertRedirect();
        $this->actingAs($user)->post('/admin/parts/PN-CAR-1/fitments', [
            'fitment_level' => 'model',
            'make_id' => $make->make_id,
            'model_id' => $model->model_id,
        ])->assertRedirect();
        $this->actingAs($user)->post('/admin/parts/PN-CAR-1/fitments', [
            'fitment_level' => 'variant',
            'make_id' => $make->make_id,
            'model_id' => $model->model_id,
            'car_variant_id' => $variant->car_id,
        ])->assertRedirect();

        $this->assertDatabaseHas('part_fitments', ['part_number' => 'PN-CAR-1', 'fitment_level' => 'make', 'make_id' => $make->make_id]);
        $this->assertDatabaseHas('part_fitments', ['part_number' => 'PN-CAR-1', 'fitment_level' => 'model', 'model_id' => $model->model_id]);
        $this->assertDatabaseHas('part_fitments', ['part_number' => 'PN-CAR-1', 'fitment_level' => 'variant', 'car_variant_id' => $variant->car_id]);
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-CAR-1', 'action' => 'car.linked']);

        $this->actingAs($user)->get('/admin/parts/PN-CAR-1/fitments')
            ->assertOk()
            ->assertSee('Toyota')
            ->assertSee('Camry')
            ->assertSee('variant');

        $fitmentId = (int) DB::table('part_fitments')->where('part_number', 'PN-CAR-1')->where('fitment_level', 'make')->value('id');
        $this->actingAs($user)->delete('/admin/parts/PN-CAR-1/fitments/'.$fitmentId)->assertRedirect();
        $this->assertDatabaseMissing('part_fitments', ['id' => $fitmentId]);
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-CAR-1', 'action' => 'car.unlinked']);
    }
}
