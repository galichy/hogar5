<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\Storage\FileStore;
use App\Modules\Items\Services\ItemAttachments;

final class ItemAttachmentsTest extends IntegrationTestCase
{
    public function test_un_solo_sitio_para_subir_y_cada_archivo_en_su_lugar(): void
    {
        $tid = (int) Database::value("SELECT id FROM tenants WHERE slug = 'principal'");
        $user = Database::insert('users', [
            'uuid' => self::uuid(), 'tenant_id' => $tid, 'role' => 'client', 'email' => 'adjuntos@example.test',
            'first_name' => 'Ana', 'status' => 'active', 'email_verified_at' => date('Y-m-d H:i:s'),
        ]);
        $client = Database::insert('client_profiles', ['tenant_id' => $tid, 'user_id' => $user]);
        $home = Database::insert('homes', ['tenant_id' => $tid, 'client_id' => $client, 'name' => 'Casa']);
        $uuid = self::uuid();
        $item = Database::insert('items', [
            'uuid' => $uuid, 'tenant_id' => $tid, 'client_id' => $client, 'home_id' => $home, 'name' => 'Horno', 'value_cents' => 100,
        ]);
        $up = static function (string $name, string $content) use ($tid, $user, $client, $item): string {
            $p = (string) tempnam(sys_get_temp_dir(), 'adj');
            file_put_contents($p, $content);
            $file = FileStore::storePath($tid, $user, 'item_photo', $p, ItemAttachments::MIMES, $name);
            unlink($p);
            return ItemAttachments::attach($tid, $client, $user, $item, $file);
        };
        ob_start();
        imagepng(imagecreatetruecolor(20, 20));
        $png = (string) ob_get_clean();
        $pdf = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n";

        self::assertSame('photo', $up('horno.png', $png));
        self::assertSame('receipt', $up('ticket.pdf', $pdf));
        self::assertSame('document', $up('Manual del horno.pdf', $pdf));

        self::assertSame('confirmed', Database::value(
            'SELECT r.status FROM receipts r JOIN items i ON i.tenant_id = r.tenant_id AND i.receipt_id = r.id WHERE i.id = ?', [$item]
        ));
        $s = ['user_id' => $user, 'tenant_id' => $tid];
        $page = $this->request('GET', '/articulos/' . $uuid, 'principal.localhost', $s);
        self::assertSame(200, $page->status);
        self::assertStringContainsString('Ver ticket', $page->body);
        self::assertStringContainsString('Manual del horno', $page->body);
        self::assertStringContainsString('accept="image/*,application/pdf"', $page->body);
        self::assertStringContainsString('Manual del horno', $this->request('GET', '/boveda', 'principal.localhost', $s)->body);
    }

    public function test_no_se_puede_adjuntar_al_articulo_de_otro_cliente(): void
    {
        $this->expectException(\RuntimeException::class);
        ItemAttachments::attach(1, 999999, 1, 1, ['id' => 1, 'mime' => 'application/pdf', 'original_name' => 'x.pdf']);
    }
}
