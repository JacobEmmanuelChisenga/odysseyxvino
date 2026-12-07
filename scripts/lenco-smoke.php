<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$gw = $app->make(\App\Contracts\Payments\CollectionGateway::class);
echo 'mock='.($gw->isMock() ? 'yes' : 'no').PHP_EOL;

try {
    $r = $gw->requestMobileMoneyCollection('wine-debug-'.time(), '0977123456', 'mtn', '1', 'ZMW');
    echo json_encode($r, JSON_PRETTY_PRINT).PHP_EOL;
} catch (Throwable $e) {
    echo 'ERR: '.$e->getMessage().PHP_EOL;
    exit(1);
}