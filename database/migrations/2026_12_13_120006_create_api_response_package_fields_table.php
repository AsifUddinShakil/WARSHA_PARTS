<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_response_package_fields', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('service_key', 100);
            $table->unsignedBigInteger('package_id');
            $table->string('field_key', 100);
            $table->boolean('is_visible')->default(false);
            $table->string('updated_by', 150)->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['service_key', 'package_id', 'field_key'], 'uq_service_package_field');
            $table->index(['service_key', 'package_id', 'is_visible'], 'idx_package_field_lookup');
            $table->foreign('package_id')->references('id')->on('packages')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_response_package_fields');
    }
};
