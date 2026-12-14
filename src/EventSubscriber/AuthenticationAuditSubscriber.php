<?php
namespace App\EventSubscriber;
use App\Entity\User;
use App\Service\AuditService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\{LoginSuccessEvent,LoginFailureEvent};
use Psr\Log\LoggerInterface;
final class AuthenticationAuditSubscriber implements EventSubscriberInterface {
 public function __construct(private AuditService $audit,private LoggerInterface $logger) {}
 public static function getSubscribedEvents(): array {return [LoginSuccessEvent::class=>'success',LoginFailureEvent::class=>'failure'];}
 public function success(LoginSuccessEvent $e): void {try{$u=$e->getUser();$this->audit->log($u instanceof User?$u:null,'authentication.success','connexion');}catch(\Throwable $x){$this->logger->error('Audit de connexion indisponible',['exception'=>$x]);}}
 public function failure(LoginFailureEvent $e): void {try{$this->audit->log(null,'authentication.failure','connexion');}catch(\Throwable $x){$this->logger->error('Audit de connexion indisponible',['exception'=>$x]);}}
}
