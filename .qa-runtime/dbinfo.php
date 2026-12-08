<?php
// QA runtime helper: prints the ACTIVE database binding for the Laravel app.
// Used only to prove the QA server is bound to the isolated SQLite DB.
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$driver = config('database.default');
$db = config('database.connections.' . $driver . '.database');
echo 'driver=' . $driver . PHP_EOL;
echo 'database=' . $db . PHP_EOL;
echo 'usuarios=' . \App\Models\User::count() . PHP_EOL;
