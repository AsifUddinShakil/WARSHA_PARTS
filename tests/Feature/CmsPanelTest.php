<?php

namespace Tests\Feature;

use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsSection;
use App\Models\Cms\CmsTemplate;
use Illuminate\Support\Str;

class CmsPanelTest extends ContentQaPanelTestCase
{
    public function test_index_renders_hierarchy_and_arabic_switch(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->get('/admin/cms')
            ->assertOk()
            ->assertSee('Create node')
            ->assertSee('Hierarchy');

        $this->actingAs($user)->get('/admin/cms?lang=ar')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee('إدارة المحتوى');
    }

    public function test_node_creation_update_child_protection_and_template_data(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->from('/admin/cms')->post('/admin/cms/products', [
            'name_en' => 'Catalog',
            'name_ar' => 'الكتالوج',
            'created_by' => 'spoof@example.com',
        ])->assertSessionHasErrors('created_by');

        $this->actingAs($user)->post('/admin/cms/products', [
            'name_en' => 'Catalog',
            'name_ar' => 'الكتالوج',
        ])->assertRedirect();

        $product = CmsProduct::query()->firstOrFail();
        $this->assertTrue(Str::isUuid($product->product_id));
        $this->assertSame($user->email, $product->created_by);

        $this->actingAs($user)->post('/admin/cms/pages', [
            'product_id' => $product->product_id,
            'name_en' => 'Home',
        ])->assertRedirect();
        $pageId = CmsPage::query()->value('page_id');

        $this->actingAs($user)->from('/admin/cms')->delete('/admin/cms/products/'.$product->product_id)
            ->assertSessionHasErrors('cms');
        $this->assertDatabaseHas('cms_products', ['product_id' => $product->product_id]);

        $this->actingAs($user)->post('/admin/cms/sections', [
            'page_id' => $pageId,
            'name_en' => 'Hero',
            'position' => 0,
        ])->assertRedirect();
        $sectionId = CmsSection::query()->value('section_id');

        $this->actingAs($user)->post('/admin/cms/templates', [
            'section_id' => $sectionId,
            'name_en' => 'Banner',
            'required_items' => 'title, image',
        ])->assertRedirect();
        $template = CmsTemplate::query()->firstOrFail();
        $this->assertSame(['title', 'image'], $template->required_items);

        $this->actingAs($user)->patch('/admin/cms/templates/'.$template->template_id, [
            'name_en' => 'Banner Updated',
        ])->assertRedirect();
        $this->assertSame('Banner Updated', $template->fresh()->name_en);
        $this->assertSame($user->email, $template->fresh()->updated_by);

        $this->actingAs($user)->from('/admin/cms')->post('/admin/cms/templates/'.$template->template_id.'/data', [
            'present_data' => ['body' => 'missing title'],
        ])->assertSessionHasErrors('present_data');

        $this->actingAs($user)->post('/admin/cms/templates/'.$template->template_id.'/data', [
            'present_data' => ['title' => 'First', 'image' => 'a.jpg'],
        ])->assertRedirect();

        $this->assertDatabaseHas('cms_template_data', [
            'template_id' => $template->template_id,
            'version' => 1,
            'created_by' => $user->email,
        ]);
        $this->assertDatabaseHas('cms_audit_logs', ['action' => 'template_data.save', 'actor' => $user->email]);

        $this->actingAs($user)->get('/admin/cms')->assertOk()->assertSee('Banner Updated');
    }
}
