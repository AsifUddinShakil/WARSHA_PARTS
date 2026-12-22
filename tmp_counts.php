<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
foreach (['car_makes','car_make_alternative_names','car_make_valuation_settings','car_make_region_factors','car_make_condition_factors','car_models','car_model_alternative_names','car_variants','car_market_prices','part_fitments'] as $t) {
    try { echo $t.'='.\DB::table($t)->count().PHP_EOL; } catch (Throwable $e) { echo $t.'=ERR '.$e->getMessage().PHP_EOL; }
}
