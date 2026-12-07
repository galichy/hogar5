<?php
declare(strict_types=1);

namespace App\Modules\Broker\Controllers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Qr;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/** Códigos / QR de captación por mediador o campaña. */
final class InviteCodeController
{
    public function store(Request $r): Response
    {
        $tenant = tenant();
        $user = Auth::user();
        $label = mb_substr(trim((string) $r->input('label', '')), 0, 120);
        $custom = strtoupper(trim((string) $r->input('code', '')));

        if ($custom !== '' && !preg_match('/^[A-Z0-9-]{4,40}$/', $custom)) {
            Session::flash('error', __('broker.code_invalid'));
            return Response::redirect('/gestion#captacion');
        }
        $code = $custom !== '' ? $custom : $this->generate($tenant->slug);
        if (Database::value('SELECT 1 FROM invite_codes WHERE code = ?', [$code])) {
            Session::flash('error', __('broker.code_taken'));
            return Response::redirect('/gestion#captacion');
        }

        $id = Database::insert('invite_codes', [
            'tenant_id'     => $tenant->id,
            'agent_user_id' => (int) $user['id'],
            'code'          => $code,
            'label'         => $label !== '' ? $label : null,
        ]);
        Audit::log('invite_code.create', $tenant->id, (int) $user['id'], 'invite_code', $id, ['code' => $code], $r->ip());
        Session::flash('success', __('broker.code_created', ['code' => $code]));
        return Response::redirect('/gestion#captacion');
    }

    public function toggle(Request $r): Response
    {
        $row = $this->find((int) $r->param('id'));
        Database::exec('UPDATE invite_codes SET is_active = 1 - is_active WHERE id = ? AND tenant_id = ?', [$row['id'], tenant()->id]);
        return Response::redirect('/gestion#captacion');
    }

    /** Descarga del QR en SVG (vectorial: sirve para cartel A4 o tarjeta). */
    public function qr(Request $r): Response
    {
        $row = $this->find((int) $r->param('id'));
        $svg = Qr::svg($r->baseUrl() . '/alta/' . $row['code'], 1024, tenant()->primaryHex);
        return (new Response($svg, 200, [
            'Content-Type'        => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="qr-' . $row['code'] . '.svg"',
        ]));
    }

    private function find(int $id): array
    {
        $user = Auth::user();
        $row = Database::one('SELECT * FROM invite_codes WHERE id = ? AND tenant_id = ?', [$id, tenant()->id]);
        if (!$row || ($user['role'] === 'tenant_agent' && (int) $row['agent_user_id'] !== (int) $user['id'])) {
            throw new HttpException(404);
        }
        return $row;
    }

    private function generate(string $slug): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^a-z0-9]/i', '', $slug) ?: 'ALTA', 0, 8));
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sin 0/O/1/I: se dictan por teléfono
        do {
            $rand = '';
            for ($i = 0; $i < 5; $i++) {
                $rand .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = $prefix . '-' . $rand;
        } while (Database::value('SELECT 1 FROM invite_codes WHERE code = ?', [$code]));
        return $code;
    }
}
