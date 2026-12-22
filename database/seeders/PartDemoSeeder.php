<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Ramsey\Uuid\Uuid;

class PartDemoSeeder extends Seeder
{
    /**
     * Optional demo data for the clean Parts domain.
     *
     * Run explicitly with `php artisan db:seed --class=PartDemoSeeder`.
     * It is intentionally not part of DatabaseSeeder so normal seeding stays data-free.
     */
    public function run(): void
    {
        $requiredTables = [
            'users', 'part_categories', 'part_names', 'part_features', 'part_options',
            'part_aliases', 'part_locations', 'photo_types',
            'part_cards', 'parts', 'part_prices', 'part_photos', 'part_photo_payloads',
        ];

        foreach ($requiredTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                return;
            }
        }

        $actor = DB::table('users')
            ->where('is_active', 1)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->value('email');

        $now = now()->toDateTimeString();

        foreach ($this->taxonomy() as $tableName => $definition) {
            [$keyName, $rows] = $definition;

            foreach ($rows as [$key, $nameEn, $nameAr]) {
                $id = $this->uuid($tableName.':'.$key);
                DB::table($tableName)->updateOrInsert(
                    [$keyName => $id],
                    [
                        'name_en' => $nameEn,
                        'name_ar' => $nameAr,
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }

        foreach ($this->cards() as $card) {
            $card['card_id'] = $this->uuid('part_cards:'.$card['card_id']);
            foreach (['category_id' => 'part_categories', 'name_id' => 'part_names', 'feature_id' => 'part_features', 'option_id' => 'part_options', 'alias_id' => 'part_aliases', 'location_id' => 'part_locations'] as $field => $tableName) {
                if (! empty($card[$field])) {
                    $card[$field] = $this->uuid($tableName.':'.$card[$field]);
                }
            }

            DB::table('part_cards')->updateOrInsert(
                ['card_id' => $card['card_id']],
                $card + ['created_by' => $actor, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        DB::table('part_locations')->whereIn('location_id', ['riyadh-main', 'jeddah-main', 'dammam-main'])->delete();

        foreach ($this->parts() as $part) {
            if (! empty($part['card_id'])) {
                $part['card_id'] = $this->uuid('part_cards:'.$part['card_id']);
            }

            DB::table('parts')->updateOrInsert(
                ['part_number' => $part['part_number']],
                $part + ['created_by' => $actor, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        foreach ($this->prices() as $price) {
            DB::table('part_prices')->updateOrInsert(
                [
                    'part_number' => $price['part_number'],
                    'effective_date' => $price['effective_date'],
                ],
                array_merge($price, [
                    'created_by' => $price['created_by'] === 'actor' ? $actor : null,
                    'created_at' => $now,
                ])
            );
        }

        $image = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==';

        foreach ($this->photos() as $photo) {
            $isApproved = $photo['is_approved'];
            $reviewedBy = $isApproved === null ? null : $actor;

            if ($actor === null) {
                $isApproved = null;
            }

            $attributes = [
                'part_number' => $photo['part_number'],
                'photo_code' => $photo['photo_code'],
            ];

            DB::table('part_photos')->updateOrInsert(
                $attributes,
                [
                    'source' => $photo['source'],
                    'is_approved' => $isApproved,
                    'reviewed_by' => $reviewedBy,
                    'reviewed_at' => $reviewedBy === null ? null : $now,
                    'created_by' => $photo['created_by'] === 'actor' ? $actor : null,
                    'created_at' => $now,
                ]
            );

            $photoId = DB::table('part_photos')->where($attributes)->value('photo_id');

            if ($photoId !== null) {
                DB::table('part_photo_payloads')->updateOrInsert(
                    ['photo_id' => $photoId],
                    [
                        'photo_data' => $image,
                        'mime_type' => 'image/png',
                        'checksum' => hash('sha256', $image),
                        'created_at' => $now,
                    ]
                );
            }
        }
    }

    /**
     * Car positions: front/middle/rear crossed with right/center/left.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function carPositions(): array
    {
        return [
            ['FR', 'Front Right', 'أمامي يمين'],
            ['FL', 'Front Left', 'أمامي يسار'],
            ['FC', 'Front Center', 'أمامي وسط'],
            ['MR', 'Middle Right', 'وسط يمين'],
            ['MC', 'Middle Center', 'وسط وسط'],
            ['ML', 'Middle Left', 'وسط يسار'],
            ['RR', 'Rear Right', 'خلفي يمين'],
            ['RC', 'Rear Center', 'خلفي وسط'],
            ['RL', 'Rear Left', 'خلفي يسار'],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: array<int, array{0: string, 1: string, 2: string}>}>
     */
    private function taxonomy(): array
    {
        return [
            'part_categories' => ['category_id', [
                ['engine', 'Engine', 'محرك'],
                ['brakes', 'Brakes', 'فرامل'],
                ['filters', 'Filters', 'فلاتر'],
                ['electrical', 'Electrical', 'كهرباء'],
                ['suspension', 'Suspension', 'نظام تعليق'],
            ]],
            'part_names' => ['name_id', [
                ['oil-filter', 'Oil Filter', 'فلتر زيت'],
                ['air-filter', 'Air Filter', 'فلتر هواء'],
                ['brake-pad', 'Brake Pad', 'تيل فرامل'],
                ['spark-plug', 'Spark Plug', 'شمع احتراق'],
                ['alternator', 'Alternator', 'دينامو'],
                ['shock-absorber', 'Shock Absorber', 'مساعد'],
            ]],
            'part_features' => ['feature_id', [
                ['standard', 'Standard', 'قياسي'],
                ['heavy-duty', 'Heavy Duty', 'شدي خدمة'],
                ['premium', 'Premium', 'فاخر'],
                ['oem', 'OEM', 'الشركة المصنعة'],
            ]],
            'part_options' => ['option_id', [
                ['oem', 'OEM', 'الشركة المصنعة'],
                ['aftermarket', 'Aftermarket', 'بديل'],
                ['performance', 'Performance', 'أداء عالي'],
            ]],
            'part_aliases' => ['alias_id', [
                ['filter', 'Filter', 'فلتر'],
                ['pad', 'Pad', 'تيل'],
                ['plug', 'Plug', 'شمع'],
            ]],
            'part_locations' => ['location_id', $this->carPositions()],
            'photo_types' => ['photo_code', [
                ['front', 'Front', 'أمامي'],
                ['back', 'Back', 'خلفي'],
                ['label', 'Label', 'ملصق'],
                ['installed', 'Installed', 'مركب'],
                ['package', 'Package', 'عبوة'],
            ]],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cards(): array
    {
        return [
            [
                'card_id' => 'CARD-FILTER',
                'category_id' => 'filters',
                'name_id' => 'oil-filter',
                'feature_id' => 'standard',
                'option_id' => 'oem',
                'alias_id' => 'filter',
                'location_id' => 'FC',
                'is_electrical' => 0,
                'is_active' => 1,
            ],
            [
                'card_id' => 'CARD-BRAKE',
                'category_id' => 'brakes',
                'name_id' => 'brake-pad',
                'feature_id' => 'heavy-duty',
                'option_id' => 'aftermarket',
                'alias_id' => 'pad',
                'location_id' => 'FR',
                'is_electrical' => 0,
                'is_active' => 1,
            ],
            [
                'card_id' => 'CARD-ELEC',
                'category_id' => 'electrical',
                'name_id' => 'alternator',
                'feature_id' => 'oem',
                'option_id' => 'oem',
                'alias_id' => null,
                'location_id' => 'MC',
                'is_electrical' => 1,
                'is_active' => 1,
            ],
            [
                'card_id' => 'CARD-SUSP',
                'category_id' => 'suspension',
                'name_id' => 'shock-absorber',
                'feature_id' => 'premium',
                'option_id' => 'performance',
                'alias_id' => null,
                'location_id' => 'RL',
                'is_electrical' => 0,
                'is_active' => 0,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parts(): array
    {
        return [
            [
                'part_number' => 'PN-OIL-001',
                'card_id' => 'CARD-FILTER',
                'name_en' => 'Oil Filter 1JZ/2JZ',
                'name_ar' => 'فلتر زيت 1JZ/2JZ',
                'origin' => 'JP',
                'weight' => 0.450,
                'length' => 8.000,
                'width' => 8.000,
                'height' => 12.000,
                'is_active' => 1,
            ],
            [
                'part_number' => 'PN-AIR-001',
                'card_id' => 'CARD-FILTER',
                'name_en' => 'Air Filter',
                'name_ar' => 'فلتر هواء',
                'origin' => 'KR',
                'weight' => 0.600,
                'length' => 20.000,
                'width' => 20.000,
                'height' => 5.000,
                'is_active' => 1,
            ],
            [
                'part_number' => 'PN-BP-001',
                'card_id' => 'CARD-BRAKE',
                'name_en' => 'Front Brake Pad Set',
                'name_ar' => 'طقم تيل فرامل أمامي',
                'origin' => 'DE',
                'weight' => 1.200,
                'length' => 15.000,
                'width' => 10.000,
                'height' => 3.000,
                'is_active' => 1,
            ],
            [
                'part_number' => 'PN-ALT-001',
                'card_id' => 'CARD-ELEC',
                'name_en' => 'Alternator 12V 100A',
                'name_ar' => 'دينامو 12 فولت 100 أمبير',
                'origin' => 'JP',
                'weight' => 4.800,
                'length' => 20.000,
                'width' => 15.000,
                'height' => 15.000,
                'is_active' => 1,
            ],
            [
                'part_number' => 'PN-SP-001',
                'card_id' => null,
                'name_en' => 'Spark Plug (Unassigned)',
                'name_ar' => 'شمع احتراق (بدون بطاقة)',
                'origin' => 'JP',
                'weight' => 0.100,
                'length' => 2.000,
                'width' => 2.000,
                'height' => 5.000,
                'is_active' => 1,
            ],
            [
                'part_number' => 'PN-SH-001',
                'card_id' => 'CARD-SUSP',
                'name_en' => 'Rear Shock Absorber',
                'name_ar' => 'مساعد خلفي',
                'origin' => 'TR',
                'weight' => 2.400,
                'length' => 40.000,
                'width' => 8.000,
                'height' => 8.000,
                'is_active' => 1,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function prices(): array
    {
        return [
            ['part_number' => 'PN-OIL-001', 'price_amount' => 28.50, 'currency_code' => 'SAR', 'effective_date' => '2026-01-01', 'source' => 'import', 'created_by' => 'actor'],
            ['part_number' => 'PN-OIL-001', 'price_amount' => 31.00, 'currency_code' => 'SAR', 'effective_date' => '2026-03-01', 'source' => 'manual', 'created_by' => 'actor'],
            ['part_number' => 'PN-AIR-001', 'price_amount' => 45.00, 'currency_code' => 'SAR', 'effective_date' => '2026-01-01', 'source' => 'import', 'created_by' => null],
            ['part_number' => 'PN-BP-001', 'price_amount' => 120.00, 'currency_code' => 'SAR', 'effective_date' => '2026-02-01', 'source' => 'supplier', 'created_by' => 'actor'],
            ['part_number' => 'PN-ALT-001', 'price_amount' => 650.00, 'currency_code' => 'SAR', 'effective_date' => '2026-02-01', 'source' => 'supplier', 'created_by' => 'actor'],
            ['part_number' => 'PN-SP-001', 'price_amount' => 18.00, 'currency_code' => 'SAR', 'effective_date' => '2026-01-01', 'source' => 'import', 'created_by' => 'actor'],
            ['part_number' => 'PN-SH-001', 'price_amount' => 210.00, 'currency_code' => 'SAR', 'effective_date' => '2026-03-01', 'source' => 'manual', 'created_by' => 'actor'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function photos(): array
    {
        return [
            ['part_number' => 'PN-OIL-001', 'photo_code' => 'front', 'source' => 'demo', 'is_approved' => 1, 'created_by' => 'actor'],
            ['part_number' => 'PN-OIL-001', 'photo_code' => 'label', 'source' => 'demo', 'is_approved' => null, 'created_by' => null],
            ['part_number' => 'PN-BP-001', 'photo_code' => 'installed', 'source' => 'demo', 'is_approved' => 0, 'created_by' => 'actor'],
            ['part_number' => 'PN-ALT-001', 'photo_code' => 'front', 'source' => 'demo', 'is_approved' => null, 'created_by' => 'actor'],
        ];
    }

    private function uuid(string $name): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, 'warsha:'.$name)->toString();
    }
}
