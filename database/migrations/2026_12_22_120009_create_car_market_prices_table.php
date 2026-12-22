<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_market_prices', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->uuid('car_id');
            $table->smallInteger('year')->nullable();
            $table->decimal('price_amount', 12, 2);
            $table->char('currency_code', 3)->default('SAR');
            $table->dateTime('priced_at');
            $table->string('source', 50)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->dateTime('created_at')->nullable();

            $table->index(['car_id', 'year', 'priced_at'], 'idx_car_market_prices_lookup');
            $table->foreign('car_id', 'fk_car_market_prices_variant')->references('car_id')->on('car_variants')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_market_prices');
    }
};
