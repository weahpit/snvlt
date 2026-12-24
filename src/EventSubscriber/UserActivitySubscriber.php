<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Bundle\SecurityBundle\Security;
use Doctrine\ORM\EntityManagerInterface;

class UserActivitySubscriber implements EventSubscriberInterface
{
    private Security $security;
    private EntityManagerInterface $em;

    public function __construct(Security $security, EntityManagerInterface $em)
    {
        $this->security = $security;
        $this->em = $em;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'kernel.request' => 'onKernelRequest',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $user = $this->security->getUser();
        if ($user && method_exists($user, 'setLastActivity')) {
            // Met à jour seulement si la dernière activité date de plus de 5 minutes
            if ($user->getLastActivity() === null || $user->getLastActivity() < new \DateTimeImmutable('-5 minutes')) {
                $user->setLastActivity(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
                $this->em->persist($user);
                $this->em->flush();
            }
        }
    }


}
