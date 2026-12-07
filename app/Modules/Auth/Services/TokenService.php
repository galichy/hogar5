<?php
declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Mail\Mailer;
use App\Core\Security\Crypto;
use App\Core\Tenant\Tenant;
use App\Core\View;

/**
 * Tokens de un solo uso (magic link, fijar contraseña…). En BD solo se guarda
 * el hash SHA-256; el token en claro solo viaja en el email.
 */
final class TokenService
{
    public const TTL = [
        'magic_login'    => 15 * 60,
        'invite'         => 7 * 86400,
        'password_reset' => 48 * 3600,
        'email_verify'   => 48 * 3600,
    ];

    /** Crea un token y devuelve el valor en claro. */
    public static function issue(int $tenantId, int $userId, string $purpose, ?string $ip = null): string
    {
        [$plain, $hash] = Crypto::token();
        // invalida tokens anteriores del mismo tipo
        Database::exec(
            'UPDATE auth_tokens SET used_at = NOW() WHERE user_id = ? AND purpose = ? AND used_at IS NULL',
            [$userId, $purpose]
        );
        Database::insert('auth_tokens', [
            'tenant_id'  => $tenantId,
            'user_id'    => $userId,
            'purpose'    => $purpose,
            'token_hash' => $hash,
            'expires_at' => date('Y-m-d H:i:s', time() + self::TTL[$purpose]),
            'created_ip' => $ip !== null ? (@inet_pton($ip) ?: null) : null,
        ]);
        return $plain;
    }

    /** Devuelve la fila del token si es válido (sin consumirlo). */
    public static function find(string $plain, string $purpose, int $tenantId): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{20,100}$/', $plain)) {
            return null;
        }
        return Database::one(
            'SELECT * FROM auth_tokens
              WHERE token_hash = ? AND purpose = ? AND tenant_id = ?
                AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $plain), $purpose, $tenantId]
        );
    }

    /** Consume el token de forma atómica. true si este proceso lo consumió. */
    public static function consume(int $tokenId): bool
    {
        return Database::exec('UPDATE auth_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL', [$tokenId]) === 1;
    }

    /**
     * Envía el enlace de acceso al cliente, en su idioma, con la marca del mediador.
     * Devuelve la URL (solo se muestra en pantalla en desarrollo con MAIL_DRIVER=log).
     */
    public static function sendMagicLink(Tenant $tenant, array $user, string $baseUrl, ?string $ip, bool $isWelcome = false): string
    {
        $url = $baseUrl . '/entrar/' . self::issue($tenant->id, (int) $user['id'], 'magic_login', $ip);

        $previous = Translator::locale();
        Translator::setLocale($user['locale'] ?: $previous);
        try {
            $subject = __($isWelcome ? 'mail.welcome.subject' : 'mail.login.subject', ['brand' => $tenant->displayName]);
            $html = View::render('emails/magic_link', [
                'tenant' => $tenant, 'user' => $user, 'url' => $url, 'isWelcome' => $isWelcome,
            ]);
            Mailer::send((string) $user['email'], $subject, $html, $tenant->emailFromName ?? $tenant->displayName, $tenant->contactEmail);
        } finally {
            Translator::setLocale($previous);
        }
        return $url;
    }

    public static function devShowLinks(): bool
    {
        return env('APP_ENV') === 'development' && env('MAIL_DRIVER') === 'log';
    }
}
