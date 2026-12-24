<?php

namespace App\EventListeners;

use App\Entity\User;
use App\Events\Locale\AddChangeLocaleEvent;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class LocaleListener
{
    private $requestStack;

    public function __construct(RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
    }

    public function onKernelRequest(RequestEvent $event)
    {

        $request = $event->getRequest();
        if (!$request->hasSession()) {
            $request->setLocale('fr');
            return;
        }

        $session = $request->getSession();

        // Le français est la langue de référence : on ne l'écarte que si
        // l'utilisateur a explicitement choisi une autre langue.
        $locale = $session->get('langue') ?: $session->get('_locale');
        if (!$locale) {
            $locale = 'fr';
        }

        $request->setLocale($locale);
    }
}