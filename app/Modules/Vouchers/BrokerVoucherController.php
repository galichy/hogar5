<?php
declare(strict_types=1);

namespace App\Modules\Vouchers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\I18n\Fmt;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Items\Services\Catalog;

/** Bonos regalo en el panel: crear lotes, imprimir/compartir, revocar y renovar Premium. */
final class BrokerVoucherController
{
    public const STATUSES = ['active', 'redeemed', 'revoked'];

    public function index(Request $r): string
    {
        $t = tenant();
        [$where, $args] = $this->scope('v');
        $status = in_array($r->query['estado'] ?? '', self::STATUSES, true) ? $r->query['estado'] : null;
        $q = trim((string) ($r->query['q'] ?? ''));
        $sql = "SELECT v.*, u.first_name, u.last_name, u.email,
                       (SELECT MAX(e.ends_on) FROM client_entitlements e WHERE e.tenant_id = v.tenant_id AND e.client_id = v.client_id) AS premium_until
                  FROM vouchers v
                  LEFT JOIN client_profiles cp ON cp.tenant_id = v.tenant_id AND cp.id = v.client_id
                  LEFT JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id
                 WHERE v.tenant_id = ?" . $where;
        $params = [$t->id, ...$args];
        if ($status) {
            $sql .= ' AND v.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $sql .= ' AND (v.code LIKE ? OR v.recipient_name LIKE ? OR v.batch_label LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        $vouchers = Database::all($sql . ' ORDER BY v.created_at DESC, v.id DESC LIMIT 500', $params);

        [$cpWhere, $cpArgs] = $this->scope('cp');
        $expiring = Database::all(
            "SELECT cp.id, u.first_name, u.last_name, u.email, x.ends_on, x.sponsor_name
               FROM (SELECT client_id, MAX(ends_on) AS ends_on, SUBSTRING_INDEX(GROUP_CONCAT(sponsor_name ORDER BY ends_on DESC SEPARATOR '\x1f'), '\x1f', 1) AS sponsor_name
                       FROM client_entitlements WHERE tenant_id = ? GROUP BY client_id) x
               JOIN client_profiles cp ON cp.tenant_id = ? AND cp.id = x.client_id AND cp.deleted_at IS NULL
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id
              WHERE x.ends_on BETWEEN CURRENT_DATE - INTERVAL 30 DAY AND CURRENT_DATE + INTERVAL 60 DAY" . $cpWhere . '
              ORDER BY x.ends_on',
            [$t->id, $t->id, ...$cpArgs]
        );
        $counts = array_column(Database::all(
            'SELECT v.status, COUNT(*) AS n FROM vouchers v WHERE v.tenant_id = ?' . $where . ' GROUP BY v.status', [$t->id, ...$args]
        ), 'n', 'status');

        return View::render('broker/vouchers', [
            'vouchers' => $vouchers, 'expiring' => $expiring, 'counts' => $counts, 'status' => $status, 'q' => $q,
            'defaultSponsor' => $this->defaultSponsor(),
        ]);
    }

    public function store(Request $r): Response
    {
        $t = tenant();
        $u = Auth::user();
        $sponsor = mb_substr(trim((string) $r->input('sponsor', '')), 0, 120);
        $months = max(1, min(36, (int) $r->input('months', 12)));
        $count = (int) $r->input('count', 0);
        $names = preg_split('/\R/', (string) $r->input('recipients', '')) ?: [];
        $batch = mb_substr(trim((string) $r->input('batch', '')), 0, 120) ?: null;
        $before = null;
        if ((string) $r->input('redeem_before', '') !== '') {
            $before = Catalog::validDate($r->input('redeem_before'));
            if ($before === null || $before < date('Y-m-d')) {
                Session::flash('error', __('validation.date'));
                return Response::redirect('/gestion/bonos');
            }
        }
        if ($sponsor === '') {
            Session::flash('error', __('voucher.err.sponsor'));
            return Response::redirect('/gestion/bonos');
        }
        try {
            $ids = VoucherService::generate($t->id, (int) $u['id'], (int) $u['id'], $sponsor, $months, $count, $names, $batch, $before);
        } catch (\InvalidArgumentException) {
            Session::flash('error', __('voucher.err.count', ['max' => VoucherService::MAX_BATCH]));
            return Response::redirect('/gestion/bonos');
        }
        Audit::log('voucher.batch', $t->id, (int) $u['id'], 'voucher', $ids[0], ['count' => count($ids), 'months' => $months, 'sponsor' => $sponsor], $r->ip());
        Session::flash('success', __n('voucher.created', count($ids), ['n' => count($ids)]));
        return Response::redirect('/gestion/bonos/imprimir?ids=' . implode(',', $ids));
    }

    /** Tarjetas para imprimir o compartir (QR + enlace + código). */
    public function print(Request $r): string
    {
        $t = tenant();
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string) ($r->query['ids'] ?? '')))), 0, VoucherService::MAX_BATCH);
        if (!$ids) {
            throw new HttpException(404);
        }
        [$where, $args] = $this->scope('v');
        $rows = Database::all(
            "SELECT v.* FROM vouchers v WHERE v.tenant_id = ? AND v.status = 'active' AND v.id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')' . $where . ' ORDER BY v.id',
            [$t->id, ...$ids, ...$args]
        );
        return View::render('broker/vouchers_print', ['vouchers' => $rows, 'base' => $r->baseUrl()]);
    }

    public function revoke(Request $r): Response
    {
        $t = tenant();
        $v = $this->find((int) $r->param('id'));
        if (VoucherService::revoke($t->id, (int) $v['id'])) {
            Audit::log('voucher.revoke', $t->id, Auth::id(), 'voucher', (int) $v['id'], ip: $r->ip());
            Session::flash('success', __('voucher.revoked'));
        }
        return Response::redirect('/gestion/bonos');
    }

    public function renew(Request $r): Response
    {
        $t = tenant();
        [$where, $args] = $this->scope('cp');
        $client = Database::one('SELECT cp.id FROM client_profiles cp WHERE cp.tenant_id = ? AND cp.id = ? AND cp.deleted_at IS NULL' . $where,
            [$t->id, (int) $r->param('id'), ...$args]) ?? throw new HttpException(404);
        $period = Database::transaction(fn () => VoucherService::renew($t->id, (int) $client['id'], (int) Auth::id()));
        Audit::log('premium.renew', $t->id, Auth::id(), 'client', (int) $client['id'], ['until' => $period['ends_on']], $r->ip());
        Session::flash('success', __('voucher.renewed', ['date' => Fmt::date($period['ends_on'])]));
        $back = (string) $r->input('back', '');
        return Response::redirect($back === 'bonos' ? '/gestion/bonos' : '/gestion/clientes/' . $client['id']);
    }

    /** Agentes: solo sus bonos y sus clientes. Administradores: todo el tenant. */
    private function scope(string $alias): array
    {
        $u = Auth::user();
        return $u['role'] === 'tenant_agent' ? [" AND $alias.agent_user_id = ?", [(int) $u['id']]] : ['', []];
    }

    private function find(int $id): array
    {
        [$where, $args] = $this->scope('v');
        return Database::one('SELECT v.* FROM vouchers v WHERE v.tenant_id = ? AND v.id = ?' . $where, [tenant()->id, $id, ...$args])
            ?? throw new HttpException(404);
    }

    private function defaultSponsor(): string
    {
        return (string) (Database::value(
            'SELECT sponsor_name FROM vouchers WHERE tenant_id = ? AND issued_by_user_id = ? ORDER BY id DESC LIMIT 1',
            [tenant()->id, Auth::id()]
        ) ?? tenant()->displayName);
    }
}
