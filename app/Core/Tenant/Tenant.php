<?php
declare(strict_types=1);

namespace App\Core\Tenant;

/** Tenant activo de la petición (inmutable). */
final class Tenant
{
    /** @param string[] $enabledLocales */
    private function __construct(
        public readonly int $id,
        public readonly string $slug,
        public readonly string $displayName,
        public readonly string $legalName,
        public readonly string $status,
        public readonly string $primaryHex,
        public readonly string $accentHex,
        public readonly ?string $contactPhone,
        public readonly ?string $contactWhatsapp,
        public readonly ?string $contactEmail,
        public readonly ?string $contactHours,
        public readonly ?string $emailFromName,
        public readonly int $defaultWarrantyMonths,
        public readonly string $defaultLocale,
        public readonly array $enabledLocales,
        private readonly ?string $welcomeText,
        private readonly array $welcomeTextI18n,
        public readonly ?int $logoFileId,
    ) {}

    public static function fromRow(array $r): self
    {
        $i18n = json_decode((string) ($r['brand_welcome_text_i18n'] ?? ''), true);
        return new self(
            (int) $r['id'],
            (string) $r['slug'],
            (string) $r['display_name'],
            (string) $r['legal_name'],
            (string) $r['status'],
            self::safeHex($r['brand_primary_hex'] ?? null, '#0D47A1'),
            self::safeHex($r['brand_accent_hex'] ?? null, '#FFB300'),
            $r['contact_phone'] ?? null,
            $r['contact_whatsapp'] ?? null,
            $r['contact_email'] ?? null,
            $r['contact_hours'] ?? null,
            $r['brand_email_from_name'] ?? null,
            (int) ($r['default_warranty_months'] ?? 36),
            (string) ($r['default_locale'] ?? 'es'),
            array_values(array_filter(array_map('trim', explode(',', (string) ($r['enabled_locales'] ?? 'es'))))),
            $r['brand_welcome_text'] ?? null,
            is_array($i18n) ? $i18n : [],
            isset($r['brand_logo_file_id']) ? (int) $r['brand_logo_file_id'] : null,
        );
    }

    private static function safeHex(?string $hex, string $default): string
    {
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtoupper($hex) : $default;
    }

    /** "#0D47A1" -> "13 71 161" (formato para rgb(var(--c-primary) / α)). */
    public static function hexToRgb(string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        return "$r $g $b";
    }

    public function primaryRgb(): string
    {
        return self::hexToRgb($this->primaryHex);
    }

    public function accentRgb(): string
    {
        return self::hexToRgb($this->accentHex);
    }

    /** Texto de bienvenida en el idioma pedido, con respaldo al genérico. */
    public function welcomeText(string $locale): ?string
    {
        $t = $this->welcomeTextI18n[$locale] ?? null;
        if ($t === null && $locale === 'va') {
            $t = $this->welcomeTextI18n['ca'] ?? null;
        }
        return $t ?? $this->welcomeText;
    }

    /** "Correduría Ejemplo" -> CE; "Hogar5" -> H5. */
    public function initials(): string
    {
        if (preg_match('/^(\p{L})\S*?(\d{1,2})$/u', trim($this->displayName), $m)) {
            return mb_strtoupper($m[1]) . $m[2];
        }
        $words = preg_split('/\s+/u', trim($this->displayName)) ?: [];
        $i = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $i .= mb_strtoupper(mb_substr($w, 0, 1));
        }
        return $i ?: 'G';
    }

    /** URL de un icono; cambia con el nombre o el color para saltarse las cachés. */
    public function iconUrl(string $file): string
    {
        return '/' . $file . '?v=' . substr(md5('2' . $this->initials() . $this->primaryHex), 0, 8);
    }
}
