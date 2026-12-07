<?php
declare(strict_types=1);

namespace App\Core\Security;

/** Cifrado simétrico (libsodium secretbox) con APP_KEY. Para secretos TOTP, etc. */
final class Crypto
{
    private static function key(): string
    {
        $key = base64_decode((string) env('APP_KEY', ''), true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException('APP_KEY inválida: debe ser base64 de 32 bytes.');
        }
        return $key;
    }

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return $nonce . sodium_crypto_secretbox($plain, $nonce, self::key());
    }

    public static function decrypt(string $cipher): string
    {
        $nonce = substr($cipher, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $box = substr($cipher, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open($box, $nonce, self::key());
        if ($plain === false) {
            throw new \RuntimeException('No se pudo descifrar (¿APP_KEY cambiada?).');
        }
        return $plain;
    }

    /** Token aleatorio en claro + su hash SHA-256 (lo que se guarda en BD). */
    public static function token(): array
    {
        $plain = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        return [$plain, hash('sha256', $plain)];
    }
}
