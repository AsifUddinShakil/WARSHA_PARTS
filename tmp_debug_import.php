<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
echo DB::connection()->getDatabaseName().PHP_EOL;
echo 'car_makes='.DB::table('car_makes')->count().PHP_EOL;
$sql = file_get_contents(__DIR__.'/database/sql/import_legacy_cars_to_new_schema.sql');
// run just the first insert
$first = "INSERT INTO `car_makes` (`make_id`,`name_en`,`name_ar`,`is_active`,`created_by`,`created_at`,`updated_at`) VALUES ('540ca9b5-8830-42b8-a830-eaae34ed6da7','Acura','??????',1,NULL,'2026-12-22 00:00:00','2026-12-22 00:00:00');";
try {
    DB::unprepared($first);
    echo "ok\n";
} catch (Throwable $e) {
    echo $e->getMessage()."\n";
}
