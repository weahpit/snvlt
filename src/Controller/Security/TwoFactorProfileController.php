<?php

namespace App\Controller\Security;

use App\Entity\User;
use App\Service\Security\TwoFactorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/snvlt/profile/2fa', name: 'app_profile_2fa_')]
class TwoFactorProfileController extends AbstractController
{
    public function __construct(private TwoFactorService $twoFactorService)
    {
    }

    #[Route('/start', name: 'start', methods: ['POST'])]
    public function start(Request $request): RedirectResponse
    {
        $user = $this->currentUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if (!$this->isCsrfTokenValid('2fa_start', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            return $this->redirectToProfile($user);
        }
        if ($user->isTwoFactorEnabled()) {
            $this->addFlash('error', 'La double authentification est déjà activée.');
            return $this->redirectToProfile($user);
        }

        $this->twoFactorService->beginSetup($user);
        $this->addFlash('info', 'Scannez le QR code avec votre application, puis saisissez le code à 6 chiffres pour confirmer.');

        return $this->redirectToProfile($user);
    }

    #[Route('/confirm', name: 'confirm', methods: ['POST'])]
    public function confirm(Request $request): RedirectResponse
    {
        $user = $this->currentUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if (!$this->isCsrfTokenValid('2fa_confirm', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            return $this->redirectToProfile($user);
        }
        if ($user->isTwoFactorEnabled()) {
            $this->addFlash('error', 'La double authentification est déjà activée.');
            return $this->redirectToProfile($user);
        }

        $code = (string) $request->request->get('code', '');
        [$success, $backupCodes] = $this->twoFactorService->confirmSetup($user, $code);

        if (!$success) {
            $this->addFlash('error', 'Code invalide. Vérifiez que l\'heure de votre téléphone est à jour et réessayez.');
            return $this->redirectToProfile($user);
        }

        $request->getSession()->set(TwoFactorService::SESSION_NEW_BACKUP_CODES, $backupCodes);
        $request->getSession()->set(TwoFactorService::SESSION_VERIFIED, $user->getId());
        $this->addFlash('success', 'La double authentification est désormais activée sur votre compte.');

        return $this->redirectToProfile($user);
    }

    #[Route('/cancel', name: 'cancel', methods: ['POST'])]
    public function cancel(Request $request): RedirectResponse
    {
        $user = $this->currentUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if (!$this->isCsrfTokenValid('2fa_cancel', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            return $this->redirectToProfile($user);
        }
        if (!$user->isTwoFactorEnabled()) {
            $this->twoFactorService->cancelSetup($user);
            $this->addFlash('info', 'La configuration de la double authentification a été annulée.');
        }

        return $this->redirectToProfile($user);
    }

    #[Route('/backup-codes', name: 'backup_codes', methods: ['POST'])]
    public function regenerateBackupCodes(Request $request, UserPasswordHasherInterface $passwordHasher): RedirectResponse
    {
        $user = $this->currentUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if (!$this->isCsrfTokenValid('2fa_backup_codes', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            return $this->redirectToProfile($user);
        }
        if (!$user->isTwoFactorEnabled()) {
            $this->addFlash('error', 'La double authentification n\'est pas activée.');
            return $this->redirectToProfile($user);
        }
        if (!$this->passwordMatches($user, (string) $request->request->get('password', ''), $passwordHasher)) {
            $this->addFlash('error', 'Mot de passe incorrect.');
            return $this->redirectToProfile($user);
        }

        $codes = $this->twoFactorService->regenerateBackupCodes($user);
        $request->getSession()->set(TwoFactorService::SESSION_NEW_BACKUP_CODES, $codes);
        $this->addFlash('success', 'De nouveaux codes de secours ont été générés. Conservez-les en lieu sûr.');

        return $this->redirectToProfile($user);
    }

    #[Route('/disable', name: 'disable', methods: ['POST'])]
    public function disable(Request $request, UserPasswordHasherInterface $passwordHasher): RedirectResponse
    {
        $user = $this->currentUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if (!$this->isCsrfTokenValid('2fa_disable', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            return $this->redirectToProfile($user);
        }
        if (!$user->isTwoFactorEnabled()) {
            $this->addFlash('error', 'La double authentification n\'est pas activée.');
            return $this->redirectToProfile($user);
        }
        if (!$this->passwordMatches($user, (string) $request->request->get('password', ''), $passwordHasher)) {
            $this->addFlash('error', 'Mot de passe incorrect.');
            return $this->redirectToProfile($user);
        }

        $code = (string) $request->request->get('code', '');
        if ($this->twoFactorService->verifyLoginCode($user, $code) === null) {
            $this->addFlash('error', 'Code de vérification invalide ou expiré.');
            return $this->redirectToProfile($user);
        }

        $this->twoFactorService->disable($user);
        $request->getSession()->remove(TwoFactorService::SESSION_VERIFIED);
        $this->addFlash('success', 'La double authentification a été désactivée.');

        return $this->redirectToProfile($user);
    }

    private function currentUser(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }

    private function passwordMatches(User $user, string $plainPassword, UserPasswordHasherInterface $passwordHasher): bool
    {
        if ($plainPassword === '') {
            return false;
        }

        return $passwordHasher->isPasswordValid($user, $plainPassword);
    }

    private function redirectToProfile(User $user): RedirectResponse
    {
        return $this->redirectToRoute('my_profile', ['id_utilisateur' => $user->getId()]);
    }
}
