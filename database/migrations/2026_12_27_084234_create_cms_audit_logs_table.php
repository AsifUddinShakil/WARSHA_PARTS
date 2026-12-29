<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_audit_logs', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->id();
            $table->string('action', 80);
            $table->string('entity', 40);
            $table->string('entity_id', 36)->nullable();
            $table->json('changes')->nullable();
            $table->string('actor', 100)->nullable();
            $table->timestamp('occurred_at');

            $table->index(['entity', 'entity_id', 'occurred_at'], 'ix_cms_audit_logs_entity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_audit_logs');
    }
};
