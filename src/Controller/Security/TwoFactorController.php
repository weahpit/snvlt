<?php

namespace App\Controller\Security;

use App\Controller\Services\AdministrationService;
use App\Entity\User;
use App\Service\Security\SecurityRateLimiter;
use App\Service\Security\TwoFactorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/2fa', name: 'app_two_factor_')]
class TwoFactorController extends AbstractController
{
    private const MAX_ATTEMPTS = 5;
    private const ATTEMPT_WINDOW_SECONDS = 900;

    public function __construct(
        private TwoFactorService $twoFactorService,
        private AdministrationService $administrationService,
        private SecurityRateLimiter $rateLimiter
    ) {
    }

    #[Route('/challenge', name: 'challenge', methods: ['GET', 'POST'])]
    public function challenge(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if (!$user->isTwoFactorEnabled()) {
            return $this->redirectToRoute('app_ouverture');
        }

        $session = $request->getSession();

        // Session déjà validée pour cet utilisateur.
        if ((int) $session->get(TwoFactorService::SESSION_VERIFIED, 0) === (int) $user->getId()) {
            return $this->redirectToRoute('app_ouverture');
        }

        $ip = $request->getClientIp() ?: 'unknown';
        $rateKey = '2fa.challenge|' . $ip . '|' . $user->getId();
        $error = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('2fa_challenge', (string) $request->request->get('_token'))) {
                $error = 'Session expirée. Rechargez la page et réessayez.';
            } elseif ($this->rateLimiter->isOver($rateKey, self::MAX_ATTEMPTS)) {
                $error = 'Trop de tentatives. Veuillez réessayer dans quelques minutes.';
            } else {
                $code = (string) $request->request->get('code', '');
                $method = $this->twoFactorService->verifyLoginCode($user, $code);

                if ($method !== null) {
                    $this->rateLimiter->reset($rateKey);
                    $session->set(TwoFactorService::SESSION_VERIFIED, $user->getId());

                    if ($method === 'backup') {
                        $this->addFlash('info', 'Un code de secours a été utilisé. Il est désormais invalidé.');
                    }

                    $this->logConnexion($user);

                    $target = $session->get(TwoFactorService::SESSION_TARGET_PATH);
                    $session->remove(TwoFactorService::SESSION_TARGET_PATH);
                    if (is_string($target) && $target !== '') {
                        return new RedirectResponse($target);
                    }

                    return $this->redirectToRoute('app_ouverture');
                }

                $this->rateLimiter->hit($rateKey, self::ATTEMPT_WINDOW_SECONDS);
                $error = 'Code de vérification invalide ou expiré.';
            }
        }

        $backupCodes = $user->getTwoFactorBackupCodes();

        return $this->render('security/2fa_challenge.html.twig', [
            'error' => $error,
            'has_backup_codes' => is_array($backupCodes) && count($backupCodes) > 0,
        ]);
    }

    private function logConnexion(User $user): void
    {
        $now = new \DateTimeImmutable();
        $this->administrationService->save_action(
            $user,
            'UTILISATEUR',
            'CONNEXION',
            $now,
            "L'utilisateur " . $user . ' vient de se connecter (double authentification validée) a la date du ' . $now->format('d/m/Y h:i:s')
        );
    }
}
