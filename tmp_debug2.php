<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
echo 'db='.DB::connection()->getDatabaseName().PHP_EOL;
echo 'default='.config('database.default').PHP_EOL;
echo 'has='. (Schema::hasTable('car_makes')?'yes':'no').PHP_EOL;
try { echo 'count='.DB::table('car_makes')->count().PHP_EOL; } catch(Throwable $e){ echo 'count err='.$e->getMessage().PHP_EOL; }
try { DB::unprepared("SELECT 1"); echo "unprepared select ok\n"; } catch(Throwable $e){ echo "unprepared err=".$e->getMessage()."\n"; }
try { DB::unprepared("INSERT INTO `car_makes` (`make_id`,`name_en`,`name_ar`,`is_active`,`created_by`,`created_at`,`updated_at`) VALUES ('540ca9b5-8830-42b8-a830-eaae34ed6da7','Acura','AcuraAr',1,NULL,'2026-12-22 00:00:00','2026-12-22 00:00:00')"); echo "insert ok\n"; } catch(Throwable $e){ echo "insert err=".$e->getMessage()."\n"; }
