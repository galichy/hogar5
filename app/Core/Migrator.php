<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

/**
 * Runner de migraciones SQL versionadas (solo hacia delante).
 *
 *  - Ficheros database/migrations/NNN_nombre.sql, aplicados en orden.
 *  - Tabla schema_migrations(version, checksum, applied_at, execution_ms).
 *  - GET_LOCK evita dos ejecuciones simultáneas (p.ej. dos deploys seguidos).
 *  - Si una migración ya aplicada cambia de contenido -> aborta (checksum).
 *  - Divide sentencias por ';' respetando comillas y comentarios.
 *    (No usar DELIMITER/procedimientos en las migraciones.)
 */
final class Migrator
{
    private const LOCK_NAME = 'app_schema_migrations';

    /** @var callable(string):void */
    private $log;

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $dir,
        ?callable $log = null,
    ) {
        $this->log = $log ?? static function (string $m): void {};
    }

    public static function pdoFromEnv(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            env('DB_HOST', '127.0.0.1'),
            env('DB_PORT', '3306'),
            env('DB_DATABASE'),
            env('DB_CHARSET', 'utf8mb4'),
        );
        $pdo = new PDO($dsn, (string) env('DB_USERNAME'), (string) env('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // NOW()/CURRENT_DATE en la misma hora que PHP (en hosting compartido MySQL suele ir en UTC)
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        return $pdo;
    }

    /** @return array<int, array{version:string, status:string}> */
    public function status(): array
    {
        $this->ensureTable();
        $applied = $this->applied();
        $out = [];
        foreach ($this->files() as $version => $path) {
            $state = 'pending';
            if (isset($applied[$version])) {
                $state = hash_equals($applied[$version], $this->checksum($path)) ? 'applied' : 'MODIFIED';
            }
            $out[] = ['version' => $version, 'status' => $state];
        }
        return $out;
    }

    /**
     * Aplica las migraciones pendientes.
     * @return string[] versiones aplicadas
     */
    public function migrate(bool $dryRun = false): array
    {
        $this->ensureTable();

        $got = (int) $this->pdo->query("SELECT GET_LOCK('" . self::LOCK_NAME . "', 30)")->fetchColumn();
        if ($got !== 1) {
            throw new RuntimeException('Otra migración está en curso (no se pudo obtener el lock).');
        }

        try {
            $applied = $this->applied();
            $done = [];

            foreach ($this->files() as $version => $path) {
                $checksum = $this->checksum($path);

                if (isset($applied[$version])) {
                    if (!hash_equals($applied[$version], $checksum)) {
                        throw new RuntimeException(
                            "La migración ya aplicada '$version' ha sido modificada. "
                            . 'No edites migraciones antiguas: crea una nueva.'
                        );
                    }
                    continue;
                }

                $statements = self::splitSql((string) file_get_contents($path));
                ($this->log)(sprintf('%s %s (%d sentencias)', $dryRun ? '[dry-run]' : '→', $version, count($statements)));
                if ($dryRun) {
                    $done[] = $version;
                    continue;
                }

                $t0 = hrtime(true);
                foreach ($statements as $i => $sql) {
                    try {
                        $this->pdo->exec($sql);
                    } catch (\PDOException $e) {
                        throw new RuntimeException(sprintf(
                            "Error en %s, sentencia #%d: %s\n---\n%s",
                            $version, $i + 1, $e->getMessage(), mb_substr($sql, 0, 400)
                        ), 0, $e);
                    }
                }
                $ms = (int) ((hrtime(true) - $t0) / 1_000_000);

                $stmt = $this->pdo->prepare(
                    'INSERT INTO schema_migrations (version, checksum, execution_ms) VALUES (?, ?, ?)'
                );
                $stmt->execute([$version, $checksum, $ms]);
                ($this->log)("  ✓ $version ({$ms} ms)");
                $done[] = $version;
            }

            return $done;
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK('" . self::LOCK_NAME . "')");
        }
    }

    /**
     * Divide un script SQL en sentencias. Respeta '...', "...", `...`,
     * comentarios "-- ", "#" y bloques /* *\/.
     * @return string[]
     */
    public static function splitSql(string $sql): array
    {
        $statements = [];
        $buf = '';
        $len = strlen($sql);
        $quote = null;

        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            $n = $sql[$i + 1] ?? '';

            if ($quote !== null) {
                $buf .= $c;
                if ($c === '\\' && $quote !== '`') {        // escape dentro de cadena
                    $buf .= $n;
                    $i++;
                } elseif ($c === $quote) {
                    if ($n === $quote) {                     // comilla duplicada ''
                        $buf .= $n;
                        $i++;
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            if ($c === '-' && $n === '-' && in_array($sql[$i + 2] ?? "\n", [' ', "\t", "\n", "\r"], true)) {
                $i = self::skipToEol($sql, $i);
                $buf .= "\n";
                continue;
            }
            if ($c === '#') {
                $i = self::skipToEol($sql, $i);
                $buf .= "\n";
                continue;
            }
            if ($c === '/' && $n === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $len : $end + 1;
                $buf .= ' ';
                continue;
            }
            if ($c === "'" || $c === '"' || $c === '`') {
                $quote = $c;
                $buf .= $c;
                continue;
            }
            if ($c === ';') {
                if (trim($buf) !== '') {
                    $statements[] = trim($buf);
                }
                $buf = '';
                continue;
            }
            $buf .= $c;
        }

        if (trim($buf) !== '') {
            $statements[] = trim($buf);
        }
        return $statements;
    }

    private static function skipToEol(string $sql, int $i): int
    {
        $eol = strpos($sql, "\n", $i);
        return $eol === false ? strlen($sql) : $eol;
    }

    private function ensureTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(190) NOT NULL PRIMARY KEY,
                checksum CHAR(64) NOT NULL,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                execution_ms INT UNSIGNED NOT NULL DEFAULT 0
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** @return array<string,string> version => checksum */
    private function applied(): array
    {
        return $this->pdo->query('SELECT version, checksum FROM schema_migrations')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** @return array<string,string> version => ruta, ordenado */
    private function files(): array
    {
        $files = glob(rtrim($this->dir, '/\\') . '/*.sql') ?: [];
        $out = [];
        foreach ($files as $f) {
            $name = basename($f, '.sql');
            if (!preg_match('/^\d{3,}_[a-z0-9_]+$/', $name)) {
                throw new RuntimeException("Nombre de migración inválido: $name (formato NNN_descripcion.sql)");
            }
            $out[$name] = $f;
        }
        ksort($out, SORT_NATURAL);
        return $out;
    }

    private function checksum(string $path): string
    {
        // normaliza finales de línea: un checkout en Windows (CRLF) no cambia el checksum
        return hash('sha256', str_replace("\r\n", "\n", (string) file_get_contents($path)));
    }
}
