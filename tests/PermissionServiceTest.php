<?php
namespace App\Tests;
use App\Service\PermissionService;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
final class PermissionServiceTest extends TestCase
{
    private function permissions(array $groups,array $masks,array $owners): PermissionService
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchAssociative')->willReturnCallback(fn ($sql,$p)=>$groups[$p['id']]??false);
        $db->method('fetchOne')->willReturnCallback(function ($sql,$p) use ($masks,$owners) { return str_contains($sql,'group_permission') ? ($masks[$p['g']]??false) : ($owners[$p['u']]??false); });
        return new PermissionService($db);
    }
    public function testSubgroupInheritsParentAndOwnerCeiling(): void
    {
        $g=['root'=>['system'=>true],'child'=>['system'=>false,'parent_id'=>'root','owner_id'=>'responsable']];
        $p=$this->permissions($g,['root'=>7],['responsable'=>'root']);self::assertSame(7,$p->effective('child','menu'));
        $p=$this->permissions($g,['root'=>7,'child'=>3],['responsable'=>'root']);self::assertSame(3,$p->effective('child','menu'));
        $p=$this->permissions($g,['root'=>1,'child'=>15],['responsable'=>'root']);self::assertSame(1,$p->effective('child','menu'));
    }
    public function testRevocationAndExplicitZero(): void
    {
        $g=['root'=>['system'=>true],'child'=>['system'=>false,'parent_id'=>'root','owner_id'=>'responsable']];
        self::assertSame(0,$this->permissions($g,['root'=>0],['responsable'=>'root'])->effective('child','menu'));
        self::assertSame(0,$this->permissions($g,['root'=>15,'child'=>0],['responsable'=>'root'])->effective('child','menu'));
        self::assertSame(0,$this->permissions($g,['root'=>15],[])->effective('child','menu'));
    }
    public function testCycleFailsClosed(): void
    {
        $g=['a'=>['system'=>false,'parent_id'=>'b','owner_id'=>'owner'],'b'=>['system'=>false,'parent_id'=>'a','owner_id'=>'owner']];
        self::assertSame(0,$this->permissions($g,[],['owner'=>'a'])->effective('a','menu'));
    }
    public function testUnknownActionDeniedEvenSuper(): void
    {
        $u=(new User())->setRoles(['ROLE_SUPER_ADMIN']);$p=$this->permissions([],[],[]);self::assertFalse($p->can($u,'menu','admin'));self::assertTrue($p->can($u,'menu','lecture'));
    }
}
