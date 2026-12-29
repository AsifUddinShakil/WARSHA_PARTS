<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_templates', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('template_id')->primary();
            $table->uuid('section_id');
            $table->string('name_en', 160);
            $table->string('name_ar', 160)->nullable();
            $table->json('required_items')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('section_id', 'fk_cms_templates_section')
                ->references('section_id')->on('cms_sections')->restrictOnDelete();
            $table->index('section_id', 'ix_cms_templates_section');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_templates');
    }
};
