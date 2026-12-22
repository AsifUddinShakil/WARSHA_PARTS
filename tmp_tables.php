<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$rows = DB::select("SHOW TABLES LIKE '%car_makes%'");
foreach($rows as $r){ foreach((array)$r as $v) echo $v.PHP_EOL; }
