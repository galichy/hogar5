<?php
declare(strict_types=1);

namespace App\Modules\Triage\Controllers;

use App\Core\Audit;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Storage\FileStore;
use App\Core\View;
use App\Modules\Triage\Services\TriageService;

/**
 * Vista pública de una solicitud mediante enlace firmado (72 h), para abrirla
 * desde WhatsApp sin iniciar sesión. Solo muestra esa solicitud, sus fotos y
 * el ticket del artículo. No indexable.
 */
final class SharedController
{
    public function show(Request $r): Response
    {
        $req = $this->request($r);
        Audit::log('triage.shared_view', (int) $req['tenant_id'], null, 'triage', (int) $req['id'], ip: $r->ip());
        $html = View::render('triage/shared', [
            'req' => $req, 'photos' => TriageService::photos($req), 'token' => (string) $r->param('token'),
        ]);
        return Response::html($html)->header('X-Robots-Tag', 'noindex, nofollow')->header('Referrer-Policy', 'no-referrer');
    }

    /** /s/{token}/f/{uuid}: solo ficheros de esta solicitud. */
    public function file(Request $r): Response
    {
        $req = $this->request($r);
        $uuid = (string) $r->param('uuid');
        $allowed = array_column(TriageService::photos($req), null, 'uuid');
        $file = $allowed[$uuid] ?? null;
        if (!$file && $req['receipt_file_uuid'] === $uuid) {
            $file = \App\Core\Database::one('SELECT * FROM files WHERE tenant_id = ? AND uuid = ?', [$req['tenant_id'], $uuid]);
        }
        if (!$file) {
            throw new HttpException(404);
        }
        $thumb = !empty($r->query['t']);
        $path = FileStore::absolutePath($file, $thumb);
        $mime = $thumb && $file['thumb_path'] ? 'image/webp' : (string) $file['mime'];
        return new Response((string) file_get_contents($path), 200, [
            'Content-Type'            => $mime,
            'Cache-Control'           => 'private, no-store',
            'X-Content-Type-Options'  => 'nosniff',
            'X-Robots-Tag'            => 'noindex',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    private function request(Request $r): array
    {
        $ref = TriageService::fromShareToken((string) $r->param('token'));
        if (!$ref || $ref[0] !== tenant()->id) {
            throw new HttpException(404);
        }
        return TriageService::find($ref[0], $ref[1]) ?? throw new HttpException(404);
    }
}
