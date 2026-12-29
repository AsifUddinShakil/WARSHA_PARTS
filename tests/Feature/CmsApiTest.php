<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CmsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toDateTimeString();
        DB::table('country_policies')->insert(['code' => 'SA', 'name_en' => 'Saudi Arabia', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('users')->insert(['email' => 'actor@warshaplus.com', 'name_en' => 'Actor', 'is_active' => 1, 'org_id' => '1', 'created_at' => $now, 'updated_at' => $now]);

        foreach (['cms.read', 'cms.create', 'cms.update', 'cms.delete', 'cms.data.write', 'cms.audit.read'] as $key) {
            DB::table('api_services')->insert(['service_key' => $key, 'service_name' => $key, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('subscriptions')->insert(['account' => 'actor@warshaplus.com', 'service_key' => $key, 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'actor@warshaplus.com',
        ]);
    }

    public function test_full_hierarchy_tree_and_server_actor(): void
    {
        $product = $this->postJson('/api/cms/products', [
            'name_en' => 'Parts Catalog',
            'name_ar' => 'كتالوج القطع',
        ])->assertCreated()->assertJsonPath('data.created_by', 'actor@warshaplus.com')->json('data.product_id');
        $this->assertTrue(Str::isUuid($product));

        $page = $this->postJson('/api/cms/pages', [
            'product_id' => $product,
            'name_en' => 'Landing',
        ])->assertCreated()->json('data.page_id');

        $sectionA = $this->postJson('/api/cms/sections', [
            'page_id' => $page,
            'name_en' => 'Hero',
            'position' => 0,
        ])->assertCreated()->json('data.section_id');

        $sectionB = $this->postJson('/api/cms/sections', [
            'page_id' => $page,
            'name_en' => 'Footer',
            'position' => 1,
        ])->assertCreated()->json('data.section_id');

        $template = $this->postJson('/api/cms/templates', [
            'section_id' => $sectionA,
            'name_en' => 'Banner',
            'required_items' => ['title', 'image'],
        ])->assertCreated()->assertJsonPath('data.required_items', ['title', 'image'])->json('data.template_id');

        $this->getJson('/api/cms/tree')->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.0.product_id', $product)
            ->assertJsonPath('data.0.pages.0.sections.0.templates.0.template_id', $template);

        $this->postJson('/api/cms/pages/'.$page.'/reorder-sections', [
            'section_ids' => [$sectionB, $sectionA],
        ])->assertOk()->assertJsonPath('data.section_ids.0', $sectionB);

        $this->assertDatabaseHas('cms_sections', ['section_id' => $sectionB, 'position' => 0]);
        $this->assertDatabaseHas('cms_sections', ['section_id' => $sectionA, 'position' => 1]);
    }

    public function test_template_data_versioning_required_items_and_audit(): void
    {
        $product = $this->postJson('/api/cms/products', ['name_en' => 'Store'])->json('data.product_id');
        $page = $this->postJson('/api/cms/pages', ['product_id' => $product, 'name_en' => 'Home'])->json('data.page_id');
        $section = $this->postJson('/api/cms/sections', ['page_id' => $page, 'name_en' => 'Top'])->json('data.section_id');
        $template = $this->postJson('/api/cms/templates', [
            'section_id' => $section,
            'name_en' => 'Card',
            'required_items' => ['title'],
        ])->json('data.template_id');

        $this->postJson('/api/cms/templates/'.$template.'/data', ['present_data' => ['body' => 'no title']])
            ->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonStructure(['data' => ['present_data']]);

        $first = $this->postJson('/api/cms/templates/'.$template.'/data', [
            'present_data' => ['title' => 'First'],
        ])->assertCreated()
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.created_by', 'actor@warshaplus.com')
            ->assertJsonPath('data.previous_data', null);

        $second = $this->postJson('/api/cms/templates/'.$template.'/data', [
            'present_data_json' => '{"title":"Second"}',
        ])->assertCreated()
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.previous_data.title', 'First')
            ->assertJsonPath('data.present_data.title', 'Second');

        $this->assertNotSame($first->json('data.data_id'), $second->json('data.data_id'));

        $this->getJson('/api/cms/audit-logs?entity=template_data')
            ->assertOk()
            ->assertJsonPath('data.0.action', 'template_data.save')
            ->assertJsonPath('data.0.actor', 'actor@warshaplus.com');
    }

    public function test_child_delete_protection_and_validation_envelope(): void
    {
        $product = $this->postJson('/api/cms/products', ['name_en' => 'Auto'])->json('data.product_id');
        $page = $this->postJson('/api/cms/pages', ['product_id' => $product, 'name_en' => 'Index'])->json('data.page_id');

        $this->deleteJson('/api/cms/products/'.$product)
            ->assertStatus(409)
            ->assertJsonPath('status', 409)
            ->assertJsonPath('data.child_count', 1);

        $this->deleteJson('/api/cms/pages/'.$page)->assertOk();
        $this->deleteJson('/api/cms/products/'.$product)->assertOk();

        $this->assertDatabaseMissing('cms_products', ['product_id' => $product]);
        $this->assertDatabaseHas('cms_audit_logs', ['entity' => 'product', 'entity_id' => $product, 'action' => 'product.delete']);

        $this->postJson('/api/cms/pages', ['name_en' => 'No Product'])
            ->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['data' => ['product_id']]);

        $this->postJson('/api/cms/products', ['name_en' => 'Spoof', 'created_by' => 'spoof@example.com'])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['created_by']]);
    }

    public function test_rejects_foreign_sections_in_reorder_and_unknown_nodes(): void
    {
        $product = $this->postJson('/api/cms/products', ['name_en' => 'Store'])->json('data.product_id');
        $pageA = $this->postJson('/api/cms/pages', ['product_id' => $product, 'name_en' => 'A'])->json('data.page_id');
        $pageB = $this->postJson('/api/cms/pages', ['product_id' => $product, 'name_en' => 'B'])->json('data.page_id');
        $foreignSection = $this->postJson('/api/cms/sections', ['page_id' => $pageB, 'name_en' => 'B Section'])->json('data.section_id');

        $this->postJson('/api/cms/pages/'.$pageA.'/reorder-sections', ['section_ids' => [$foreignSection]])
            ->assertStatus(422)
            ->assertJsonPath('status', 422);

        $this->getJson('/api/cms/pages/'.$pageA.'/missing')
            ->assertNotFound()
            ->assertJsonPath('status', 404);
    }
}
