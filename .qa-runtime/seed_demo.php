<?php

/**
 * Seed de demostración para la validación visual del 30/10/2026.
 * Solo escribe en la SQLite temporal indicada por DB_DATABASE.
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\TelemetriaGameplay;
use App\Models\User;
use App\Services\RandomForestService;

$password = 'Demo2026!';

$cuentas = [
    ['nombre' => 'Estudiante Demo', 'edad' => 21, 'correo' => 'estudiante.demo@example.test', 'rol' => 'estudiante'],
    ['nombre' => 'Psicologo Demo', 'edad' => 38, 'correo' => 'psicologo.demo@example.test', 'rol' => 'Psicólogo'],
    ['nombre' => 'Administrador Demo', 'edad' => 42, 'correo' => 'admin.demo@example.test', 'rol' => 'Administrador'],
];

foreach ($cuentas as $datos) {
    $user = User::updateOrCreate(
        ['correo' => $datos['correo']],
        [
            'nombre' => $datos['nombre'],
            'edad' => $datos['edad'],
            'password' => $password,
            'rol' => $datos['rol'],
        ]
    );

    if (method_exists($user, 'assignRole')) {
        $user->assignRole($datos['rol']);
    }

    echo "cuenta={$datos['correo']} rol={$datos['rol']} id={$user->id}\n";
}

$estudiante = User::where('correo', 'estudiante.demo@example.test')->firstOrFail();
$rf = app(RandomForestService::class);

// Vectores sintéticos: [latencia_ms, tapping_rate, tiempo_ms, rectificaciones, score]
$muestras = [
    ['objetivo' => 'alegria', 'vector' => [700, 2.0, 20000, 0, 90]],
    ['objetivo' => 'frustracion', 'vector' => [3000, 0.5, 30000, 6, 30]],
    ['objetivo' => 'ansiedad', 'vector' => [600, 2.2, 50000, 3, 70]],
    ['objetivo' => 'tristeza', 'vector' => [2800, 0.7, 50000, 2, 20]],
    ['objetivo' => 'neutralidad', 'vector' => [1200, 1.0, 30000, 2, 100]],
    ['objetivo' => 'alegria', 'vector' => [900, 2.5, 20000, 4, 85]],
];

TelemetriaGameplay::where('user_id', $estudiante->id)->delete();

foreach ($muestras as $indice => $muestra) {
    $resultado = $rf->predecir($muestra['vector']);

    TelemetriaGameplay::forceCreate([
        'user_id' => $estudiante->id,
        'minijuego_id' => 'codigo_anomalo',
        'latencia_promedio_ms' => $muestra['vector'][0],
        'frecuencia_tapping' => $muestra['vector'][1],
        'tiempo_total_ms' => $muestra['vector'][2],
        'conteo_rectificaciones' => $muestra['vector'][3],
        'errores_diagnostico' => $muestra['vector'][3] > 3 ? 2 : 0,
        'score_final' => $muestra['vector'][4],
        'emocion_objetivo' => $muestra['objetivo'],
        'emocion_predicha' => $resultado['prediccion'],
        'diagnostico_correcto' => $resultado['prediccion'] === $muestra['objetivo'],
        'vector_caracteristicas' => $muestra['vector'],
    ]);

    echo "muestra=".($indice + 1)." objetivo={$muestra['objetivo']} predicho={$resultado['prediccion']} confianza={$resultado['confianza']}\n";
}

echo "total_telemetrias=".TelemetriaGameplay::count()."\n";
echo "total_usuarios=".User::count()."\n";
