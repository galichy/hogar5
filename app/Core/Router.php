<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Router mínimo con parámetros {nombre} y opciones por ruta:
 *   'auth' => 'client' | 'staff' | 'guest' | null
 *   'csrf' => bool (por defecto true en POST)
 */
final class Router
{
    /** @var array<int,array{method:string,regex:string,handler:array|callable,opts:array}> */
    private array $routes = [];

    public function get(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('GET', $path, $handler, $opts);
    }

    public function post(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('POST', $path, $handler, $opts);
    }

    private function add(string $method, string $path, array|callable $handler, array $opts): void
    {
        $regex = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[A-Za-z0-9_.-]+)', rtrim($path, '/') ?: '/');
        $this->routes[] = ['method' => $method, 'regex' => '#^' . $regex . '$#', 'handler' => $handler, 'opts' => $opts];
    }

    /** @return array{handler:array|callable,opts:array,params:array<string,string>} */
    public function match(string $method, string $path): array
    {
        $allowed = false;
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) {
                continue;
            }
            if ($r['method'] !== $method && !($method === 'HEAD' && $r['method'] === 'GET')) {
                $allowed = true;
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            return ['handler' => $r['handler'], 'opts' => $r['opts'], 'params' => $params];
        }
        throw new HttpException($allowed ? 405 : 404);
    }
}
