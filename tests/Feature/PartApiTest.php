<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PartApiTest extends TestCase
{
    use RefreshDatabase;

    private string $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toDateTimeString();
        $this->categoryId = (string) Str::uuid();

        DB::table('country_policies')->insert(['code' => 'SA', 'name_en' => 'Saudi Arabia', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('users')->insert(['email' => 'actor@warshaplus.com', 'name_en' => 'Actor', 'is_active' => 1, 'org_id' => '1', 'created_at' => $now, 'updated_at' => $now]);

        foreach ([
            'part-cards.list', 'part-cards.create', 'part-cards.show', 'part-cards.update', 'part-cards.delete', 'part-cards.parts.list',
            'parts.list', 'parts.create', 'parts.show', 'parts.update', 'parts.delete',
            'part-prices.list', 'part-prices.create', 'part-prices.update', 'part-prices.delete',
            'part-photos.list', 'part-photos.create', 'part-photos.show', 'part-photos.approve', 'part-photos.delete',
            'parts.alternatives.read', 'parts.alternatives.create', 'parts.actions.read',
        ] as $key) {
            DB::table('api_services')->insert(['service_key' => $key, 'service_name' => $key, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('subscriptions')->insert(['account' => 'actor@warshaplus.com', 'service_key' => $key, 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        DB::table('part_categories')->insert(['category_id' => $this->categoryId, 'name_en' => 'Engine', 'name_ar' => '????', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('photo_types')->insert(['photo_code' => 'front', 'name_en' => 'Front', 'name_ar' => '????', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'actor@warshaplus.com',
        ]);
    }

    public function test_part_card_crud_and_delete_protection(): void
    {
        $response = $this->postJson('/api/part-cards', [
            'category_id' => $this->categoryId,
            'is_active' => true,
        ])->assertCreated()->assertJsonPath('data.created_by', 'actor@warshaplus.com');

        $cardId = $response->json('data.card_id');
        $this->assertTrue(Str::isUuid($cardId));

        $this->postJson('/api/parts', [
            'part_number' => 'PN-1',
            'card_id' => $cardId,
            'name_en' => 'Oil Filter',
        ])->assertCreated()->assertJsonPath('data.card_id', $cardId);

        $this->deleteJson('/api/part-cards/'.$cardId)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Card is assigned to 1 parts. Reassign or detach them first.');

        $this->putJson('/api/parts/PN-1', ['card_id' => null, 'name_en' => 'Oil Filter'])->assertOk()->assertJsonPath('data.card_id', null);

        $this->deleteJson('/api/part-cards/'.$cardId)->assertOk();
        $this->assertDatabaseMissing('part_cards', ['card_id' => $cardId]);
    }

    public function test_part_price_uses_server_actor_and_unique_effective_date(): void
    {
        $cardId = (string) Str::uuid();
        DB::table('part_cards')->insert(['card_id' => $cardId, 'category_id' => $this->categoryId, 'is_active' => 1, 'created_by' => 'actor@warshaplus.com', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('parts')->insert(['part_number' => 'PN-2', 'card_id' => $cardId, 'name_en' => 'Filter', 'is_active' => 1, 'created_by' => 'actor@warshaplus.com', 'created_at' => now(), 'updated_at' => now()]);

        $this->postJson('/api/parts/PN-2/prices', [
            'price_amount' => 100,
            'currency_code' => 'SAR',
            'effective_date' => '2026-01-01',
            'source' => 'manual',
            'created_by' => 'hacker@example.com',
        ])->assertCreated()
            ->assertJsonPath('data.created_by', 'actor@warshaplus.com')
            ->assertJsonPath('data.effective_date', '2026-01-01');

        $this->postJson('/api/parts/PN-2/prices', [
            'price_amount' => 120,
            'currency_code' => 'SAR',
            'effective_date' => '2026-01-01',
            'source' => 'manual',
        ])->assertStatus(422);

        $this->assertDatabaseHas('part_prices', [
            'part_number' => 'PN-2',
            'effective_date' => '2026-01-01',
            'created_by' => 'actor@warshaplus.com',
        ]);
    }

    public function test_alternative_links_are_two_way_and_logged(): void
    {
        $now = now()->toDateTimeString();
        foreach ([['PN-10', 'Oil Filter'], ['PN-20', 'Air Filter']] as [$number, $name]) {
            DB::table('parts')->insert([
                'part_number' => $number,
                'name_en' => $name,
                'is_active' => 1,
                'created_by' => 'actor@warshaplus.com',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->postJson('/api/parts/PN-10/alternatives', ['alternative_part_number' => 'PN-20'])
            ->assertCreated()
            ->assertJsonPath('data.part_number', 'PN-20')
            ->assertJsonPath('data.name_en', 'Air Filter');

        $this->assertDatabaseHas('part_alternatives', [
            'part_number_a' => 'PN-10',
            'part_number_b' => 'PN-20',
            'created_by' => 'actor@warshaplus.com',
        ]);

        $this->getJson('/api/parts/PN-20')
            ->assertOk()
            ->assertJsonPath('data.alternatives.0.part_number', 'PN-10')
            ->assertJsonPath('data.alternatives.0.name_en', 'Oil Filter');

        $this->getJson('/api/parts/PN-20/logs')
            ->assertOk()
            ->assertJsonPath('data.0.action', 'alternative.linked')
            ->assertJsonPath('data.0.message', 'Linked alternative part PN-10');

        $this->assertDatabaseHas('part_logs', [
            'part_number' => 'PN-10',
            'action' => 'alternative.linked',
            'actor_email' => 'actor@warshaplus.com',
        ]);
        $this->assertDatabaseHas('part_logs', [
            'part_number' => 'PN-20',
            'action' => 'alternative.linked',
            'actor_email' => 'actor@warshaplus.com',
        ]);

        $this->postJson('/api/parts/PN-20/alternatives', ['alternative_part_number' => 'PN-10'])->assertStatus(422);

        $this->deleteJson('/api/parts/PN-20/alternatives/PN-10')->assertOk();
        $this->assertDatabaseMissing('part_alternatives', ['part_number_a' => 'PN-10', 'part_number_b' => 'PN-20']);
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-10', 'action' => 'alternative.unlinked']);
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-20', 'action' => 'alternative.unlinked']);

        $this->deleteJson('/api/parts/PN-20')->assertOk();
        $this->assertDatabaseHas('part_logs', ['part_number' => 'PN-20', 'action' => 'part.deleted']);
    }

    public function test_price_requires_authenticated_active_actor(): void
    {
        DB::table('parts')->insert(['part_number' => 'PN-3', 'name_en' => 'Brake Pad', 'is_active' => 1, 'created_by' => null, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('users')->insert(['email' => 'inactive@warshaplus.com', 'name_en' => 'Inactive', 'is_active' => 0, 'org_id' => '1', 'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()]);
        DB::table('subscriptions')->insert(['account' => 'inactive@warshaplus.com', 'service_key' => 'part-prices.create', 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'inactive@warshaplus.com',
        ])->postJson('/api/parts/PN-3/prices', [
            'price_amount' => 50,
            'currency_code' => 'SAR',
            'effective_date' => '2026-02-01',
            'source' => 'seed',
        ])->assertStatus(403);

        $this->assertDatabaseCount('part_prices', 0);
    }
}
