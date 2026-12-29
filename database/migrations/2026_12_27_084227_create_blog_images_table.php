<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_images', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('image_id')->primary();
            $table->uuid('blog_id');
            $table->string('url', 500);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->foreign('blog_id', 'fk_blog_images_blog')
                ->references('blog_id')->on('blog_posts')->cascadeOnDelete();
            $table->index(['blog_id', 'position'], 'ix_blog_images_blog_position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_images');
    }
};
