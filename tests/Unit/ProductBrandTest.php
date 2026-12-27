<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\ProductBrand;
use PHPUnit\Framework\TestCase;

final class ProductBrandTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('PRODUCT_COLOR_PRIMARY');
        putenv('PRODUCT_COLOR_SIGNAL');
    }

    public function test_colores_se_cambian_por_configuracion(): void
    {
        putenv('PRODUCT_COLOR_PRIMARY=#b3121d');
        self::assertSame('#B3121D', ProductBrand::primary());
        self::assertStringContainsString('#B3121D', ProductBrand::logo());
        self::assertSame('179 18 29', ProductBrand::triplet('#B3121D'));
    }

    public function test_un_color_mal_escrito_no_rompe_la_portada(): void
    {
        putenv('PRODUCT_COLOR_SIGNAL=rojo;}');
        self::assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', ProductBrand::signal());
        self::assertStringNotContainsString('rojo', ProductBrand::logo());
    }

    public function test_el_texto_siempre_se_lee_sobre_el_color(): void
    {
        foreach (['#14A873', '#D81E2C', '#1F3A5F', '#FFD400', '#7F7F7F', '#FFFFFF', '#000000'] as $c) {
            self::assertGreaterThanOrEqual(4.0, ProductBrand::contrast($c, ProductBrand::on($c)), $c);
        }
    }
}
