<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\I18n\Translator;
use App\Modules\Vouchers\VoucherService as V;

final class VoucherTest extends IntegrationTestCase
{
    private static int $tid = 0;
    private static int $admin = 0;
    private static int $agent = 0;
    private const HOST = 'principal.localhost';

    protected function setUp(): void
    {
        parent::setUp();
        Translator::setLocale('es');
        if (self::$tid === 0) {
            self::$tid = (int) Database::value("SELECT id FROM tenants WHERE slug = 'principal'");
            self::$admin = $this->user('tenant_admin', 'bonos-admin@example.test');
            self::$agent = $this->user('tenant_agent', 'bonos-agente@example.test');
        }
    }

    private function user(string $role, string $email): int
    {
        return Database::insert('users', [
            'uuid' => self::uuid(), 'tenant_id' => self::$tid, 'role' => $role, 'email' => $email,
            'first_name' => 'T', 'status' => 'active',
        ]);
    }

    /** @return array{0:int,1:int} [user_id, client_id] */
    private function client(string $email, ?int $agent = null): array
    {
        $u = $this->user('client', $email);
        return [$u, Database::insert('client_profiles', ['tenant_id' => self::$tid, 'user_id' => $u, 'agent_user_id' => $agent])];
    }

    private function voucher(?int $agent = null, int $months = 12): array
    {
        [$id] = V::generate(self::$tid, self::$admin, $agent, 'Bentolila Seguros', $months, 1);
        return Database::one('SELECT * FROM vouchers WHERE id = ?', [$id]);
    }

    public function testCodesAndBatches(): void
    {
        $this->assertSame('ABCD-EFGH', V::normalize(' abcd efgh '));
        $this->assertSame('ABCD-EFGH', V::normalize('abcd-efgh'));
        $code = V::newCode();
        $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/', $code);

        $ids = V::generate(self::$tid, self::$admin, null, 'X', 12, 99, ['  Ana  ', '', 'Luis']);
        $this->assertCount(2, $ids, 'Con nombres, un bono por nombre e ignora la cantidad');
        $this->assertSame('Ana', Database::value('SELECT recipient_name FROM vouchers WHERE id = ?', [$ids[0]]));
        $this->assertCount(3, V::generate(self::$tid, self::$admin, null, 'X', 12, 3));
        $this->expectException(\InvalidArgumentException::class);
        V::generate(self::$tid, self::$admin, null, 'X', 12, V::MAX_BATCH + 1);
    }

    public function testRedeemStacksRenewsAndIsSingleUse(): void
    {
        [$uid, $cid] = $this->client('canje@example.test');
        $this->assertSame('none', V::status(self::$tid, $cid)['state']);

        $v = $this->voucher(self::$agent);
        $this->assertNotNull(V::findRedeemable(self::$tid, strtolower(str_replace('-', '', $v['code']))));
        $p = Database::transaction(fn () => V::redeem(self::$tid, $v, $cid, $uid, '2026-12-08'));
        $this->assertSame(['starts_on' => '2026-12-08', 'ends_on' => '2027-12-07'], $p);
        $this->assertSame(self::$agent, (int) Database::value('SELECT agent_user_id FROM client_profiles WHERE id = ?', [$cid]));
        $this->assertNull(V::findRedeemable(self::$tid, $v['code']));
        $this->assertSame(1, (int) Database::value(
            "SELECT COUNT(*) FROM client_lifecycle_events WHERE client_id = ? AND event = 'activated' AND source = 'voucher'", [$cid]));

        // Segundo bono: se encadena tras el periodo vigente
        $p2 = V::redeem(self::$tid, $this->voucher(), $cid, $uid, '2027-03-01');
        $this->assertSame(['starts_on' => '2027-12-08', 'ends_on' => '2028-12-07'], $p2);

        // Renovación del mediador: 12 meses más, mismo patrocinador
        $p3 = V::renew(self::$tid, $cid, self::$admin, 12, '2027-03-01');
        $this->assertSame('2029-12-07', $p3['ends_on']);
        $st = V::status(self::$tid, $cid, '2027-03-01');
        $this->assertSame(['active', 'Bentolila Seguros', '2029-12-07'], [$st['state'], $st['sponsor'], $st['ends_on']]);
        $this->assertSame('expired', V::status(self::$tid, $cid, '2030-01-01')['state']);

        // Tras caducar, la renovación empieza el día de hoy
        $p4 = V::renew(self::$tid, $cid, self::$admin, 12, '2031-05-10');
        $this->assertSame(['starts_on' => '2031-05-10', 'ends_on' => '2032-05-09'], $p4);

        // Un bono ya usado no se puede canjear otra vez (carrera entre dos peticiones)
        [, $other] = $this->client('carrera@example.test');
        $this->expectException(HttpException::class);
        V::redeem(self::$tid, $v, $other, null);
    }

    public function testRevokedAndExpiredAreNotRedeemable(): void
    {
        $v = $this->voucher();
        $this->assertTrue(V::revoke(self::$tid, (int) $v['id']));
        $this->assertFalse(V::revoke(self::$tid, (int) $v['id']));
        $this->assertNull(V::findRedeemable(self::$tid, $v['code']));

        $old = $this->voucher();
        Database::exec('UPDATE vouchers SET redeem_before = ? WHERE id = ?', [date('Y-m-d', strtotime('-1 day')), $old['id']]);
        $this->assertNull(V::findRedeemable(self::$tid, $old['code']));
        $this->assertSame(404, $this->request('GET', '/bono/' . $old['code'], self::HOST)->status);
    }

