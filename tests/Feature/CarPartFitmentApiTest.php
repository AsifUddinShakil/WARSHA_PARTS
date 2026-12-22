<?php

namespace Tests\Feature;

use App\Models\CarMake;
use App\Models\CarModel;
use App\Models\CarVariant;
use App\Models\Part;
use App\Models\PartLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CarPartFitmentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toDateTimeString();
        DB::table('country_policies')->insert(['code' => 'SA', 'name_en' => 'Saudi Arabia', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('users')->insert(['email' => 'actor@warshaplus.com', 'name_en' => 'Actor', 'is_active' => 1, 'org_id' => '1', 'created_at' => $now, 'updated_at' => $now]);

        foreach ([
            'parts.fitments.read', 'parts.fitments.create',
            'parts.actions.read',
        ] as $key) {
            DB::table('api_services')->insert(['service_key' => $key, 'service_name' => $key, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('subscriptions')->insert(['account' => 'actor@warshaplus.com', 'service_key' => $key, 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'actor@warshaplus.com',
            'Accept' => 'application/json',
        ]);
    }

    public function test_can_link_part_to_make_model_and_variant_with_logs_and_uniqueness(): void
    {
        $part = Part::query()->create([
            'part_number' => 'PN-100',
            'name_en' => 'Brake Pad',
            'is_active' => true,
            'created_by' => 'actor@warshaplus.com',
        ]);

        $make = CarMake::query()->create(['name_en' => 'Toyota', 'is_active' => true, 'created_by' => 'actor@warshaplus.com']);
        $model = CarModel::query()->create(['make_id' => $make->make_id, 'name_en' => 'Camry', 'is_active' => true, 'created_by' => 'actor@warshaplus.com']);
        $variant = CarVariant::query()->create(['model_id' => $model->model_id, 'year_from' => 2018, 'year_to' => 2020, 'is_active' => true, 'created_by' => 'actor@warshaplus.com']);

        $makeRes = $this->postJson("/api/parts/{$part->part_number}/fitments", [
            'fitment_level' => 'make',
            'make_id' => $make->make_id,
        ]);
        $makeRes->assertCreated()->assertJsonPath('status', 201)->assertJsonPath('data.fitment_level', 'make')->assertJsonPath('data.make_id', $make->make_id);

        $modelRes = $this->postJson("/api/parts/{$part->part_number}/fitments", [
            'fitment_level' => 'model',
            'make_id' => $make->make_id,
            'model_id' => $model->model_id,
        ]);
        $modelRes->assertCreated()->assertJsonPath('data.fitment_level', 'model')->assertJsonPath('data.model_id', $model->model_id);

        $variantRes = $this->postJson("/api/parts/{$part->part_number}/fitments", [
            'fitment_level' => 'variant',
            'make_id' => $make->make_id,
            'model_id' => $model->model_id,
            'car_variant_id' => $variant->car_id,
        ]);
        $variantRes->assertCreated()->assertJsonPath('data.fitment_level', 'variant')->assertJsonPath('data.car_variant_id', $variant->car_id);

        // duplicate blocked
        $dup = $this->postJson("/api/parts/{$part->part_number}/fitments", [
            'fitment_level' => 'make',
            'make_id' => $make->make_id,
        ]);
        $dup->assertStatus(422)->assertJsonPath('status', 422);

        $list = $this->getJson("/api/parts/{$part->part_number}/fitments");
        $list->assertOk()->assertJsonCount(3, 'data');

        $this->assertSame(3, PartLog::query()->where('part_number', $part->part_number)->where('action', 'car.linked')->count());
    }

    public function test_rejects_mismatched_hierarchy_and_can_unlink(): void
    {
        $part = Part::query()->create(['part_number' => 'PN-200', 'name_en' => 'Filter', 'is_active' => true, 'created_by' => 'actor@warshaplus.com']);
        $makeA = CarMake::query()->create(['name_en' => 'Toyota', 'is_active' => true]);
        $makeB = CarMake::query()->create(['name_en' => 'Honda', 'is_active' => true]);
        $modelB = CarModel::query()->create(['make_id' => $makeB->make_id, 'name_en' => 'Civic', 'is_active' => true]);

        $bad = $this->postJson("/api/parts/{$part->part_number}/fitments", [
            'fitment_level' => 'model',
            'make_id' => $makeA->make_id,
            'model_id' => $modelB->model_id,
        ]);
        $bad->assertStatus(422)->assertJsonPath('status', 422);

        $ok = $this->postJson("/api/parts/{$part->part_number}/fitments", [
            'fitment_level' => 'make',
            'make_id' => $makeA->make_id,
        ]);
        $ok->assertCreated();
        $fitmentId = $ok->json('data.id');

        $del = $this->deleteJson("/api/parts/{$part->part_number}/fitments/{$fitmentId}");
        $del->assertOk()->assertJsonPath('status', 200);

        $this->assertDatabaseMissing('part_fitments', ['id' => $fitmentId]);
        $this->assertDatabaseHas('part_logs', ['part_number' => $part->part_number, 'action' => 'car.unlinked']);
    }
}
