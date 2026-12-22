<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_make_valuation_settings', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('make_id')->primary();
            $table->decimal('taqdeer_discount', 5, 4)->default(0);
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('make_id', 'fk_car_make_val_make')->references('make_id')->on('car_makes')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_make_valuation_settings');
    }
};
