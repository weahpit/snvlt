<?php
namespace App\Tests;
use App\Security\PortablePasswordHasher;
use PHPUnit\Framework\TestCase;
final class PortablePasswordHasherTest extends TestCase
{
    public function testRandomSaltLongPasswordAndVerification(): void
    {
        $h=new PortablePasswordHasher();$p=str_repeat('Phrase secrète très longue ! ',6);$a=$h->hash($p);$b=$h->hash($p);
        self::assertNotSame($a,$b);self::assertTrue($h->verify($a,$p));self::assertFalse($h->verify($a,$p.'X'));
    }
    public function testKnownPbkdf2Vector(): void
    {
        $h=new PortablePasswordHasher();self::assertTrue($h->verify('$snvlt$pbkdf2$600000$Zml4ZWQtdGVzdC1zYWx0IQ==$qF1wr9GE++PM+vCbzK0OpABQHkAZLmeWd1JTV7NW2Ng=','Une phrase longue sans Sodium !'));
        self::assertFalse($h->verify('$snvlt$pbkdf2$600000$Zml4ZWQtdGVzdC1zYWx0IQ==$qF1wr9GE++PM+vCbzK0OpABQHkAZLmeWd1JTV7NW2Ng=','incorrect'));
    }
    public function testMalformedHashRejected(): void { self::assertFalse((new PortablePasswordHasher())->verify('$snvlt$pbkdf2$999999999$x$x','abcdefghi')); }
    public function testLegacyBcryptVerifiedWithoutSodium(): void
    {
        $p='AncienMot123!';$old=password_hash($p,PASSWORD_BCRYPT,['cost'=>10]);self::assertTrue((new PortablePasswordHasher())->verify($old,$p));
    }
}
