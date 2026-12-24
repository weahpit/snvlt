<?php

namespace App\Controller;

use App\Controller\Services\AdministrationService;
use App\Entity\Admin\Exercice;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{

    public function __construct(private AdministrationService $service, private ManagerRegistry $registry)
    {

    }

    #[Route(path: 'snvlt', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils, Request $request): Response
    {
        $session = $request->getSession();

        // Un utilisateur déjà connecté revient sur /snvlt :
        // - s'il a déjà choisi un exercice, on ouvre directement le tableau de bord ;
        // - sinon, le formulaire de choix de l'exercice est affiché sur cette même page.
        if ($this->getUser()) {
            if (!$session->has('user_session')) {
                $session->set('user_session', $this->getUser()->getUserIdentifier());
            }

            if ($session->has('exercice')) {
                return $this->redirectToRoute('app_tdb_admin');
            }

            $rallonge = $this->registry->getRepository(Exercice::class)->findOneBy(['rallonge' => true], ['id' => 'DESC']);
            $aujourdhui = new \DateTime();
            $isRallonge = $rallonge
                && $rallonge->getDateExpirationRallonge()
                && $rallonge->getDateExpirationRallonge() >= $aujourdhui;

            return $this->render('security/login.html.twig', [
                'last_username' => '',
                'error' => null,
                'mode_selection_exercice' => true,
                'exercices' => $this->registry->getRepository(Exercice::class)->findBy([], ['annee' => 'DESC']),
                'exo_en_cours' => $this->registry->getRepository(Exercice::class)->findOneBy([], ['annee' => 'DESC']),
                'rallonge' => $rallonge,
                'is_rallonge' => $isRallonge,
            ]);
        }

        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
            'mode_selection_exercice' => false,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        // App.Entity.User%3AYXppei5uZGlhQG91dGxvb2suY29t%3A1776957811%3AL5LkZpIoGwaqzHrFLy3HNeH7ZZviq-CrKeS9L6tf2Sg~jVkLdv7xBL99dShNS0H9kopmC0pVRvHomNbs1m4qV1o~

        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
