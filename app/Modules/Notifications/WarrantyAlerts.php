<?php
declare(strict_types=1);

namespace App\Modules\Notifications;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Mail\Mailer;
use App\Core\Tenant\Tenant;
use App\Core\Tenant\TenantUrl;
use App\Core\View;
use App\Modules\Items\Services\WarrantyService;

/**
 * Avisos de garantía por email: "caduca en ≤30 días" y "caduca hoy".
 * Un único email por usuario y día con todos sus artículos; la clave
 * dedupe_key (única por tenant) garantiza que cada aviso se envía una vez
 * por artículo y fecha de caducidad, aunque el cron se ejecute varias veces.
 */
final class WarrantyAlerts
{
    /** @return int emails enviados */
    public static function run(?string $today = null): int
    {
        $today ??= date('Y-m-d');
        $limit = date('Y-m-d', strtotime($today . ' +' . WarrantyService::ALERT_DAYS . ' days'));
        // 0d: hoy o hasta 3 días atrás (por si el cron no corrió); 30d: dentro de la ventana
        $rows = Database::all(
            "SELECT i.id, i.uuid, i.tenant_id, i.name, i.effective_warranty_until AS until, u.id AS user_id
               FROM items i
               JOIN client_profiles cp ON cp.tenant_id = i.tenant_id AND cp.id = i.client_id AND cp.deleted_at IS NULL
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id AND u.status = 'active'
               JOIN tenants t ON t.id = i.tenant_id AND t.status = 'active'
              WHERE i.deleted_at IS NULL AND i.status IN ('active','repaired')
                AND i.effective_warranty_until BETWEEN ? - INTERVAL 3 DAY AND ?
              ORDER BY u.id, i.effective_warranty_until",
            [$today, $limit]
        );

        $byUser = [];
        foreach ($rows as $r) {
            $type = $r['until'] <= $today ? 'warranty_0d' : 'warranty_30d';
            $key = $type . ':item:' . $r['id'] . ':' . $r['until'] . ':email';
            $ins = Database::exec(
                "INSERT IGNORE INTO notifications (tenant_id, user_id, type, channel, item_id, dedupe_key, title)
                 VALUES (?, ?, ?, 'email', ?, ?, ?)",
                [$r['tenant_id'], $r['user_id'], $type, $r['id'], $key, mb_substr($r['name'], 0, 190)]
            );
            if ($ins === 1) {
                $r['type'] = $type;
                $r['notification_id'] = (int) Database::pdo()->lastInsertId();
                $r['days'] = WarrantyService::status($r['until'], $today)['days'];
                $byUser[$r['user_id']][] = $r;
            }
        }

        $sent = 0;
        foreach ($byUser as $userId => $items) {
            $tenantRow = Database::one('SELECT * FROM tenants WHERE id = ?', [$items[0]['tenant_id']]);
            $user = Database::one('SELECT id, email, first_name, locale FROM users WHERE id = ?', [$userId]);
            $ids = array_column($items, 'notification_id');
            $in = implode(',', array_fill(0, count($ids), '?'));
            try {
                self::send(Tenant::fromRow($tenantRow), $user, $items);
                Database::exec("UPDATE notifications SET status = 'sent', sent_at = NOW() WHERE id IN ($in)", $ids);
                $sent++;
            } catch (\Throwable $e) {
                Database::exec("UPDATE notifications SET status = 'failed', error = ? WHERE id IN ($in)", [mb_substr($e->getMessage(), 0, 500), ...$ids]);
            }
        }
        return $sent;
    }

    private static function send(Tenant $tenant, array $user, array $items): void
    {
        $previous = Translator::locale();
        Translator::setLocale($user['locale'] ?: $tenant->defaultLocale);
        try {
            $url = TenantUrl::for($tenant->id, $tenant->slug);
            $subject = count($items) === 1
                ? __($items[0]['type'] === 'warranty_0d' ? 'mail.warranty.subject_today' : 'mail.warranty.subject_one', ['name' => $items[0]['name']])
                : __('mail.warranty.subject_many', ['n' => count($items)]);
            $html = View::render('emails/warranty_alert', ['tenant' => $tenant, 'user' => $user, 'items' => $items, 'url' => $url]);
            Mailer::send((string) $user['email'], $subject, $html, $tenant->emailFromName ?? $tenant->displayName, $tenant->contactEmail);
        } finally {
            Translator::setLocale($previous);
        }
    }
}
