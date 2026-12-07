<?php
declare(strict_types=1);

namespace App\Modules\Triage\Controllers;

use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Storage\FileStore;
use App\Core\Storage\UploadException;
use App\Core\View;
use App\Modules\Items\Services\ItemService;
use App\Modules\Triage\Services\TriageService;

/** Flujo del asegurado: ¿qué artículo? → ¿qué ha pasado? → resultado. */
final class TriageController
{
    /** GET /averia[?articulo=uuid|ninguno][&causa=...] */
    public function wizard(Request $r): string
    {
        $t = tenant();
        $clientId = (int) Auth::clientId();
        $sel = (string) $r->input('articulo', '');
        $cause = (string) $r->input('causa', '');

        if ($sel === '') {
            $items = Database::all(
                "SELECT uuid, name, brand, effective_warranty_until FROM items
                  WHERE tenant_id = ? AND client_id = ? AND deleted_at IS NULL AND status IN ('active','broken','repaired')
                  ORDER BY name",
                [$t->id, $clientId]
            );
            return View::render('triage/pick_item', ['items' => $items]);
        }
        $item = $sel === 'ninguno' ? null : (ItemService::find($t->id, $clientId, $sel) ?? throw new HttpException(404));
        if (!in_array($cause, TriageService::CAUSES, true)) {
            return View::render('triage/pick_cause', ['item' => $item, 'sel' => $sel]);
        }

        $state = TriageService::warrantyState($item);
        $outcome = TriageService::outcome($cause, $state);
        $receipt = $item && $item['receipt_id'] ? Database::one(
            'SELECT f.uuid FROM receipts r JOIN files f ON f.tenant_id = r.tenant_id AND f.id = r.file_id WHERE r.tenant_id = ? AND r.id = ?',
            [$t->id, $item['receipt_id']]
        ) : null;
        // "¿No te lo solucionan?" fuerza el envío al mediador aunque esté en garantía
        if ($r->input('mediador')) {
            $outcome = 'sent_to_broker';
        }
        return View::render('triage/result', [
            'item' => $item, 'sel' => $sel, 'cause' => $cause, 'state' => $state, 'outcome' => $outcome, 'receipt' => $receipt,
        ]);
    }

    /** POST /averia: crea la solicitud al mediador. */
    public function store(Request $r): Response
    {
        $t = tenant();
        $user = Auth::user();
        $client = Database::one('SELECT * FROM client_profiles WHERE tenant_id = ? AND id = ?', [$t->id, Auth::clientId()]) ?? throw new HttpException(403);
        $sel = (string) $r->input('articulo', 'ninguno');
        $item = $sel === 'ninguno' ? null : (ItemService::find($t->id, (int) $client['id'], $sel) ?? throw new HttpException(404));
        $cause = in_array($r->input('causa'), TriageService::CAUSES, true) ? (string) $r->input('causa') : 'other';
        $back = '/averia?' . http_build_query(['articulo' => $sel, 'causa' => $cause, 'mediador' => 1]);

        if (!RateLimiter::hit('triage:u:' . $user['id'], 10, 3600)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect($back);
        }
        $description = mb_substr((string) $r->input('description', ''), 0, 2000);

        $photoIds = [];
        foreach ($this->uploads($r->files['photos'] ?? null) as $up) {
            try {
                $f = FileStore::storeUpload($t->id, (int) $user['id'], 'damage_photo', $up, FileStore::IMAGE_MIMES);
                $photoIds[] = (int) $f['id'];
            } catch (UploadException $e) {
                Session::flash('error', __($e->getMessage()));
                return Response::redirect($back);
            }
        }
        if ($description === '' && !$photoIds) {
            Session::flash('error', __('triage.need_detail'));
            return Response::redirect($back);
        }

        $req = TriageService::create($t, $client, $item, $cause, $description, $photoIds);
        if ($item && $item['status'] === 'active' && in_array($cause, ['normal_failure', 'accidental', 'electrical', 'water', 'fire'], true)) {
            Database::exec("UPDATE items SET status = 'broken' WHERE tenant_id = ? AND id = ?", [$t->id, $item['id']]);
        }
        TriageService::notifyBroker($t, $req, $r->baseUrl());
        return Response::redirect('/averia/enviada/' . $req['uuid']);
    }

    /** Confirmación con el botón de WhatsApp pre-rellenado. */
    public function sent(Request $r): string
    {
        $t = tenant();
        $req = TriageService::find($t->id, (string) $r->param('uuid'));
        if (!$req || (int) $req['client_id'] !== (int) Auth::clientId()) {
            throw new HttpException(404);
        }
        $agent = $req['assigned_user_id']
            ? Database::one('SELECT first_name, whatsapp, phone FROM users WHERE tenant_id = ? AND id = ?', [$t->id, $req['assigned_user_id']])
            : null;
        $phone = ($agent['whatsapp'] ?? null) ?: ($t->contactWhatsapp ?: ($agent['phone'] ?? null) ?: $t->contactPhone);
        $text = TriageService::whatsappText($req, TriageService::shareUrl($r->baseUrl(), $req));
        return View::render('triage/sent', [
            'req' => $req, 'wa' => whatsapp_url($phone, $text), 'agentName' => $agent['first_name'] ?? $t->displayName,
        ]);
    }

    /** Normaliza $_FILES['photos'] (múltiple) a una lista, máx. MAX_PHOTOS. */
    private function uploads(?array $f): array
    {
        if (!$f || !is_array($f['name'] ?? null)) {
            return [];
        }
        $out = [];
        foreach (array_keys($f['name']) as $i) {
            if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return array_slice($out, 0, TriageService::MAX_PHOTOS);
    }
}
