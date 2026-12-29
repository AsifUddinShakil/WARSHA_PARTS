<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('blog_id')->primary();
            $table->string('title', 255);
            $table->longText('content');
            $table->string('type', 60)->nullable();
            $table->string('tag', 120)->nullable();
            $table->string('permalink', 255);
            $table->boolean('is_active')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();

            $table->unique('permalink', 'uq_blog_posts_permalink');
            $table->index(['is_active', 'published_at'], 'ix_blog_posts_active_published');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
