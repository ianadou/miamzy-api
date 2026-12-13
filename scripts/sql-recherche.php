<?php

use App\Queries\SearchRestaurants;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::enableQueryLog();
app(SearchRestaurants::class)->handle($argv[1] ?? "' OR '1'='1");

echo json_encode(DB::getQueryLog()[0], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
