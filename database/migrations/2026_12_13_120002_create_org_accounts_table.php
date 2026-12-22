<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_accounts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('email', 150);
            $table->string('org_id', 50);
            $table->string('name', 100)->nullable();
            $table->string('name_ar', 100)->nullable();
            $table->string('mobile', 30)->nullable();
            $table->boolean('enable')->default(true);
            $table->string('legacy_email', 150)->nullable()->index();
            $table->string('created_by', 150)->nullable();
            $table->string('updated_by', 150)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();

            $table->unique('email', 'uq_org_account_email');
            $table->index(['org_id', 'enable'], 'idx_org_account_org_enable');

            $table->foreign('org_id')->references('org_id')->on('orgs')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_accounts');
    }
};
