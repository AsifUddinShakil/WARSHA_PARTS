<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('country_policies', function (Blueprint $table) {
            $table->char('code', 2)->primary();
            $table->string('name_en', 100);
            $table->string('name_ar', 100)->nullable();
            $table->boolean('is_active')->default(false);
            $table->string('updated_by', 150)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('country_policies');
    }
};
