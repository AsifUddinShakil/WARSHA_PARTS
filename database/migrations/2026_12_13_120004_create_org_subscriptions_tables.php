<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_subscriptions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('org_id', 50);
            $table->unsignedBigInteger('package_id')->nullable();
            $table->string('token', 191)->unique();
            // active | expired | revoked | suspended
            $table->string('status', 20)->default('active');
            $table->date('dt_start')->nullable();
            $table->date('dt_expire');
            $table->json('meta')->nullable();
            $table->string('created_by', 150)->nullable();
            $table->string('updated_by', 150)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();

            $table->index(['org_id', 'status', 'dt_expire'], 'idx_org_sub_status_expire');
            $table->foreign('org_id')->references('org_id')->on('orgs')->cascadeOnDelete();
            $table->foreign('package_id')->references('id')->on('packages')->nullOnDelete();
        });

        Schema::create('org_subscription_services', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('org_subscription_id');
            $table->string('service_key', 100);
            // null = unlimited
            $table->unsignedInteger('quota_total')->nullable();
            $table->unsignedInteger('quota_used')->default(0);
            $table->boolean('counts_against_quota')->default(true);
            $table->string('status', 20)->default('active');
            $table->date('dt_start')->nullable();
            $table->date('dt_expire')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['org_subscription_id', 'service_key'], 'uq_sub_service');
            $table->index(['service_key', 'status'], 'idx_sub_service_key_status');
            $table->foreign('org_subscription_id')->references('id')->on('org_subscriptions')->cascadeOnDelete();
            $table->foreign('service_key')->references('service_key')->on('api_services')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_subscription_services');
        Schema::dropIfExists('org_subscriptions');
    }
};
