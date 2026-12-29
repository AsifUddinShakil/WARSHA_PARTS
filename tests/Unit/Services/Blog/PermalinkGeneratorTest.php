<?php

namespace Tests\Unit\Services\Blog;

use App\Models\Blog\BlogPost;
use App\Services\Blog\PermalinkGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermalinkGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_a_slug_and_deduplicates_permalinks(): void
    {
        $generator = new PermalinkGenerator;

        $this->assertSame('oil-filter-guide', $generator->generate('Oil Filter Guide'));
        $this->assertSame('blog-post', $generator->generate('!!!'));

        BlogPost::query()->create([
            'title' => 'Oil Filter Guide',
            'content' => 'Body',
            'permalink' => 'oil-filter-guide',
            'is_active' => true,
        ]);

        $this->assertSame('oil-filter-guide-2', $generator->generate('Oil Filter Guide'));
    }

    public function test_it_ignores_its_own_record_when_updating(): void
    {
        $blog = BlogPost::query()->create([
            'title' => 'Brake Pads',
            'content' => 'Body',
            'permalink' => 'brake-pads',
            'is_active' => true,
        ]);

        $this->assertSame('brake-pads', (new PermalinkGenerator)->generate('Brake Pads', $blog->blog_id));
    }
}
