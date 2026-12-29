<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_test_logs', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->string('account', 100)->nullable();
            $table->string('method', 80);
            $table->json('payload')->nullable();
            $table->string('ticket_url', 500)->nullable();
            $table->boolean('state')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['method', 'created_at'], 'ix_qa_test_logs_method_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_test_logs');
    }
};
