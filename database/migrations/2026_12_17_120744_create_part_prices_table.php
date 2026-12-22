<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_prices', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id('price_id');
            $table->string('part_number', 100);
            $table->decimal('price_amount', 12, 2);
            $table->char('currency_code', 3)->default('SAR');
            $table->date('effective_date');
            $table->string('source', 50)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique(['part_number', 'effective_date'], 'uq_part_prices_part_effective');

            $table->foreign('part_number')->references('part_number')->on('parts')->cascadeOnDelete()->restrictOnUpdate();
            $table->foreign('created_by')->references('email')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_prices');
    }
};
