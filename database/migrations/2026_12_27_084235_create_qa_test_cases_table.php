<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_test_cases', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('test_id')->primary();
            $table->string('case_no', 40)->nullable();
            $table->string('product', 120);
            $table->string('view', 255);
            $table->json('view_path')->nullable();
            $table->string('feature_name', 160)->nullable();
            $table->string('feature_url', 500)->nullable();
            $table->string('test', 255);
            $table->text('steps')->nullable();
            $table->text('expected')->nullable();
            $table->string('release_version', 60)->nullable();
            $table->string('priority', 10)->default('M');
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->unique('case_no', 'uq_qa_test_cases_case_no');
            $table->index(['product', 'view'], 'ix_qa_test_cases_product_view');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_test_cases');
    }
};
