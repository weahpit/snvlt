<?php
namespace App\EventSubscriber;
use App\Entity\User;
use App\Service\AuditService;
use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;
final class LogoutSubscriber implements EventSubscriberInterface {
 public function __construct(private Connection $db,private AuditService $audit) {}
 public static function getSubscribedEvents(): array {return [LogoutEvent::class=>['logout',64]];}
 public function logout(LogoutEvent $e): void {$r=$e->getRequest();$u=$e->getToken()?->getUser();if($u instanceof User){$this->db->executeStatement('UPDATE snvlt_session SET revoked=true WHERE user_id=:u AND session_key=:k',['u'=>$u->getId(),'k'=>hash('sha256',$r->getSession()->getId())]);$this->audit->log($u,'session.logout','session');}}
}
