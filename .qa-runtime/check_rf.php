<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$r = app(App\Services\RandomForestService::class)->predecir([]);
echo $r['prediccion']." ".$r['confianza']."\n";
