<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$c = new App\Http\Controllers\EmocionController;
$m = new ReflectionMethod($c, 'calcularEstresSimulado');
$m->setAccessible(true);

foreach ([['ira', 100], ['ansioso', 100], ['agotado', 1], ['agotado', -100], ['productivo', 0], ['felicidad', 100], ['melancolia', 0]] as $caso) {
    echo $caso[0].' / '.$caso[1].' => '.$m->invoke($c, $caso[0], $caso[1]).PHP_EOL;
}
