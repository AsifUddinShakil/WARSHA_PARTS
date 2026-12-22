<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('part_logs', function (Blueprint $table): void {
            $table->dropForeign('fk_part_logs_part');
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('part_logs', function (Blueprint $table): void {
            $table->foreign('part_number', 'fk_part_logs_part')
                ->references('part_number')->on('parts')->restrictOnDelete()->restrictOnUpdate();
        });
    }
};
