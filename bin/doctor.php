<?php
declare(strict_types=1);

/**
 * Diagnóstico del servidor antes (y después) de abrir el piloto.
 *
 *   php bin/doctor.php                      revisa configuración, BD, almacenamiento, correo, cron…
 *   php bin/doctor.php --mail=tu@correo.es  además envía un email de prueba por SMTP
 *
 * Sale con código 1 si hay algún error (✗). Los avisos (!) no bloquean.
 * Nunca imprime contraseñas ni claves: solo si están puestas.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Mail\Mailer;
use App\Core\Migrator;

$mailTo = null;
foreach ($argv as $a) {
    if (str_starts_with($a, '--mail=')) {
        $mailTo = substr($a, 7);
    }
}

$errors = 0;
$warnings = 0;
$ok = static fn (string $m) => fwrite(STDOUT, "  \u{2713} $m" . PHP_EOL);
$warn = static function (string $m) use (&$warnings): void { $warnings++; fwrite(STDOUT, "  ! $m" . PHP_EOL); };
$err = static function (string $m) use (&$errors): void { $errors++; fwrite(STDOUT, "  \u{2717} $m" . PHP_EOL); };
$section = static fn (string $t) => fwrite(STDOUT, PHP_EOL . $t . PHP_EOL);
$check = static function (bool $cond, string $okMsg, string $failMsg, bool $fatal = true) use ($ok, $warn, $err): bool {
    $cond ? $ok($okMsg) : ($fatal ? $err($failMsg) : $warn($failMsg));
    return $cond;
};

$env = (string) env('APP_ENV', 'production');
$prod = $env === 'production';
fwrite(STDOUT, 'Diagnóstico · entorno ' . $env . ' · ' . date('Y-m-d H:i') . PHP_EOL);

// --------------------------------------------------------------------- PHP
$section('PHP');
$check(PHP_VERSION_ID >= 80200, 'PHP ' . PHP_VERSION, 'PHP ' . PHP_VERSION . ': se necesita 8.2 o superior');
foreach (['pdo_mysql', 'gd', 'fileinfo', 'mbstring', 'json', 'sodium', 'intl', 'curl'] as $ext) {
    $check(extension_loaded($ext), "extensión $ext", "falta la extensión $ext", $ext !== 'intl');
}
if (extension_loaded('gd')) {
    $check(function_exists('imagewebp'), 'GD con WebP', 'GD sin WebP: las fotos no se podrán comprimir');
}
$mem = ini_get('memory_limit');
$bytes = static function (string $v): int {
    $n = (int) $v;
    return match (strtolower(substr($v, -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n };
};
$check($mem === '-1' || $bytes((string) $mem) >= 256 << 20, "memory_limit $mem", "memory_limit $mem: recomendable 256M para el PDF", false);
$upload = (int) env('UPLOAD_MAX_MB', 15);
$check($bytes((string) ini_get('upload_max_filesize')) >= $upload << 20 && $bytes((string) ini_get('post_max_size')) >= $upload << 20,
    'upload_max_filesize / post_max_size ≥ ' . $upload . ' MB',
    'upload_max_filesize (' . ini_get('upload_max_filesize') . ') o post_max_size (' . ini_get('post_max_size') . ") < UPLOAD_MAX_MB ($upload MB)", false);

// --------------------------------------------------------------------- .env
$section('Configuración (.env)');
$check(is_file(BASE_PATH . '/.env'), '.env presente', 'no hay .env (copia .env.example y rellénalo)');
$key = base64_decode((string) env('APP_KEY', ''), true);
$check($key !== false && strlen($key) === 32, 'APP_KEY válida', 'APP_KEY no es base64 de 32 bytes');
$url = (string) env('APP_URL', '');
if ($prod) {
    $check(!env('APP_DEBUG', false), 'APP_DEBUG=false', 'APP_DEBUG=true en producción: muestra errores internos');
    $check(str_starts_with($url, 'https://'), 'APP_URL con https', "APP_URL debe empezar por https:// ($url)");
    $check((bool) env('SESSION_SECURE_COOKIE', false), 'SESSION_SECURE_COOKIE=true', 'SESSION_SECURE_COOKIE debe ser true en producción');
    $check(env('APP_BASE_DOMAIN', 'localhost') !== 'localhost', 'APP_BASE_DOMAIN=' . env('APP_BASE_DOMAIN'), 'APP_BASE_DOMAIN sigue en localhost');
} else {
    $warn("APP_ENV=$env (en el servidor del piloto pon production)");
}
$tz = (string) env('APP_TIMEZONE', 'Europe/Madrid');
$check(in_array($tz, timezone_identifiers_list(), true), "zona horaria $tz", "APP_TIMEZONE no válida ($tz)");

// --------------------------------------------------------------------- BD
$section('Base de datos');
$dbOk = false;
try {
    $pdo = Migrator::pdoFromEnv();
    Database::setPdo($pdo);
    $ok('conexión a ' . env('DB_DATABASE') . ' (' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . ')');
    $dbOk = true;
    $status = (new Migrator($pdo, BASE_PATH . '/database/migrations'))->status();
    $pending = array_column(array_filter($status, fn ($s) => $s['status'] === 'pending'), 'version');
    $modified = array_column(array_filter($status, fn ($s) => $s['status'] === 'MODIFIED'), 'version');
    $check(!$pending, count($status) . ' migraciones aplicadas', 'migraciones pendientes: ' . implode(', ', $pending) . ' (php bin/migrate.php)');
    $check(!$modified, 'ninguna migración modificada', 'migraciones modificadas tras aplicarse: ' . implode(', ', $modified));
    // NOW() de MySQL se usa en consultas de vencimientos: debe ir con la misma hora que PHP
    $drift = abs((int) strtotime((string) Database::value('SELECT NOW()')) - time());   // hora de pared de MySQL leída en la zona de PHP
    $check($drift < 120, 'hora de MySQL y de PHP coinciden',
        'la hora de MySQL difiere ' . round($drift / 60) . ' min de la de PHP (zona horaria): los avisos de vencimiento se desfasan', false);
} catch (Throwable $e) {
    $err('no conecta: ' . $e->getMessage());
}

// --------------------------------------------------------------------- Almacenamiento
$section('Almacenamiento');
$storage = storage_path();
$real = realpath($storage);
$check($real !== false && is_writable($real), "storage escribible ($storage)", "storage no existe o no es escribible ($storage)");
if ($real !== false) {
    $public = realpath(BASE_PATH . '/public');
    $check(!str_starts_with($real, (string) $public), 'storage fuera de public/', 'storage está dentro de public/: los tickets serían accesibles por URL');
    foreach (['logs', 'sessions', 'cache'] as $d) {
        if (!is_dir("$real/$d")) {
            @mkdir("$real/$d", 0700, true);
        }
        $check(is_writable("$real/$d"), "storage/$d escribible", "storage/$d no es escribible");
    }
    $free = @disk_free_space($real);
    if ($free !== false) {
        $gb = $free / 1024 ** 3;
        $check($gb >= 2, sprintf('%.1f GB libres', $gb), sprintf('solo %.1f GB libres en disco', $gb), false);
    }
}

// --------------------------------------------------------------------- Correo
$section('Correo');
$driver = (string) env('MAIL_DRIVER', 'smtp');
if ($driver === 'log') {
    $prod ? $err('MAIL_DRIVER=log: los clientes no recibirán emails') : $warn('MAIL_DRIVER=log (los emails van a storage/logs/mail.log)');
} else {
    $missing = array_filter(['MAIL_HOST', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_FROM_ADDRESS'], fn ($k) => (string) env($k, '') === '');
    $check(!$missing, 'SMTP configurado (' . env('MAIL_HOST') . ':' . env('MAIL_PORT', 465) . ')', 'faltan: ' . implode(', ', $missing));
    $from = (string) env('MAIL_FROM_ADDRESS', '');
    $check(!str_ends_with($from, '@tudominio.com'), "remitente $from", 'MAIL_FROM_ADDRESS sigue con el valor de ejemplo');
}
if ($mailTo !== null) {
    if (!filter_var($mailTo, FILTER_VALIDATE_EMAIL)) {
        $err("--mail: dirección no válida ($mailTo)");
    } else {
        try {
            Mailer::send($mailTo, 'Prueba de correo · ' . env('APP_NAME', 'App'), '<p>Si lees esto, el envío de emails funciona.</p><p>' . date('Y-m-d H:i:s') . '</p>');
            $ok("email de prueba enviado a $mailTo" . ($driver === 'log' ? ' (en mail.log)' : ''));
        } catch (Throwable $e) {
            $err('fallo al enviar: ' . $e->getMessage());
        }
    }
}

// --------------------------------------------------------------------- OCR
$section('OCR');
$ocr = (string) env('OCR_PROVIDER', 'openai');
if ($ocr === 'demo') {
    $prod ? $err('OCR_PROVIDER=demo: devuelve un ticket inventado') : $warn('OCR_PROVIDER=demo (solo para pruebas)');
} elseif ($ocr === 'openai') {
    $check((string) env('OPENAI_API_KEY', '') !== '', 'OpenAI configurado (' . env('OPENAI_MODEL', 'gpt-4o-mini') . ')',
        'falta OPENAI_API_KEY: los clientes tendrán que escribir los tickets a mano', false);
} else {
    $ok("proveedor $ocr");
}

// --------------------------------------------------------------------- Datos y cron
if ($dbOk) {
    $section('Datos y tareas');
    $slug = (string) env('DEFAULT_TENANT_SLUG', 'principal');
    $t = Database::one('SELECT * FROM tenants WHERE slug = ?', [$slug]);
    if ($check($t !== null, "tenant por defecto «{$slug}»", "no existe el tenant «{$slug}» (DEFAULT_TENANT_SLUG)")) {
        $check(!str_contains((string) $t['legal_name'], '(configurar)'), 'razón social: ' . $t['legal_name'],
            'la razón social sigue siendo la de ejemplo: php bin/console.php tenant:update ' . $slug . ' legal_name="…"', false);
        $check((string) $t['contact_email'] !== '' && (string) $t['contact_phone'] !== '', 'email y teléfono de contacto',
            'faltan contact_email o contact_phone del tenant (salen en la app y en los emails)', false);
        $admins = (int) Database::value(
            "SELECT COUNT(*) FROM users WHERE tenant_id = ? AND role = 'tenant_admin' AND status = 'active' AND deleted_at IS NULL", [$t['id']]
        );
        $check($admins > 0, "$admins administrador(es) activo(s)", 'no hay ningún administrador activo (php bin/console.php create-staff …)');
        $docs = array_column(Database::all('SELECT DISTINCT doc FROM tenant_legal_docs WHERE tenant_id = ?', [$t['id']]), 'doc');
        $check(count($docs) === 2, 'condiciones y privacidad publicadas', 'faltan textos legales en /gestion/legal (' . implode(', ', array_diff(['terms', 'privacy'], $docs)) . ')', $prod);
        $codes = (int) Database::value('SELECT COUNT(*) FROM invite_codes WHERE tenant_id = ? AND is_active = 1', [$t['id']]);
        $check($codes > 0, "$codes código(s) de alta activos", 'no hay códigos de alta activos', false);
    }

    $runs = Database::all('SELECT task, last_run_at, last_status, last_message FROM scheduled_runs ORDER BY task');
    if (!$runs) {
        $warn('el cron no se ha ejecutado nunca: * * * * * php ' . BASE_PATH . '/bin/cron.php >> ' . storage_path('logs/cron.log') . ' 2>&1');
    } else {
        $last = max(array_map(fn ($r) => strtotime((string) $r['last_run_at']), $runs));
        $check(time() - $last < 900, 'cron activo (última ejecución ' . date('Y-m-d H:i', $last) . ')',
            'el cron no se ejecuta desde ' . date('Y-m-d H:i', $last) . ' (¿está programado?)', $prod);
        foreach ($runs as $r) {
            if ($r['last_status'] !== 'ok') {
                $err("tarea {$r['task']}: {$r['last_message']}");
            }
        }
    }
    $failed = (int) Database::value("SELECT COUNT(*) FROM notifications WHERE status = 'failed' AND created_at > NOW() - INTERVAL 7 DAY");
    $check($failed === 0, 'sin emails fallidos en 7 días', "$failed email(s) fallidos en los últimos 7 días (tabla notifications)", false);
}

// --------------------------------------------------------------------- Despliegue
$section('Despliegue');
if (env('DEPLOY_HOOK_ENABLED', false)) {
    $check(strlen((string) env('DEPLOY_TOKEN', '')) >= 32, 'deploy-hook con token largo', 'DEPLOY_HOOK_ENABLED=true con DEPLOY_TOKEN de menos de 32 caracteres');
} else {
    $ok('deploy-hook desactivado');
}
$check(!is_file(storage_path('maintenance.flag')), 'modo mantenimiento desactivado', 'storage/maintenance.flag existe: la web responde 503', false);

fwrite(STDOUT, PHP_EOL . ($errors ? "$errors error(es)" : 'Sin errores') . ($warnings ? ", $warnings aviso(s)" : '') . PHP_EOL);
exit($errors ? 1 : 0);
