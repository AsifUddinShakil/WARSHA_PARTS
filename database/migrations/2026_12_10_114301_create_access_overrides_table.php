<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('email', 150)->unique();
            $table->json('rules'); // {"subscription":true,"country":false,"account_active":false}
            $table->boolean('is_active')->default(true);
            $table->string('reason', 255)->nullable();
            $table->string('created_by', 150)->nullable();
            $table->string('updated_by', 150)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_overrides');
    }
};
