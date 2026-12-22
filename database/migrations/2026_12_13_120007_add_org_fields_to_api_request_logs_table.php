<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_request_logs', function (Blueprint $table) {
            // platform | org
            $table->string('realm', 20)->default('platform')->after('request_id')->index();
            $table->string('org_id', 50)->nullable()->after('account')->index();
            $table->string('org_account_email', 150)->nullable()->after('org_id')->index();
            $table->unsignedBigInteger('org_subscription_id')->nullable()->after('org_account_email');
        });
    }

    public function down(): void
    {
        Schema::table('api_request_logs', function (Blueprint $table) {
            $table->dropColumn(['realm', 'org_id', 'org_account_email', 'org_subscription_id']);
        });
    }
};
