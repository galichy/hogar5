<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\I18n\Translator;

/** /entrar ofrece alta y bono a quien aún no tiene cuenta. */
final class LoginSignupTest extends IntegrationTestCase
{
    private const HOST = 'principal.localhost';

    public function testLoginOffersSignupAndVoucher(): void
    {
        Translator::setLocale('es');
        $tid = (int) Database::value("SELECT id FROM tenants WHERE slug = 'principal'");
        Database::exec('UPDATE invite_codes SET is_active = 0 WHERE tenant_id = ?', [$tid]);

        $body = $this->request('GET', '/entrar', self::HOST)->body;
        $this->assertStringContainsString('href="/bono"', $body);
        $this->assertStringNotContainsString('href="/alta/', $body);

        // Los códigos de un agente no se ofrecen en público; el general sí
        $agent = Database::insert('users', [
            'uuid' => self::uuid(), 'tenant_id' => $tid, 'role' => 'tenant_agent',
            'email' => 'agente-alta@example.test', 'first_name' => 'T', 'status' => 'active',
        ]);
        Database::insert('invite_codes', ['tenant_id' => $tid, 'agent_user_id' => $agent, 'code' => 'DEAGENTE']);
        $this->assertStringNotContainsString('/alta/DEAGENTE', $this->request('GET', '/entrar', self::HOST)->body);

        Database::insert('invite_codes', ['tenant_id' => $tid, 'code' => 'GENERAL-T']);
        foreach (['/entrar', '/entrar/revisa'] as $uri) {
            $body = $this->request('GET', $uri, self::HOST)->body;
            $this->assertStringContainsString('href="/alta/GENERAL-T"', $body);
            $this->assertStringContainsString('href="/bono"', $body);
        }
        $this->assertSame(200, $this->request('GET', '/alta/GENERAL-T', self::HOST)->status);

        // Tras darse de alta, la pantalla no sugiere que falte la cuenta
        $body = $this->request('GET', '/entrar/revisa', self::HOST, ['signup_done' => true])->body;
        $this->assertStringNotContainsString('href="/alta/', $body);
    }
}
