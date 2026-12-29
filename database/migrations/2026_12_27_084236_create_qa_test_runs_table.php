<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_test_runs', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->uuid('test_id');
            $table->boolean('is_passed');
            $table->text('remark')->nullable();
            $table->string('tester', 100)->nullable();
            $table->string('file_name', 255)->nullable();
            $table->string('vid_url', 500)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('test_id', 'fk_qa_test_runs_case')
                ->references('test_id')->on('qa_test_cases')->restrictOnDelete();
            $table->index(['test_id', 'is_passed'], 'ix_qa_test_runs_case_passed');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_test_runs');
    }
};
