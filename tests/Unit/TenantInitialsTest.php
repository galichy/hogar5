<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Tenant\Tenant;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class TenantInitialsTest extends TestCase
{
    /** @return array<string,array{string,string}> */
    public static function names(): array
    {
        return [
            'número final'   => ['Hogar5', 'H5'],
            'una palabra'    => ['FINSA', 'F'],
            'dos palabras'   => ['Seguros Ejemplo', 'SE'],
            'acento inicial' => ['Ágora24', 'Á24'],
            'vacío'          => ['', 'G'],
        ];
    }

    #[DataProvider('names')]
    public function test_iniciales(string $name, string $expected): void
    {
        $c = new ReflectionClass(Tenant::class);
        $t = $c->newInstanceWithoutConstructor();
        $c->getProperty('displayName')->setValue($t, $name);
        self::assertSame($expected, $t->initials());
    }
}
