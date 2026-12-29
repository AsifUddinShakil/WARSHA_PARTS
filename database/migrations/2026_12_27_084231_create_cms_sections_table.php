<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_sections', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('section_id')->primary();
            $table->uuid('page_id');
            $table->string('name_en', 160);
            $table->string('name_ar', 160)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('page_id', 'fk_cms_sections_page')
                ->references('page_id')->on('cms_pages')->restrictOnDelete();
            $table->index(['page_id', 'position'], 'ix_cms_sections_page_position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_sections');
    }
};
