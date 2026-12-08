<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Tenant\Tenant;
use App\Modules\Reports\ReportService;

/**
 * Criterio de aceptación de la Fase 1: el informe pericial en PDF de un hogar
 * con 50 artículos (cada uno con foto) y tickets en el anexo tarda menos de 20 s.
 */
final class ReportPerformanceTest extends IntegrationTestCase
{
    private const ITEMS = 50;
    private const RECEIPTS = 12;
    private const LIMIT_SECONDS = 20.0;

    public function testFiftyItemReportUnderTwentySeconds(): void
    {
        if (!function_exists('imagewebp')) {
            $this->markTestSkipped('GD sin soporte WebP');
        }
        $tenant = Tenant::fromRow(Database::one("SELECT * FROM tenants WHERE slug = 'principal'"));
        $tid = $tenant->id;
        $user = Database::insert('users', [
            'uuid' => self::uuid(), 'tenant_id' => $tid, 'role' => 'client', 'email' => 'pdf-bench@example.test',
            'first_name' => 'Prueba', 'last_name' => 'Rendimiento', 'status' => 'active',
        ]);
        $client = Database::insert('client_profiles', ['tenant_id' => $tid, 'user_id' => $user, 'contents_insured_cents' => 3_000_000]);
        $home = Database::insert('homes', ['tenant_id' => $tid, 'client_id' => $client, 'name' => 'Vivienda habitual']);
        $rooms = [];
        foreach (['Salón', 'Cocina', 'Dormitorio', 'Despacho', 'Baño'] as $name) {
            $rooms[] = Database::insert('rooms', ['tenant_id' => $tid, 'home_id' => $home, 'name' => $name]);
        }
        $cats = array_column(Database::all('SELECT id FROM item_categories WHERE tenant_id IS NULL'), 'id');

        for ($i = 1; $i <= self::ITEMS; $i++) {
            $item = Database::insert('items', [
                'uuid' => self::uuid(), 'tenant_id' => $tid, 'client_id' => $client, 'home_id' => $home,
                'room_id' => $rooms[$i % count($rooms)], 'category_id' => $cats[$i % count($cats)],
                'name' => "Artículo de prueba número $i", 'brand' => 'Marca', 'model' => 'M-' . (1000 + $i),
                'serial_number' => 'SN' . str_pad((string) $i, 8, '0', STR_PAD_LEFT), 'purchase_date' => '2025-06-15',
                'purchase_price_cents' => 10_000 + $i * 731, 'value_cents' => 10_000 + $i * 731,
            ]);
            $file = $this->image($tid, $user, 'item_photo', "bench/item$i");
            Database::insert('item_photos', ['tenant_id' => $tid, 'item_id' => $item, 'file_id' => $file, 'is_cover' => 1]);
        }
        for ($i = 1; $i <= self::RECEIPTS; $i++) {
            $file = $this->image($tid, $user, 'receipt', "bench/ticket$i");
            Database::insert('receipts', [
                'tenant_id' => $tid, 'client_id' => $client, 'file_id' => $file, 'status' => 'confirmed',
                'merchant_name' => "Tienda $i", 'purchase_date' => '2025-06-15', 'total_cents' => 12_345,
            ]);
        }

        Translator::setLocale('es');
        $t0 = hrtime(true);
        $out = ReportService::build($tenant, $client);
        $secs = (hrtime(true) - $t0) / 1e9;

        fwrite(STDERR, sprintf("\n  PDF de %d artículos: %.2f s, %d KB\n", $out['items'], $secs, strlen($out['pdf']) / 1024));
        $this->assertSame(self::ITEMS, $out['items']);
        $this->assertStringStartsWith('%PDF-', $out['pdf']);
        $this->assertLessThan(self::LIMIT_SECONDS, $secs, sprintf('El PDF tardó %.1f s', $secs));
    }

    /** Foto de móvil realista: 1600×1200 WebP + miniatura 400 px, como las guarda FileStore. */
    private function image(int $tid, int $owner, string $kind, string $base): int
    {
        $w = 1600;
        $h = 1200;
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y += 40) {
            imagefilledrectangle($im, 0, $y, $w, $y + 39, imagecolorallocate($im, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
        imagestring($im, 5, 40, 40, $base, imagecolorallocate($im, 0, 0, 0));
        @mkdir(dirname(storage_path($base)), 0700, true);
        imagewebp($im, storage_path("$base.webp"), 80);
        $thumb = imagescale($im, 400);
        imagewebp($thumb, storage_path("$base.thumb.webp"), 75);
        imagedestroy($im);
        imagedestroy($thumb);
        return Database::insert('files', [
            'uuid' => self::uuid(), 'tenant_id' => $tid, 'owner_user_id' => $owner, 'kind' => $kind,
            'path' => "$base.webp", 'thumb_path' => "$base.thumb.webp", 'mime' => 'image/webp',
            'size_bytes' => filesize(storage_path("$base.webp")), 'sha256' => hash_file('sha256', storage_path("$base.webp")),
            'width' => $w, 'height' => $h,
        ]);
    }
}
