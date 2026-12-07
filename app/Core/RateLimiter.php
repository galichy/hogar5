<?php
declare(strict_types=1);

namespace App\Core;

/** Límite de intentos por ventana de tiempo, persistido en la tabla rate_limits. */
final class RateLimiter
{
    /** Registra un intento. Devuelve false si se ha superado el máximo. */
    public static function hit(string $bucket, int $max, int $windowSeconds): bool
    {
        $bucket = mb_substr($bucket, 0, 190);
        Database::exec(
            'INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (?, 1, NOW() + INTERVAL ? SECOND)
             ON DUPLICATE KEY UPDATE
               hits     = IF(reset_at < NOW(), 1, hits + 1),
               reset_at = IF(reset_at < NOW(), NOW() + INTERVAL ? SECOND, reset_at)',
            [$bucket, $windowSeconds, $windowSeconds]
        );
        return (int) Database::value('SELECT hits FROM rate_limits WHERE bucket = ?', [$bucket]) <= $max;
    }

    public static function clear(string $bucket): void
    {
        Database::exec('DELETE FROM rate_limits WHERE bucket = ?', [$bucket]);
    }
}
