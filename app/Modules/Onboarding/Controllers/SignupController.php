<?php
declare(strict_types=1);

namespace App\Modules\Onboarding\Controllers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\TokenService;
use App\Modules\Onboarding\Services\SignupService;

/** Alta del asegurado en 30 segundos: /alta/{codigo} (enlace, QR, firma de email). */
final class SignupController
{
    public function show(Request $r): Response|string
    {
        if (Auth::check()) {
            return Response::redirect(Auth::homePath());
        }
        $code = SignupService::findActiveCode(tenant()->id, (string) $r->param('code'));
        if (!$code) {
            return Response::html(View::render('onboarding/invalid_code'), 404);
        }
        // Visitas para el embudo de captación (1 por sesión y código)
        $seenKey = 'seen_code_' . $code['id'];
        if (!Session::get($seenKey)) {
            Database::exec('UPDATE invite_codes SET visits_count = visits_count + 1 WHERE id = ?', [$code['id']]);
            Session::put($seenKey, true);
        }
        $errors = Session::get('signup_errors', []);
        Session::forget('signup_errors');
        return View::render('onboarding/signup', ['code' => $code, 'errors' => $errors]);
    }

    public function store(Request $r): Response
    {
        $tenant = tenant();
        $codeStr = (string) $r->param('code');
        $back = '/alta/' . $codeStr;
        Session::forget('signup_errors');

        $code = SignupService::findActiveCode($tenant->id, $codeStr);
        if (!$code) {
            throw new HttpException(404, 'invite');
        }
        if (!RateLimiter::hit('signup:ip:' . $r->ip(), 10, 3600)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect($back);
        }

        [$data, $errors] = SignupService::validate($r->post);
        if ($errors) {
            Session::put('signup_errors', $errors);
            Session::flashInput(array_diff_key($r->post, ['_csrf' => 1]));
            return Response::redirect($back);
        }

        $existing = Database::one(
            'SELECT * FROM users WHERE tenant_id = ? AND email = ? AND deleted_at IS NULL',
            [$tenant->id, $data['email']]
        );

        if ($existing) {
            // Ya registrado: le enviamos acceso sin revelar que la cuenta existía
            $url = $existing['role'] === 'client' && $existing['status'] !== 'disabled'
                ? TokenService::sendMagicLink($tenant, $existing, $r->baseUrl(), $r->ip())
                : null;
        } else {
            $user = SignupService::register($tenant, $code, $data, $r->ip(), $r->userAgent());
            $url = TokenService::sendMagicLink($tenant, $user, $r->baseUrl(), $r->ip(), true);
            Audit::log('client.signup', $tenant->id, (int) $user['id'], 'invite_code', (int) $code['id'], ip: $r->ip());
        }

        if ($url && TokenService::devShowLinks()) {
            Session::put('dev_magic_link', $url);
        }
        Session::put('magic_email', $data['email']);
        Session::put('signup_done', true);
        return Response::redirect('/entrar/revisa');
    }
}
