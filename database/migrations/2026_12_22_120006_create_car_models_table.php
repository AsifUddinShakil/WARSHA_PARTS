<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_models', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('model_id')->primary();
            $table->uuid('make_id');
            $table->string('name_en', 120);
            $table->string('name_ar', 120)->nullable();
            $table->string('class', 50)->nullable();
            $table->decimal('taqdeer_discount', 5, 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->unique(['make_id', 'name_en'], 'uq_car_models_make_name');
            $table->index(['make_id', 'is_active'], 'idx_car_models_make_active');
            $table->foreign('make_id', 'fk_car_models_make')->references('make_id')->on('car_makes')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_models');
    }
};
