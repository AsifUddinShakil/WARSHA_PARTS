<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_activity_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->uuid('request_id')->nullable()->index();
            $table->string('idempotency_key', 100)->nullable();
            // Stable reference to the original row when backfilled from legacy.
            $table->string('legacy_ref', 100)->nullable()->unique();
            $table->string('org_id', 50)->index();
            $table->string('org_account_email', 150)->nullable()->index();
            $table->unsignedBigInteger('org_subscription_id')->nullable()->index();
            $table->string('service_key', 100)->nullable()->index();
            $table->string('action', 100)->nullable();
            // quota_reserved | quota_consumed | quota_refunded | quota_reset |
            // token_generated | token_rotated | subscription_renewed | auth_denied | quota_denied
            $table->string('event', 40)->index();
            // success | failure
            $table->string('result', 20)->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedInteger('quota_before')->nullable();
            $table->unsignedInteger('quota_after')->nullable();
            $table->json('meta')->nullable();
            $table->dateTime('created_at')->index();

            $table->index(['org_id', 'created_at'], 'idx_org_activity_org_created');
            $table->index(['org_id', 'service_key', 'event'], 'idx_org_activity_service_event');
            $table->unique(['org_id', 'idempotency_key'], 'uq_org_activity_idempotency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_activity_logs');
    }
};
