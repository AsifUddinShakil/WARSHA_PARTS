<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_case_sequences', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->string('product', 120);
            $table->date('sequence_date');
            $table->unsignedInteger('last_no')->default(0);
            $table->timestamps();

            $table->unique(['product', 'sequence_date'], 'uq_qa_case_sequences_product_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_case_sequences');
    }
};
