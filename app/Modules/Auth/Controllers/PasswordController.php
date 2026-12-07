<?php
declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Audit;
use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Mail\Mailer;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\TokenService;

/** Fijar contraseña desde un enlace de un solo uso (alta de mediador o recuperación). */
final class PasswordController
{
    public const MIN_LENGTH = 10;

    /** Formulario "he olvidado mi contraseña" del equipo de la correduría. */
    public function forgot(Request $r): string
    {
        $html = View::render('auth/password_forgot', ['devLink' => Session::get('dev_reset_link')]);
        Session::forget('dev_reset_link');
        return $html;
    }

    public function sendReset(Request $r): Response
    {
        $email = mb_strtolower(trim((string) $r->input('email', '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', __('auth.invalid_email'));
            return Response::redirect('/gestion/recuperar');
        }
        if (!RateLimiter::hit('reset:ip:' . $r->ip(), 10, 3600) || !RateLimiter::hit('reset:mail:' . $email, 3, 3600)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect('/gestion/recuperar');
        }
        $tenant = tenant();
        $user = Database::one(
            "SELECT * FROM users WHERE tenant_id = ? AND email = ? AND role IN ('tenant_admin','tenant_agent')
                AND status = 'active' AND deleted_at IS NULL",
            [$tenant->id, $email]
        );
        // Misma respuesta exista o no la cuenta
        if ($user) {
            $url = $r->baseUrl() . '/clave/' . TokenService::issue($tenant->id, (int) $user['id'], 'password_reset', $r->ip());
            $previous = Translator::locale();
            Translator::setLocale($user['locale'] ?: $previous);
            try {
                $html = View::render('emails/password_reset', ['tenant' => $tenant, 'user' => $user, 'url' => $url]);
                Mailer::send($email, __('mail.reset.subject', ['brand' => $tenant->displayName]), $html, $tenant->emailFromName ?? $tenant->displayName, $tenant->contactEmail);
            } finally {
                Translator::setLocale($previous);
            }
            Audit::log('auth.password_reset_sent', $tenant->id, (int) $user['id'], ip: $r->ip());
            if (TokenService::devShowLinks()) {
                Session::put('dev_reset_link', $url);
            }
        }
        Session::flash('success', __('auth.reset.sent'));
        return Response::redirect('/gestion/recuperar');
    }

    public function show(Request $r): string
    {
        $token = TokenService::find((string) $r->param('token'), 'password_reset', tenant()->id);
        return View::render('auth/password_set', ['valid' => $token !== null, 'token' => $r->param('token')]);
    }

    public function store(Request $r): Response
    {
        $plain = (string) $r->param('token');
        $back = '/clave/' . $plain;
        $token = TokenService::find($plain, 'password_reset', tenant()->id);
        if (!$token) {
            return Response::redirect($back);
        }
        $pass = (string) ($r->post['password'] ?? '');
        $confirm = (string) ($r->post['password_confirmation'] ?? '');
        if (mb_strlen($pass) < self::MIN_LENGTH) {
            Session::flash('error', __('auth.password_short', ['n' => self::MIN_LENGTH]));
            return Response::redirect($back);
        }
        if (!hash_equals($pass, $confirm)) {
            Session::flash('error', __('auth.password_mismatch'));
            return Response::redirect($back);
        }
        if (!TokenService::consume((int) $token['id'])) {
            return Response::redirect($back);
        }
        Database::exec(
            "UPDATE users SET password_hash = ?, status = 'active', email_verified_at = COALESCE(email_verified_at, NOW())
              WHERE id = ? AND tenant_id = ?",
            [password_hash($pass, PASSWORD_ARGON2ID), $token['user_id'], tenant()->id]
        );
        Audit::log('auth.password_set', tenant()->id, (int) $token['user_id'], ip: $r->ip());
        Session::flash('success', __('auth.password_saved'));
        return Response::redirect('/gestion/entrar');
    }
}
