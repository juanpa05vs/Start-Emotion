<?php

/**
 * Datos sintéticos para la ejecución QA de S-Emotion (entorno aislado SQLite).
 * NO toca la base de datos de desarrollo ni producción.
 */

$base = 'C:/Users/juanp/Start-Emotion';
require $base.'/vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require $base.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$PASS = 'QaPrueba2026!';

function crearCuenta(string $nombre, int $edad, string $correo, string $rol, string $pass): \App\Models\User
{
    $u = new \App\Models\User();
    $u->nombre = $nombre;
    $u->edad = $edad;
    $u->correo = $correo;
    $u->password = \Illuminate\Support\Facades\Hash::make($pass);
    $u->rol = $rol;
    $u->save();
    $u->assignRole(\Spatie\Permission\Models\Role::findOrCreate($rol, 'web'));

    return $u;
}

// 1) Roles y permisos (Spatie)
\Illuminate\Support\Facades\Artisan::call('db:seed', [
    '--class' => 'Database\\Seeders\\RoleSeeder',
    '--force' => true,
]);

$yaExiste = fn (string $correo) => \App\Models\User::where('correo', $correo)->exists();

// Estudiante A NO se siembra: lo crea CP-01 desde la interfaz.
// Estudiante B: tiene 1 registro (CP-19 aislamiento). Estudiante C: sin registros (CP-13).
$b = $yaExiste('estudiante.b.prueba@example.com')
    ? \App\Models\User::where('correo', 'estudiante.b.prueba@example.com')->first()
    : crearCuenta('Estudiante B Prueba', 22, 'estudiante.b.prueba@example.com', 'estudiante', $PASS);

$c = $yaExiste('estudiante.c.prueba@example.com')
    ? \App\Models\User::where('correo', 'estudiante.c.prueba@example.com')->first()
    : crearCuenta('Estudiante C Prueba', 21, 'estudiante.c.prueba@example.com', 'estudiante', $PASS);

$p1 = $yaExiste('profesional.prueba@example.com')
    ? \App\Models\User::where('correo', 'profesional.prueba@example.com')->first()
    : crearCuenta('Profesional Uno Prueba', 35, 'profesional.prueba@example.com', 'Psicólogo', $PASS);

$p2 = $yaExiste('profesional.dos.prueba@example.com')
    ? \App\Models\User::where('correo', 'profesional.dos.prueba@example.com')->first()
    : crearCuenta('Profesional Dos Prueba', 38, 'profesional.dos.prueba@example.com', 'Psicólogo', $PASS);

$adm = $yaExiste('admin.prueba@example.com')
    ? \App\Models\User::where('correo', 'admin.prueba@example.com')->first()
    : crearCuenta('Admin Prueba', 40, 'admin.prueba@example.com', 'Administrador', $PASS);

// Registro emocional de B (para CP-19: A intenta acceder a un recurso de B)
if ($b->emociones()->count() === 0) {
    $b->emociones()->create([
        'emocion' => 'tristeza',
        'energia' => 30,
        'nivel_estres_estimado' => 55.00,
        'recomendacion' => 'Registro sintético de QA.',
        'observaciones' => 'Dato sintético de prueba (estudiante B).',
        'contexto' => 'Clases',
        'alerta_burnout' => false,
    ]);
}

// Consentimiento vigente B <-> Profesional Dos (precondición CP-21:
// el Profesional Uno, sin autorización, intentará abrir un recurso ajeno -> 403)
if (\App\Models\Consentimiento::where('estudiante_id', $b->id)->where('profesional_id', $p2->id)->whereNull('revocado_en')->count() === 0) {
    $cons = new \App\Models\Consentimiento();
    $cons->estudiante_id = $b->id;
    $cons->profesional_id = $p2->id;
    $cons->alcance = ['registros'];
    $cons->otorgado_en = now();
    $cons->save();
}

echo 'DB in use: '.config('database.default').' :: '.config('database.connections.'.config('database.default').'.database').PHP_EOL;
echo 'Usuarios: '.json_encode(\App\Models\User::query()->orderBy('id')->get(['id', 'correo', 'rol'])->toArray()).PHP_EOL;
echo 'Registros emociones: '.\App\Models\RegistroEmocion::count().PHP_EOL;
echo 'Consentimientos vigentes: '.\App\Models\Consentimiento::whereNull('revocado_en')->count().PHP_EOL;
echo 'Roles: '.json_encode(\Spatie\Permission\Models\Role::pluck('name')->toArray()).PHP_EOL;
echo 'SEED OK'.PHP_EOL;
