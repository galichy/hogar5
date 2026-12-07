<?php
declare(strict_types=1);

/**
 * Uso:
 *   php bin/migrate.php            aplica migraciones pendientes
 *   php bin/migrate.php --status   lista estado de cada migración
 *   php bin/migrate.php --dry-run  muestra lo que se aplicaría
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo CLI');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Migrator;

$args = array_slice($argv, 1);
$log = static fn (string $m) => fwrite(STDOUT, $m . PHP_EOL);

try {
    $migrator = new Migrator(Migrator::pdoFromEnv(), BASE_PATH . '/database/migrations', $log);

    if (in_array('--status', $args, true)) {
        foreach ($migrator->status() as $row) {
            $log(str_pad($row['status'], 9) . ' ' . $row['version']);
        }
        exit(0);
    }

    $done = $migrator->migrate(in_array('--dry-run', $args, true));
    $log($done ? count($done) . ' migración(es) procesada(s).' : 'Base de datos al día.');
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
