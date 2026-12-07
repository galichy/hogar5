<?php
declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\TokenService;

/** Fijar contraseña desde un enlace de un solo uso (alta de mediador o recuperación). */
final class PasswordController
{
    public const MIN_LENGTH = 10;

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
