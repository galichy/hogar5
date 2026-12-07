<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Security\Crypto;
use PHPUnit\Framework\TestCase;

final class CryptoSignTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        putenv('APP_KEY=' . base64_encode(str_repeat('k', 32)));
    }

    public function testRoundTrip(): void
    {
        $t = Crypto::sign('triage:42', 60);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_.-]+$/', $t, 'el token debe ser válido como parámetro de ruta');
        $this->assertSame('triage:42', Crypto::verify($t));
    }

    public function testPayloadWithSeparator(): void
    {
        $this->assertSame('a|b|c', Crypto::verify(Crypto::sign('a|b|c', 60)));
    }

    public function testExpired(): void
    {
        $this->assertNull(Crypto::verify(Crypto::sign('x', -1)));
    }

    public function testTampered(): void
    {
        $t = Crypto::sign('triage:42', 60);
        [$data, $mac] = explode('.', $t);
        $forged = rtrim(strtr(base64_encode('triage:43|' . (time() + 60)), '+/', '-_'), '=');
        $this->assertNull(Crypto::verify($forged . '.' . $mac));
        $this->assertNull(Crypto::verify($data . '.' . strrev($mac)));
        $this->assertNull(Crypto::verify($data));
        $this->assertNull(Crypto::verify(''));
    }

    public function testDifferentKeyRejects(): void
    {
        $t = Crypto::sign('triage:42', 60);
        putenv('APP_KEY=' . base64_encode(str_repeat('z', 32)));
        try {
            $this->assertNull(Crypto::verify($t));
        } finally {
            putenv('APP_KEY=' . base64_encode(str_repeat('k', 32)));
        }
    }
}
