<?php
declare(strict_types=1);

namespace App\Modules\Receipts\Controllers;

use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Storage\UploadException;
use App\Core\View;
use App\Modules\Items\Services\Catalog;
use App\Modules\Items\Services\InventoryService;
use App\Modules\Items\Services\ItemService;
use App\Modules\Receipts\Services\ReceiptService;

final class ReceiptController
{
    /** Pantalla "Añadir": foto del ticket, PDF o alta manual. */
    public function create(Request $r): string
    {
        $pending = Database::all(
            "SELECT id, status, merchant_name, created_at FROM receipts
              WHERE tenant_id = ? AND client_id = ? AND deleted_at IS NULL AND status <> 'confirmed'
              ORDER BY id DESC LIMIT 5",
            [tenant()->id, Auth::clientId()]
        );
        return View::render('receipts/new', ['pending' => $pending]);
    }

    public function store(Request $r): Response
    {
        if (!RateLimiter::hit('upload:u:' . Auth::id(), 30, 3600)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect('/nuevo');
        }
        try {
            $id = ReceiptService::create(tenant()->id, (int) Auth::clientId(), (int) Auth::id(), $r->files['file'] ?? []);
        } catch (UploadException $e) {
            Session::flash('error', __($e->getMessage()));
            return Response::redirect('/nuevo');
        }
        return Response::redirect('/tickets/' . $id);
    }

    public function show(Request $r): Response|string
    {
        $rc = $this->receipt($r);
        return match ($rc['status']) {
            'uploaded', 'processing' => Response::html(View::render('receipts/processing', ['receipt' => $rc]))
                ->header('Refresh', '1; url=/tickets/' . $rc['id'] . '/procesar'),
            'confirmed' => Response::redirect('/inventario'),
            default     => $this->review($rc),
        };
    }

    /** Ejecuta el OCR (la pantalla "leyendo…" redirige aquí) y vuelve a la ficha. */
    public function process(Request $r): Response
    {
        $rc = $this->receipt($r);
        if (in_array($rc['status'], ['uploaded', 'processing'], true)) {
            @set_time_limit(90);
            ReceiptService::process(tenant()->id, (int) $rc['id']);
        }
        return Response::redirect('/tickets/' . $rc['id']);
    }

    private function review(array $rc, array $errors = [], ?array $input = null): string
    {
        $t = tenant();
        $clientId = (int) Auth::clientId();
        return View::render('receipts/review', [
            'receipt'    => $rc,
            'ocr'        => ReceiptService::data($rc),
            'categories' => Catalog::categories($t->id),
            'rooms'      => Catalog::rooms($t->id, $clientId),
            'errors'     => $errors,
            'input'      => $input,
        ]);
    }

    /** Crea un artículo por cada línea marcada. */
    public function confirm(Request $r): Response|string
    {
        $t = tenant();
        $clientId = (int) Auth::clientId();
        $rc = $this->receipt($r);
        if ($rc['status'] !== 'needs_review') {
            return Response::redirect('/tickets/' . $rc['id']);
        }
        $rooms = Catalog::rooms($t->id, $clientId);
        $cats = Catalog::categories($t->id);
        $common = [
            'merchant_name' => (string) $r->input('merchant_name', ''),
            'purchase_date' => (string) $r->input('purchase_date', ''),
        ];
        $lines = (array_filter((array) ($r->post['lines'] ?? []), fn ($l) => is_array($l) && !empty($l['include'])));

        $errors = [];
        $items = [];
        if (!$lines) {
            $errors['_'] = __('receipt.none_selected');
        }
        foreach ($lines as $idx => $l) {
            $in = array_map(fn ($v) => is_string($v) ? $v : '', $l) + $common;
            [$data, $err] = ItemService::validate($in, $rooms, $cats, $t);
            foreach ($err as $f => $msg) {
                $errors[$f === 'purchase_date' ? $f : $idx . '.' . $f] = $msg;
            }
            $items[] = $data;
        }
        if ($errors) {
            Session::flash('error', $errors['_'] ?? __('validation.fix_errors'));
            return $this->review($rc, $errors, $r->post);
        }

        $ocr = ReceiptService::data($rc);
        $total = array_sum(array_map(fn ($d) => (int) $d['purchase_price_cents'] * $d['quantity'], $items));
        $corrected = $common['merchant_name'] !== (string) $ocr['merchant_name']
            || $common['purchase_date'] !== (string) $ocr['purchase_date']
            || count($items) !== count($ocr['lines']);

        Database::transaction(function () use ($t, $clientId, $rc, $items, $common, $total, $corrected) {
            foreach ($items as $data) {
                ItemService::create($t->id, $clientId, $data, (int) $rc['id']);
            }
            Database::exec(
                "UPDATE receipts SET status = 'confirmed', merchant_name = ?, purchase_date = ?, total_cents = COALESCE(total_cents, ?), user_corrected = ?
                  WHERE tenant_id = ? AND id = ?",
                [mb_substr($common['merchant_name'], 0, 190) ?: null, Catalog::validDate($common['purchase_date']), $total ?: null,
                 $corrected ? 1 : 0, $t->id, $rc['id']]
            );
            InventoryService::recalc($t->id, $clientId);
        });
        Session::flash('success', __n('receipt.saved', count($items), ['n' => count($items)]));
        return Response::redirect('/inventario');
    }

    /** Descartar un ticket no confirmado. */
    public function destroy(Request $r): Response
    {
        $rc = $this->receipt($r);
        if ($rc['status'] !== 'confirmed') {
            Database::exec('UPDATE receipts SET deleted_at = NOW() WHERE tenant_id = ? AND id = ?', [tenant()->id, $rc['id']]);
            Database::exec('UPDATE files SET deleted_at = NOW() WHERE tenant_id = ? AND id = ?', [tenant()->id, $rc['file_id']]);
        }
        return Response::redirect('/nuevo');
    }

    private function receipt(Request $r): array
    {
        $id = (int) $r->param('id');
        return ReceiptService::find(tenant()->id, (int) Auth::clientId(), $id) ?? throw new HttpException(404);
    }
}
