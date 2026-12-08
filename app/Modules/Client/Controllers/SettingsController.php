<?php
declare(strict_types=1);

namespace App\Modules\Client\Controllers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Onboarding\Services\SignupService;

/** Ajustes del asegurado: datos de contacto y consentimiento para compartir el inventario. */
final class SettingsController
{
    public function show(Request $r): string
    {
        $cp = $this->profile();
        return View::render('client/settings', [
            'cp' => $cp, 'user' => Auth::user(),
            'premium' => \App\Modules\Vouchers\VoucherService::status(tenant()->id, (int) $cp['id']),
        ]);
    }

    public function update(Request $r): Response
    {
        $t = tenant();
        $cp = $this->profile();
        $uid = (int) Auth::id();
        $phone = preg_replace('/[^0-9+ ]/', '', (string) $r->input('phone', '')) ?: null;
        Database::exec('UPDATE users SET phone = ? WHERE tenant_id = ? AND id = ?', [$phone ? mb_substr($phone, 0, 30) : null, $t->id, $uid]);

        $share = $r->input('share') === '1';
        if ($share !== (bool) $cp['share_inventory_with_broker']) {
            Database::transaction(function () use ($t, $cp, $uid, $share, $r): void {
                Database::exec('UPDATE client_profiles SET share_inventory_with_broker = ? WHERE tenant_id = ? AND id = ?', [$share ? 1 : 0, $t->id, $cp['id']]);
                Database::insert('consents', [
                    'tenant_id'  => $t->id,
                    'user_id'    => $uid,
                    'type'       => 'share_with_broker',
                    'version'    => SignupService::LEGAL_VERSION,
                    'granted'    => $share ? 1 : 0,
                    'ip'         => @inet_pton($r->ip()) ?: null,
                    'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
                ]);
            });
            Audit::log($share ? 'consent.share_granted' : 'consent.share_revoked', $t->id, $uid, 'client', (int) $cp['id'], ip: $r->ip());
        }
        Session::flash('success', __('settings.saved'));
        return Response::redirect('/ajustes');
    }

    private function profile(): array
    {
        return Database::one('SELECT * FROM client_profiles WHERE tenant_id = ? AND user_id = ? AND deleted_at IS NULL', [tenant()->id, Auth::id()])
            ?? throw new HttpException(404);
    }
}
