<?php
declare(strict_types=1);

namespace Tests\Integration;

/** Aviso legal y privacidad de la web del producto. */
final class ProductLegalTest extends IntegrationTestCase
{
    private const VARS = ['NAME' => 'Titular Prueba', 'NIF' => '00000000T', 'ADDRESS' => 'Calle Prueba 1', 'EMAIL' => 'titular@example.test'];

    protected function tearDown(): void
    {
        $this->owner(array_map(fn () => '', self::VARS));
        parent::tearDown();
    }

    private function owner(array $vars): void
    {
        foreach ($vars as $k => $v) {
            $_ENV['LEGAL_OWNER_' . $k] = $v;
            putenv("LEGAL_OWNER_$k=$v");
        }
    }

    public function testHiddenUntilOwnerIsComplete(): void
    {
        $this->owner(['ADDRESS' => ''] + self::VARS);
        $this->assertSame(404, $this->request('GET', '/aviso-legal', 'localhost')->status);
        $this->assertStringNotContainsString('href="/aviso-legal"', $this->request('GET', '/', 'localhost')->body);

        $this->owner(self::VARS);
        $home = $this->request('GET', '/', 'localhost')->body;
        foreach (['/aviso-legal', '/privacidad'] as $uri) {
            $this->assertStringContainsString('href="' . $uri . '"', $home);
            $res = $this->request('GET', $uri, 'localhost');
            $this->assertSame(200, $res->status);
            foreach (self::VARS as $v) {
                $this->assertStringContainsString($v, $res->body);
            }
        }
        // En el espacio de una correduría rigen sus propios textos
        $this->assertSame(404, $this->request('GET', '/privacidad', 'principal.localhost')->status);
    }
}