    public function testGuestSignupWithVoucher(): void
    {
        $v = $this->voucher(self::$agent, 6);
        $page = $this->request('GET', '/bono/' . $v['code'], self::HOST);
        $this->assertSame(200, $page->status);
        $this->assertStringContainsString('Bentolila Seguros', $page->body);

        $res = $this->request('POST', '/bono/' . $v['code'], self::HOST, [], [
            'first_name' => 'Rosa', 'email' => 'rosa-bono@example.test', 'accept_terms' => '1',
        ]);
        $this->assertSame(303, $res->status);
        $this->assertSame('/entrar/revisa', $res->headers['Location'] ?? null);

        $cid = (int) Database::value(
            'SELECT cp.id FROM client_profiles cp JOIN users u ON u.id = cp.user_id WHERE u.email = ?', ['rosa-bono@example.test']);
        $this->assertGreaterThan(0, $cid);
        $this->assertSame('redeemed', Database::value('SELECT status FROM vouchers WHERE id = ?', [$v['id']]));
        $this->assertSame(self::$agent, (int) Database::value('SELECT agent_user_id FROM client_profiles WHERE id = ?', [$cid]));
        $this->assertSame('active', V::status(self::$tid, $cid)['state']);
        $this->assertSame(1, (int) Database::value(
            "SELECT COUNT(*) FROM client_lifecycle_events WHERE client_id = ? AND event = 'registered' AND source = 'voucher'", [$cid]));

        // El mismo bono ya no sirve
        $this->assertSame(404, $this->request('GET', '/bono/' . $v['code'], self::HOST)->status);
    }

    public function testExistingEmailGetsGiftInTheirAccount(): void
    {
        [, $cid] = $this->client('ya-cliente@example.test');
        $v = $this->voucher();
        $res = $this->request('POST', '/bono/' . $v['code'], self::HOST, [], [
            'first_name' => 'Otro nombre', 'email' => 'ya-cliente@example.test', 'accept_terms' => '1',
        ]);
        $this->assertSame('/entrar/revisa', $res->headers['Location'] ?? null);
        $this->assertSame($cid, (int) Database::value('SELECT client_id FROM vouchers WHERE id = ?', [$v['id']]));
        $this->assertSame(1, (int) Database::value("SELECT COUNT(*) FROM users WHERE email = 'ya-cliente@example.test'"));
    }

    public function testLoggedInClientRedeemsAndSeesBadge(): void
    {
        [$uid, $cid] = $this->client('con-sesion@example.test');
        $s = ['user_id' => $uid, 'tenant_id' => self::$tid];
        $v = $this->voucher();
        $res = $this->request('POST', '/bono/' . $v['code'], self::HOST, $s);
        $this->assertSame('/inicio', $res->headers['Location'] ?? null);
        $this->assertSame('active', V::status(self::$tid, $cid)['state']);
        $this->assertStringContainsString('regalo de Bentolila Seguros', $this->request('GET', '/inicio', self::HOST, $s)->body);
    }

    public function testAgentScopeInBrokerPanel(): void
    {
        $mine = $this->voucher(self::$agent);
        $theirs = $this->voucher(null);
        $s = ['user_id' => self::$agent, 'tenant_id' => self::$tid];

        $list = $this->request('GET', '/gestion/bonos', self::HOST, $s);
        $this->assertSame(200, $list->status);
        $this->assertStringContainsString($mine['code'], $list->body);
        $this->assertStringNotContainsString($theirs['code'], $list->body);
        $this->assertSame(404, $this->request('POST', '/gestion/bonos/' . $theirs['id'] . '/revocar', self::HOST, $s)->status);

        // Renovar: solo clientes propios
        [$u1, $c1] = $this->client('agente-propio@example.test', self::$agent);
        [, $c2] = $this->client('agente-ajeno@example.test');
        V::redeem(self::$tid, $this->voucher(), $c1, $u1);
        V::redeem(self::$tid, $this->voucher(), $c2, null);
        $this->assertSame(303, $this->request('POST', "/gestion/clientes/$c1/renovar", self::HOST, $s)->status);
        $this->assertSame(404, $this->request('POST', "/gestion/clientes/$c2/renovar", self::HOST, $s)->status);
        $this->assertSame(2, (int) Database::value('SELECT COUNT(*) FROM client_entitlements WHERE client_id = ?', [$c1]));

        // El administrador crea un lote y ve la página de impresión
        $a = ['user_id' => self::$admin, 'tenant_id' => self::$tid];
        $res = $this->request('POST', '/gestion/bonos', self::HOST, $a, [
            'sponsor' => 'Bentolila Seguros', 'months' => '12', 'recipients' => "Pepe\nLola", 'count' => '1',
        ]);
        $this->assertSame(303, $res->status);
        $this->assertStringStartsWith('/gestion/bonos/imprimir?ids=', $res->headers['Location'] ?? '');
        $print = $this->request('GET', $res->headers['Location'], self::HOST, $a);
        $this->assertSame(200, $print->status);
        $this->assertStringContainsString('Lola', $print->body);
        $this->assertStringContainsString('<svg', $print->body);
    }
}
