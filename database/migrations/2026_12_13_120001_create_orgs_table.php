<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orgs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->string('org_id', 50)->primary();
            $table->string('name', 150);
            $table->string('name_ar', 150)->nullable();
            // active | inactive | archive
            $table->string('state', 20)->default('active');
            $table->string('created_by', 150)->nullable();
            $table->string('updated_by', 150)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();

            $table->index(['state', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orgs');
    }
};
