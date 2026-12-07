<?php
declare(strict_types=1);

/**
 * Hook post-despliegue para hosting SIN acceso SSH (despliegue por SFTP).
 * Lo llama GitHub Actions tras subir los ficheros:
 *
 *   curl -fsS -X POST -H "X-Deploy-Token: $DEPLOY_TOKEN" https://app.tudominio.com/deploy-hook.php
 *
 * Acciones: aplica migraciones, limpia caché/opcache y verifica permisos de
 * escritura en /storage. Responde JSON {ok:bool, ...}.
 * Desactivado salvo DEPLOY_HOOK_ENABLED=true en .env.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Migrator;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$reply = static function (int $code, array $body): never {
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
};

$expected = (string) env('DEPLOY_TOKEN', '');
$given    = (string) ($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '');

if (!env('DEPLOY_HOOK_ENABLED', false) || strlen($expected) < 32) {
    $reply(404, ['ok' => false]);
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !hash_equals($expected, $given)) {
    usleep(random_int(200_000, 600_000));   // frena fuerza bruta
    $reply(403, ['ok' => false, 'error' => 'forbidden']);
}

@set_time_limit(300);
$result = ['ok' => true, 'migrations' => [], 'cache_cleared' => 0, 'storage' => []];
$log = [];

// 1) Migraciones
try {
    $migrator = new Migrator(
        Migrator::pdoFromEnv(),
        BASE_PATH . '/database/migrations',
        static function (string $m) use (&$log): void { $log[] = $m; }
    );
    $result['migrations'] = $migrator->migrate();
} catch (Throwable $e) {
    $result['ok'] = false;
    $result['migration_error'] = $e->getMessage();
}
$result['log'] = $log;

// 2) Limpiar caché de la aplicación y OPcache
$cacheDir = storage_path('cache');
if (is_dir($cacheDir)) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($cacheDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $f) {
        if ($f->getFilename() === '.gitkeep') {
            continue;
        }
        $f->isDir() ? @rmdir($f->getPathname()) : (@unlink($f->getPathname()) && $result['cache_cleared']++);
    }
}
if (function_exists('opcache_reset')) {
    $result['opcache_reset'] = @opcache_reset();
}

// 3) Verificar /storage escribible (crea carpetas si faltan)
foreach (['tickets', 'polizas', 'vault', 'items', 'reports', 'brand', 'cache', 'tmp', 'logs', 'sessions'] as $dir) {
    $path = storage_path($dir);
    if (!is_dir($path)) {
        @mkdir($path, 0750, true);
    }
    $probe = $path . '/.write-test-' . bin2hex(random_bytes(4));
    $ok = @file_put_contents($probe, 'ok') !== false;
    if ($ok) {
        @unlink($probe);
    }
    $result['storage'][$dir] = $ok ? 'writable' : 'NOT WRITABLE';
    if (!$ok) {
        $result['ok'] = false;
    }
}

// 4) Comprobar que storage NO es accesible desde la web (debe estar fuera de public)
$result['storage_outside_public'] = !str_starts_with(
    realpath(storage_path()) ?: '',
    realpath(__DIR__) ?: "\0"
);
if (!$result['storage_outside_public']) {
    $result['ok'] = false;
}

$reply($result['ok'] ? 200 : 500, $result);
