<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BlogApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toDateTimeString();
        DB::table('country_policies')->insert(['code' => 'SA', 'name_en' => 'Saudi Arabia', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('users')->insert(['email' => 'actor@warshaplus.com', 'name_en' => 'Actor', 'is_active' => 1, 'org_id' => '1', 'created_at' => $now, 'updated_at' => $now]);

        foreach (['blog.list', 'blog.create', 'blog.show', 'blog.update', 'blog.delete', 'blog.logs.read'] as $key) {
            DB::table('api_services')->insert(['service_key' => $key, 'service_name' => $key, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('subscriptions')->insert(['account' => 'actor@warshaplus.com', 'service_key' => $key, 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->withHeaders([
            'X-Api-Key' => 'test-api-key',
            'X-User-Email' => 'actor@warshaplus.com',
        ]);
    }

    public function test_blog_crud_uses_response_envelope_server_actor_and_transactional_images(): void
    {
        $create = $this->postJson('/api/blog', [
            'title' => 'Oil Filter Guide',
            'content' => 'How to pick a filter.',
            'type' => 'guide',
            'tag' => 'maintenance',
            'images' => ['https://example.com/1.jpg', 'https://example.com/2.jpg'],
        ])->assertCreated()
            ->assertJsonPath('status', 201)
            ->assertJsonPath('data.title', 'Oil Filter Guide')
            ->assertJsonPath('data.permalink', 'oil-filter-guide')
            ->assertJsonPath('data.created_by', 'actor@warshaplus.com')
            ->assertJsonPath('data.images_count', 2);

        $id = $create->json('data.blog_id');
        $this->assertTrue(Str::isUuid($id));

        $this->getJson('/api/blog')->assertOk()
            ->assertJsonStructure(['status', 'message', 'data', 'meta' => ['current_page', 'per_page', 'total']])
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/blog/'.$id)->assertOk()->assertJsonPath('data.permalink', 'oil-filter-guide');

        $this->putJson('/api/blog/'.$id, [
            'title' => 'Oil Filter Guide',
            'permalink' => 'oil-filter-guide',
            'images' => ['https://example.com/3.jpg'],
        ])->assertOk()
            ->assertJsonPath('data.permalink', 'oil-filter-guide')
            ->assertJsonPath('data.updated_by', 'actor@warshaplus.com')
            ->assertJsonPath('data.images_count', 1);

        $this->assertDatabaseCount('blog_images', 1);

        $this->getJson('/api/blog/'.$id.'/logs')->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.0.action', 'Update Blog')
            ->assertJsonPath('data.0.staff', 'actor@warshaplus.com');

        $this->deleteJson('/api/blog/'.$id)->assertOk()->assertJsonPath('status', 200);
        $this->assertDatabaseMissing('blog_posts', ['blog_id' => $id]);
        $this->assertDatabaseCount('blog_images', 0);
        $this->assertDatabaseHas('blog_logs', ['reference_key' => $id, 'action' => 'Delete Blog']);
    }

    public function test_permalink_uniqueness_and_auto_deduplication(): void
    {
        $first = $this->postJson('/api/blog', [
            'title' => 'Brake Pads',
            'content' => 'Body',
            'permalink' => 'brake-pads',
        ])->assertCreated()->json('data.blog_id');

        $this->postJson('/api/blog', [
            'title' => 'Another Post',
            'content' => 'Body',
            'permalink' => 'brake-pads',
        ])->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['data' => ['permalink']]);

        $this->postJson('/api/blog', [
            'title' => 'Brake Pads',
            'content' => 'Body',
        ])->assertCreated()->assertJsonPath('data.permalink', 'brake-pads-2');

        $this->putJson('/api/blog/'.$first, ['permalink' => 'brake-pads-revised'])
            ->assertOk()
            ->assertJsonPath('data.permalink', 'brake-pads-revised');
    }

    public function test_validation_missing_fields_and_unknown_id_use_api_envelope(): void
    {
        $this->postJson('/api/blog', ['title' => 'Missing content'])
            ->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['data' => ['content']]);

        $this->postJson('/api/blog', ['title' => 'Spoof', 'content' => 'Body', 'created_by' => 'spoof@example.com'])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['created_by']]);

        $this->getJson('/api/blog/does-not-exist')
            ->assertNotFound()
            ->assertJsonPath('status', 404)
            ->assertJsonPath('message', 'Resource not found');
    }

    public function test_mutations_require_an_active_platform_user(): void
    {
        DB::table('users')->insert(['email' => 'inactive@warshaplus.com', 'name_en' => 'Inactive', 'is_active' => 0, 'org_id' => '1', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('subscriptions')->insert(['account' => 'inactive@warshaplus.com', 'service_key' => 'blog.create', 'dt_start' => now()->toDateString(), 'dt_expire' => now()->addYear()->toDateString(), 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->withHeaders(['X-Api-Key' => 'test-api-key', 'X-User-Email' => 'inactive@warshaplus.com'])
            ->postJson('/api/blog', ['title' => 'Denied', 'content' => 'Body'])
            ->assertStatus(403)
            ->assertJsonPath('status', 403);

        $this->assertDatabaseCount('blog_posts', 0);
    }
}
