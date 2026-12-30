<?php

namespace App\Controller;

use App\Controller\Services\AdministrationService;
use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Service\TwoFactorService;
use App\Service\Security\LoginThrottler;
use App\Service\Security\SingleSessionService;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

#[Route('/snvlt/2fa')]
class TwoFactorController extends AbstractController
{
    public function __construct(
        private TwoFactorService $twoFactorService,
        private ManagerRegistry $registry,
        private AdministrationService $administrationService,
        private UserPasswordHasherInterface $passwordHasher,
        private LoginThrottler $loginThrottler,
        private SingleSessionService $singleSession
    ) {
    }

    #[Route('', name: 'app_2fa_setup', methods: ['GET'])]
    public function setup(
                            Request $request, MenuRepository $menus,
                          MenuPermissionRepository $permissions,
                          NotificationRepository $notification): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getCurrentUser();
        $session = $request->getSession();

        $code_groupe = $user->getCodeGroupe()->getId();
        $newBackupCodes = $session->get('two_factor_new_backup_codes', []);
        $session->remove('two_factor_new_backup_codes');

        $secret = null;
        $otpauthUri = null;
        if (!$user->isTwoFactorEnabled()) {
            $secret = (string) $session->get('two_factor_setup_secret', '');
            if ($secret === '') {
                $secret = $this->twoFactorService->generateSecret();
                $session->set('two_factor_setup_secret', $secret);
            }
            $otpauthUri = $this->twoFactorService->getOtpAuthUri($user, $secret);
        }

