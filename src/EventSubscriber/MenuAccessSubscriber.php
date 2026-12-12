<?php
namespace App\EventSubscriber;
use App\Entity\User;
use App\Service\PermissionService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class MenuAccessSubscriber implements EventSubscriberInterface
{
    public function __construct(private PermissionService $permissions,private TokenStorageInterface $tokens) {}
    public static function getSubscribedEvents(): array { return [KernelEvents::CONTROLLER=>'check']; }
    public function check(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) { return; }
        $r=$event->getRequest();
        if (!$r->attributes->get('_snvlt_menu')) { return; }
        $u=$this->tokens->getToken()?->getUser();
        $route=$r->attributes->get('_snvlt_base_route')??$r->attributes->get('_route');
        $action=$r->attributes->get('_snvlt_action')??'lecture';
        if (!$u instanceof User || !$this->permissions->canRoute($u,$route,$action)) { throw new AccessDeniedException('Permission de menu insuffisante.'); }
    }
}
