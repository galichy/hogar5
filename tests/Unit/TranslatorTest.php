<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\I18n\Translator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    private const ALL = ['es', 'ca', 'va', 'eu', 'gl', 'en', 'fr'];

    private static function keys(string $locale): array
    {
        return array_keys(require BASE_PATH . '/lang/' . $locale . '.php');
    }

    public static function fullLocales(): array
    {
        return [['ca'], ['eu'], ['gl'], ['en'], ['fr']];
    }

    #[DataProvider('fullLocales')]
    public function testLocaleHasExactlyTheSameKeysAsSpanish(string $locale): void
    {
        $es = self::keys('es');
        $other = self::keys($locale);
        $this->assertSame([], array_values(array_diff($es, $other)), "Faltan claves en $locale");
        $this->assertSame([], array_values(array_diff($other, $es)), "Claves sobrantes en $locale");
    }

    public function testValencianOnlyOverridesExistingKeys(): void
    {
        $this->assertSame([], array_values(array_diff(self::keys('va'), self::keys('es'))));
    }

    #[DataProvider('fullLocales')]
    public function testPlaceholdersArePreserved(string $locale): void
    {
        $es = require BASE_PATH . '/lang/es.php';
        $other = require BASE_PATH . '/lang/' . $locale . '.php';
        foreach ($es as $k => $text) {
            preg_match_all('/:[a-z]+/', $text, $a);
            preg_match_all('/:[a-z]+/', $other[$k], $b);
            sort($a[0]);
            sort($b[0]);
            $this->assertSame($a[0], $b[0], "Marcadores distintos en $locale:$k");
        }
    }

    public function testFallbackChain(): void
    {
        Translator::setLocale('va');
        $this->assertSame('Tauler', Translator::get('broker.title'), 'va hereda de ca');
        $this->assertSame('Casa meva', Translator::get('home.default_name', [], 'ca'));
        $this->assertSame('Ma casa', Translator::get('home.default_name'));
        $this->assertSame('clave.inexistente', Translator::get('clave.inexistente'));
        Translator::setLocale('xx');
        $this->assertSame('es', Translator::locale());
    }

    public function testReplacements(): void
    {
        Translator::setLocale('en');
        $this->assertSame('Hi, Ana', Translator::get('home.hello', ['name' => 'Ana']));
    }

    public function testPlurals(): void
    {
        Translator::setLocale('ca');
        $this->assertSame('1 habitatge', Translator::choice('home.homes', 1, ['n' => 1]));
        $this->assertSame('2 habitatges', Translator::choice('home.homes', 2, ['n' => 2]));
        Translator::setLocale('fr');
        $this->assertSame('0 objet', Translator::choice('home.items', 0, ['n' => 0]));
        Translator::setLocale('es');
        $this->assertSame('0 artículos', Translator::choice('home.items', 0, ['n' => 0]));
    }

    public function testAcceptLanguage(): void
    {
        $this->assertSame('ca', Translator::fromAcceptLanguage('ca-ES,ca;q=0.9,es;q=0.8', self::ALL));
        $this->assertSame('va', Translator::fromAcceptLanguage('ca-ES-valencia,ca;q=0.9', self::ALL));
        $this->assertSame('fr', Translator::fromAcceptLanguage('de-DE,fr;q=0.8,en;q=0.5', self::ALL));
        $this->assertSame('en', Translator::fromAcceptLanguage('fr;q=0.4,en-GB;q=0.9', self::ALL));
        $this->assertNull(Translator::fromAcceptLanguage('de,it', self::ALL));
        $this->assertSame('es', Translator::fromAcceptLanguage('eu,es;q=0.8', ['es', 'en']));
    }
}
