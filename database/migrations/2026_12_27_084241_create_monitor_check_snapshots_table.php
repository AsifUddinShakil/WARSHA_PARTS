<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_check_snapshots', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->string('check_code', 80);
            $table->unsignedInteger('total')->default(0);
            $table->json('sample')->nullable();
            $table->string('checked_by', 100)->nullable();
            $table->timestamp('checked_at');

            $table->index(['check_code', 'checked_at'], 'ix_monitor_snapshots_code_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_check_snapshots');
    }
};
