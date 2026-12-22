<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('account', 150); // email now; org id later
            $table->string('service_key', 100); // direct subscription only
            $table->date('dt_start')->nullable();
            $table->date('dt_expire');
            $table->boolean('is_active')->default(true);
            $table->string('note', 255)->nullable();
            $table->string('created_by', 150)->nullable();
            $table->string('updated_by', 150)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['account', 'service_key'], 'uq_account_service');
            $table->index(['account', 'is_active', 'dt_expire']);
            $table->index(['service_key', 'is_active', 'dt_expire']);
            $table->foreign('service_key')->references('service_key')->on('api_services')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
