<?php
namespace App\Tests\Entity;
use App\Entity\User;
use PHPUnit\Framework\TestCase;
final class TemporaryCredentialUserTest extends TestCase {
 public function testExistingAccountsNotForcedByDefault(): void {self::assertFalse((new User())->mustChangePassword());}
 public function testTemporaryCredentialFlagCanBeClearedAfterChange(): void {$user=(new User())->setMustChangePassword(true);self::assertTrue($user->mustChangePassword());$user->setMustChangePassword(false);self::assertFalse($user->mustChangePassword());}
 public function testFlagDoesNotActivatePendingAccountOrAddRoles(): void {$user=(new User())->setActive(false)->setRoles(['ROLE_USER'])->setMustChangePassword(true);self::assertFalse($user->isActive());self::assertSame(['ROLE_USER'],$user->getRoles());}
}
