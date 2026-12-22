<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        $this->remap('part_categories', 'category_id', 'part_cards', 'category_id');
        $this->remap('part_names', 'name_id', 'part_cards', 'name_id');
        $this->remap('part_features', 'feature_id', 'part_cards', 'feature_id');
        $this->remap('part_options', 'option_id', 'part_cards', 'option_id');
        $this->remap('part_aliases', 'alias_id', 'part_cards', 'alias_id');
        $this->remap('part_locations', 'location_id', 'part_cards', 'location_id');

        $this->remap('part_cards', 'card_id', 'parts', 'card_id');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Data conversion is intentionally not reversed.
    }

    private function remap(string $table, string $key, string $refTable, string $refColumn): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable($refTable)) {
            return;
        }

        $ids = DB::table($table)->pluck($key);

        foreach ($ids as $oldId) {
            if (! is_string($oldId) || $oldId === '' || Str::isUuid($oldId)) {
                continue;
            }

            $newId = (string) Str::uuid();

            DB::table($refTable)->where($refColumn, $oldId)->update([$refColumn => $newId]);
            DB::table($table)->where($key, $oldId)->update([$key => $newId]);
        }
    }
};
