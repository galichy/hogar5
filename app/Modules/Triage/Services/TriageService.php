<?php
declare(strict_types=1);

namespace App\Modules\Triage\Services;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Mail\Mailer;
use App\Core\Security\Crypto;
use App\Core\Tenant\Tenant;
use App\Core\View;
use Ramsey\Uuid\Uuid;

/**
 * Triaje "Se me ha estropeado algo":
 *  - avería de uso normal + en garantía → al vendedor / SAT de la marca;
 *  - todo lo demás (accidente, eléctrico, agua, incendio, robo, fuera de
 *    garantía…) → solicitud al mediador, que puede abrir siniestro.
 */
final class TriageService
{
    public const CAUSES = ['normal_failure', 'accidental', 'electrical', 'water', 'fire', 'theft', 'other'];
    public const STATUSES = ['new', 'in_progress', 'claim_opened', 'closed', 'rejected'];
    public const SHARE_TTL = 72 * 3600;
    public const MAX_PHOTOS = 3;

    /** in_manufacturer | in_extended | expired | unknown */
    public static function warrantyState(?array $item, ?string $today = null): string
    {
        $today ??= date('Y-m-d');
        if (!$item || (!$item['warranty_expires_on'] && !$item['extended_warranty_expires_on'])) {
            return 'unknown';
        }
        if ($item['warranty_expires_on'] && $item['warranty_expires_on'] >= $today) {
            return 'in_manufacturer';
        }
        if ($item['extended_warranty_expires_on'] && $item['extended_warranty_expires_on'] >= $today) {
            return 'in_extended';
        }
        return 'expired';
    }

    /** redirect_sat | sent_to_broker */
    public static function outcome(string $cause, string $warrantyState): string
    {
        return $cause === 'normal_failure' && in_array($warrantyState, ['in_manufacturer', 'in_extended'], true)
            ? 'redirect_sat' : 'sent_to_broker';
    }

    /** @param int[] $photoFileIds */
    public static function create(Tenant $t, array $client, ?array $item, string $cause, string $description, array $photoFileIds, string $channel = 'app'): array
    {
        $state = self::warrantyState($item);
        $uuid = Uuid::uuid4()->toString();
        $id = Database::insert('triage_requests', [
            'uuid'                  => $uuid,
            'tenant_id'             => $t->id,
            'client_id'             => (int) $client['id'],
            'item_id'               => $item ? (int) $item['id'] : null,
            'assigned_user_id'      => $client['agent_user_id'] ?: null,
            'cause'                 => $cause,
            'warranty_state'        => $state,
            'outcome'               => 'sent_to_broker',
            'channel'               => $channel,
            'description'           => $description !== '' ? $description : null,
            'damage_photo_file_ids' => json_encode(array_values(array_map('intval', $photoFileIds))),
        ]);
        return self::find($t->id, $uuid) ?? ['id' => $id, 'uuid' => $uuid];
    }

    public static function find(int $tenantId, string $uuid): ?array
    {
        return Database::one(
            "SELECT tr.*, i.uuid AS item_uuid, i.name AS item_name, i.brand AS item_brand, i.model AS item_model,
                    i.serial_number AS item_serial, i.purchase_date AS item_purchase_date, i.merchant_name AS item_merchant,
                    i.purchase_price_cents AS item_price_cents, i.effective_warranty_until AS item_warranty_until,
                    rf.uuid AS receipt_file_uuid, rf.mime AS receipt_file_mime,
                    u.first_name, u.last_name, u.email, u.phone, cp.policy_number, cp.policy_insurer, cp.user_id AS client_user_id
               FROM triage_requests tr
               JOIN client_profiles cp ON cp.tenant_id = tr.tenant_id AND cp.id = tr.client_id
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id
               LEFT JOIN items i ON i.tenant_id = tr.tenant_id AND i.id = tr.item_id
               LEFT JOIN receipts r ON r.tenant_id = i.tenant_id AND r.id = i.receipt_id
               LEFT JOIN files rf ON rf.tenant_id = r.tenant_id AND rf.id = r.file_id AND rf.deleted_at IS NULL
              WHERE tr.tenant_id = ? AND tr.uuid = ?",
            [$tenantId, $uuid]
        );
    }

    /** @return array<int,array{uuid:string,mime:string}> fotos del daño */
    public static function photos(array $req): array
    {
        $ids = array_map('intval', (array) json_decode((string) ($req['damage_photo_file_ids'] ?? '[]'), true));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        return Database::all(
            "SELECT id, uuid, mime, path, thumb_path FROM files WHERE tenant_id = ? AND id IN ($in) AND deleted_at IS NULL",
            [$req['tenant_id'], ...$ids]
        );
    }

    /** Enlace firmado (72 h) para el mediador o el perito: wa.me no admite adjuntos. */
    public static function shareUrl(string $baseUrl, array $req): string
    {
        return $baseUrl . '/s/' . Crypto::sign('triage:' . $req['tenant_id'] . ':' . $req['uuid'], self::SHARE_TTL);
    }

    /** @return array{0:int,1:string}|null [tenant_id, uuid] */
    public static function fromShareToken(string $token): ?array
    {
        $payload = Crypto::verify($token);
        if ($payload === null || !preg_match('/^triage:(\d+):([0-9a-f-]{36})$/', $payload, $m)) {
            return null;
        }
        return [(int) $m[1], $m[2]];
    }

    /** Texto del WhatsApp al mediador (sin datos sensibles: el detalle va tras el enlace firmado). */
    public static function whatsappText(array $req, string $shareUrl): string
    {
        return __('triage.wa_text', [
            'name'  => trim($req['first_name'] . ' ' . $req['last_name']),
            'item'  => $req['item_name'] ?? __('triage.no_item'),
            'cause' => __('triage.cause.' . $req['cause']),
            'url'   => $shareUrl,
        ]);
    }

    /** Aviso por email al mediador asignado (o al contacto de la delegación). */
    public static function notifyBroker(Tenant $t, array $req, string $baseUrl): void
    {
        $agent = $req['assigned_user_id']
            ? Database::one('SELECT email, first_name, locale FROM users WHERE tenant_id = ? AND id = ?', [$t->id, $req['assigned_user_id']])
            : null;
        $to = $agent['email'] ?? $t->contactEmail;
        if (!$to) {
            return;
        }
        $previous = Translator::locale();
        Translator::setLocale($agent['locale'] ?? $t->defaultLocale);
        try {
            $subject = __('mail.triage.subject', ['name' => trim($req['first_name'] . ' ' . $req['last_name']), 'item' => $req['item_name'] ?? __('triage.no_item')]);
            $html = View::render('emails/triage_new', ['tenant' => $t, 'req' => $req, 'url' => $baseUrl . '/gestion/solicitudes/' . $req['uuid']]);
            Mailer::send($to, $subject, $html, $t->emailFromName ?? $t->displayName, (string) $req['email']);
        } catch (\Throwable $e) {
            error_log('[triage] aviso al mediador: ' . $e->getMessage());
        } finally {
            Translator::setLocale($previous);
        }
    }
}
