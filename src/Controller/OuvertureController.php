<?php

namespace App\Controller;

use App\Entity\Admin\Exercice;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class OuvertureController extends AbstractController
{
    /**
     * Ancienne URL de sélection de l'exercice.
     * Le choix de l'exercice est désormais intégré à la page de connexion (/snvlt).
     */
    #[Route('snvlt/login/0', name: 'app_ouverture')]
    public function index(Request $request): Response
    {
        if (!$this->getUser() || !$request->getSession()->has('user_session')) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->getSession()->has('exercice')) {
            return $this->redirectToRoute('app_tdb_admin');
        }

        return $this->redirectToRoute('app_login');
    }

    #[Route('snvlt/ck_lg/{exo}', name: 'cklog')]
    public function cklog(ManagerRegistry $registry, Request $request, int $exo): Response
    {
        $reponse = array();
        $repository = $registry->getRepository(Exercice::class);
        // Le sélecteur envoie l'identifiant de l'exercice ; on accepte aussi
        // l'année pour rester compatible avec l'ancien fonctionnement.
        $exercice = $repository->find($exo);
        if (!$exercice) {
            $exercice = $repository->findOneBy(['annee' => $exo]);
        }
        if ($exercice){
            $request->getSession()->set("exercice",$exercice->getId());
            $reponse[] = array(
                'code'=>'SUCCESS'
            );

        } else {
            $reponse[] = array(
                'code'=>'ERROR'
            );

        }
        return new JsonResponse(json_encode($reponse));
    }

}
