<?php
declare(strict_types=1);

namespace App\Modules\Vouchers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\I18n\Fmt;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\TokenService;
use App\Modules\Onboarding\Services\SignupService;

/** Canje del bono regalo: /bono/{codigo} (enlace, QR o código tecleado en /bono). */
final class VoucherController
{
    /** Formulario para teclear un código impreso. */
    public function enter(Request $r): string
    {
        return View::render('vouchers/enter');
    }

    public function lookup(Request $r): Response
    {
        $code = VoucherService::normalize((string) $r->input('code', ''));
        if (!preg_match('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $code)) {
            return Response::redirect('/bono');
        }
        // Desde la portada (dominio principal) el bono puede ser de cualquier mediador: se envía a su subdominio
        $base = strtolower((string) env('APP_BASE_DOMAIN', 'localhost'));
        if ($r->host() === $base) {
            $slug = Database::value(
                "SELECT t.slug FROM vouchers v JOIN tenants t ON t.id = v.tenant_id
                  WHERE v.code = ? AND v.status = 'active' AND t.status = 'active'",
                [$code]
            );
            if (is_string($slug) && $slug !== tenant()->slug) {
                $port = preg_match('/:(\d+)$/', (string) ($r->server['HTTP_HOST'] ?? ''), $m) ? ':' . $m[1] : '';
                return Response::redirect(($r->isSecure() ? 'https' : 'http') . "://{$slug}.{$base}{$port}/bono/{$code}");
            }
        }
        return Response::redirect('/bono/' . $code);
    }

    public function show(Request $r): Response|string
    {
        $voucher = $this->voucher($r);
        if (!$voucher) {
            return Response::html(View::render('vouchers/invalid'), 404);
        }
        if (Auth::isStaff()) {
            return Response::redirect(Auth::homePath());
        }
        $errors = Session::get('voucher_errors', []);
        Session::forget('voucher_errors');
        return View::render('vouchers/show', ['voucher' => $voucher, 'errors' => $errors, 'client' => Auth::isClient()]);
    }

    public function redeem(Request $r): Response
    {
        $tenant = tenant();
        $voucher = $this->voucher($r) ?? throw new HttpException(404);
        $back = '/bono/' . $voucher['code'];

        // Cliente con sesión: se canjea en su cuenta
        if (Auth::isClient()) {
            return $this->apply(fn () => VoucherService::redeem($tenant->id, $voucher, (int) Auth::clientId(), (int) Auth::id()), $back, '/inicio');
        }
        if (Auth::check()) {
            throw new HttpException(403);
        }
        if (!RateLimiter::hit('signup:ip:' . $r->ip(), 10, 3600)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect($back);
        }
        [$data, $errors] = SignupService::validate($r->post);
        if ($errors) {
            Session::put('voucher_errors', $errors);
            Session::flashInput(array_diff_key($r->post, ['_csrf' => 1]));
            return Response::redirect($back);
        }

        $existing = Database::one('SELECT * FROM users WHERE tenant_id = ? AND email = ? AND deleted_at IS NULL', [$tenant->id, $data['email']]);
        $url = null;
        if ($existing) {
            // Ya tiene cuenta: el regalo va a esa cuenta y le mandamos el acceso (sin revelar nada en pantalla)
            $cid = $existing['role'] === 'client' && $existing['status'] !== 'disabled'
                ? (int) Database::value('SELECT id FROM client_profiles WHERE tenant_id = ? AND user_id = ? AND deleted_at IS NULL', [$tenant->id, $existing['id']])
                : 0;
            if ($cid) {
                $res = $this->apply(fn () => VoucherService::redeem($tenant->id, $voucher, $cid, (int) $existing['id']), $back, null);
                if ($res !== null) {
                    return $res;
                }
                $url = TokenService::sendMagicLink($tenant, $existing, $r->baseUrl(), $r->ip());
            }
        } else {
            try {
                $user = SignupService::register($tenant, null, $data, $r->ip(), $r->userAgent(), $voucher);
            } catch (HttpException $e) {
                Session::flash('error', __('voucher.already_used'));
                return Response::redirect($back);
            }
            $url = TokenService::sendMagicLink($tenant, $user, $r->baseUrl(), $r->ip(), true);
            Audit::log('client.signup_voucher', $tenant->id, (int) $user['id'], 'voucher', (int) $voucher['id'], ip: $r->ip());
        }

        if ($url && TokenService::devShowLinks()) {
            Session::put('dev_magic_link', $url);
        }
        Session::put('magic_email', $data['email']);
        Session::put('signup_done', true);
        return Response::redirect('/entrar/revisa');
    }

    /** Ejecuta el canje; con $okTo redirige con mensaje; con null devuelve null si fue bien. */
    private function apply(callable $fn, string $back, ?string $okTo): ?Response
    {
        try {
            $period = Database::transaction($fn);
        } catch (HttpException $e) {
            Session::flash('error', __('voucher.already_used'));
            return Response::redirect($back);
        }
        if ($okTo === null) {
            return null;
        }
        Session::flash('success', __('voucher.redeemed', ['date' => Fmt::date($period['ends_on'])]));
        return Response::redirect($okTo);
    }

    private function voucher(Request $r): ?array
    {
        // Freno a quien pruebe códigos al azar (los válidos no cuentan)
        $key = 'voucher:ip:' . $r->ip();
        $v = VoucherService::findRedeemable(tenant()->id, (string) $r->param('code'));
        if (!$v && !RateLimiter::hit($key, 20, 3600)) {
            throw new HttpException(429);
        }
        return $v;
    }
}
