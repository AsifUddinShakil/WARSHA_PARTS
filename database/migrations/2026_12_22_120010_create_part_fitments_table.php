<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_fitments', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->string('part_number', 100);
            $table->string('fitment_level', 20);
            $table->uuid('make_id')->nullable();
            $table->uuid('model_id')->nullable();
            $table->uuid('car_variant_id')->nullable();
            $table->string('target_key', 191);
            $table->string('notes', 255)->nullable();
            $table->string('created_by', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['part_number', 'target_key'], 'uq_part_fitments_target');
            $table->index('make_id', 'idx_part_fitments_make');
            $table->index('model_id', 'idx_part_fitments_model');
            $table->index('car_variant_id', 'idx_part_fitments_variant');

            $table->foreign('part_number', 'fk_part_fitments_part')->references('part_number')->on('parts')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('make_id', 'fk_part_fitments_make')->references('make_id')->on('car_makes')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('model_id', 'fk_part_fitments_model')->references('model_id')->on('car_models')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('car_variant_id', 'fk_part_fitments_variant')->references('car_id')->on('car_variants')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_fitments');
    }
};
