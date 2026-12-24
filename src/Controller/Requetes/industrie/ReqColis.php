<?php

namespace App\Controller\Requetes\industrie;

use App\Entity\Admin\Exercice;
use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\Reprise;
use App\Entity\DocStats\Entetes\Documentbcbgfh;
use App\Entity\DocStats\Entetes\Documentbcbp;
use App\Entity\DocStats\Entetes\Documentbcburb;
use App\Entity\DocStats\Entetes\Documentbrepf;
use App\Entity\DocStats\Entetes\Documentbrh;
use App\Entity\DocStats\Entetes\Documentbtgu;
use App\Entity\DocStats\Entetes\Documentbth;
use App\Entity\DocStats\Entetes\Documentcp;
use App\Entity\DocStats\Entetes\Documentdmp;
use App\Entity\DocStats\Entetes\Documentdmv;
use App\Entity\DocStats\Entetes\Documentetatb;
use App\Entity\DocStats\Entetes\Documentetate;
use App\Entity\DocStats\Entetes\Documentetate2;
use App\Entity\DocStats\Entetes\Documentetatg;
use App\Entity\DocStats\Entetes\Documentetath;
use App\Entity\DocStats\Entetes\Documentfp;
use App\Entity\DocStats\Entetes\Documentlje;
use App\Entity\DocStats\Entetes\Documentpdtdrv;
use App\Entity\DocStats\Entetes\Documentrsdpf;
use App\Entity\DocStats\Pages\Pagebrh;
use App\Entity\DocStats\Saisie\Lignepagebrh;
use App\Entity\References\Essence;
use App\Entity\References\Exploitant;
use App\Entity\References\Foret;
use App\Entity\References\TypeDocumentStatistique;
use App\Entity\References\TypeForet;
use App\Entity\References\TypeOperateur;
use App\Entity\References\TypeTransformation;
use App\Entity\References\Usine;
use App\Entity\Requetes\CubageEssences;
use App\Entity\Transformation\Colis;
use App\Entity\Transformation\Contrat;
use App\Entity\Transformation\ElementsColis;
use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ReqColis extends AbstractController
{
    #[Route('/snvlt/req/DonneesColis', name: 'app_req_colis')]
    public function index(
        Request $request,
        UserRepository $userRepository,
        ManagerRegistry $registry,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        User $user = null,
        NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser() or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
        if (
            $this->isGranted('ROLE_ADMINISTRATIF') or
            $this->isGranted('ROLE_MINEF') or
            $this->isGranted('ROLE_ADMIN')
        ) {
            $user = $userRepository->find($this->getUser());
            $code_groupe = $user->getCodeGroupe()->getId();

            return $this->render('requetes/industrie/colis/index.html.twig', [
                'liste_menus'=>$menus->findOnlyParent(),
                "all_menus"=>$menus->findAll(),
                'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                'groupe'=>$code_groupe,
                'liste_parent'=>$permissions,
                'type_operateurs'=>$registry->getRepository(TypeOperateur::class)->findAll(),
                'type_transfos'=>$registry->getRepository(TypeTransformation::class)->findAll(),
                'exercices'=>$registry->getRepository(Exercice::class)->findBy([],['id'=>'DESC'])
            ]);

        } else {
            return $this->redirectToRoute('app_no_permission_user_active');
        }
       }
    }

    #[Route('snvlt/req/Colis/getData/{code_op}/{date1}/{date2}', name: 'req_colis_get_data')]
    public function req_colis_get_data(
        ManagerRegistry $registry,
        int $code_op,
        string $date1,
        string $date2,
    ): Response
    {

        $liste_colis= array();

        try {
            $operateur = $registry->getRepository(Usine::class)->find($code_op);
            $new_date_debut = \DateTime::createFromFormat("Y-m-d", $date1);
            $new_date_fin = \DateTime::createFromFormat("Y-m-d", $date2);

            if ($operateur && $new_date_debut && $new_date_fin) {
                $contrats = $registry->getRepository(Contrat::class)->findBy(['code_usine' => $operateur]);
                foreach ($contrats as $contrat) {

                    $mes_colis = $registry->getRepository(Colis::class)->findBy(['code_contrat' => $contrat]);
                    foreach ($mes_colis as $colis) {
                        if ($colis->getDateConfection() >= $new_date_debut and $colis->getDateConfection() <= $new_date_fin) {
                            // Recherche les éléments du colis
                            $elements = $registry->getRepository(ElementsColis::class)->findBy(['code_colis' => $colis]);
                            $nb_elts = 0;
                            $vol_elts = 0;
                            foreach ($elements as $element) {
                                $nb_elts = $nb_elts + $element->getNombre();
                                $vol_elts = $vol_elts + $element->getVolume();
                            }
                            $liste_colis[] = array(
                                'code'=>'SUCCESS',
                                'id_colis' => $colis->getId(),
                                'usine' => $operateur->getSigle() ? $operateur->getSigle() : $operateur->getRaisonSocialeUsine(),
                                'date_confection' => $colis->getDateConfection()->format('d/m/Y'),
                                'essence' => $colis->getCodeEssence()->getNomVernaculaire(),
                                'etat_hygro' => $colis->getEtatHygro(),
                                'type_transfo' => $contrat->getTypeTransfo()->getLibelle(),
                                'cloture' => $colis->isCloture(),
                                'reference' => $colis->getReference(),
                                'pays' => $contrat->getPays()->getDenomination(),
                                'client' => $contrat->getRaisonSocialeClt(),
                                'contrat' => $contrat->getNumeroContrat(),
                                'date_contrat' => $contrat->getDateContrat()->format('d/m/Y'),
                                'nb_elts' => $nb_elts,
                                'vol_elts' => round($vol_elts, 3),
                            );
                        }
                    }

                }
            } else {
                $liste_colis[] = array(
                    'code'=>'PB_DATE_OPERATEUR',
                );
            }
            rsort($liste_colis);

        }catch (\Throwable $exception){
            $liste_colis[] = array(
                'code'=>'ERREUR',
                'msg'=>$exception->getMessage()
            );
        }


        return  new JsonResponse(json_encode($liste_colis));

    }
}
