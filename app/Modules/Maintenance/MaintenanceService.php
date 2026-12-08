<?php
declare(strict_types=1);

namespace App\Modules\Maintenance;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Mail\Mailer;
use App\Core\Tenant\Tenant;
use App\Core\Tenant\TenantUrl;
use App\Core\View;
use App\Modules\Items\Services\Catalog;

/** Mantenimiento básico del hogar: tareas puntuales o periódicas con recordatorio por email. */
final class MaintenanceService
{
    /** Tareas habituales => periodicidad sugerida en meses. */
    public const PRESETS = [
        'boiler'          => 12,  // revisión de la caldera
        'gas'             => 60,  // inspección de la instalación de gas
        'ac_filters'      => 6,   // limpieza de filtros del aire acondicionado
        'smoke_detectors' => 12,  // pilas de los detectores de humo
        'water_heater'    => 12,  // purgar / descalcificar el termo
        'gutters'         => 12,  // limpieza de canalones y desagües
        'chimney'         => 12,  // deshollinar la chimenea
    ];
    public const MAX_RECURRENCE = 120;

    /**
     * Valida y crea una tarea.
     * @return array{0:?int,1:array<string,string>} [id, errores]
     */
    public static function add(int $tenantId, int $clientId, array $in, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $errors = [];
        $preset = array_key_exists($in['preset'] ?? '', self::PRESETS) ? (string) $in['preset'] : null;

        $title = mb_substr(trim((string) ($in['title'] ?? '')), 0, 160);
        if ($title === '' && $preset) {
            $title = __('maint.preset.' . $preset);
        }
        if ($title === '') {
            $errors['title'] = __('validation.required');
        }

        $rec = trim((string) ($in['recurrence_months'] ?? ''));
        $recurrence = $rec === '' ? ($preset ? self::PRESETS[$preset] : null) : (int) $rec;
        if ($recurrence !== null && ($recurrence < 0 || $recurrence > self::MAX_RECURRENCE)) {
            $errors['recurrence_months'] = __('maint.invalid_recurrence');
        }
        $recurrence = $recurrence ?: null;

        $due = null;
        if (($in['next_due_on'] ?? '') !== '') {
            $due = Catalog::validDate($in['next_due_on']);
            if ($due === null) {
                $errors['next_due_on'] = __('validation.date');
            }
        } elseif ($recurrence) {
            $due = self::addMonths($today, $recurrence);
        } else {
            $errors['next_due_on'] = __('validation.required');
        }

        $remind = ($in['remind_days_before'] ?? '') !== '' ? max(0, min(90, (int) $in['remind_days_before'])) : 7;

        $item = null;
        if (($in['item'] ?? '') !== '') {
            $item = Database::one(
                'SELECT id, home_id FROM items WHERE tenant_id = ? AND client_id = ? AND uuid = ? AND deleted_at IS NULL',
                [$tenantId, $clientId, (string) $in['item']]
            );
            if (!$item) {
                $errors['item'] = __('maint.invalid_item');
            }
        }
        if ($errors) {
            return [null, $errors];
        }

        $id = Database::insert('maintenance_tasks', [
            'tenant_id' => $tenantId, 'client_id' => $clientId,
            'home_id' => $item['home_id'] ?? null, 'item_id' => $item['id'] ?? null,
            'title' => $title,
            'description' => mb_substr(trim((string) ($in['description'] ?? '')), 0, 500) ?: null,
            'recurrence_months' => $recurrence, 'next_due_on' => $due, 'remind_days_before' => $remind,
        ]);
        return [$id, []];
    }

    /** Tareas activas del cliente (las vencidas primero), con días que faltan. */
    public static function list(int $tenantId, int $clientId, ?int $limitDays = null): array
    {
        $sql = 'SELECT m.*, i.name AS item_name, i.uuid AS item_uuid, DATEDIFF(m.next_due_on, CURRENT_DATE) AS days_left
                  FROM maintenance_tasks m
                  LEFT JOIN items i ON i.tenant_id = m.tenant_id AND i.id = m.item_id
                 WHERE m.tenant_id = ? AND m.client_id = ? AND m.is_active = 1';
        $args = [$tenantId, $clientId];
        if ($limitDays !== null) {
            $sql .= ' AND m.next_due_on <= CURRENT_DATE + INTERVAL ? DAY';
            $args[] = $limitDays;
        }
        return Database::all($sql . ' ORDER BY m.next_due_on, m.id', $args);
    }

    /** Las de un artículo concreto (ficha del artículo). */
    public static function forItem(int $tenantId, int $itemId): array
    {
        return Database::all(
            'SELECT id, title, next_due_on, recurrence_months, DATEDIFF(next_due_on, CURRENT_DATE) AS days_left
               FROM maintenance_tasks WHERE tenant_id = ? AND item_id = ? AND is_active = 1 ORDER BY next_due_on',
            [$tenantId, $itemId]
        );
    }

