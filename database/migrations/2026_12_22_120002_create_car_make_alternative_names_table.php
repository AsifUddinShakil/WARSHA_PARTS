<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_make_alternative_names', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->uuid('make_id');
            $table->string('locale', 2);
            $table->string('name', 120);
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->unique(['make_id', 'locale', 'name'], 'uq_car_make_alt_names');
            $table->index(['locale', 'name'], 'idx_car_make_alt_locale_name');
            $table->foreign('make_id', 'fk_car_make_alt_make')->references('make_id')->on('car_makes')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_make_alternative_names');
    }
};
