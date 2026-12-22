<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_request_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_id')->index();
            $table->string('service_name', 150)->nullable()->index();
            $table->string('service_key', 100)->nullable()->index();
            $table->string('route_name', 150)->nullable();
            $table->string('method', 10);
            $table->string('path', 255);
            $table->string('ip', 45)->nullable()->index();
            $table->char('country_code', 2)->nullable();
            $table->string('account', 150)->nullable()->index();
            $table->json('roles')->nullable();
            $table->string('role_profile', 100)->nullable();
            $table->json('payload')->nullable();
            $table->longText('response')->nullable();
            $table->unsignedSmallInteger('status_code')->index();
            $table->string('denied_by', 50)->nullable();
            $table->string('deny_code', 80)->nullable();
            $table->json('bypassed_rules')->nullable();
            $table->unsignedBigInteger('override_id')->nullable();
            $table->string('subscription_access_type', 20)->nullable(); // direct|inherited|none|bypass
            $table->string('granted_via_service_key', 100)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->unsignedInteger('request_bytes')->default(0);
            $table->unsignedInteger('response_bytes')->default(0);
            $table->string('user_agent', 255)->nullable();
            $table->text('error')->nullable();
            $table->dateTime('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_request_logs');
    }
};
