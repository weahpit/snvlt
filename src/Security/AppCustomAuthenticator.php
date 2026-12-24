<?php

namespace App\Security;

use App\Controller\Services\AdministrationService;
use App\Entity\User;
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

    public function __construct(private UrlGeneratorInterface $urlGenerator, private AdministrationService $administrationService, private ManagerRegistry $registry)
    {
    }

    public function authenticate(Request $request): Passport
    {
        $email = $request->request->get('email', '');

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);
        $request->getSession()->set('user_session', $email);

        //dd(str_replace("#","%23", $request->request->get('password', '')));
        return new Passport(
            new UserBadge($email),
            new PasswordCredentials(str_replace("#","%23", $request->request->get('password', ''))),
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

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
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
