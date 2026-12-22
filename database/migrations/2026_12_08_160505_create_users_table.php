<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id(); // bigint unsigned auto-increment primary key
            $table->string('email', 100);
            $table->string('name_en', 150)->nullable();
            $table->string('name_ar', 150)->nullable();
            $table->boolean('is_active')->default(false);
            $table->string('org_id', 100)->nullable();
            $table->string('created_at', 100)->nullable();
            $table->string('updated_at', 100)->nullable();

            // Indexes
            $table->unique('email', 'email_2');
            $table->index('email', 'email');
            $table->index(['email', 'org_id'], 'email_3');
            $table->index(['org_id', 'created_at'], 'org_id');
            $table->index('name_en', 'name_en');
            $table->index('name_ar', 'name_ar');
            $table->index('is_active', 'is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
