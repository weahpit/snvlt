<?php
namespace App\Tests\Security;
use App\Security\{PasswordPolicy,PasswordStrength,PortablePasswordHasher};
use PHPUnit\Framework\TestCase;
final class PasswordPolicyTest extends TestCase {
 public function testEightCharacterMinimum(): void {$p=new PasswordPolicy();self::assertFalse($p->isLengthValid('Abc123!'));self::assertTrue($p->isLengthValid('Abc123!x'));}
 public function testStrength(): void {$s=new PasswordStrength();self::assertSame(0,$s->score('123'));self::assertSame(4,$s->score('LongStrong123!'));}
 public function testHasherRejectsOversizedInput(): void {self::assertFalse((new PortablePasswordHasher())->verify('invalid',str_repeat('a',4097)));}
}
