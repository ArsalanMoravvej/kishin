<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDriverName() !== 'pgsql' || config('database.redis.client') !== 'phpredis') {
    throw new RuntimeException('Unexpected drivers. Check the Compose files and Laravel config cache.');
}

$database = DB::selectOne('select current_database() as name')->name;
if ($database !== 'kishin') {
    throw new RuntimeException('Unexpected PostgreSQL database.');
}
echo "PostgreSQL: kishin OK\n";

foreach (['default', 'cache'] as $connection) {
    if (! Redis::connection($connection)->ping()) {
        throw new RuntimeException("Redis {$connection} ping failed.");
    }
    echo "Redis {$connection}: OK\n";
}
