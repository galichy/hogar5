<?php
declare(strict_types=1);

/**
 * Tareas programadas. Programar cada minuto (o cada 5) en el hosting:
 *
 *   * * * * * php /ruta/bin/cron.php >> /ruta/storage/logs/cron.log 2>&1
 *
 * Cada tarea decide si le toca según scheduled_runs; un bloqueo de MySQL
 * (GET_LOCK) evita dos ejecuciones simultáneas.
 *   php bin/cron.php                 ejecuta lo que toque
 *   php bin/cron.php --force=tarea   fuerza una tarea (ocr_retry | warranty_alerts | vault_reminders | maintenance_reminders | underinsurance | purge)
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Modules\Broker\Services\UnderinsuranceService;
use App\Modules\Maintenance\MaintenanceService;
use App\Modules\Notifications\WarrantyAlerts;
use App\Modules\Receipts\Services\ReceiptService;
use App\Modules\Vault\VaultService;

$force = null;
foreach ($argv as $a) {
    if (str_starts_with($a, '--force=')) {
        $force = substr($a, 8);
    }
}
$log = static fn (string $m) => fwrite(STDOUT, '[' . date('Y-m-d H:i:s') . '] ' . $m . PHP_EOL);

if ((int) Database::value("SELECT GET_LOCK('gh_cron', 0)") !== 1) {
    $log('otra ejecución en curso; salgo');
    exit(0);
}

/** @var array<string,array{due:callable(?string):bool,run:callable():string}> */
$tasks = [
    // Tickets que se quedaron sin leer (el usuario cerró la app, timeout…)
    'ocr_retry' => [
        'due' => static fn (?string $last) => true,
        'run' => static function (): string {
            $rows = Database::all(
                "SELECT tenant_id, id FROM receipts
                  WHERE deleted_at IS NULL AND ocr_attempts < ?
                    AND ((status = 'uploaded' AND updated_at < NOW() - INTERVAL 1 MINUTE)
                      OR (status = 'processing' AND processing_started_at < NOW() - INTERVAL 5 MINUTE))
                  ORDER BY id LIMIT 20",
                [ReceiptService::MAX_ATTEMPTS]
            );
            foreach ($rows as $r) {
                ReceiptService::process((int) $r['tenant_id'], (int) $r['id']);
            }
            return count($rows) . ' ticket(s)';
        },
    ],
    // Avisos de garantía: una vez al día a partir de las 09:00
    'warranty_alerts' => [
        'due' => static fn (?string $last) => (int) date('G') >= 9 && ($last === null || substr($last, 0, 10) < date('Y-m-d')),
        'run' => static fn (): string => WarrantyAlerts::run() . ' email(s)',
    ],
    // Recordatorios de vencimiento de documentos de la bóveda (póliza, certificados…)
    'vault_reminders' => [
        'due' => static fn (?string $last) => (int) date('G') >= 9 && ($last === null || substr($last, 0, 10) < date('Y-m-d')),
        'run' => static fn (): string => VaultService::sendReminders() . ' email(s)',
    ],
    // Recordatorios de mantenimiento del hogar (caldera, filtros, detectores…)
    'maintenance_reminders' => [
        'due' => static fn (?string $last) => (int) date('G') >= 9 && ($last === null || substr($last, 0, 10) < date('Y-m-d')),
        'run' => static fn (): string => MaintenanceService::sendReminders() . ' email(s)',
    ],
    // Infraseguro: revisión nocturna (además del recálculo al tocar el inventario)
    'underinsurance' => [
        'due' => static fn (?string $last) => (int) date('G') >= 2 && ($last === null || substr($last, 0, 10) < date('Y-m-d')),
        'run' => static fn (): string => UnderinsuranceService::checkAll() . ' cliente(s)',
    ],
    // Limpieza: contadores de rate limit caducados y tokens usados/caducados
    'purge' => [
        'due' => static fn (?string $last) => $last === null || strtotime($last) < time() - 3600,
        'run' => static function (): string {
            $a = Database::exec('DELETE FROM rate_limits WHERE reset_at < NOW()');
            $b = Database::exec('DELETE FROM auth_tokens WHERE expires_at < NOW() - INTERVAL 7 DAY');
            return "$a rate_limits, $b tokens";
        },
    ],
];

$exit = 0;
foreach ($tasks as $name => $task) {
    $last = Database::value('SELECT last_run_at FROM scheduled_runs WHERE task = ?', [$name]);
    if ($force !== $name && ($force !== null || !($task['due'])($last))) {
        continue;
    }
    $t0 = hrtime(true);
    try {
        $msg = ($task['run'])();
        $status = 'ok';
    } catch (\Throwable $e) {
        $msg = $e->getMessage();
        $status = 'error';
        $exit = 1;
    }
    $ms = (int) ((hrtime(true) - $t0) / 1e6);
    Database::exec(
        'INSERT INTO scheduled_runs (task, last_run_at, last_status, last_message, duration_ms) VALUES (?, NOW(), ?, ?, ?)
         ON DUPLICATE KEY UPDATE last_run_at = VALUES(last_run_at), last_status = VALUES(last_status),
                                 last_message = VALUES(last_message), duration_ms = VALUES(duration_ms)',
        [$name, $status, mb_substr($msg, 0, 500), $ms]
    );
    $log("$name: $status · $msg · {$ms} ms");
}
Database::value("SELECT RELEASE_LOCK('gh_cron')");
exit($exit);
