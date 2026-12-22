<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scb_transactions', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id('requestNo');
            $table->string('email', 100)->index();
            $table->string('type', 50)->nullable();
            $table->integer('units')->nullable();
            $table->string('price', 50)->nullable();
            $table->text('remark')->nullable();
            $table->dateTime('date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scb_transactions');
    }
};
