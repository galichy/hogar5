<?php
declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\Qr;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security\Crypto;
use App\Core\Security\Totp;
use App\Core\Session;
use App\Core\View;

/**
 * Acceso de mediadores y su equipo: contraseña + segundo factor TOTP obligatorio.
 * Tras la contraseña el usuario queda "pendiente de 2FA" (10 min) en sesión.
 */
final class StaffAuthController
{
    private const PENDING_TTL = 600;

    public function showLogin(Request $r): string
    {
        return View::render('auth/staff_login');
    }

    public function login(Request $r): Response
    {
        $email = mb_strtolower((string) $r->input('email', ''));
        $password = (string) ($r->post['password'] ?? '');
        $tenant = tenant();

        if (!RateLimiter::hit('staff:ip:' . $r->ip(), 20, 900) || !RateLimiter::hit('staff:mail:' . $email, 8, 900)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect('/gestion/entrar');
        }

        $user = Database::one(
            "SELECT * FROM users WHERE tenant_id = ? AND email = ? AND role IN ('tenant_admin','tenant_agent')
                AND status = 'active' AND deleted_at IS NULL",
            [$tenant->id, $email]
        );
        // Si no hay usuario (o aún sin contraseña) se verifica contra un hash ficticio:
        // mismo tiempo de respuesta, no se revela qué emails existen
        $hash = $user['password_hash'] ?? password_hash(random_bytes(12), PASSWORD_ARGON2ID);
        if (!$user || !$user['password_hash'] || !password_verify($password, (string) $hash)) {
            Audit::log('auth.staff_failed', $tenant->id, null, meta: ['email' => $email], ip: $r->ip());
            Session::flash('error', __('auth.bad_credentials'));
            Session::flashInput(['email' => $email]);
            return Response::redirect('/gestion/entrar');
        }
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_ARGON2ID)) {
            Database::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_ARGON2ID), $user['id']]);
        }

        Session::regenerate();
        Session::put('pending_2fa_user_id', (int) $user['id']);
        Session::put('pending_2fa_at', time());
        return Response::redirect($user['totp_secret_enc'] ? '/gestion/2fa' : '/gestion/2fa/configurar');
    }

    public function showTwoFactor(Request $r): Response|string
    {
        $user = $this->pendingUser();
        if (!$user || !$user['totp_secret_enc']) {
            return Response::redirect('/gestion/entrar');
        }
        return View::render('auth/staff_2fa');
    }

    public function verifyTwoFactor(Request $r): Response
    {
        $user = $this->pendingUser();
        if (!$user || !$user['totp_secret_enc']) {
            return Response::redirect('/gestion/entrar');
        }
        if (!RateLimiter::hit('2fa:user:' . $user['id'], 5, 300)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect('/gestion/2fa');
        }
        $secret = Crypto::decrypt((string) $user['totp_secret_enc']);
        $step = Totp::verify($secret, (string) $r->input('code', ''), $user['totp_last_step'] !== null ? (int) $user['totp_last_step'] : null);
        if ($step === null) {
            Session::flash('error', __('auth.bad_code'));
            return Response::redirect('/gestion/2fa');
        }
        Database::exec('UPDATE users SET totp_last_step = ? WHERE id = ?', [$step, $user['id']]);
        RateLimiter::clear('2fa:user:' . $user['id']);
        Auth::login($user);
        Audit::log('auth.staff_login', (int) $user['tenant_id'], (int) $user['id'], ip: $r->ip());
        return Response::redirect('/gestion');
    }

    public function showSetup(Request $r): Response|string
    {
        $user = $this->pendingUser();
        if (!$user || $user['totp_secret_enc']) {
            return Response::redirect('/gestion/entrar');
        }
        $secret = Session::get('totp_setup_secret') ?? Totp::generateSecret();
        Session::put('totp_setup_secret', $secret);
        $uri = Totp::uri($secret, (string) $user['email'], tenant()->displayName);
        return View::render('auth/staff_2fa_setup', [
            'qr'     => Qr::dataUri($uri, 220),
            'secret' => trim(chunk_split($secret, 4, ' ')),
        ]);
    }

    public function confirmSetup(Request $r): Response
    {
        $user = $this->pendingUser();
        $secret = Session::get('totp_setup_secret');
        if (!$user || $user['totp_secret_enc'] || !$secret) {
            return Response::redirect('/gestion/entrar');
        }
        if (!RateLimiter::hit('2fa:user:' . $user['id'], 5, 300)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect('/gestion/2fa/configurar');
        }
        $step = Totp::verify($secret, (string) $r->input('code', ''));
        if ($step === null) {
            Session::flash('error', __('auth.bad_code'));
            return Response::redirect('/gestion/2fa/configurar');
        }
        Database::exec(
            'UPDATE users SET totp_secret_enc = ?, totp_last_step = ? WHERE id = ?',
            [Crypto::encrypt($secret), $step, $user['id']]
        );
        Session::forget('totp_setup_secret');
        Auth::login($user);
        Audit::log('auth.totp_enabled', (int) $user['tenant_id'], (int) $user['id'], ip: $r->ip());
        Session::flash('success', __('auth.totp_enabled'));
        return Response::redirect('/gestion');
    }

    private function pendingUser(): ?array
    {
        $id = (int) Session::get('pending_2fa_user_id', 0);
        if ($id === 0 || time() - (int) Session::get('pending_2fa_at', 0) > self::PENDING_TTL) {
            Session::forget('pending_2fa_user_id');
            return null;
        }
        return Database::one(
            "SELECT * FROM users WHERE id = ? AND tenant_id = ? AND status = 'active'
                AND role IN ('tenant_admin','tenant_agent')",
            [$id, tenant()->id]
        );
    }
}
