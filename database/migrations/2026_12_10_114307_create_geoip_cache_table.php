<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geoip_cache', function (Blueprint $table) {
            $table->string('ip', 45)->primary();
            $table->char('country_code', 2)->nullable();
            $table->string('source', 30)->nullable();
            $table->dateTime('resolved_at');
            $table->index('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geoip_cache');
    }
};
