<?php
declare(strict_types=1);

namespace App\Modules\Legal;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\HttpException;
use App\Core\I18n\Translator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

final class LegalController
{
    /** Página pública /legal/condiciones y /legal/privacidad. */
    public function page(Request $r): string
    {
        $doc = array_search($r->param('doc'), LegalService::DOCS, true) ?: throw new HttpException(404);
        return View::render('legal/page', ['doc' => $doc, 'legal' => LegalService::get(tenant()->id, $doc, Translator::locale())]);
    }

    /** Aviso legal y privacidad del producto: solo en el dominio principal. */
    public function notice(Request $r): string
    {
        return $this->product($r, 'aviso-legal');
    }

    public function privacy(Request $r): string
    {
        return $this->product($r, 'privacidad');
    }

    private function product(Request $r, string $doc): string
    {
        $owner = ProductLegal::owner();
        if (!$owner || $r->host() !== strtolower((string) env('APP_BASE_DOMAIN', 'localhost'))) {
            throw new HttpException(404);
        }
        return View::render('landing/legal', ['doc' => $doc, 'body' => ProductLegal::body($doc, $owner)]);
    }

    /** Editor del mediador (solo administradores). */
    public function edit(Request $r): string
    {
        $this->admin();
        $t = tenant();
        $locale = in_array($r->input('idioma'), $t->enabledLocales, true) ? (string) $r->input('idioma') : $t->defaultLocale;
        $docs = [];
        foreach (array_keys(LegalService::DOCS) as $doc) {
            $row = \App\Core\Database::one('SELECT body, version, updated_at FROM tenant_legal_docs WHERE tenant_id = ? AND doc = ? AND locale = ?', [$t->id, $doc, $locale]);
            $docs[$doc] = [
                'body'    => $row['body'] ?? LegalService::draft($t, $doc),
                'saved'   => $row !== null,
                'version' => $row['version'] ?? null,
            ];
        }
        return View::render('broker/legal', ['docs' => $docs, 'locale' => $locale, 'locales' => $t->enabledLocales]);
    }

    public function update(Request $r): Response
    {
        $this->admin();
        $t = tenant();
        $locale = in_array($r->input('locale'), $t->enabledLocales, true) ? (string) $r->input('locale') : throw new HttpException(422);
        foreach (array_keys(LegalService::DOCS) as $doc) {
            $body = $r->post[$doc] ?? null;
            if (is_string($body)) {
                LegalService::save($t->id, $doc, $locale, $body, (int) Auth::id());
            }
        }
        Audit::log('legal.update', $t->id, Auth::id(), meta: ['locale' => $locale], ip: $r->ip());
        Session::flash('success', __('broker.saved'));
        return Response::redirect('/gestion/legal?idioma=' . $locale);
    }

    private function admin(): void
    {
        if ((Auth::user()['role'] ?? '') === 'tenant_agent') {
            throw new HttpException(403);
        }
    }
}
