<?php
namespace App\Tests\Service;
use App\Entity\User;
use App\Service\ExerciseService;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\{Request,RequestStack};
use Symfony\Component\HttpFoundation\Session\{Session,Storage\MockArraySessionStorage};
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class ExerciseServiceTest extends TestCase {
 private function stack(): RequestStack {$r=new Request();$r->setSession(new Session(new MockArraySessionStorage()));$s=new RequestStack();$s->push($r);return $s;}
 public function testAdminReceivesArchives(): void {$db=$this->createMock(Connection::class);$db->expects(self::once())->method('fetchAllAssociative')->with(self::stringContains('ORDER BY year DESC'))->willReturn([['id'=>'01900000-0000-7000-8000-000000000001','year'=>2025]]);$s=new ExerciseService($db,$this->stack());self::assertCount(1,$s->allowed((new User())->setRoles(['ROLE_ADMIN'])));}
 public function testUnauthorizedExerciseCannotBeSelected(): void {$db=$this->createMock(Connection::class);$db->method('fetchAllAssociative')->willReturn([]);$s=new ExerciseService($db,$this->stack());$this->expectException(AccessDeniedException::class);$s->select(new User(),'01900000-0000-7000-8000-000000000001');}
 public function testExpiredSessionSelectionReturnsNull(): void {$db=$this->createMock(Connection::class);$db->method('fetchAllAssociative')->willReturn([]);self::assertNull((new ExerciseService($db,$this->stack()))->current(new User()));}
 public function testSwitchPreservesAuthenticatedSession(): void {$id='01900000-0000-7000-8000-000000000001';$db=$this->createMock(Connection::class);$db->method('fetchAllAssociative')->willReturn([['id'=>$id,'year'=>2026]]);$stack=$this->stack();$stack->getSession()->set('_security_main','existing-authentication');$service=new ExerciseService($db,$stack);$service->select(new User(),$id);self::assertSame($id,$stack->getSession()->get('snvlt_exercise'));self::assertSame('existing-authentication',$stack->getSession()->get('_security_main'));}
}