    /**
     * Marca la tarea como hecha: las periódicas se reprograman desde hoy;
     * las puntuales se desactivan. Devuelve la nueva fecha o null.
     */
    public static function complete(int $tenantId, int $clientId, int $id, ?string $today = null): ?string
    {
        $today ??= date('Y-m-d');
        $task = Database::one(
            'SELECT id, recurrence_months FROM maintenance_tasks WHERE tenant_id = ? AND client_id = ? AND id = ? AND is_active = 1',
            [$tenantId, $clientId, $id]
        ) ?? throw new \App\Core\HttpException(404);
        if ($task['recurrence_months']) {
            $next = self::addMonths($today, (int) $task['recurrence_months']);
            Database::exec('UPDATE maintenance_tasks SET last_done_on = ?, next_due_on = ? WHERE tenant_id = ? AND id = ?', [$today, $next, $tenantId, $id]);
            return $next;
        }
        Database::exec('UPDATE maintenance_tasks SET last_done_on = ?, is_active = 0 WHERE tenant_id = ? AND id = ?', [$today, $tenantId, $id]);
        return null;
    }

    public static function delete(int $tenantId, int $clientId, int $id): bool
    {
        return Database::exec('DELETE FROM maintenance_tasks WHERE tenant_id = ? AND client_id = ? AND id = ?', [$tenantId, $clientId, $id]) === 1;
    }

    /** Suma meses sin desbordar (31 ene + 1 mes = 28/29 feb). */
    public static function addMonths(string $date, int $months): string
    {
        $d = new \DateTimeImmutable($date);
        $first = $d->modify('first day of this month')->modify("+{$months} months");
        $day = min((int) $d->format('j'), (int) $first->format('t'));
        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day)->format('Y-m-d');
    }

    /** Recordatorios por email (cron diario): uno por tarea y fecha prevista. */
    public static function sendReminders(?string $today = null): int
    {
        $today ??= date('Y-m-d');
        $rows = Database::all(
            "SELECT m.id, m.tenant_id, m.title, m.description, m.next_due_on, i.name AS item_name, u.id AS user_id
               FROM maintenance_tasks m
               JOIN client_profiles cp ON cp.tenant_id = m.tenant_id AND cp.id = m.client_id AND cp.deleted_at IS NULL
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id AND u.status = 'active'
               JOIN tenants t ON t.id = m.tenant_id AND t.status = 'active'
               LEFT JOIN items i ON i.tenant_id = m.tenant_id AND i.id = m.item_id
              WHERE m.is_active = 1
                AND ? BETWEEN m.next_due_on - INTERVAL m.remind_days_before DAY AND m.next_due_on",
            [$today]
        );
        $sent = 0;
        foreach ($rows as $r) {
            $key = 'maintenance:task:' . $r['id'] . ':' . $r['next_due_on'] . ':email';
            $ins = Database::exec(
                "INSERT IGNORE INTO notifications (tenant_id, user_id, type, channel, ref_type, ref_id, dedupe_key, title)
                 VALUES (?, ?, 'maintenance', 'email', 'maintenance_task', ?, ?, ?)",
                [$r['tenant_id'], $r['user_id'], $r['id'], $key, mb_substr($r['title'], 0, 190)]
            );
            if ($ins !== 1) {
                continue;
            }
            $nid = (int) Database::pdo()->lastInsertId();
            try {
                $tenant = Tenant::fromRow(Database::one('SELECT * FROM tenants WHERE id = ?', [$r['tenant_id']]));
                $user = Database::one('SELECT email, first_name, locale FROM users WHERE id = ?', [$r['user_id']]);
                self::sendOne($tenant, $user, $r);
                Database::exec("UPDATE notifications SET status = 'sent', sent_at = NOW() WHERE id = ?", [$nid]);
                $sent++;
            } catch (\Throwable $e) {
                Database::exec("UPDATE notifications SET status = 'failed', error = ? WHERE id = ?", [mb_substr($e->getMessage(), 0, 500), $nid]);
            }
        }
        return $sent;
    }

    private static function sendOne(Tenant $tenant, array $user, array $task): void
    {
        $previous = Translator::locale();
        Translator::setLocale($user['locale'] ?: $tenant->defaultLocale);
        try {
            $html = View::render('emails/maintenance_reminder', [
                'tenant' => $tenant, 'user' => $user, 'task' => $task,
                'url' => TenantUrl::for($tenant->id, $tenant->slug) . '/mantenimiento',
            ]);
            Mailer::send((string) $user['email'], __('mail.maint.subject', ['title' => $task['title']]), $html,
                $tenant->emailFromName ?? $tenant->displayName, $tenant->contactEmail);
        } finally {
            Translator::setLocale($previous);
        }
    }
}
