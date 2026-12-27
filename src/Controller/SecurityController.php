<?php

namespace App\Controller;

use App\Controller\Services\AdministrationService;
use App\Entity\Admin\Exercice;
use App\Entity\User;
use App\Service\ReCaptchaService;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{

    public function __construct(
        private AdministrationService $service,
        private ManagerRegistry $registry,
        private ReCaptchaService $recaptchaService
    ) {
    }

    #[Route(path: 'snvlt', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils, Request $request): Response
    {
        $session = $request->getSession();
        $isAjax = $request->isXmlHttpRequest();

        // Etape 2 de la connexion : l'utilisateur a valide son mot de passe et doit saisir son code 2FA.
        $pending2fa = $session->get('pending_2fa_user_id');
        if ($pending2fa && !$this->getUser()) {
            if ((time() - (int) $session->get('pending_2fa_started', 0)) > 600) {
                $session->remove('pending_2fa_user_id');
                $session->remove('pending_2fa_started');
            } else {
                $pendingUser = $this->registry->getRepository(User::class)->find($pending2fa);
                $parametres = [
                    'last_username' => '',
                    'error' => null,
                    'mode_selection_exercice' => false,
                    'mode_2fa' => true,
                    'pending_2fa_email' => $pendingUser ? $pendingUser->getEmail() : '',
                    'exercices' => [],
                    'exo_en_cours' => null,
                    'rallonge' => null,
                    'is_rallonge' => false,
                    'recaptcha_site_key' => $this->recaptchaService->getSiteKey(),
                ];
                if ($isAjax) {
                    return new JsonResponse([
                        'code' => '2FA_REQUIRED',
                        'html' => $this->renderView('security/_auth_panel.html.twig', $parametres),
                    ]);
                }
                return $this->render('security/login.html.twig', $parametres);
            }
        }

        // Un utilisateur déjà connecté revient sur /snvlt :
        // - s'il a déjà choisi un exercice, on ouvre directement le tableau de bord ;
        // - sinon, le formulaire de choix de l'exercice est affiché sur cette même page.
        if ($this->getUser()) {
            if (!$session->has('user_session')) {
                $session->set('user_session', $this->getUser()->getUserIdentifier());
            }

            if ($session->has('exercice')) {
                if ($isAjax) {
                    return new JsonResponse([
                        'code' => 'SUCCESS',
                        'redirect' => $this->generateUrl('app_tdb_admin'),
                    ]);
                }

                return $this->redirectToRoute('app_tdb_admin');
            }

            $rallonge = $this->registry->getRepository(Exercice::class)->findOneBy(['rallonge' => true], ['id' => 'DESC']);
            $aujourdhui = new \DateTime();
            $isRallonge = $rallonge
                && $rallonge->getDateExpirationRallonge()
                && $rallonge->getDateExpirationRallonge() >= $aujourdhui;

            $parametres = [
                'last_username' => '',
                'error' => null,
                'mode_selection_exercice' => true,
                'mode_2fa' => false,
                'pending_2fa_email' => '',
                'recaptcha_site_key' => $this->recaptchaService->getSiteKey(),
                'exercices' => $this->registry->getRepository(Exercice::class)->findBy([], ['annee' => 'DESC']),
                'exo_en_cours' => $this->registry->getRepository(Exercice::class)->findOneBy([], ['annee' => 'DESC']),
                'rallonge' => $rallonge,
                'is_rallonge' => $isRallonge,
            ];

            if ($isAjax) {
                return new JsonResponse([
                    'code' => 'CHOIX_EXERCICE',
                    'html' => $this->renderView('security/_auth_panel.html.twig', $parametres),
                ]);
            }

            return $this->render('security/login.html.twig', $parametres);
        }

        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        $parametres = [
            'last_username' => $lastUsername,
            'error' => $error,
            'mode_selection_exercice' => false,
            'mode_2fa' => false,
            'pending_2fa_email' => '',
            'recaptcha_site_key' => $this->recaptchaService->getSiteKey(),
            'exercices' => [],
            'exo_en_cours' => null,
            'rallonge' => null,
            'is_rallonge' => false,
        ];

        if ($isAjax) {
            return new JsonResponse([
                'code' => 'CONNEXION',
                'html' => $this->renderView('security/_auth_panel.html.twig', $parametres),
            ]);
        }

        return $this->render('security/login.html.twig', $parametres);
    }

    #[Route(path: 'snvlt/deconnexion_ajax', name: 'app_ajax_logout', methods: ['POST'])]
    public function ajaxLogout(Request $request, Security $security): JsonResponse
    {
        if (!$this->isCsrfTokenValid('logout_ajax', (string) $request->headers->get('X-CSRF-Token', ''))) {
            return new JsonResponse([
                'code' => 'ERROR',
                'message' => 'Jeton de sécurité invalide.',
            ], 403);
        }

        try {
            $security->logout(false);
        } catch (\Throwable $exception) {
            // La session est invalidée ci-dessous même si le gestionnaire de déconnexion échoue.
        }

        if ($request->hasSession()) {
            $request->getSession()->invalidate();
        }

        $response = new JsonResponse(['code' => 'SUCCESS']);
        $response->headers->clearCookie('REMEMBERME', '/');

        return $response;
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        // App.Entity.User%3AYXppei5uZGlhQG91dGxvb2suY29t%3A1776957811%3AL5LkZpIoGwaqzHrFLy3HNeH7ZZviq-CrKeS9L6tf2Sg~jVkLdv7xBL99dShNS0H9kopmC0pVRvHomNbs1m4qV1o~

        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
