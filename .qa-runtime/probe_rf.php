<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$rf = new App\Services\RandomForestService;

$casos = [
    'vacio' => [],
    'alegria_clara' => [500, 2.0, 20000, 0, 95],
    'ansiedad_clara' => [900, 2.0, 60000, 3, 70],
    'frustracion_clara' => [3000, 1.0, 50000, 5, 30],
    'tristeza_clara' => [3000, 0.5, 50000, 0, 90],
    'neutral' => [1500, 1.0, 30000, 2, 60],
    'limite_tapping_1_8' => [999, 1.8, 30000, 2, 60],
    'limite_tapping_1_8_lat1000' => [1000, 1.8, 30000, 2, 60],
    'limite_tapping_0_6' => [1500, 0.6, 30000, 2, 60],
    'limite_lat_799' => [799, 1.0, 30000, 2, 79],
    'limite_lat_800' => [800, 1.0, 30000, 2, 79],
    'limite_rect_1' => [1500, 1.0, 30000, 1, 80],
    'limite_rect_2' => [1500, 1.0, 30000, 2, 80],
    'limite_rect_5' => [1500, 1.0, 30000, 5, 80],
    'limite_score_80_tiempo_25000' => [1500, 1.0, 25000, 2, 80],
    'limite_score_40_tiempo_40000' => [1500, 1.0, 40000, 2, 40],
    'limite_tiempo_45000' => [1500, 1.0, 45000, 2, 60],
];

foreach ($casos as $nombre => $vector) {
    $r = $rf->predecir($vector);
    echo str_pad($nombre, 32).' => '.$r['prediccion'].' | '.$r['confianza'].' | '.json_encode($r['probabilidades']).' | '.json_encode($r['arboles_votos']).PHP_EOL;
}
