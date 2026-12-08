<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\App;
use App\Core\Database;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use PHPUnit\Framework\TestCase;

/**
 * Base de los tests con base de datos real.
 *
 * Usa una base de datos PROPIA que se borra y se vuelve a crear al empezar:
 * TEST_DB_DATABASE (por defecto garantias_test; el nombre debe acabar en _test).
 * Las credenciales salen del entorno o del .env (DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD).
 * Si no hay servidor MySQL/MariaDB, los tests se omiten.
 */
abstract class IntegrationTestCase extends TestCase
{
    private static bool $ready = false;
    private static ?string $skip = null;
    protected static string $storage = '';

    public static function setUpBeforeClass(): void
    {
        if (self::$ready || self::$skip !== null) {
            return;
        }
        if (is_file(BASE_PATH . '/.env')) {
            \Dotenv\Dotenv::createUnsafeImmutable(BASE_PATH)->safeLoad();
        }
        $db = (string) (getenv('TEST_DB_DATABASE') ?: 'garantias_test');
        if (!preg_match('/^[a-z0-9_]+_test$/', $db)) {
            self::$skip = "TEST_DB_DATABASE debe acabar en _test (es «{$db}»)";
            return;
        }
        try {
            $server = new \PDO(
                sprintf('mysql:host=%s;port=%s;charset=utf8mb4', env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306')),
                (string) env('DB_USERNAME', 'root'), (string) env('DB_PASSWORD', ''),
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 3]
            );
        } catch (\PDOException $e) {
            self::$skip = 'Sin base de datos para tests de integración: ' . $e->getMessage();
            return;
        }
        $server->exec("DROP DATABASE IF EXISTS `{$db}`");
        $server->exec("CREATE DATABASE `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        putenv("DB_DATABASE={$db}");
        $_ENV['DB_DATABASE'] = $db;
        self::$storage = sys_get_temp_dir() . '/gh_test_' . bin2hex(random_bytes(4));
        foreach (['sessions', 'logs', 'cache'] as $d) {
            @mkdir(self::$storage . '/' . $d, 0700, true);
        }
        putenv('STORAGE_PATH=' . self::$storage);
        putenv('MAIL_DRIVER=log');
        putenv('APP_BASE_DOMAIN=localhost');
        putenv('APP_DEBUG=false');
        putenv('DEFAULT_TENANT_SLUG=principal');
        if (!getenv('APP_KEY')) {
            putenv('APP_KEY=' . base64_encode(random_bytes(32)));
        }

        $pdo = Migrator::pdoFromEnv();
        (new Migrator($pdo, BASE_PATH . '/database/migrations'))->migrate();
        Database::setPdo($pdo);
        self::$ready = true;
    }

    protected static function isReady(): bool
    {
        return self::$ready;
    }

    protected function setUp(): void
    {
        if (self::$skip !== null) {
            $this->markTestSkipped(self::$skip);
        }
    }

    /**
     * Ejecuta una petición dentro del proceso, con una sesión limpia que
     * contiene solo $session (p. ej. ['user_id' => 5, 'tenant_id' => 1]).
     */
    protected function request(string $method, string $uri, string $host, array $session = [], array $post = []): Response
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        ini_set('session.use_cookies', '0');
        ini_set('session.use_only_cookies', '0');
        ini_set('session.cache_limiter', '');
        ini_set('session.use_strict_mode', '0');
        session_save_path(self::$storage . '/sessions');
        session_id(bin2hex(random_bytes(16)));
        session_start();
        $_SESSION = $session + ['_csrf' => 'test-csrf'];
        if ($method === 'POST') {
            $post += ['_csrf' => 'test-csrf'];
        }

        $path = '/' . trim((string) parse_url($uri, PHP_URL_PATH), '/');
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);
        $req = new Request($method, $path, $query, $post, ['HTTP_HOST' => $host, 'REMOTE_ADDR' => '127.0.0.1', 'REQUEST_URI' => $uri], []);
        $res = (new App())->handle($req);
        App::$tenant = null;
        return $res;
    }

    protected static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
