<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

$token = Cache::get('shiprocket_token');
var_dump($token);
echo "\n";

$response = Http::withToken($token)->post('https://apiv2.shiprocket.in/v1/external/orders/create', ['order_id' => 'test-1']);
var_dump($response->status());
var_dump($response->json());
