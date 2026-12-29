<?php

namespace Tests\Feature;

use App\Models\Blog\BlogPost;

class BlogPanelTest extends ContentQaPanelTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/blog')->assertRedirect('/admin/login');
    }

    public function test_index_and_create_render_in_english_and_arabic(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->get('/admin/blog')
            ->assertOk()
            ->assertSee('Blog posts')
            ->assertSee('dir="ltr"', false)
            ->assertSee('Content &amp; QA', false)
            ->assertSee('href="'.route('panel.blog.index').'"', false)
            ->assertSee('href="'.route('panel.cms.index').'"', false)
            ->assertSee('href="'.route('panel.qa.logs').'"', false)
            ->assertSee('href="'.route('panel.monitoring.index').'"', false);

        $this->actingAs($user)->get('/admin/blog/create')
            ->assertOk()
            ->assertSee('Create blog post');

        $this->actingAs($user)->get('/admin/blog?lang=ar')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee('المدونة')
            ->assertSee('المحتوى والجودة');
    }

    public function test_create_update_and_delete_use_panel_actor_and_validation_rules(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->from('/admin/blog/create')->post('/admin/blog', [
            'created_by' => 'spoof@example.com',
            'title' => 'Oil Filter Guide',
            'content' => 'Body',
        ])->assertSessionHasErrors('created_by');

        $this->actingAs($user)->post('/admin/blog', [
            'title' => 'Oil Filter Guide',
            'content' => 'Body',
            'images' => ['https://example.com/1.jpg'],
        ])->assertRedirect();

        $post = BlogPost::query()->firstOrFail();
        $this->assertSame('oil-filter-guide', $post->permalink);
        $this->assertSame($user->email, $post->created_by);
        $this->assertDatabaseCount('blog_images', 1);

        $this->actingAs($user)->get('/admin/blog/'.$post->blog_id.'/edit')
            ->assertOk()
            ->assertSee('Oil Filter Guide')
            ->assertSee('Add blog');

        $this->actingAs($user)->patch('/admin/blog/'.$post->blog_id, [
            'title' => 'Oil Filter Guide Updated',
            'images' => ['https://example.com/2.jpg'],
        ])->assertRedirect();

        $this->assertSame($user->email, $post->fresh()->updated_by);
        $this->assertDatabaseHas('blog_images', ['url' => 'https://example.com/2.jpg']);
        $this->assertDatabaseCount('blog_images', 1);

        $this->actingAs($user)->delete('/admin/blog/'.$post->blog_id)
            ->assertRedirect(route('panel.blog.index'));

        $this->assertDatabaseMissing('blog_posts', ['blog_id' => $post->blog_id]);
        $this->assertDatabaseCount('blog_images', 0);
    }
}
