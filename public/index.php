<?php
declare(strict_types=1);

// Servidor de desarrollo (php -S): servir ficheros estáticos directamente
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($file !== __FILE__ && is_file($file)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

(new App\Core\App())
    ->handle(App\Core\Request::fromGlobals())
    ->send();
