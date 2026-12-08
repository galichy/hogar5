<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    /** @var array<string,string> parámetros de ruta */
    public array $params = [];

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $server,
        public readonly array $cookies,
        public readonly array $files = [],
    ) {}

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim(rawurldecode($path), '/');
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $path,
            $_GET,
            $_POST,
            $_SERVER,
            $_COOKIE,
            $_FILES,
        );
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    public function param(string $key): ?string
    {
        return $this->params[$key] ?? null;
    }

    /** Host sin puerto, en minúsculas. */
    public function host(): string
    {
        $h = strtolower((string) ($this->server['HTTP_HOST'] ?? $this->server['SERVER_NAME'] ?? 'localhost'));
        // sin puerto ni punto final (FQDN "hogar5.com." es el mismo host)
        return rtrim(preg_replace('/:\d+$/', '', $h) ?? $h, '.');
    }

    public function isSecure(): bool
    {
        return ($this->server['HTTPS'] ?? '') === 'on'
            || ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    /** Origen de la petición (esquema + host + puerto) para enlaces absolutos en emails. */
    public function baseUrl(): string
    {
        $host = (string) ($this->server['HTTP_HOST'] ?? 'localhost');
        return ($this->isSecure() ? 'https' : 'http') . '://' . $host;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return mb_substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function acceptLanguage(): string
    {
        return (string) ($this->server['HTTP_ACCEPT_LANGUAGE'] ?? '');
    }
}
