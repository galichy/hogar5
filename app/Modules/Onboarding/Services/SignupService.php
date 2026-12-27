<?php
declare(strict_types=1);

namespace App\Modules\Onboarding\Services;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Tenant\Tenant;
use App\Modules\Billing\Lifecycle;
use App\Modules\Vouchers\VoucherService;
use Ramsey\Uuid\Uuid;

final class SignupService
{
    /** Versión vigente de términos y privacidad (cambiarla obliga a volver a aceptar). */
    public const LEGAL_VERSION = '2026-12';

    /** Código de captación válido (activo, no caducado, con usos disponibles). */
    public static function findActiveCode(int $tenantId, string $code): ?array
    {
        return Database::one(
            "SELECT c.*, u.first_name AS agent_first_name, u.last_name AS agent_last_name,
                    u.phone AS agent_phone, u.whatsapp AS agent_whatsapp, u.email AS agent_email
               FROM invite_codes c
               LEFT JOIN users u ON u.id = c.agent_user_id AND u.status = 'active'
              WHERE c.tenant_id = ? AND c.code = ? AND c.is_active = 1
                AND (c.expires_at IS NULL OR c.expires_at > NOW())
                AND (c.max_uses IS NULL OR c.uses_count < c.max_uses)",
            [$tenantId, $code]
        );
    }

    /** Código general de la correduría (sin agente) para ofrecer el alta desde /entrar. */
    public static function generalCode(int $tenantId): ?string
    {
        $code = Database::value(
            'SELECT code FROM invite_codes
              WHERE tenant_id = ? AND agent_user_id IS NULL AND is_active = 1
                AND (expires_at IS NULL OR expires_at > NOW())
                AND (max_uses IS NULL OR uses_count < max_uses)
              ORDER BY id LIMIT 1',
            [$tenantId]
        );
        return $code ? (string) $code : null;
    }

    /**
     * Valida los datos del formulario. Devuelve [datos limpios, errores por campo].
     * @return array{0:array<string,mixed>,1:array<string,string>}
     */
    public static function validate(array $in): array
    {
        $d = [
            'first_name' => trim((string) ($in['first_name'] ?? '')),
            'last_name'  => trim((string) ($in['last_name'] ?? '')),
            'email'      => mb_strtolower(trim((string) ($in['email'] ?? ''))),
            'phone'      => preg_replace('/[^\d+]/', '', (string) ($in['phone'] ?? '')) ?? '',
            'terms'      => !empty($in['accept_terms']),
            'share'      => !empty($in['share_inventory']),
        ];
        $err = [];
        if (mb_strlen($d['first_name']) < 2 || mb_strlen($d['first_name']) > 80) {
            $err['first_name'] = __('signup.err.first_name');
        }
        if (mb_strlen($d['last_name']) > 120) {
            $err['last_name'] = __('signup.err.last_name');
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 190) {
            $err['email'] = __('auth.invalid_email');
        }
        if ($d['phone'] !== '' && !preg_match('/^\+?\d{9,15}$/', $d['phone'])) {
            $err['phone'] = __('signup.err.phone');
        }
        if (!$d['terms']) {
            $err['accept_terms'] = __('signup.err.terms');
        }
        return [$d, $err];
    }

    /**
     * Crea usuario + perfil + vivienda por defecto + consentimientos + evento 'registered'.
     * Se entra con un código de captación ($code) o con un bono regalo ($voucher), que
     * se canjea en la misma transacción (si otro lo canjeó a la vez, no se crea nada).
     */
    public static function register(Tenant $tenant, ?array $code, array $d, string $ip, string $ua, ?array $voucher = null): array
    {
        return Database::transaction(function () use ($tenant, $code, $d, $ip, $ua, $voucher): array {
            $userId = Database::insert('users', [
                'uuid'       => Uuid::uuid4()->toString(),
                'tenant_id'  => $tenant->id,
                'role'       => 'client',
                'email'      => $d['email'],
                'first_name' => $d['first_name'],
                'last_name'  => $d['last_name'] ?: null,
                'phone'      => $d['phone'] ?: null,
                'locale'     => Translator::locale(),
                'status'     => 'pending',
            ]);

            $clientId = Database::insert('client_profiles', [
                'tenant_id'                   => $tenant->id,
                'user_id'                     => $userId,
                'agent_user_id'               => ($code['agent_user_id'] ?? null) ?: ($voucher['agent_user_id'] ?? null) ?: null,
                'invite_code_id'              => $code['id'] ?? null,
                'share_inventory_with_broker' => $d['share'] ? 1 : 0,
            ]);

            $ipBin = @inet_pton($ip) ?: null;
            foreach (['terms' => true, 'privacy' => true, 'share_with_broker' => $d['share']] as $type => $granted) {
                Database::insert('consents', [
                    'tenant_id'  => $tenant->id,
                    'user_id'    => $userId,
                    'type'       => $type,
                    'version'    => self::LEGAL_VERSION,
                    'granted'    => $granted ? 1 : 0,
                    'ip'         => $ipBin,
                    'user_agent' => $ua,
                ]);
            }

            // Vivienda habitual con estancias típicas, en el idioma del usuario
            $homeId = Database::insert('homes', [
                'tenant_id' => $tenant->id,
                'client_id' => $clientId,
                'name'      => __('home.default_name'),
                'type'      => 'primary',
            ]);
            foreach (['living', 'kitchen', 'bedroom_main', 'bedroom', 'bathroom', 'terrace', 'storage'] as $i => $room) {
                Database::insert('rooms', [
                    'tenant_id'  => $tenant->id,
                    'home_id'    => $homeId,
                    'name'       => __('room.' . $room),
                    'sort_order' => $i,
                ]);
            }

            if ($code) {
                Database::exec('UPDATE invite_codes SET uses_count = uses_count + 1 WHERE id = ?', [$code['id']]);
                Lifecycle::record($tenant->id, $clientId, 'registered', 'self_signup', (int) $code['id'], $userId);
            } else {
                Lifecycle::record($tenant->id, $clientId, 'registered', 'voucher', null, $userId, null,
                    ['voucher_id' => (int) $voucher['id'], 'code' => $voucher['code']]);
            }
            if ($voucher) {
                VoucherService::redeem($tenant->id, $voucher, $clientId, $userId);
            }

            return Database::one('SELECT * FROM users WHERE id = ?', [$userId]) ?? [];
        });
    }
}
