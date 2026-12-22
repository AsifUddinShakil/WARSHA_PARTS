<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$sql = file_get_contents(__DIR__.'/database/sql/import_legacy_cars_to_new_schema.sql');
DB::unprepared($sql);
foreach (['car_makes','car_make_alternative_names','car_make_valuation_settings','car_make_region_factors','car_make_condition_factors','car_models','car_model_alternative_names','car_variants','car_market_prices'] as $t) {
    echo $t.'='.DB::table($t)->count().PHP_EOL;
}
