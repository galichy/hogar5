<?php
declare(strict_types=1);

namespace App\Modules\Vault;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Mail\Mailer;
use App\Core\Storage\FileStore;
use App\Core\Tenant\Tenant;
use App\Core\Tenant\TenantUrl;
use App\Core\View;
use App\Modules\Items\Services\Catalog;

/** Bóveda documental del asegurado y recordatorios de vencimiento. */
final class VaultService
{
    public const CATEGORIES = ['policy', 'receipt_payment', 'manual', 'warranty', 'certificate', 'deed', 'other'];
    public const MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    /**
     * Valida y guarda un documento. El fichero pertenece siempre al asegurado
     * (owner = su usuario) aunque lo suba el mediador.
     * @return array{0:?int,1:array<string,string>} [id, errores]
     * @throws \App\Core\Storage\UploadException
     */
    public static function add(int $tenantId, array $client, array $in, array $upload, int $uploadedBy): array
    {
        $errors = [];
        $category = in_array($in['category'] ?? '', self::CATEGORIES, true) ? $in['category'] : 'other';
        $title = mb_substr(trim((string) ($in['title'] ?? '')), 0, 190);
        if ($title === '') {
            $title = mb_substr(pathinfo((string) ($upload['name'] ?? ''), PATHINFO_FILENAME), 0, 190) ?: __('vault.category.' . $category);
        }
        $expires = null;
        if (($in['expires_on'] ?? '') !== '') {
            $expires = Catalog::validDate($in['expires_on']);
            if ($expires === null) {
                $errors['expires_on'] = __('validation.date');
            }
        }
        $remind = ($in['remind_days_before'] ?? '') !== '' ? max(0, min(365, (int) $in['remind_days_before'])) : 30;
        if ($errors) {
            return [null, $errors];
        }
        $file = FileStore::storeUpload($tenantId, (int) $client['user_id'], $category === 'policy' ? 'policy' : 'vault', $upload, self::MIMES);
        $id = Database::insert('vault_documents', [
            'tenant_id' => $tenantId, 'client_id' => (int) $client['id'], 'file_id' => (int) $file['id'],
            'category' => $category, 'title' => $title, 'expires_on' => $expires,
            'remind_days_before' => $expires ? $remind : null, 'uploaded_by_user_id' => $uploadedBy,
        ]);
        return [$id, []];
    }

    public static function list(int $tenantId, int $clientId): array
    {
        return Database::all(
            'SELECT d.*, f.uuid AS file_uuid, f.mime, f.size_bytes, u.role AS uploader_role
               FROM vault_documents d
               JOIN files f ON f.tenant_id = d.tenant_id AND f.id = d.file_id
               LEFT JOIN users u ON u.tenant_id = d.tenant_id AND u.id = d.uploaded_by_user_id
              WHERE d.tenant_id = ? AND d.client_id = ? AND d.deleted_at IS NULL AND f.deleted_at IS NULL
              ORDER BY FIELD(d.category, ' . "'policy','receipt_payment','manual','warranty','certificate','deed','other'" . '), d.created_at DESC',
            [$tenantId, $clientId]
        );
    }

    /** Recordatorios por email (cron diario): una vez por documento y fecha de vencimiento. */
    public static function sendReminders(?string $today = null): int
    {
        $today ??= date('Y-m-d');
        $rows = Database::all(
            "SELECT d.id, d.tenant_id, d.title, d.category, d.expires_on, u.id AS user_id
               FROM vault_documents d
               JOIN client_profiles cp ON cp.tenant_id = d.tenant_id AND cp.id = d.client_id AND cp.deleted_at IS NULL
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id AND u.status = 'active'
               JOIN tenants t ON t.id = d.tenant_id AND t.status = 'active'
              WHERE d.deleted_at IS NULL AND d.expires_on IS NOT NULL
                AND ? BETWEEN d.expires_on - INTERVAL COALESCE(d.remind_days_before, 30) DAY AND d.expires_on",
            [$today]
        );
        $sent = 0;
        foreach ($rows as $r) {
            $key = 'vault_expiry:doc:' . $r['id'] . ':' . $r['expires_on'] . ':email';
            $ins = Database::exec(
                "INSERT IGNORE INTO notifications (tenant_id, user_id, type, channel, ref_type, ref_id, dedupe_key, title)
                 VALUES (?, ?, 'vault_expiry', 'email', 'vault_document', ?, ?, ?)",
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

    private static function sendOne(Tenant $tenant, array $user, array $doc): void
    {
        $previous = Translator::locale();
        Translator::setLocale($user['locale'] ?: $tenant->defaultLocale);
        try {
            $html = View::render('emails/vault_reminder', [
                'tenant' => $tenant, 'user' => $user, 'doc' => $doc, 'url' => TenantUrl::for($tenant->id, $tenant->slug) . '/boveda',
            ]);
            Mailer::send((string) $user['email'], __('mail.vault.subject', ['title' => $doc['title']]), $html,
                $tenant->emailFromName ?? $tenant->displayName, $tenant->contactEmail);
        } finally {
            Translator::setLocale($previous);
        }
    }
}
