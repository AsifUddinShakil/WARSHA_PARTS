<?php

namespace Tests\Feature;

use App\Models\Qa\QaTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class QaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toDateTimeString();
        DB::table('country_policies')->insert(['code' => 'SA', 'name_en' => 'Saudi Arabia', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('users')->insert(['email' => 'actor@warshaplus.com', 'name_en' => 'Actor', 'is_active' => 1, 'org_id' => '1', 'created_at' => $now, 'updated_at' => $now]);

        foreach ([
            'qa.dashboard.read', 'qa.logs.read', 'qa.cases.read', 'qa.cases.create',
            'qa.cases.update', 'qa.cases.delete', 'qa.runs.create', 'qa.tickets.create',
        ] as $key) {
            DB::table('api_services')->insert(['service_key' => $key, 'service_name' => $key, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('subscriptions')->insert(['account' => 'actor@warshaplus.com', 'service_key' => $key, 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'actor@warshaplus.com',
        ]);
    }

    public function test_case_creation_allocates_transactional_case_number_and_logs(): void
    {
        $first = $this->postJson('/api/qa/cases', [
            'product' => 'Parts',
            'view' => 'Catalog - Parts - List',
            'test' => 'Filter by make',
            'priority' => 'H',
            'case_no' => 'FORGED',
            'created_by' => 'spoof@example.com',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['case_no', 'created_by']]);

        $case = $this->postJson('/api/qa/cases', [
            'product' => 'Parts',
            'view' => 'Catalog - Parts - List',
            'test' => 'Filter by make',
            'priority' => 'H',
        ])->assertCreated()
            ->assertJsonPath('status', 201)
            ->assertJsonPath('data.view_path.0', 'Catalog')
            ->assertJsonPath('data.view_path.2', 'List')
            ->assertJsonPath('data.created_by', 'actor@warshaplus.com');

        $this->assertMatchesRegularExpression('/^CASE-\d{8}-PAR-001$/', (string) $case->json('data.case_no'));

        $second = $this->postJson('/api/qa/cases', [
            'product' => 'Parts',
            'view' => 'Catalog - Details',
            'test' => 'Open card',
        ])->assertCreated();

        $this->assertMatchesRegularExpression('/^CASE-\d{8}-PAR-002$/', (string) $second->json('data.case_no'));
        $this->assertDatabaseHas('qa_test_logs', ['method' => 'addTestCase', 'account' => 'actor@warshaplus.com']);

        $id = $case->json('data.test_id');
        $this->assertTrue(Str::isUuid($id));

        $this->getJson('/api/qa/cases')->assertOk()
            ->assertJsonStructure(['status', 'message', 'data', 'meta' => ['total']])
            ->assertJsonPath('meta.total', 2);

        $this->putJson('/api/qa/cases/'.$id, ['test' => 'Filter by model', 'view' => 'Catalog - Parts - Grid'])
            ->assertOk()
            ->assertJsonPath('data.test', 'Filter by model')
            ->assertJsonPath('data.view_path.1', 'Parts');
    }

    public function test_runs_tickets_resolve_number_dashboard_logs_and_delete(): void
    {
        $caseId = $this->postJson('/api/qa/cases', [
            'product' => 'Cars',
            'view' => 'Makes - List',
            'test' => 'Search makes',
        ])->json('data.test_id');

        $this->postJson('/api/qa/cases/'.$caseId.'/runs', [
            'is_passed' => true,
            'remark' => 'Verified',
        ])->assertCreated()
            ->assertJsonPath('data.is_passed', true)
            ->assertJsonPath('data.tester', 'actor@warshaplus.com');

        $this->postJson('/api/qa/cases/'.$caseId.'/tickets', [
            'url' => 'https://tickets.example.com/1',
            'provider' => 'clickup',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['provider']]);

        $this->postJson('/api/qa/cases/'.$caseId.'/tickets', [
            'url' => 'https://tickets.example.com/1',
        ])->assertCreated()
            ->assertJsonPath('data.provider', 'local')
            ->assertJsonPath('data.created_by', 'actor@warshaplus.com');

        $this->getJson('/api/qa/cases/'.$caseId)->assertOk()
            ->assertJsonPath('data.runs_count', 1)
            ->assertJsonPath('data.passed_runs_count', 1)
            ->assertJsonPath('data.tickets.0.url', 'https://tickets.example.com/1');

        $this->getJson('/api/qa/dashboard')->assertOk()
            ->assertJsonPath('data.total_cases', 1)
            ->assertJsonPath('data.total_runs', 1)
            ->assertJsonPath('data.products.0.name', 'Cars')
            ->assertJsonPath('data.products.0.views.Makes.children.List.cases.0.test', 'Search makes');

        $this->getJson('/api/qa/logs?method=addTest')->assertOk()
            ->assertJsonPath('data.0.method', 'addTest')
            ->assertJsonPath('data.0.account', 'actor@warshaplus.com');

        $this->deleteJson('/api/qa/cases/'.$caseId)->assertOk()->assertJsonPath('status', 200);
        $this->assertDatabaseMissing('qa_test_cases', ['test_id' => $caseId]);
        $this->assertDatabaseMissing('qa_test_runs', ['test_id' => $caseId]);
        $this->assertDatabaseMissing('qa_tickets', ['test_id' => $caseId]);
    }

    public function test_resolve_number_fills_missing_case_no_and_envelopes(): void
    {
        $case = QaTestCase::query()->create([
            'case_no' => null,
            'product' => 'Catalog',
            'view' => 'Parts',
            'test' => 'Legacy row',
            'created_by' => 'actor@warshaplus.com',
        ]);
        $caseId = $case->test_id;

        $this->postJson('/api/qa/cases/'.$caseId.'/resolve-number')
            ->assertOk()
            ->assertJsonPath('data.case_no', 'CASE-'.now()->format('Ymd').'-CAT-001');

        $this->postJson('/api/qa/cases', ['product' => 'Parts'])
            ->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['data' => ['view', 'test']]);

        $this->postJson('/api/qa/cases/'.$caseId.'/runs', ['is_passed' => true, 'tester' => 'spoof@example.com'])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['tester']]);

        $this->getJson('/api/qa/cases/does-not-exist')
            ->assertNotFound()
            ->assertJsonPath('status', 404)
            ->assertJsonPath('message', 'Resource not found');
    }
}
