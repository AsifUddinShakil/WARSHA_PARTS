<?php

namespace Tests\Feature;

use App\Models\CarMake;
use App\Models\CarMakeConditionFactor;
use App\Models\CarMakeRegionFactor;
use App\Models\CarMarketPrice;
use App\Models\CarModel;
use App\Models\CarVariant;
use App\Models\ScbTransaction;
use App\Models\ScbUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CarMarketPriceQuoteApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toDateTimeString();
        DB::table('country_policies')->insert(['code' => 'SA', 'name_en' => 'Saudi Arabia', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('users')->insert(['email' => 'actor@warshaplus.com', 'name_en' => 'Actor', 'is_active' => 1, 'org_id' => '1', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('api_services')->insert(['service_key' => 'car-market-prices.quote', 'service_name' => 'Quote Car Market Price', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('subscriptions')->insert(['account' => 'actor@warshaplus.com', 'service_key' => 'car-market-prices.quote', 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'actor@warshaplus.com',
            'Accept' => 'application/json',
        ]);
    }

    public function test_quote_returns_legacy_calculated_price_and_records_side_effects(): void
    {
        $make = CarMake::query()->create(['name_en' => 'Toyota', 'is_active' => true]);
        $model = CarModel::query()->create(['make_id' => $make->make_id, 'name_en' => 'Camry', 'is_active' => true]);
        $variant = CarVariant::query()->create(['model_id' => $model->model_id, 'is_active' => true]);

        CarMakeConditionFactor::query()->create(['make_id' => $make->make_id, 'condition_code' => 'accident_none', 'factor' => 0.0]);
        CarMakeRegionFactor::query()->create(['make_id' => $make->make_id, 'region_code' => 'east', 'factor' => 0.2]);
        CarMarketPrice::query()->create([
            'car_id' => $variant->car_id,
            'year' => 2024,
            'price_amount' => 10000,
            'currency_code' => 'SAR',
            'priced_at' => '2026-01-01 10:00:00',
            'created_at' => now(),
        ]);
        ScbUser::query()->create(['email' => 'buyer@example.com', 'quota_pricing' => 2, 'is_active' => true]);

        $response = $this->postJson('/api/car-prices/quote', [
            'Account' => 'buyer@example.com',
            'Car_Id' => $variant->car_id,
            'Year' => 2024,
            'condAccident' => 'condAccidentNone',
            'condMilage' => 'condMilageU10',
            'condStatus' => 'condBodyNew',
            'region' => 'E',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.0.car', $variant->car_id)
            ->assertJsonPath('data.0.carMake', 'Toyota')
            ->assertJsonPath('data.0.carModel', 'Camry')
            ->assertJsonPath('data.0.condAccident', 'condAccidentNone')
            ->assertJsonPath('data.0.condMileage', 'condMilageU10')
            ->assertJsonPath('data.0.condStatus', 'condBodyNew')
            ->assertJsonPath('data.0.region', 'E')
            ->assertJsonPath('data.0.Year', 2024)
            ->assertJsonPath('data.0.Price', '13,500.00');

        $this->assertDatabaseHas('scb_users', ['email' => 'buyer@example.com', 'quota_pricing' => 1]);
        $this->assertDatabaseCount('scb_transactions', 1);

        $tx = ScbTransaction::query()->first();
        $this->assertSame('buyer@example.com', $tx->email);
        $this->assertSame('Pricing', $tx->type);
        $this->assertSame('13,500.00', $tx->price);
        $this->assertStringContainsString($variant->car_id, (string) $tx->remark);
        $this->assertStringContainsString('condAccidentNone|condMilageU10|condBodyNew|E|2024', (string) $tx->remark);
    }

    public function test_quote_fails_with_no_balance_and_does_not_mutate_quota_or_create_transaction(): void
    {
        ScbUser::query()->create(['email' => 'buyer@example.com', 'quota_pricing' => 0, 'is_active' => true]);

        $response = $this->postJson('/api/car-prices/quote', [
            'Account' => 'buyer@example.com',
            'Car_Id' => 'missing-car',
            'condAccident' => 'condAccidentNone',
            'condMilage' => 'condMilageU10',
            'condStatus' => 'condBodyNew',
            'region' => 'E',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'No Balance...')
            ->assertJsonPath('data.Account.0', 'No Balance...');

        $this->assertDatabaseHas('scb_users', ['email' => 'buyer@example.com', 'quota_pricing' => 0]);
        $this->assertDatabaseCount('scb_transactions', 0);
    }

    public function test_quote_fails_with_car_not_found_but_keeps_legacy_side_effects(): void
    {
        ScbUser::query()->create(['email' => 'buyer@example.com', 'quota_pricing' => 2, 'is_active' => true]);

        $response = $this->postJson('/api/car-prices/quote', [
            'Account' => 'buyer@example.com',
            'Car_Id' => 'missing-car',
            'condAccident' => 'condAccidentNone',
            'condMilage' => 'condMilageU10',
            'condStatus' => 'condBodyNew',
            'region' => 'E',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Car Not Found...')
            ->assertJsonPath('data.Car_Id.0', 'Car Not Found...');

        $this->assertDatabaseHas('scb_users', ['email' => 'buyer@example.com', 'quota_pricing' => 1]);
        $this->assertDatabaseCount('scb_transactions', 1);
    }

    public function test_quote_uses_legacy_else_factors_when_condition_keys_are_unknown(): void
    {
        $make = CarMake::query()->create(['name_en' => 'Nissan', 'is_active' => true]);
        $model = CarModel::query()->create(['make_id' => $make->make_id, 'name_en' => 'Altima', 'is_active' => true]);
        $variant = CarVariant::query()->create(['model_id' => $model->model_id, 'is_active' => true]);

        CarMakeConditionFactor::query()->create(['make_id' => $make->make_id, 'condition_code' => 'paint_bumper', 'factor' => -0.1]);
        CarMarketPrice::query()->create([
            'car_id' => $variant->car_id,
            'year' => 2020,
            'price_amount' => 10000,
            'currency_code' => 'SAR',
            'priced_at' => '2026-01-01 10:00:00',
            'created_at' => now(),
        ]);
        ScbUser::query()->create(['email' => 'buyer@example.com', 'quota_pricing' => 1, 'is_active' => true]);

        $response = $this->postJson('/api/car-prices/quote', [
            'Account' => 'buyer@example.com',
            'Car_Id' => $variant->car_id,
            'Year' => 2020,
            'condAccident' => 'unexpected_accident_key', // else => paint_bumper
            'condMilage' => 'unexpected_mileage', // else => -0.5
            'condStatus' => 'unexpected_status', // else => -0.15
            'region' => 'UNKNOWN', // maps to UNKNOWN code, no factor => 0
        ]);

        $response->assertOk();
        // 10000 * (1 + (-0.1) + (-0.5) + (-0.15) + 0) = 10000 * 0.25 = 2500.00
        $response->assertJsonPath('data.0.Price', '2,500.00');
    }
}
