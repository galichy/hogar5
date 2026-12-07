<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Security\Totp;
use PHPUnit\Framework\TestCase;

final class TotpTest extends TestCase
{
    /** Vector de prueba del RFC 6238 (SHA-1, secreto "12345678901234567890"). */
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function testRfc6238Vectors(): void
    {
        $this->assertSame('287082', Totp::code(self::SECRET, intdiv(59, 30)));
        $this->assertSame('081804', Totp::code(self::SECRET, intdiv(1111111109, 30)));
        $this->assertSame('005924', Totp::code(self::SECRET, intdiv(1234567890, 30)));
    }

    public function testBase32RoundTrip(): void
    {
        $this->assertSame('12345678901234567890', Totp::base32Decode(self::SECRET));
        $this->assertSame(self::SECRET, Totp::base32Encode('12345678901234567890'));
    }

    public function testVerifyAcceptsAdjacentStepAndRejectsReuse(): void
    {
        $t = 1234567890;
        $code = Totp::code(self::SECRET, intdiv($t, 30));
        $step = Totp::verify(self::SECRET, $code, null, $t + 25);   // siguiente intervalo: tolerado
        $this->assertSame(intdiv($t, 30), $step);
        $this->assertNull(Totp::verify(self::SECRET, $code, $step, $t), 'un código ya usado no vale');
        $this->assertNull(Totp::verify(self::SECRET, '000000', null, $t));
        $this->assertNull(Totp::verify(self::SECRET, 'abc', null, $t));
    }
}
