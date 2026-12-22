<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_alternatives', function (Blueprint $table): void {
            $table->collation = 'utf8mb4_general_ci';
            $table->id();
            $table->string('part_number_a', 100);
            $table->string('part_number_b', 100);
            $table->string('created_by', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['part_number_a', 'part_number_b'], 'uq_part_alternatives_pair');
            $table->index('part_number_b', 'idx_part_alternatives_b');
            $table->foreign('part_number_a', 'fk_part_alternatives_a')
                ->references('part_number')->on('parts')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('part_number_b', 'fk_part_alternatives_b')
                ->references('part_number')->on('parts')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_alternatives');
    }
};
