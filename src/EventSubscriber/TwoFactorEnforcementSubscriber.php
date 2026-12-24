<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\Security\TwoFactorService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Tant qu'un utilisateur avec 2FA activée n'a pas validé son code dans la session
 * courante, toutes les routes (hors défi / déconnexion / mot de passe oublié) sont bloquées.
 */
class TwoFactorEnforcementSubscriber implements EventSubscriberInterface
{
    private const ALLOWED_ROUTES = [
        'app_two_factor_challenge',
        'app_logout',
        'app_login',
        'app_forgot_password_request',
        'app_check_email',
        'app_reset_password',
        'app_before_logout',
        'app_verify_email',
        'user_not_active',
    ];

    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 0],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $user = $this->security->getUser();

        if (!$user instanceof User || !$user->isTwoFactorEnabled()) {
            return;
        }

        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        if ((int) $session->get(TwoFactorService::SESSION_VERIFIED, 0) === (int) $user->getId()) {
            return;
        }

        $route = $request->attributes->get('_route');
        if (null === $route) {
            return;
        }

        if (in_array($route, self::ALLOWED_ROUTES, true)) {
            return;
        }

        $accept = (string) $request->headers->get('Accept', '');
        $isApi = str_starts_with((string) $route, 'api_')
            || $request->isXmlHttpRequest()
            || str_contains($accept, 'application/json');

        if ($isApi) {
            $event->setResponse(new JsonResponse([
                'error' => 'two_factor_required',
                'message' => 'Authentification à deux facteurs requise.',
            ], 403));

            return;
        }

        $event->setResponse(new RedirectResponse(
            $this->urlGenerator->generate('app_two_factor_challenge')
        ));
    }
}
