<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @return array<int, string> */
    private function taxonomyTables(): array
    {
        return [
            'part_categories' => 'category_id',
            'part_names' => 'name_id',
            'part_features' => 'feature_id',
            'part_options' => 'option_id',
            'part_aliases' => 'alias_id',
            'part_locations' => 'location_id',
            'photo_types' => 'photo_code',
        ];
    }

    public function up(): void
    {
        foreach ($this->taxonomyTables() as $tableName => $keyName) {
            Schema::dropIfExists($tableName);

            Schema::create($tableName, function (Blueprint $table) use ($keyName): void {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';

                $table->string($keyName, 100)->primary();
                $table->string('name_en', 150)->nullable();
                $table->string('name_ar', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->taxonomyTables()) as $tableName) {
            Schema::dropIfExists($tableName);
        }
    }
};
