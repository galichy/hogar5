<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\Storage\FileStore;
use App\Core\Storage\UploadException;

final class PhotoFormatsTest extends IntegrationTestCase
{
    private function store(string $path, array $mimes): array
    {
        $tenant = (int) Database::value('SELECT id FROM tenants ORDER BY id LIMIT 1');
        return FileStore::storePath($tenant, null, 'item_photo', $path, $mimes, basename($path));
    }

    private function tmp(string $content = ''): string
    {
        $p = (string) tempnam(sys_get_temp_dir(), 'foto');
        file_put_contents($p, $content);
        return $p;
    }

    public function test_otros_formatos_de_foto_se_guardan_como_webp(): void
    {
        $img = imagecreatetruecolor(40, 30);
        $formats = ['gif' => 'imagegif', 'bmp' => 'imagebmp', 'png' => 'imagepng'];
        if (function_exists('imageavif') && (gd_info()['AVIF Support'] ?? false)) {
            $formats['avif'] = 'imageavif';
        }
        foreach ($formats as $name => $write) {
            $p = $this->tmp();
            $write($img, $p);
            $f = $this->store($p, FileStore::IMAGE_MIMES);
            self::assertSame(['image/webp', 40, 30], [$f['mime'], (int) $f['width'], (int) $f['height']], $name);
            unlink($p);
        }
    }

    public function test_un_pdf_en_el_campo_de_foto_explica_donde_subirlo(): void
    {
        $this->expectExceptionMessage('upload.photo_only');
        $this->expectException(UploadException::class);
        $this->store($this->tmp("%PDF-1.4\n1 0 obj\n<<>>\nendobj\n"), FileStore::IMAGE_MIMES);
    }

    public function test_un_svg_o_html_se_siguen_rechazando(): void
    {
        foreach (['<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>', '<!DOCTYPE html><html><body>x</body></html>'] as $c) {
            try {
                $this->store($this->tmp($c), [...FileStore::IMAGE_MIMES, 'application/pdf']);
                self::fail('Debía rechazarse');
            } catch (UploadException $e) {
                self::assertSame('upload.bad_type', $e->getMessage());
            }
        }
    }
}
