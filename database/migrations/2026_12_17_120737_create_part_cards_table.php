<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('part_cards');

        Schema::create('part_cards', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->string('card_id', 100)->primary();
            $table->string('category_id', 100);
            $table->string('name_id', 100)->nullable();
            $table->string('feature_id', 100)->nullable();
            $table->string('option_id', 100)->nullable();
            $table->string('alias_id', 100)->nullable();
            $table->string('location_id', 100)->nullable();
            $table->boolean('is_electrical')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('category_id')->references('category_id')->on('part_categories')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('name_id')->references('name_id')->on('part_names')->nullOnDelete()->restrictOnUpdate();
            $table->foreign('feature_id')->references('feature_id')->on('part_features')->nullOnDelete()->restrictOnUpdate();
            $table->foreign('option_id')->references('option_id')->on('part_options')->nullOnDelete()->restrictOnUpdate();
            $table->foreign('alias_id')->references('alias_id')->on('part_aliases')->nullOnDelete()->restrictOnUpdate();
            $table->foreign('location_id')->references('location_id')->on('part_locations')->nullOnDelete()->restrictOnUpdate();
            $table->foreign('created_by')->references('email')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_cards');
    }
};
