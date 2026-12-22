<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_makes', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('make_id')->primary();
            $table->string('name_en', 120);
            $table->string('name_ar', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->unique('name_en', 'uq_car_makes_name_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_makes');
    }
};
