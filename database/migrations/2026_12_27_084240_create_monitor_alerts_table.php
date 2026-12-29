<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_alerts', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->uuid('alert_id')->primary();
            $table->string('service', 80);
            $table->string('type', 20);
            $table->string('priority', 10)->default('M');
            $table->string('status', 20)->default('open');
            $table->timestamp('dt_logged');
            $table->timestamp('dt_resolved')->nullable();
            $table->string('created_by', 100)->nullable();
            $table->string('resolved_by', 100)->nullable();
            $table->timestamps();

            $table->index(['type', 'status', 'dt_logged'], 'ix_monitor_alerts_type_status_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_alerts');
    }
};
