<?php

namespace App;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class LogoutIfInactiveListener implements EventSubscriberInterface
{
    private const SESSION_KEY = 'snvlt_last_activity';
    private const REMEMBER_COOKIE = 'REMEMBERME';

    public function __construct(
        private Security $security,
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
        private int $maxIdleTime = 1800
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
        if (HttpKernelInterface::MAIN_REQUEST !== $event->getRequestType()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->hasSession() || !$this->security->getUser() || $this->isPublicRequest($request)) {
            return;
        }

        $session = $request->getSession();
        $now = time();
        $lastActivity = $session->get(self::SESSION_KEY);

        if ($lastActivity === null) {
            // Une authentification par cookie "remember me" sans session active
            // ne doit pas contourner la déconnexion pour inactivité.
            if ($request->cookies->has(self::REMEMBER_COOKIE)) {
                $this->expireSession($request, $event);
                return;
            }

            $session->set(self::SESSION_KEY, $now);
            return;
        }

        if ($this->maxIdleTime > 0 && ($now - (int) $lastActivity) > $this->maxIdleTime) {
            $this->expireSession($request, $event);
            return;
        }

        $session->set(self::SESSION_KEY, $now);
    }

    private function expireSession(Request $request, RequestEvent $event): void
    {
        $this->logout($request);

        $response = new RedirectResponse($this->urlGenerator->generate('app_login', [
            'inactivity' => 1,
        ]));
        $response->headers->clearCookie(self::REMEMBER_COOKIE, '/');
        $event->setResponse($response);
    }

    private function logout(Request $request): void
    {
        if ($request->hasSession()) {
            $request->getSession()->remove(self::SESSION_KEY);
        }

        try {
            $this->security->logout(false);
        } catch (\Throwable $exception) {
            $this->tokenStorage->setToken(null);
            if ($request->hasSession()) {
                $request->getSession()->invalidate();
            }
        }
    }

    private function isPublicRequest(Request $request): bool
    {
        $path = $request->getPathInfo();

        if ($path === '/') {
            return true;
        }

        $publicPrefixes = [
            '/register',
            '/verify/email',
            '/reset-password',
            '/check-email',
            '/logout',
            '/snvlt/registration',
            '/snvlt/check_email',
            '/snvlt/check_phone',
            '/snvlt/user/op/save_member',
            '/snvlt/user/resetPwd',
            '/changeLocale',
            '/changeLocales',
            '/change_langue',
            '/informations/publiques',
            '/actualite',
            '/actualites-agridevaf',
            '/blog',
            '/categorie-articles',
            '/exploitant-forestier',
            '/categories_activite',
            '/infos/',
        ];

        foreach ($publicPrefixes as $prefix) {
            if (strpos($path, $prefix) === 0) {
                return true;
            }
        }

        return false;
    }
}
