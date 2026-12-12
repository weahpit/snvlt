<?php
namespace App\Tests;
use App\Security\PasswordPolicy;
use PHPUnit\Framework\TestCase;
final class PasswordPolicyTest extends TestCase
{
    public function testEightCharactersAcceptedWithoutCompositionRule(): void { (new PasswordPolicy())->validate('abcdefgh');$this->addToAssertionCount(1); }
    public function testLongPassphraseAccepted(): void { (new PasswordPolicy())->validate(str_repeat('Une phrase secrète longue ',8));$this->addToAssertionCount(1); }
    public function testSevenCharactersRejected(): void { $this->expectException(\InvalidArgumentException::class);(new PasswordPolicy())->validate('abcdefg'); }
    public function testUnicodeCharacterLength(): void { (new PasswordPolicy())->validate('éàùçôïèâ');$this->addToAssertionCount(1); }
}
