<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Auth\Auth;
use App\Core\Csrf;
use App\Core\I18n\Fmt;
use App\Core\I18n\Translator;
use App\Core\Session;
use App\Core\Tenant\Tenant;

/** Escapa para HTML. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Traducción (sin escapar: usar e(__('clave')) en vistas). */
function __(string $key, array $replace = []): string
{
    return Translator::get($key, $replace);
}

/** Traducción con plural ("singular|plural"). */
function __n(string $key, int|float $count, array $replace = []): string
{
    return Translator::choice($key, $count, $replace);
}

function tenant(): Tenant
{
    return App::$tenant ?? throw new RuntimeException('Sin tenant');
}

function auth_user(): ?array
{
    return Auth::user();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function old(string $key, string $default = ''): string
{
    return Session::old($key, $default);
}

function money(int|string|null $cents, string $currency = 'EUR', bool $decimals = true): string
{
    return Fmt::money($cents, $currency, $decimals);
}

/** URL de la página actual con otro idioma (?lang=xx), conservando la ruta. */
function lang_url(string $code): string
{
    $path = App::$request?->path ?? '/';
    $q = App::$request?->query ?? [];
    $q['lang'] = $code;
    return $path . '?' . http_build_query($q);
}

/** Enlace wa.me con mensaje precargado. Número en formato internacional. */
function whatsapp_url(?string $phone, string $text = ''): ?string
{
    $digits = preg_replace('/\D/', '', (string) $phone);
    if ($digits === '' || $digits === null) {
        return null;
    }
    if (strlen($digits) === 9) {
        $digits = '34' . $digits;    // número español sin prefijo
    }
    return 'https://wa.me/' . $digits . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string) filemtime($file), -6) : '0';
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

/** Céntimos → texto editable en un <input> ("649,90"; con punto en inglés). */
function money_input(int|string|null $cents): string
{
    if ($cents === null || $cents === '') {
        return '';
    }
    return number_format((int) $cents / 100, 2, \App\Core\I18n\Translator::locale() === 'en' ? '.' : ',', '');
}
