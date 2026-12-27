<?php
declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\TokenService;
use App\Modules\Billing\Lifecycle;
use App\Modules\Onboarding\Services\SignupService;

/** Acceso del asegurado sin contraseña (enlace mágico por email). */
final class ClientAuthController
{
    public function showLogin(Request $r): string
    {
        return View::render('auth/client_login', ['signupCode' => SignupService::generalCode(tenant()->id)]);
    }

    public function sendLink(Request $r): Response
    {
        $email = mb_strtolower((string) $r->input('email', ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', __('auth.invalid_email'));
            Session::flashInput(['email' => $email]);
            return Response::redirect('/entrar');
        }
        if (!RateLimiter::hit('magic:ip:' . $r->ip(), 10, 900) || !RateLimiter::hit('magic:mail:' . $email, 5, 900)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect('/entrar');
        }

        $tenant = tenant();
        $user = Database::one(
            "SELECT * FROM users WHERE tenant_id = ? AND email = ? AND role = 'client'
                AND status IN ('pending','active') AND deleted_at IS NULL",
            [$tenant->id, $email]
        );
        // Misma respuesta exista o no la cuenta (no revelar qué emails están dados de alta)
        if ($user) {
            $url = TokenService::sendMagicLink($tenant, $user, $r->baseUrl(), $r->ip());
            if (TokenService::devShowLinks()) {
                Session::put('dev_magic_link', $url);
            }
        }
        Session::put('magic_email', $email);
        return Response::redirect('/entrar/revisa');
    }

    public function checkEmail(Request $r): string
    {
        $dev = Session::get('dev_magic_link');
        Session::forget('dev_magic_link');
        return View::render('auth/check_email', [
            'email'   => (string) Session::get('magic_email', ''),
            'devLink' => $dev,
            'signupCode' => SignupService::generalCode(tenant()->id),
        ]);
    }

    /**
     * GET muestra un botón de confirmación; el token se consume en el POST.
     * Así los escáneres de enlaces del correo (Outlook, antivirus) no lo gastan.
     */
    public function confirm(Request $r): string
    {
        $token = TokenService::find((string) $r->param('token'), 'magic_login', tenant()->id);
        return View::render('auth/magic_confirm', ['valid' => $token !== null, 'token' => $r->param('token')]);
    }

    public function consume(Request $r): Response
    {
        $tenant = tenant();
        $token = TokenService::find((string) $r->param('token'), 'magic_login', $tenant->id);
        if (!$token || !TokenService::consume((int) $token['id'])) {
            Session::flash('error', __('auth.link_invalid'));
            return Response::redirect('/entrar');
        }
        $user = Database::one(
            "SELECT * FROM users WHERE id = ? AND tenant_id = ? AND role = 'client' AND deleted_at IS NULL",
            [$token['user_id'], $tenant->id]
        );
        if (!$user || $user['status'] === 'disabled') {
            Session::flash('error', __('auth.link_invalid'));
            return Response::redirect('/entrar');
        }

        // Primer acceso: email verificado -> cliente activado (evento facturable)
        if ($user['status'] === 'pending') {
            Database::transaction(function () use ($user, $tenant): void {
                Database::exec(
                    "UPDATE users SET status = 'active', email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?",
                    [$user['id']]
                );
                $cp = Database::one('SELECT id, invite_code_id FROM client_profiles WHERE user_id = ? AND tenant_id = ?', [$user['id'], $tenant->id]);
                if ($cp) {
                    Lifecycle::record($tenant->id, (int) $cp['id'], 'activated', 'self_signup',
                        $cp['invite_code_id'] ? (int) $cp['invite_code_id'] : null, (int) $user['id']);
                }
            });
            $user['status'] = 'active';
        }

        Auth::login($user);
        Audit::log('auth.magic_login', $tenant->id, (int) $user['id'], ip: $r->ip());
        return Response::redirect('/inicio');
    }

    public function logout(Request $r): Response
    {
        $staff = Auth::isStaff();
        Auth::logout();
        return Response::redirect($staff ? '/gestion/entrar' : '/entrar');
    }
}
