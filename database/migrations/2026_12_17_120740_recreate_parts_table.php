<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The current parts table is empty and was never managed by migrations.
        Schema::dropIfExists('parts');

        Schema::create('parts', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->string('part_number', 100)->primary();
            $table->string('card_id', 100)->nullable();
            $table->string('name_en', 255);
            $table->string('name_ar', 255)->nullable();
            $table->string('origin', 50)->nullable();
            $table->decimal('weight', 10, 3)->nullable();
            $table->decimal('length', 10, 3)->nullable();
            $table->decimal('width', 10, 3)->nullable();
            $table->decimal('height', 10, 3)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->index(['card_id', 'is_active'], 'idx_parts_card_active');

            $table->foreign('card_id')->references('card_id')->on('part_cards')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('created_by')->references('email')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parts');

        Schema::create('parts', function (Blueprint $table): void {
            $table->char('part_number', 36)->primary();
            $table->string('descr_en', 200)->nullable();
            $table->string('descr_ar', 200)->nullable();
            $table->string('card_id', 100)->nullable();
            $table->string('created_at', 60)->nullable();
            $table->string('updated_at', 60)->nullable();
            $table->string('created_by', 100)->nullable();
        });
    }
};
