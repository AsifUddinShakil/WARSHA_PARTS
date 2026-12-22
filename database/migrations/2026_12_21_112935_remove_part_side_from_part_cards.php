<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('part_cards') && Schema::hasColumn('part_cards', 'side_id')) {
            DB::table('part_cards')
                ->whereNotNull('side_id')
                ->whereNull('location_id')
                ->update(['location_id' => DB::raw('side_id')]);

            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                Schema::table('part_cards', function (Blueprint $table): void {
                    $table->dropColumn('side_id');
                });
            } else {
                Schema::table('part_cards', function (Blueprint $table): void {
                    $table->dropForeign(['side_id']);
                });

                Schema::table('part_cards', function (Blueprint $table): void {
                    $table->dropColumn('side_id');
                });
            }
        }

        Schema::dropIfExists('part_sides');
    }

    public function down(): void
    {
        if (! Schema::hasTable('part_sides')) {
            Schema::create('part_sides', function (Blueprint $table): void {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';
                $table->string('side_id', 100)->primary();
                $table->string('name_en', 150)->nullable();
                $table->string('name_ar', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('part_cards', 'side_id')) {
            Schema::table('part_cards', function (Blueprint $table): void {
                $table->string('side_id', 100)->nullable()->after('location_id');
                $table->foreign('side_id')->references('side_id')->on('part_sides')->nullOnDelete()->restrictOnUpdate();
            });
        }
    }
};
