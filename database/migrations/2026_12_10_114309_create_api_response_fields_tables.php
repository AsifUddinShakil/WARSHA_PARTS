<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_response_fields', function (Blueprint $table) {
            $table->id();
            $table->string('service_key', 100);
            $table->string('field_key', 100);
            $table->string('label', 150)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['service_key', 'field_key'], 'uq_service_field');
            $table->index(['service_key', 'is_active', 'sort_order'], 'idx_service_active_sort');
        });

        Schema::create('api_response_role_fields', function (Blueprint $table) {
            $table->id();
            $table->string('service_key', 100);
            $table->string('role_code', 100);
            $table->string('field_key', 100);
            $table->boolean('is_visible')->default(false);
            $table->string('updated_by', 150)->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['service_key', 'role_code', 'field_key'], 'uq_service_role_field');
            $table->index(['service_key', 'role_code', 'is_visible'], 'idx_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_response_role_fields');
        Schema::dropIfExists('api_response_fields');
    }
};
