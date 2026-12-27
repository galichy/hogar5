<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Storage\FileStore;
use PHPUnit\Framework\TestCase;

final class FileCspTest extends TestCase
{
    public function test_los_pdf_se_pueden_abrir_y_nada_ejecuta_scripts(): void
    {
        self::assertStringNotContainsString('sandbox', FileStore::csp('application/pdf'));
        foreach (['image/webp', 'text/html', 'image/svg+xml'] as $mime) {
            self::assertStringContainsString('sandbox', FileStore::csp($mime));
        }
        foreach (['application/pdf', 'image/webp'] as $mime) {
            self::assertStringContainsString("default-src 'none'", FileStore::csp($mime));
            self::assertStringNotContainsString('script-src', FileStore::csp($mime));
        }
    }
}
