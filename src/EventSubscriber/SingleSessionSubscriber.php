<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\Security\SingleSessionService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Ferme les autres sessions des qu'une nouvelle connexion est ouverte sur le meme compte.
 */
class SingleSessionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
        private SingleSessionService $singleSession
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 7],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->hasSession()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return;
        }

        $currentToken = $this->singleSession->currentToken($user);
        if ($currentToken === null || $currentToken === '') {
            // Comptes deja connectes avant l'activation du jeton : on laisse la session vivre.
            return;
        }

        $storedToken = $request->getSession()->get(SingleSessionService::SESSION_KEY);
        if (is_string($storedToken) && $storedToken !== '' && hash_equals($currentToken, $storedToken)) {
            return;
        }

        $this->closeSession($request);

        $response = new RedirectResponse($this->urlGenerator->generate('app_login', [
            'session' => 'fermee',
        ]));
        $response->headers->clearCookie('REMEMBERME', '/');
        $event->setResponse($response);
    }

    private function closeSession(Request $request): void
    {
        try {
            $this->security->logout(false);
        } catch (\Throwable) {
            $this->tokenStorage->setToken(null);
        }

        if ($request->hasSession()) {
            $request->getSession()->invalidate();
        }
    }
}