        return $this->render('security/2fa_setup.html.twig', [
            'utilisateur' => $user,
            'two_factor_active' => (bool) $user->isTwoFactorEnabled(),
            'secret' => $secret,
            'otpauth_uri' => $otpauthUri,
            'qr_url' => $otpauthUri
                ? 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . rawurlencode($otpauthUri)
                : null,
            'new_backup_codes' => $newBackupCodes,
            'nb_backup_codes' => count($user->getTwoFactorBackupCodes() ?? []),
            'confirmed_at' => $user->getTwoFactorConfirmedAt(),
            "all_menus"=>$menus->findAll(),
            'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
            'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
            'groupe'=>$code_groupe,
            'liste_parent'=>$permissions,
            'liste_menus'=>$menus->findOnlyParent(),
        ]);
    }

    #[Route('/activer', name: 'app_2fa_activate', methods: ['POST'])]
    public function activate(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getCurrentUser();
        $session = $request->getSession();

        if (!$this->isCsrfTokenValid('2fa_setup', (string) $request->request->get('_token', ''))) {
            $this->addFlash('error', 'Jeton de securite invalide.');
            return $this->redirectToRoute('app_2fa_setup');
        }

        $secret = (string) $session->get('two_factor_setup_secret', '');
        $code = trim((string) $request->request->get('code', ''));
        $step = null;
        if ($secret === '' || !$this->twoFactorService->verifyCode($secret, $code, $step)) {
            $this->addFlash('error', 'Code invalide. Verifiez l\'heure de votre telephone et reessayez.');
            return $this->redirectToRoute('app_2fa_setup');
        }

        $codes = $this->twoFactorService->generateBackupCodes();
        $user->setTwoFactorSecret($secret);
        $user->setTwoFactorEnabled(true);
        $user->setTwoFactorBackupCodes($this->twoFactorService->hashBackupCodes($codes));
        $user->setTwoFactorConfirmedAt(new \DateTimeImmutable());
        $user->setTwoFactorLastStep($step);
        $this->registry->getManager()->flush();

        $session->remove('two_factor_setup_secret');
        $session->set('two_factor_new_backup_codes', $codes);
        $this->addFlash('success', 'Authentification a deux facteurs activee.');

        return $this->redirectToRoute('app_2fa_setup');
    }

    #[Route('/desactiver', name: 'app_2fa_disable', methods: ['POST'])]
    public function disable(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getCurrentUser();

        if (!$this->isCsrfTokenValid('2fa_disable', (string) $request->request->get('_token', ''))) {
            $this->addFlash('error', 'Jeton de securite invalide.');
            return $this->redirectToRoute('app_2fa_setup');
        }
        $password = (string) $request->request->get('password', '');
        if (!$this->passwordHasher->isPasswordValid($user, str_replace('#', '%23', $password))) {
            $this->addFlash('error', 'Mot de passe incorrect.');
            return $this->redirectToRoute('app_2fa_setup');
        }

        $user->setTwoFactorEnabled(false);
        $user->setTwoFactorSecret(null);
        $user->setTwoFactorBackupCodes(null);
        $user->setTwoFactorConfirmedAt(null);
        $user->setTwoFactorLastStep(null);
        $this->registry->getManager()->flush();
        $request->getSession()->remove('two_factor_setup_secret');
        $this->addFlash('success', 'Authentification a deux facteurs desactivee.');

        return $this->redirectToRoute('app_2fa_setup');
    }

    #[Route('/codes', name: 'app_2fa_backup_codes', methods: ['POST'])]
    public function regenerateBackupCodes(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getCurrentUser();

        if (!$this->isCsrfTokenValid('2fa_backup_codes', (string) $request->request->get('_token', ''))) {
            $this->addFlash('error', 'Jeton de securite invalide.');
            return $this->redirectToRoute('app_2fa_setup');
        }
        if (!$user->isTwoFactorEnabled()) {
            $this->addFlash('error', 'Activez d\'abord l\'authentification a deux facteurs.');
            return $this->redirectToRoute('app_2fa_setup');
        }

        $codes = $this->twoFactorService->generateBackupCodes();
        $user->setTwoFactorBackupCodes($this->twoFactorService->hashBackupCodes($codes));
        $this->registry->getManager()->flush();
        $request->getSession()->set('two_factor_new_backup_codes', $codes);
        $this->addFlash('success', 'Nouveaux codes de secours generes.');

        return $this->redirectToRoute('app_2fa_setup');
    }

    #[Route('/verifier', name: 'app_2fa_verify', methods: ['POST'])]
    public function verify(Request $request, Security $security, TokenStorageInterface $tokenStorage): JsonResponse|Response
    {
        $session = $request->getSession();
        $pendingId = (int) $session->get('pending_2fa_user_id', 0);
        $started = (int) $session->get('pending_2fa_started', 0);
        if ($pendingId <= 0 || (time() - $started) > 600) {
            $session->remove('pending_2fa_user_id');
            $session->remove('pending_2fa_started');
            return $this->twoFactorError($request, 'La session de verification a expire. Veuillez vous reconnecter.');
        }

        if (!$this->isCsrfTokenValid('2fa_login', (string) $request->request->get('_token', ''))) {
            return $this->twoFactorError($request, 'Jeton de securite invalide. Rechargez la page.');
        }

        $user = $this->registry->getRepository(User::class)->find($pendingId);
        if (!$user || !$user->isTwoFactorEnabled()) {
            $session->remove('pending_2fa_user_id');
            $session->remove('pending_2fa_started');
            return $this->twoFactorError($request, 'Compte introuvable ou 2FA desactivee.');
        }

        $ip = (string) ($request->getClientIp() ?: 'unknown');
        if ($this->loginThrottler->isLoginBlocked($ip, (string) $user->getEmail())) {
            $remaining = $this->loginThrottler->getBlockedSeconds($ip, (string) $user->getEmail());
            $minutes = max(1, (int) ceil($remaining / 60));
            return $this->twoFactorError($request, sprintf(
                'Trop de tentatives de connexion échouées. Votre accès est bloqué pendant %d minute%s. Réessayez plus tard.',
                $minutes,
                $minutes > 1 ? 's' : ''
            ));
        }

        $result = $this->twoFactorService->verifyUserCode($user, (string) $request->request->get('code', ''));
        if (empty($result['ok'])) {
            $this->loginThrottler->registerLoginFailure($ip, (string) $user->getEmail());
            return $this->twoFactorError($request, 'Code de verification incorrect ou deja utilise.');
        }
        if (isset($result['step'])) {
            $user->setTwoFactorLastStep((int) $result['step']);
        }
        if (isset($result['backup_codes'])) {
            $user->setTwoFactorBackupCodes($result['backup_codes']);
        }
        $this->registry->getManager()->flush();

        $session->remove('pending_2fa_user_id');
        $session->remove('pending_2fa_started');

        try {
            $security->login($user);
        } catch (\Throwable) {
            $token = new UsernamePasswordToken($user, 'main', $user->getRoles());
            $tokenStorage->setToken($token);
        }

        $this->loginThrottler->clearLogin($ip, (string) $user->getEmail());
        $this->singleSession->start($user, $request);
        $session->set('user_session', $user->getEmail());
        $session->set('snvlt_last_activity', time());
        $now = new \DateTimeImmutable();
        $this->administrationService->save_action(
            $user,
            'UTILISATEUR',
            'CONNEXION',
            $now,
            'Connexion 2FA de ' . $user->getEmail() . ' le ' . $now->format('d/m/Y H:i:s')
        );

        if (!$session->has('exercice')) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['code' => 'CHOIX_EXERCICE']);
            }
            return $this->redirectToRoute('app_login');
        }

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['code' => 'SUCCESS', 'redirect' => $this->generateUrl('app_tdb_admin')]);
        }
        return $this->redirectToRoute('app_tdb_admin');
    }

    private function twoFactorError(Request $request, string $message): JsonResponse|Response
    {
        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['code' => 'ERROR', 'message' => $message], 401);
        }
        $this->addFlash('error', $message);
        return $this->redirectToRoute('app_login');
    }

    private function getCurrentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifie.');
        }
        return $user;
    }
}
