<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_make_condition_factors', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->uuid('make_id');
            $table->string('condition_code', 30);
            $table->decimal('factor', 10, 4);
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->unique(['make_id', 'condition_code'], 'uq_car_make_condition');
            $table->foreign('make_id', 'fk_car_make_condition_make')->references('make_id')->on('car_makes')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_make_condition_factors');
    }
};
