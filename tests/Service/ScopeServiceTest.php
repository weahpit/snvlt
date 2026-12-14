<?php
namespace App\Tests\Service;
use App\Entity\User;
use App\Service\ScopeService;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class ScopeServiceTest extends TestCase {
 public function testUnassignedUserHasNoScope(): void {$db=$this->createMock(Connection::class);self::assertSame([],(new ScopeService($db))->organizations(new User()));}
 public function testForeignOrganizationDenied(): void {$db=$this->createMock(Connection::class);$s=new ScopeService($db);$this->expectException(AccessDeniedException::class);$s->assertOrganization(new User(),'01900000-0000-7000-8000-000000000001');}
 public function testSuperAdminDelegationBypassOnly(): void {$db=$this->createMock(Connection::class);$s=new ScopeService($db);self::assertTrue($s->delegated((new User())->setRoles(['ROLE_SUPER_ADMIN']),'references'));}
}
