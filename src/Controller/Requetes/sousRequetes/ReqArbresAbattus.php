<?php

namespace App\Controller\Requetes\sousRequetes;

use App\Controller\Services\AdministrationService;
use App\Entity\Admin\Exercice;
use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\Reprise;
use App\Entity\DocStats\Entetes\Documentbrh;
use App\Entity\DocStats\Entetes\Documentcp;
use App\Entity\DocStats\Pages\Pagebrh;
use App\Entity\DocStats\Saisie\Lignepagebrh;
use App\Entity\References\Essence;
use App\Entity\References\Exploitant;
use App\Entity\References\Foret;
use App\Entity\References\TypeForet;
use App\Entity\Requetes\CubageEssences;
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

class ReqArbresAbattus extends AbstractController
{

    public function __construct(private AdministrationService $administrationService)
    {
    }

    #[Route('/snvlt/req/exploitation/arbresAbattus', name: 'app_req_arbres_abattus')]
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
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
        if (
            $this->isGranted('ROLE_ADMINISTRATIF') or
            $this->isGranted('ROLE_MINEF') or
            $this->isGranted('ROLE_ADMIN')
        ) {
            $user = $userRepository->find($this->getUser());
            $code_groupe = $user->getCodeGroupe()->getId();

            return $this->render('requetes/sous_requetes/arbres_abattus/index.html.twig', [
                'liste_menus'=>$menus->findOnlyParent(),
                "all_menus"=>$menus->findAll(),
                'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                'groupe'=>$code_groupe,
                'liste_parent'=>$permissions,
                'forets'=>$registry->getRepository(Foret::class)->findBy(['code_type_foret'=>$registry->getRepository(TypeForet::class)->find(1)],['denomination'=>'ASC']),
                'exercices'=>$registry->getRepository(Exercice::class)->findBy([],['id'=>'DESC'])
            ]);

        } else {
            return $this->redirectToRoute('app_no_permission_user_active');
        }
       }
    }

    #[Route('/snvlt/req/exploitation/arbres/chargeCCParForet/{id_foret}/{exo}', name: 'rechercher_cc')]
    public function rechercher_cc(
        Request $request,
        string $id_foret,
        string $exo,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_ADMIN'))
            {

                $response = array();
                $foret = $registry->getRepository(Foret::class)->find($id_foret);
                $exo = $registry->getRepository(Exercice::class)->find($exo);

                if ($foret){

                                $attributions = $registry->getRepository(Attribution::class)->findBy(['code_foret'=>$foret, 'exercice'=>$exo]);
                                foreach ($attributions as $attribution){
                                    $reprises = $attribution->getReprises();
                                    foreach ($reprises as $reprise){
                                        $ccs = $reprise->getDocumentcps();
                                        foreach ($ccs as $cc){
                                            $response[] = array(
                                                'numero_cc'=>$cc->getNumeroDoccp(),
                                                'id_cc'=>$cc->getId());
                                        }
                                    }
                                }
                            }
                sort($response);
                return  new JsonResponse(json_encode($response));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/req/exploitation/arbres/getDataByCc/{id_cc}', name: 'rechercher_details_arbre_cc')]
    public function rechercher_details_arbre_cc(
        Request $request,
        int $id_cc,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            try {
                if ($this->isGranted('ROLE_ADMINISTRATIF') or
                    $this->isGranted('ROLE_MINEF') or
                    $this->isGranted('ROLE_ADMIN')
                )
                {
                    $data_arbre = array();

                    // Recherche le CC
                    $cc = $registry->getRepository(Documentcp::class)->find($id_cc);
                    if ($cc){
                        // Recherche les fûts et billes associées
                        foreach ($cc->getPagecps() as $pagecp){
                            $lignes = $pagecp->getLignepagecps();
                            foreach ($lignes as $ligne){
                                $data_arbre[] = array(
                                    'id'=>$ligne->getId(),
                                    'numero_arbre'=>$ligne->getNumeroArbrecp(),
                                    'zh'=>$ligne->getZhArbrecp() ? $ligne->getZhArbrecp()->getZone() : "",
                                    'essence'=>$ligne->getNomEssencecp() ? $ligne->getNomEssencecp()->getNomVernaculaire() : "",
                                    'x'=>$ligne->getXArbrecp(),
                                    'y'=>$ligne->getYArbrecp(),
                                    'jour_abattage'=>$ligne->getJourAbattage(),
                                    'lng_arbre'=>$ligne->getLongeurArbrecp(),
                                    'dm_arbre'=>$ligne->getDiametreArbrecp(),
                                    'volume_arbre'=>$ligne->getVolumeArbrecp(),
                                    'lng_bille_a'=>$ligne->getLongeuraBillecp(),
                                    'dm_bille_a'=>$ligne->getDiametreaBillecp(),
                                    'volume_bille_a'=>$ligne->getVolumeaBillecp(),
                                    'lng_bille_b'=>$ligne->getLongeurbBillecp(),
                                    'dm_bille_b'=>$ligne->getDiametrebBillecp(),
                                    'volume_bille_b'=>$ligne->getVolumebBillecp(),
                                    'lng_bille_c'=>$ligne->getLongeurcBillecp(),
                                    'dm_bille_c'=>$ligne->getDiametrecBillecp(),
                                    'volume_bille_c'=>$ligne->getVolumecBillecp(),
                                    'lng_bille_d'=>$ligne->getLongeurdBillecp(),
                                    'dm_bille_d'=>$ligne->getDiametredBillecp(),
                                    'volume_bille_d'=>$ligne->getVolumedBillecp(),
                                    'bille_a_utilise'=>$ligne->isAUtlise() ? "OUI" : "NON",
                                    'bille_a_abandonne'=>$ligne->isAAbandon() ? "OUI" : "NON",
                                    'bille_b_utilise'=>$ligne->isBUtilise() ? "OUI" : "NON",
                                    'bille_b_abandonne'=>$ligne->isBAbandon() ? "OUI" : "NON",
                                    'bille_c_utilise'=>$ligne->isCUtilise() ? "OUI" : "NON",
                                    'bille_c_abandonne'=>$ligne->isCAbandon() ? "OUI" : "NON",
                                    'bille_d_utilise'=>$ligne->isDUtilise() ? "OUI" : "NON",
                                    'bille_d_abandonne'=>$ligne->isDAbandon() ? "OUI" : "NON",
                                    'numero_inventaire'=>$ligne->getCodeInv() ? $ligne->getCodeInv() ->getNumeroArbre() : "",
                                    'numero_page_cc'=>$ligne->getCodePagecp()->getNumeroPagecp(),
                                    'numero_cc'=>$ligne->getCodePagecp()->getCodeDoccp()->getNumeroDoccp(),
                                    'fut_charge'=>$ligne->isCharge() ? "OUI" : "NON",
                                    'fut_abandonne'=>$ligne->isFutAbandon() ? "OUI" : "NON",
                                    'foret'=>$cc->getCodeReprise()->getCodeAttribution()->getCodeForet()->getNumeroForet(),
                                    'exploitant'=>$cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getSigle() ? $cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getSigle() : $cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getRaisonSocialeExploitant(),
                                    'exercice'=>$ligne->getCodePagecp()->getCodeDoccp()->getExercice() ? $ligne->getCodePagecp()->getCodeDoccp()->getExercice()->getAnnee() : ""
                                );
                            }
                        }

                        sort($data_arbre);
                        // Log SNVLT
                        $description =  "L'utilisateur ".$this->getUser(). " a exécuté une requête basée sur le <b>détail des arbres abattus [ <span class='alert-success'> CC :  <span style='color: red'>".  $cc->getNumeroDoccp() . "</span></span>]</b>" ;
                        $this->administrationService->save_action(
                            $this->getUser(),
                            "REQ_DETAILS_ARBRES_ABATTUS_PAR_CARNET",
                            "CONSULTATION",
                            new \DateTimeImmutable(),
                            $description
                        );
                    }
                    return  new JsonResponse(json_encode($data_arbre));
                } else {
                    return $this->redirectToRoute('app_no_permission_user_active');
                }
            } catch (\Throwable $throwable){
                $data_arbre[] = array(
                    'code'=>0,
                    'msg'=>"Erreur : " .$throwable->getMessage()
                );
                return  new JsonResponse(json_encode($data_arbre));
            }

        }
    }

    #[Route('/snvlt/req/exploitation/arbres/getDataByForet/{id_foret}/{id_exo}', name: 'rechercher_details_arbre_foret')]
    public function rechercher_details_arbre_foret(
        Request $request,
        int $id_foret,
        int $id_exo,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_ADMINISTRATIF') or
                $this->isGranted('ROLE_MINEF') or
                $this->isGranted('ROLE_ADMIN')
            )
            {
                $data_arbre = array();

                // Recherche le CC
                $foret = $registry->getRepository(Foret::class)->find($id_foret);
                $exo = $registry->getRepository(Exercice::class)->find($id_exo);

                if ($foret && $exo){

                    $attributions = $registry->getRepository(Attribution::class)->findBy(['code_foret'=>$foret, 'exercice'=>$exo]);
                    foreach ($attributions as $attribution){
                        $reprises = $attribution->getReprises();
                        foreach ($reprises as $reprise){
                            $ccs = $reprise->getDocumentcps();
                            foreach ($ccs as $cc){

                                // Recherche les fûts et billes associées
                                foreach ($cc->getPagecps() as $pagecp){
                                    $lignes = $pagecp->getLignepagecps();
                                    foreach ($lignes as $ligne){
                                        $data_arbre[] = array(
                                            'id'=>$ligne->getId(),
                                            'numero_arbre'=>$ligne->getNumeroArbrecp(),
                                            'zh'=>$ligne->getZhArbrecp() ? $ligne->getZhArbrecp()->getZone() : "",
                                            'essence'=>$ligne->getNomEssencecp() ? $ligne->getNomEssencecp()->getNomVernaculaire() : "",
                                            'x'=>$ligne->getXArbrecp(),
                                            'y'=>$ligne->getYArbrecp(),
                                            'jour_abattage'=>$ligne->getJourAbattage(),
                                            'lng_arbre'=>$ligne->getLongeurArbrecp(),
                                            'dm_arbre'=>$ligne->getDiametreArbrecp(),
                                            'volume_arbre'=>$ligne->getVolumeArbrecp(),
                                            'lng_bille_a'=>$ligne->getLongeuraBillecp(),
                                            'dm_bille_a'=>$ligne->getDiametreaBillecp(),
                                            'volume_bille_a'=>$ligne->getVolumeaBillecp(),
                                            'lng_bille_b'=>$ligne->getLongeurbBillecp(),
                                            'dm_bille_b'=>$ligne->getDiametrebBillecp(),
                                            'volume_bille_b'=>$ligne->getVolumebBillecp(),
                                            'lng_bille_c'=>$ligne->getLongeurcBillecp(),
                                            'dm_bille_c'=>$ligne->getDiametrecBillecp(),
                                            'volume_bille_c'=>$ligne->getVolumecBillecp(),
                                            'lng_bille_d'=>$ligne->getLongeurdBillecp(),
                                            'dm_bille_d'=>$ligne->getDiametredBillecp(),
                                            'volume_bille_d'=>$ligne->getVolumedBillecp(),
                                            'bille_a_utilise'=>$ligne->isAUtlise() ? "OUI" : "NON",
                                            'bille_a_abandonne'=>$ligne->isAAbandon() ? "OUI" : "NON",
                                            'bille_b_utilise'=>$ligne->isBUtilise() ? "OUI" : "NON",
                                            'bille_b_abandonne'=>$ligne->isBAbandon() ? "OUI" : "NON",
                                            'bille_c_utilise'=>$ligne->isCUtilise() ? "OUI" : "NON",
                                            'bille_c_abandonne'=>$ligne->isCAbandon() ? "OUI" : "NON",
                                            'bille_d_utilise'=>$ligne->isDUtilise() ? "OUI" : "NON",
                                            'bille_d_abandonne'=>$ligne->isDAbandon() ? "OUI" : "NON",
                                            'numero_inventaire'=>$ligne->getCodeInv() ? $ligne->getCodeInv() ->getNumeroArbre() : "",
                                            'numero_page_cc'=>$ligne->getCodePagecp()->getNumeroPagecp(),
                                            'numero_cc'=>$ligne->getCodePagecp()->getCodeDoccp()->getNumeroDoccp(),
                                            'fut_charge'=>$ligne->isCharge() ? "OUI" : "NON",
                                            'fut_abandonne'=>$ligne->isFutAbandon() ? "OUI" : "NON",
                                            'foret'=>$cc->getCodeReprise()->getCodeAttribution()->getCodeForet()->getNumeroForet(),
                                            'exploitant'=>$cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getSigle() ? $cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getSigle() : $cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getRaisonSocialeExploitant(),
                                            'exercice'=>$ligne->getCodePagecp()->getCodeDoccp()->getExercice() ? $ligne->getCodePagecp()->getCodeDoccp()->getExercice()->getAnnee() : ""
                                        );
                                    }
                                }
                            }
                        }
                    }
                }
                sort($data_arbre);
                // Log SNVLT
                $description =  "L'utilisateur ".$this->getUser(). " a exécuté une requête basée sur le <b>détail des arbres abattus par forêt [ <span class='alert-success'> Forêt :  <span style='color: red'>".  $foret->getNumeroForet() . "</span> Exerccice :  <span style='color: red'>".  $exo->getAnnee() . "</span></span>]</b>" ;
                $this->administrationService->save_action(
                    $this->getUser(),
                    "REQ_DETAILS_ARBRES_ABATTUS_PAR_FORET_ET_EXERCICE",
                    "CONSULTATION",
                    new \DateTimeImmutable(),
                    $description
                );
                return  new JsonResponse(json_encode($data_arbre));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/req/exploitation/arbres/getAllTrees/{id_exo}', name: 'rechercher_details_arbres')]
    public function rechercher_details_arbres(
        Request $request,
        int $id_exo,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_ADMINISTRATIF') or
                $this->isGranted('ROLE_MINEF') or
                $this->isGranted('ROLE_ADMIN')
            )
            {
                $data_arbre = array();

                // Recherche le CC
                $exo = $registry->getRepository(Exercice::class)->find($id_exo);

                if ($exo){

                    $attributions = $registry->getRepository(Attribution::class)->findBy(['exercice'=>$exo]);
                    foreach ($attributions as $attribution){
                        $reprises = $attribution->getReprises();
                        foreach ($reprises as $reprise){
                            $ccs = $reprise->getDocumentcps();
                            foreach ($ccs as $cc){

                                // Recherche les fûts et billes associées
                                foreach ($cc->getPagecps() as $pagecp){
                                    $lignes = $pagecp->getLignepagecps();
                                    foreach ($lignes as $ligne){
                                        $data_arbre[] = array(
                                            'id'=>$ligne->getId(),
                                            'numero_arbre'=>$ligne->getNumeroArbrecp(),
                                            'zh'=>$ligne->getZhArbrecp() ? $ligne->getZhArbrecp()->getZone() : "",
                                            'essence'=>$ligne->getNomEssencecp() ? $ligne->getNomEssencecp()->getNomVernaculaire() : "",
                                            'x'=>$ligne->getXArbrecp(),
                                            'y'=>$ligne->getYArbrecp(),
                                            'jour_abattage'=>$ligne->getJourAbattage(),
                                            'lng_arbre'=>$ligne->getLongeurArbrecp(),
                                            'dm_arbre'=>$ligne->getDiametreArbrecp(),
                                            'volume_arbre'=>$ligne->getVolumeArbrecp(),
                                            'lng_bille_a'=>$ligne->getLongeuraBillecp(),
                                            'dm_bille_a'=>$ligne->getDiametreaBillecp(),
                                            'volume_bille_a'=>$ligne->getVolumeaBillecp(),
                                            'lng_bille_b'=>$ligne->getLongeurbBillecp(),
                                            'dm_bille_b'=>$ligne->getDiametrebBillecp(),
                                            'volume_bille_b'=>$ligne->getVolumebBillecp(),
                                            'lng_bille_c'=>$ligne->getLongeurcBillecp(),
                                            'dm_bille_c'=>$ligne->getDiametrecBillecp(),
                                            'volume_bille_c'=>$ligne->getVolumecBillecp(),
                                            'lng_bille_d'=>$ligne->getLongeurdBillecp(),
                                            'dm_bille_d'=>$ligne->getDiametredBillecp(),
                                            'volume_bille_d'=>$ligne->getVolumedBillecp(),
                                            'bille_a_utilise'=>$ligne->isAUtlise() ? "OUI" : "NON",
                                            'bille_a_abandonne'=>$ligne->isAAbandon() ? "OUI" : "NON",
                                            'bille_b_utilise'=>$ligne->isBUtilise() ? "OUI" : "NON",
                                            'bille_b_abandonne'=>$ligne->isBAbandon() ? "OUI" : "NON",
                                            'bille_c_utilise'=>$ligne->isCUtilise() ? "OUI" : "NON",
                                            'bille_c_abandonne'=>$ligne->isCAbandon() ? "OUI" : "NON",
                                            'bille_d_utilise'=>$ligne->isDUtilise() ? "OUI" : "NON",
                                            'bille_d_abandonne'=>$ligne->isDAbandon() ? "OUI" : "NON",
                                            'numero_inventaire'=>$ligne->getCodeInv() ? $ligne->getCodeInv() ->getNumeroArbre() : "",
                                            'numero_page_cc'=>$ligne->getCodePagecp()->getNumeroPagecp(),
                                            'numero_cc'=>$ligne->getCodePagecp()->getCodeDoccp()->getNumeroDoccp(),
                                            'fut_charge'=>$ligne->isCharge() ? "OUI" : "NON",
                                            'fut_abandonne'=>$ligne->isFutAbandon() ? "OUI" : "NON",
                                            'foret'=>$cc->getCodeReprise()->getCodeAttribution()->getCodeForet()->getNumeroForet(),
                                            'exploitant'=>$cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getSigle() ? $cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getSigle() : $cc->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getRaisonSocialeExploitant(),
                                            'exercice'=>$ligne->getCodePagecp()->getCodeDoccp()->getExercice() ? $ligne->getCodePagecp()->getCodeDoccp()->getExercice()->getAnnee() : ""
                                        );
                                    }
                                }
                            }
                        }
                    }
                }
                sort($data_arbre);
                // Log SNVLT
                $description =  "L'utilisateur ".$this->getUser(). " a exécuté une requête basée sur le <b>détail des arbres abattus [ <span class='alert-success'> Exerccice :  <span style='color: red'>".  $exo->getAnnee() . "</span></span>]</b>" ;
                $this->administrationService->save_action(
                    $this->getUser(),
                    "REQ_DETAILS_ARBRES_ABATTUS_PAR_EXERCICE",
                    "CONSULTATION",
                    new \DateTimeImmutable(),
                    $description
                );
                return  new JsonResponse(json_encode($data_arbre));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
}
