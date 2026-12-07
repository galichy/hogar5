<?php
declare(strict_types=1);

namespace App\Core\I18n;

use App\Core\Request;

/**
 * Traducciones en lang/{locale}.php (array plano clave => texto con :marcadores).
 *
 * Idiomas: castellano, catalán, valenciano (variante de ca), euskera, gallego,
 * inglés y francés. Cadena de respaldo: locale -> padre (va -> ca) -> es -> clave.
 */
final class Translator
{
    /** código => [nombre nativo, locale ICU, padre] */
    public const LOCALES = [
        'es' => ['Castellano', 'es_ES', null],
        'ca' => ['Català',     'ca_ES', null],
        'va' => ['Valencià',   'ca_ES', 'ca'],
        'eu' => ['Euskara',    'eu_ES', null],
        'gl' => ['Galego',     'gl_ES', null],
        'en' => ['English',    'en_GB', null],
        'fr' => ['Français',   'fr_FR', null],
    ];
    public const FALLBACK = 'es';

    private static string $locale = self::FALLBACK;
    /** @var array<string,array<string,string>> */
    private static array $loaded = [];

    public static function setLocale(string $locale): void
    {
        self::$locale = isset(self::LOCALES[$locale]) ? $locale : self::FALLBACK;
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    /** Código para <html lang> y cabeceras (va -> ca-ES-valencia). */
    public static function htmlLang(): string
    {
        return self::$locale === 'va' ? 'ca-ES-valencia' : self::$locale;
    }

    public static function icu(): string
    {
        return self::LOCALES[self::$locale][1];
    }

    /** @param array<string,scalar> $replace */
    public static function get(string $key, array $replace = [], ?string $locale = null): string
    {
        $text = null;
        foreach (self::chain($locale ?? self::$locale) as $loc) {
            $text = self::load($loc)[$key] ?? null;
            if ($text !== null) {
                break;
            }
        }
        $text ??= $key;
        if ($replace) {
            // reemplaza los marcadores más largos primero (:name antes de :n)
            uksort($replace, static fn ($a, $b) => strlen((string) $b) <=> strlen((string) $a));
            foreach ($replace as $k => $v) {
                $text = str_replace(':' . $k, (string) $v, $text);
            }
        }
        return $text;
    }

    /**
     * Plural simple "singular|plural". En francés el 0 también es singular.
     * @param array<string,scalar> $replace
     */
    public static function choice(string $key, int|float $count, array $replace = []): string
    {
        $forms = explode('|', self::get($key, $replace));
        $singular = self::$locale === 'fr' ? abs($count) < 2 : $count == 1;
        return $singular || count($forms) === 1 ? $forms[0] : $forms[1];
    }

    /** @return string[] */
    private static function chain(string $locale): array
    {
        $chain = [$locale];
        if ($parent = self::LOCALES[$locale][2] ?? null) {
            $chain[] = $parent;
        }
        $chain[] = self::FALLBACK;
        return array_values(array_unique($chain));
    }

    /** @return array<string,string> */
    private static function load(string $locale): array
    {
        if (!isset(self::$loaded[$locale])) {
            $file = BASE_PATH . '/lang/' . $locale . '.php';
            self::$loaded[$locale] = is_file($file) ? (array) require $file : [];
        }
        return self::$loaded[$locale];
    }

    /**
     * Elige el idioma de la petición entre los habilitados para el tenant.
     * Prioridad: ?lang= -> sesión -> perfil del usuario -> cookie
     *            -> Accept-Language -> idioma por defecto del tenant -> es.
     * @param string[] $enabled
     */
    public static function negotiate(Request $r, array $enabled, string $tenantDefault, ?string $userLocale): string
    {
        $enabled = array_values(array_intersect($enabled, array_keys(self::LOCALES))) ?: [self::FALLBACK];
        $ok = static fn (?string $l): bool => $l !== null && in_array($l, $enabled, true);

        foreach ([
            $r->query['lang'] ?? null,
            $_SESSION['locale'] ?? null,
            $userLocale,
            $r->cookies['gh_lang'] ?? null,
        ] as $candidate) {
            if (is_string($candidate) && $ok($candidate)) {
                return $candidate;
            }
        }

        $fromHeader = self::fromAcceptLanguage($r->acceptLanguage(), $enabled);
        if ($fromHeader !== null) {
            return $fromHeader;
        }
        return $ok($tenantDefault) ? $tenantDefault : $enabled[0];
    }

    /** @param string[] $enabled */
    public static function fromAcceptLanguage(string $header, array $enabled): ?string
    {
        $prefs = [];
        foreach (explode(',', $header) as $i => $part) {
            $bits = explode(';', trim($part));
            $tag = strtolower(trim($bits[0]));
            if ($tag === '') {
                continue;
            }
            $q = 1.0;
            if (isset($bits[1]) && preg_match('/q=([0-9.]+)/', $bits[1], $m)) {
                $q = (float) $m[1];
            }
            $prefs[] = [$tag, $q, $i];
        }
        usort($prefs, static fn ($a, $b) => [$b[1], $a[2]] <=> [$a[1], $b[2]]);

        foreach ($prefs as [$tag]) {
            // ca-es-valencia / ca-valencia -> va
            if (str_starts_with($tag, 'ca') && str_contains($tag, 'valencia') && in_array('va', $enabled, true)) {
                return 'va';
            }
            $primary = substr($tag, 0, 2);
            if (in_array($primary, $enabled, true)) {
                return $primary;
            }
        }
        return null;
    }

    /** @param string[] $enabled @return array<string,string> código => nombre nativo */
    public static function options(array $enabled): array
    {
        $out = [];
        foreach (self::LOCALES as $code => [$name]) {
            if (in_array($code, $enabled, true)) {
                $out[$code] = $name;
            }
        }
        return $out;
    }
}
