<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_service_dependencies', function (Blueprint $table) {
            $table->id();
            $table->string('parent_service_key', 100);
            $table->string('child_service_key', 100);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['parent_service_key', 'child_service_key'], 'uq_parent_child');
            $table->index(['parent_service_key', 'is_active'], 'idx_parent_active');
            $table->index(['child_service_key', 'is_active'], 'idx_child_active');
            $table->foreign('parent_service_key')->references('service_key')->on('api_services')->cascadeOnDelete();
            $table->foreign('child_service_key')->references('service_key')->on('api_services')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_service_dependencies');
    }
};
