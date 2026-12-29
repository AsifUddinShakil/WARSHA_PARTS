<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\PartPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PartPricePanelTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $now = now()->toDateTimeString();
        $id = DB::table('users')->insertGetId([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'name_en' => 'Test User',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $roleId = DB::table('roles')->insertGetId([
            'code' => 'super_admin',
            'name' => 'Super Admin',
            'description' => null,
            'priority' => 500,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('account_roles')->insert([
            'email' => 'admin@example.com',
            'role_id' => $roleId,
            'is_active' => 1,
            'assigned_by' => 'test',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return User::query()->findOrFail($id);
    }

    public function test_price_create_page_renders(): void
    {
        $this->actingAs($this->adminUser())
            ->get('/admin/part-prices/create')
            ->assertOk()
            ->assertSee('Add part price')
            ->assertSee('Check part')
            ->assertSee('New part details');
    }

    public function test_existing_part_gets_price_only(): void
    {
        $user = $this->adminUser();
        Part::query()->create([
            'part_number' => 'PN-EXIST',
            'name_en' => 'Existing Part',
            'is_active' => true,
            'created_by' => $user->email,
        ]);

        $this->actingAs($user)
            ->post('/admin/part-prices', [
                'part_number' => 'PN-EXIST',
                'price_amount' => '99.50',
                'currency_code' => 'SAR',
                'effective_date' => '2026-12-29',
                'source' => 'manual',
            ])
            ->assertRedirect(route('panel.parts.prices.index', 'PN-EXIST'));

        $this->assertDatabaseCount('parts', 1);
        $this->assertDatabaseHas('part_prices', [
            'part_number' => 'PN-EXIST',
            'price_amount' => 99.50,
            'currency_code' => 'SAR',
            'source' => 'manual',
        ]);
    }

    public function test_missing_part_creates_part_and_price_together(): void
    {
        $this->actingAs($this->adminUser())
            ->post('/admin/part-prices', [
                'part_number' => 'PN-NEW-1',
                'price_amount' => '250.00',
                'currency_code' => 'sar',
                'effective_date' => '2026-12-29',
                'source' => 'manual',
                'create_part' => '1',
                'name_en' => 'New Brake Pad',
                'name_ar' => 'Arabic name',
                'origin' => 'OEM',
                'is_active' => '1',
            ])
            ->assertRedirect(route('panel.parts.prices.index', 'PN-NEW-1'));

        $this->assertDatabaseHas('parts', [
            'part_number' => 'PN-NEW-1',
            'name_en' => 'New Brake Pad',
            'origin' => 'OEM',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('part_prices', [
            'part_number' => 'PN-NEW-1',
            'price_amount' => 250.00,
            'currency_code' => 'SAR',
        ]);
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-NEW-1', 'action' => 'part.created']);
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-NEW-1', 'action' => 'price.created']);
    }

    public function test_missing_part_without_name_is_rejected(): void
    {
        $this->actingAs($this->adminUser())
            ->from('/admin/part-prices/create')
            ->post('/admin/part-prices', [
                'part_number' => 'PN-NO-NAME',
                'price_amount' => '10.00',
                'currency_code' => 'SAR',
                'effective_date' => '2026-12-29',
                'create_part' => '1',
            ])
            ->assertRedirect('/admin/part-prices/create')
            ->assertSessionHasErrors('name_en');

        $this->assertDatabaseMissing('parts', ['part_number' => 'PN-NO-NAME']);
        $this->assertDatabaseCount('part_prices', 0);
    }

    public function test_duplicate_effective_date_is_rejected(): void
    {
        $user = $this->adminUser();
        Part::query()->create([
            'part_number' => 'PN-DUP',
            'name_en' => 'Dup Part',
            'is_active' => true,
            'created_by' => $user->email,
        ]);
        PartPrice::query()->create([
            'part_number' => 'PN-DUP',
            'price_amount' => 10,
            'currency_code' => 'SAR',
            'effective_date' => '2026-12-29',
            'created_at' => now(),
        ]);

        $this->actingAs($user)
            ->from('/admin/part-prices/create')
            ->post('/admin/part-prices', [
                'part_number' => 'PN-DUP',
                'price_amount' => '20.00',
                'currency_code' => 'SAR',
                'effective_date' => '2026-12-29',
            ])
            ->assertRedirect('/admin/part-prices/create')
            ->assertSessionHasErrors('effective_date');

        $this->assertDatabaseCount('part_prices', 1);
    }

    public function test_lookup_reports_existing_part(): void
    {
        $user = $this->adminUser();
        Part::query()->create([
            'part_number' => 'PN-LOOK',
            'name_en' => 'Lookup Part',
            'is_active' => true,
            'created_by' => $user->email,
        ]);

        $this->actingAs($user)
            ->getJson('/admin/part-prices/lookup?part_number=PN-LOOK')
            ->assertOk()
            ->assertJson(['found' => true, 'part' => ['part_number' => 'PN-LOOK', 'name_en' => 'Lookup Part']]);

        $this->actingAs($user)
            ->getJson('/admin/part-prices/lookup?part_number=PN-MISSING')
            ->assertOk()
            ->assertJson(['found' => false]);
    }
}
