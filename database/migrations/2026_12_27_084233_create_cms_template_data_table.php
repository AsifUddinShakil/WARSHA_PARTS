<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_template_data', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('data_id')->primary();
            $table->uuid('template_id');
            $table->json('previous_data')->nullable();
            $table->json('present_data')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('template_id', 'fk_cms_template_data_template')
                ->references('template_id')->on('cms_templates')->restrictOnDelete();
            $table->index(['template_id', 'version'], 'ix_cms_template_data_template_version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_template_data');
    }
};
