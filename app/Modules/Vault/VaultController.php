<?php
declare(strict_types=1);

namespace App\Modules\Vault;

use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Storage\UploadException;
use App\Core\View;

final class VaultController
{
    public function index(Request $r): string
    {
        return View::render('vault/index', ['docs' => VaultService::list(tenant()->id, (int) Auth::clientId())]);
    }

    public function store(Request $r): Response
    {
        $t = tenant();
        $client = Database::one('SELECT id, user_id FROM client_profiles WHERE tenant_id = ? AND id = ?', [$t->id, Auth::clientId()]) ?? throw new HttpException(403);
        try {
            [$id, $errors] = VaultService::add($t->id, $client, $r->post, $r->files['file'] ?? [], (int) Auth::id());
        } catch (UploadException $e) {
            Session::flash('error', __($e->getMessage()));
            return Response::redirect('/boveda');
        }
        Session::flash($errors ? 'error' : 'success', $errors ? reset($errors) : __('vault.saved'));
        return Response::redirect('/boveda');
    }

    public function destroy(Request $r): Response
    {
        $t = tenant();
        $doc = Database::one(
            'SELECT id, file_id FROM vault_documents WHERE tenant_id = ? AND client_id = ? AND id = ? AND deleted_at IS NULL',
            [$t->id, Auth::clientId(), (int) $r->param('id')]
        ) ?? throw new HttpException(404);
        Database::exec('UPDATE vault_documents SET deleted_at = NOW() WHERE tenant_id = ? AND id = ?', [$t->id, $doc['id']]);
        Database::exec('UPDATE files SET deleted_at = NOW() WHERE tenant_id = ? AND id = ?', [$t->id, $doc['file_id']]);
        Session::flash('success', __('vault.deleted'));
        return Response::redirect('/boveda');
    }
}
