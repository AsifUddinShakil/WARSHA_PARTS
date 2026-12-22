<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_photos', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id('photo_id');
            $table->string('part_number', 100);
            $table->string('photo_code', 100);
            $table->string('source', 50)->nullable();
            $table->boolean('is_approved')->nullable();
            $table->string('reviewed_by', 100)->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('created_by', 100)->nullable();
            $table->dateTime('created_at')->nullable();

            $table->index(['part_number', 'photo_code'], 'idx_part_photos_part_code');
            $table->index(['is_approved', 'created_at'], 'idx_part_photos_review');

            $table->foreign('part_number')->references('part_number')->on('parts')->cascadeOnDelete()->restrictOnUpdate();
            $table->foreign('photo_code')->references('photo_code')->on('photo_types')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('reviewed_by')->references('email')->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('created_by')->references('email')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::create('part_photo_payloads', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->unsignedBigInteger('photo_id')->primary();
            $table->longText('photo_data');
            $table->string('mime_type', 100)->nullable();
            $table->char('checksum', 64)->nullable();
            $table->dateTime('created_at')->nullable();

            $table->foreign('photo_id')->references('photo_id')->on('part_photos')->cascadeOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_photo_payloads');
        Schema::dropIfExists('part_photos');
    }
};
