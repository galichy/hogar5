<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Criterio de aceptación de la Fase 1: ninguna correduría puede ver ni tocar
 * datos de otra, ni por URL directa ni reutilizando una sesión en otro host.
 *
 * Se crean dos tenants completos (A = principal, B = otra) y se lanzan las
 * peticiones de A contra los recursos de B. Cada bloque tiene un control
 * positivo (A sobre lo suyo = 200) para que el test no pase "por accidente".
 */
final class TenantIsolationTest extends IntegrationTestCase
{
    /**
     * FK sin tenant_id a propósito (no añadir otras sin justificarlo aquí):
     *  - auth_tokens: tenant_id es NULL en los tokens del SuperAdmin; TokenService::find filtra siempre por tenant.
     *  - items → item_categories: el catálogo global tiene tenant_id NULL y lo comparten todos.
     */
    private const FK_EXCEPTIONS = ['auth_tokens.fk_tokens_user', 'items.fk_items_category'];

    /** @var array<string,array<string,mixed>> */
    private static array $t = [];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        if (!self::isReady()) {
            return;
        }
        Database::exec(
            "INSERT INTO tenants (uuid, type, slug, legal_name, display_name, status) VALUES (?, 'brokerage', 'otra', 'Otra Correduría SL', 'Otra', 'active')",
            [self::uuid()]
        );
        foreach (['A' => 'principal', 'B' => 'otra'] as $k => $slug) {
            self::$t[$k] = self::fixture((int) Database::value('SELECT id FROM tenants WHERE slug = ?', [$slug]), strtolower($k));
            self::$t[$k]['host'] = $slug . '.localhost';
        }
    }

    /** Un tenant con mediador, cliente y un ejemplo de cada recurso. */
    private static function fixture(int $tid, string $tag): array
    {
        $staff = Database::insert('users', [
            'uuid' => self::uuid(), 'tenant_id' => $tid, 'role' => 'tenant_admin', 'email' => "admin-$tag@example.test",
            'first_name' => 'Admin ' . $tag, 'status' => 'active',
        ]);
        $user = Database::insert('users', [
            'uuid' => self::uuid(), 'tenant_id' => $tid, 'role' => 'client', 'email' => "cliente-$tag@example.test",
            'first_name' => 'Cliente ' . $tag, 'status' => 'active', 'email_verified_at' => date('Y-m-d H:i:s'),
        ]);
        $client = Database::insert('client_profiles', [
            'tenant_id' => $tid, 'user_id' => $user, 'share_inventory_with_broker' => 1, 'contents_insured_cents' => 100000,
        ]);
        $home = Database::insert('homes', ['tenant_id' => $tid, 'client_id' => $client, 'name' => 'Casa']);
        $itemUuid = self::uuid();
        $item = Database::insert('items', [
            'uuid' => $itemUuid, 'tenant_id' => $tid, 'client_id' => $client, 'home_id' => $home,
            'name' => 'Lavadora ' . $tag, 'value_cents' => 50000,
        ]);
        $fileUuid = self::uuid();
        $rel = "test/$tag.pdf";
        @mkdir(dirname(storage_path($rel)), 0700, true);
        file_put_contents(storage_path($rel), '%PDF-1.4 test');
        $file = Database::insert('files', [
            'uuid' => $fileUuid, 'tenant_id' => $tid, 'owner_user_id' => $user, 'kind' => 'vault', 'path' => $rel,
            'mime' => 'application/pdf', 'size_bytes' => 13, 'sha256' => str_repeat('0', 64),
        ]);
        $vault = Database::insert('vault_documents', [
            'tenant_id' => $tid, 'client_id' => $client, 'file_id' => $file, 'category' => 'manual', 'title' => 'Manual ' . $tag,
        ]);
        $receipt = Database::insert('receipts', ['tenant_id' => $tid, 'client_id' => $client, 'file_id' => $file, 'status' => 'needs_review']);
        $maint = Database::insert('maintenance_tasks', [
            'tenant_id' => $tid, 'client_id' => $client, 'item_id' => $item, 'title' => 'Caldera ' . $tag,
            'recurrence_months' => 12, 'next_due_on' => date('Y-m-d', strtotime('+10 days')),
        ]);
        $triageUuid = self::uuid();
        Database::insert('triage_requests', [
            'uuid' => $triageUuid, 'tenant_id' => $tid, 'client_id' => $client, 'item_id' => $item, 'cause' => 'water',
            'warranty_state' => 'unknown', 'outcome' => 'sent_to_broker', 'description' => 'Fuga ' . $tag,
        ]);
        $alert = Database::insert('underinsurance_alerts', [
            'tenant_id' => $tid, 'client_id' => $client, 'level' => 'warning', 'insured_cents' => 100000,
            'inventoried_cents' => 90000, 'ratio_pct' => 90,
        ]);
        return [
            'id' => $tid, 'staff' => $staff, 'user' => $user, 'client' => $client, 'item' => $itemUuid, 'file' => $fileUuid,
            'vault' => $vault, 'receipt' => $receipt, 'maint' => $maint, 'triage' => $triageUuid, 'alert' => $alert,
        ];
    }

    private function asClient(string $k): array
    {
        return ['user_id' => self::$t[$k]['user'], 'tenant_id' => self::$t[$k]['id']];
    }

    private function asStaff(string $k): array
    {
        return ['user_id' => self::$t[$k]['staff'], 'tenant_id' => self::$t[$k]['id']];
    }

    // ------------------------------------------------------------------ esquema

    public function testEveryForeignKeyBetweenTenantTablesIncludesTenantId(): void
    {
        $fks = Database::all(
            "SELECT k.TABLE_NAME AS child, k.CONSTRAINT_NAME AS name, k.REFERENCED_TABLE_NAME AS parent,
                    GROUP_CONCAT(k.COLUMN_NAME ORDER BY k.ORDINAL_POSITION) AS cols
               FROM information_schema.KEY_COLUMN_USAGE k
              WHERE k.TABLE_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL
              GROUP BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.REFERENCED_TABLE_NAME"
        );
        $hasTenant = array_flip(array_column(Database::all(
            "SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'tenant_id'"
        ), 'TABLE_NAME'));
        $bad = [];
        foreach ($fks as $fk) {
            if ($fk['parent'] === 'tenants' || !isset($hasTenant[$fk['child']], $hasTenant[$fk['parent']])) {
                continue;
            }
            if (in_array("{$fk['child']}.{$fk['name']}", self::FK_EXCEPTIONS, true)) {
                continue;
            }
            if (!in_array('tenant_id', explode(',', $fk['cols']), true)) {
                $bad[] = "{$fk['child']}.{$fk['name']} → {$fk['parent']} ({$fk['cols']})";
            }
        }
        $this->assertGreaterThan(10, count($fks), 'Se esperaban claves foráneas en el esquema');
        $this->assertSame([], $bad, 'Claves foráneas entre tablas con tenant_id que no incluyen tenant_id');
    }

    public function testDatabaseRejectsCrossTenantReference(): void
    {
        $this->expectException(\PDOException::class);
        // artículo del tenant B colgado de un cliente del tenant A
        Database::insert('items', [
            'uuid' => self::uuid(), 'tenant_id' => self::$t['B']['id'], 'client_id' => self::$t['A']['client'], 'name' => 'Intruso',
        ]);
    }

    // ------------------------------------------------------------------ cliente

    public function testClientSeesOwnData(): void
    {
        $h = self::$t['A']['host'];
        $s = $this->asClient('A');
        $this->assertSame(200, $this->request('GET', '/articulos/' . self::$t['A']['item'], $h, $s)->status);
        $this->assertSame(200, $this->request('GET', '/f/' . self::$t['A']['file'], $h, $s)->status);
        $this->assertSame(200, $this->request('GET', '/tickets/' . self::$t['A']['receipt'], $h, $s)->status);
        $this->assertSame(200, $this->request('GET', '/averia/enviada/' . self::$t['A']['triage'], $h, $s)->status);
        $res = $this->request('GET', '/mantenimiento', $h, $s);
        $this->assertStringContainsString('Caldera a', $res->body);
        $this->assertStringNotContainsString('Caldera b', $res->body);
        $this->assertStringNotContainsString('Manual b', $this->request('GET', '/boveda', $h, $s)->body);
    }

    /** @return array<string,array{0:string,1:string}> */
    public static function otherTenantClientUrls(): array
    {
        return [
            'artículo'        => ['GET', '/articulos/{item}'],
            'editar artículo' => ['GET', '/articulos/{item}/editar'],
            'fichero'         => ['GET', '/f/{file}'],
            'ticket'          => ['GET', '/tickets/{receipt}'],
            'solicitud'       => ['GET', '/averia/enviada/{triage}'],
            'borrar artículo' => ['POST', '/articulos/{item}/borrar'],
            'borrar doc.'     => ['POST', '/boveda/{vault}/borrar'],
            'mant. hecho'     => ['POST', '/mantenimiento/{maint}/hecho'],
            'descartar ticket' => ['POST', '/tickets/{receipt}/descartar'],
        ];
    }

    #[DataProvider('otherTenantClientUrls')]
    public function testClientCannotReachOtherTenantResources(string $method, string $pattern): void
    {
        $url = preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) self::$t['B'][$m[1]], $pattern);
        $res = $this->request($method, $url, self::$t['A']['host'], $this->asClient('A'));
        $this->assertContains($res->status, [403, 404], "$method $url devolvió {$res->status}");
        $this->assertStringNotContainsString('Lavadora b', $res->body);
    }

    public function testOtherTenantDataUntouchedAfterAttempts(): void
    {
        $b = self::$t['B'];
        $this->assertNull(Database::value('SELECT deleted_at FROM items WHERE uuid = ?', [$b['item']]));
        $this->assertNull(Database::value('SELECT deleted_at FROM vault_documents WHERE id = ?', [$b['vault']]));
        $this->assertNull(Database::value('SELECT last_done_on FROM maintenance_tasks WHERE id = ?', [$b['maint']]));
        $this->assertNull(Database::value('SELECT deleted_at FROM receipts WHERE id = ?', [$b['receipt']]));
    }

    public function testSessionFromOneTenantIsDroppedOnAnotherHost(): void
    {
        $res = $this->request('GET', '/inicio', self::$t['B']['host'], $this->asClient('A'));
        $this->assertSame(303, $res->status);
        $this->assertSame('/entrar', $res->headers['Location'] ?? null);
        $this->assertArrayNotHasKey('user_id', $_SESSION);

        $res = $this->request('GET', '/gestion', self::$t['B']['host'], $this->asStaff('A'));
        $this->assertSame('/gestion/entrar', $res->headers['Location'] ?? null);
    }

    // ------------------------------------------------------------------ mediador

    public function testStaffSeesOwnClient(): void
    {
        $h = self::$t['A']['host'];
        $s = $this->asStaff('A');
        $res = $this->request('GET', '/gestion/clientes/' . self::$t['A']['client'], $h, $s);
        $this->assertSame(200, $res->status);
        $this->assertStringContainsString('Lavadora a', $res->body);
        $this->assertSame(200, $this->request('GET', '/gestion/solicitudes/' . self::$t['A']['triage'], $h, $s)->status);
        $list = $this->request('GET', '/gestion/clientes', $h, $s)->body;
        $this->assertStringContainsString('cliente-a@example.test', $list);
        $this->assertStringNotContainsString('cliente-b@example.test', $list);
    }

    /** @return array<string,array{0:string,1:string,2:array}> */
    public static function otherTenantStaffUrls(): array
    {
        return [
            'ficha cliente'   => ['GET', '/gestion/clientes/{client}', []],
            'informe PDF'     => ['GET', '/gestion/clientes/{client}/informe.pdf', []],
            'solicitud'       => ['GET', '/gestion/solicitudes/{triage}', []],
            'editar póliza'   => ['POST', '/gestion/clientes/{client}/poliza', ['contents_insured' => '1']],
            'cambiar solicitud' => ['POST', '/gestion/solicitudes/{triage}', ['status' => 'closed']],
            'infraseguro'     => ['POST', '/gestion/infraseguro/{alert}', ['action' => 'dismissed']],
            'fichero'         => ['GET', '/f/{file}', []],
        ];
    }

    #[DataProvider('otherTenantStaffUrls')]
    public function testStaffCannotReachOtherTenantResources(string $method, string $pattern, array $post): void
    {
        $url = preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) self::$t['B'][$m[1]], $pattern);
        $res = $this->request($method, $url, self::$t['A']['host'], $this->asStaff('A'), $post);
        $this->assertContains($res->status, [403, 404], "$method $url devolvió {$res->status}");
        $this->assertStringNotContainsString('Lavadora b', $res->body);
    }

    public function testOtherTenantBrokerDataUntouched(): void
    {
        $b = self::$t['B'];
        $this->assertSame('new', Database::value('SELECT status FROM triage_requests WHERE uuid = ?', [$b['triage']]));
        $this->assertSame('open', Database::value('SELECT status FROM underinsurance_alerts WHERE id = ?', [$b['alert']]));
        $this->assertSame(100000, (int) Database::value('SELECT contents_insured_cents FROM client_profiles WHERE id = ?', [$b['client']]));
    }
}
