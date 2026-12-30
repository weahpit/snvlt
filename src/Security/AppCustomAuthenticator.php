<?php

namespace App\Security;

use App\Controller\Services\AdministrationService;
use App\Entity\User;
use App\Service\ReCaptchaService;
use App\Service\Security\LoginThrottler;
use App\Service\Security\SingleSessionService;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class AppCustomAuthenticator extends AbstractLoginFormAuthenticator implements AuthenticationFailureHandlerInterface
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private AdministrationService $administrationService,
        private ManagerRegistry $registry,
        private ReCaptchaService $recaptcha,
        private UserPasswordHasherInterface $passwordHasher,
        private LoginThrottler $loginThrottler,
        private SingleSessionService $singleSession
    ) {
    }

    public function authenticate(Request $request): Passport
    {
        $email = trim((string) $request->request->get('email', ''));
        $password = str_replace('#', '%23', (string) $request->request->get('password', ''));
        $ip = (string) ($request->getClientIp() ?: 'unknown');

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);
        $request->getSession()->set('user_session', $email);

        if ($this->loginThrottler->isLoginBlocked($ip, $email)) {
            $remaining = $this->loginThrottler->getBlockedSeconds($ip, $email);
            $minutes = max(1, (int) ceil($remaining / 60));
            throw new LoginBlockedException(sprintf(
                'Trop de tentatives de connexion échouées. Votre accès est bloqué pendant %d minute%s. Réessayez plus tard.',
                $minutes,
                $minutes > 1 ? 's' : ''
            ));
        }

        // Verification robot obligatoire avant toute tentative d'authentification.
        if (!$this->recaptcha->verify((string) $request->request->get('g-recaptcha-response', ''), $request->getClientIp())) {
            throw new CustomUserMessageAuthenticationException(
                $this->recaptcha->getLastError() ?: 'Veuillez valider la verification robot.'
            );
        }

        // Si le mot de passe est valide et que la 2FA est active, on suspend la connexion
        // pour demander le code TOTP / code de secours avant de creer le jeton de securite.
        $user = $this->registry->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($user && $user->isTwoFactorEnabled() && $this->passwordHasher->isPasswordValid($user, $password)) {
            $request->getSession()->set('pending_2fa_user_id', $user->getId());
            $request->getSession()->set('pending_2fa_started', time());
            throw new TwoFactorRequiredException();
        }

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($password),
            [
                new CsrfTokenBadge('authenticate', $request->request->get('_csrf_token')),
                new RememberMeBadge(),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $request->getSession()->set('snvlt_last_activity', time());
        $email = $request->getSession()->get('user_session');
        //dd($email);
        $user = $this->registry->getRepository(User::class)->findOneBy(['email'=>$email]);
        $ip = (string) ($request->getClientIp() ?: 'unknown');
        if ($email) {
            $this->loginThrottler->clearLogin($ip, (string) $email);
        }
        if ($user instanceof User) {
            $this->singleSession->start($user, $request);
        }
        $maj =  new \DateTimeImmutable();
        $this->administrationService->save_action(
            $user,
            "UTILISATEUR",
            "CONNEXION",
            $maj,
            "L'utilisateur ". $user . " vient de se connecter a la date du " . $maj->format("d/m/Y h:i:s")
        );
        // Si un exercice a déjà été choisi, on peut reprendre la page demandée.
        // Sinon, le choix de l'exercice est affiché directement sur la page de connexion /snvlt.
        if ($request->getSession()->has('exercice')) {
            $targetPath = $this->getTargetPath($request->getSession(), $firewallName)
                ?: $this->urlGenerator->generate('app_tdb_admin');

            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'code' => 'SUCCESS',
                    'redirect' => $targetPath,
                ]);
            }

            return new RedirectResponse($targetPath);
        }

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'code' => 'CHOIX_EXERCICE',
                'redirect' => $this->urlGenerator->generate('app_login'),
            ]);
        }

        return new RedirectResponse($this->urlGenerator->generate('app_login'));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof TwoFactorRequiredException) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'code' => '2FA_REQUIRED',
                    'message' => 'Un code de verification en deux etapes est requis.',
                ]);
            }
            return new RedirectResponse($this->urlGenerator->generate(self::LOGIN_ROUTE));
        }

        if (!$exception instanceof LoginBlockedException) {
            $ip = (string) ($request->getClientIp() ?: 'unknown');
            $email = trim((string) $request->request->get('email', ''));
            $this->loginThrottler->registerLoginFailure($ip, $email);
        }

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'code' => 'ERROR',
                'message' => $this->messageEchecConnexion($exception),
            ], 401);
        }

        if ($request->hasSession()) {
            $request->getSession()->set(SecurityRequestAttributes::AUTHENTICATION_ERROR, $exception);
            $request->getSession()->set(
                SecurityRequestAttributes::LAST_USERNAME,
                (string) $request->request->get('email', '')
            );
        }

        return new RedirectResponse($this->urlGenerator->generate(self::LOGIN_ROUTE));
    }

    private function messageEchecConnexion(AuthenticationException $exception): string
    {
        if ($exception instanceof CustomUserMessageAuthenticationException) {
            return $exception->getMessage();
        }

        $key = strtolower((string) $exception->getMessageKey());

        if (str_contains($key, 'disabled') || str_contains($key, 'not active')) {
            return "Votre compte est désactivé. Contactez l'administrateur.";
        }
        if (str_contains($key, 'locked')) {
            return 'Votre compte est temporairement verrouillé. Réessayez plus tard.';
        }
        if (str_contains($key, 'too many failed login attempts')) {
            return 'Trop de tentatives de connexion. Veuillez réessayer plus tard.';
        }
        if (str_contains($key, 'csrf')) {
            return 'Session expirée. Veuillez recharger la page et réessayer.';
        }
        if (str_contains($key, 'could not be found') || str_contains($key, 'invalid credentials') || str_contains($key, 'bad credentials')) {
            return 'Adresse e-mail ou mot de passe incorrect.';
        }

        return 'Connexion impossible. Veuillez réessayer.';
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}
