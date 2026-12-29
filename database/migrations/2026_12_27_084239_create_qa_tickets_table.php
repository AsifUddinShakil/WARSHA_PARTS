<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_tickets', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('ticket_id')->primary();
            $table->uuid('test_id');
            $table->string('provider', 40)->default('local');
            $table->string('url', 500)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('test_id', 'fk_qa_tickets_case')
                ->references('test_id')->on('qa_test_cases')->restrictOnDelete();
            $table->index('test_id', 'ix_qa_tickets_case');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_tickets');
    }
};
