<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_logs', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->string('section', 40)->default('blog');
            $table->string('action', 80);
            $table->string('reference_key', 120)->nullable();
            $table->string('staff', 100)->nullable();
            $table->timestamp('occurred_at');

            $table->index(['reference_key', 'occurred_at'], 'ix_blog_logs_ref_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_logs');
    }
};
