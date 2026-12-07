<?php
declare(strict_types=1);

namespace App\Modules\Pwa;

use App\Core\I18n\Translator;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

/**
 * Manifest e iconos dinámicos por tenant: al instalar la PWA el asegurado ve
 * el nombre y los colores de SU correduría.
 */
final class PwaController
{
    public function manifest(Request $r): Response
    {
        $t = tenant();
        $manifest = [
            'id'               => '/?source=pwa',
            'name'             => $t->displayName,
            'short_name'       => mb_substr($t->displayName, 0, 12),
            'description'      => __('pwa.description'),
            'lang'             => Translator::htmlLang(),
            'start_url'        => '/inicio?source=pwa',
            'scope'            => '/',
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            'background_color' => '#F8FAFC',
            'theme_color'      => $t->primaryHex,
            'icons'            => [
                ['src' => '/icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
                ['src' => '/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
        return Response::json($manifest, 200, 'application/manifest+json')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /** Icono vectorial: iniciales del tenant sobre su color corporativo. */
    public function iconSvg(Request $r): Response
    {
        $t = tenant();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">'
            . '<rect width="512" height="512" rx="96" fill="' . $t->primaryHex . '"/>'
            . '<path d="M256 96 96 224v192h112V304h96v112h112V224z" fill="#fff" opacity=".18"/>'
            . '<text x="256" y="320" font-family="Arial,Helvetica,sans-serif" font-size="190" font-weight="700" '
            . 'fill="#fff" text-anchor="middle">' . e($t->initials()) . '</text></svg>';
        return (new Response($svg, 200, ['Content-Type' => 'image/svg+xml']))
            ->header('Cache-Control', 'public, max-age=86400');
    }

    /** PNG 192/512 (Android exige PNG para instalar). Requiere GD; si falta, sirve el SVG. */
    public function iconPng(Request $r): Response
    {
        $size = str_contains($r->path, '512') ? 512 : 192;
        if (!function_exists('imagecreatetruecolor')) {
            return $this->iconSvg($r);
        }
        $t = tenant();
        [$cr, $cg, $cb] = sscanf($t->primaryHex, '#%02x%02x%02x');
        $img = imagecreatetruecolor($size, $size);
        imagefill($img, 0, 0, imagecolorallocate($img, $cr, $cg, $cb));
        $white = imagecolorallocate($img, 255, 255, 255);

        $text = $t->initials();
        $font = 5;   // fuente GD integrada, escalada para no depender de TTF en el servidor
        $tw = imagefontwidth($font) * strlen($text);
        $th = imagefontheight($font);
        $small = imagecreatetruecolor($tw, $th);
        imagefill($small, 0, 0, imagecolorallocate($small, $cr, $cg, $cb));
        imagestring($small, $font, 0, 0, $text, imagecolorallocate($small, 255, 255, 255));
        $scale = (int) floor($size * 0.5 / max($tw, $th));
        $dw = $tw * $scale;
        $dh = $th * $scale;
        imagecopyresized($img, $small, (int) (($size - $dw) / 2), (int) (($size - $dh) / 2), 0, 0, $dw, $dh, $tw, $th);
        unset($white);

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        return (new Response($png, 200, ['Content-Type' => 'image/png']))
            ->header('Cache-Control', 'public, max-age=86400');
    }

    public function offline(Request $r): string
    {
        return View::render('pwa/offline');
    }
}
