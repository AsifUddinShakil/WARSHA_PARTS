<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_pages', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('page_id')->primary();
            $table->uuid('product_id');
            $table->string('name_en', 160);
            $table->string('name_ar', 160)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('product_id', 'fk_cms_pages_product')
                ->references('product_id')->on('cms_products')->restrictOnDelete();
            $table->index('product_id', 'ix_cms_pages_product');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_pages');
    }
};
