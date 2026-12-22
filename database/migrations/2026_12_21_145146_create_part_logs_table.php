<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_logs', function (Blueprint $table): void {
            $table->collation = 'utf8mb4_general_ci';
            $table->id();
            $table->string('part_number', 100);
            $table->string('action', 100);
            $table->string('message', 500)->nullable();
            $table->json('meta')->nullable();
            $table->string('actor_email', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['part_number', 'created_at'], 'idx_part_logs_part_created');
            $table->index('action', 'idx_part_logs_action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_logs');
    }
};
