<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
echo DB::connection()->getDatabaseName().PHP_EOL;
echo (Schema::hasTable('car_makes') ? 'yes' : 'no').PHP_EOL;
