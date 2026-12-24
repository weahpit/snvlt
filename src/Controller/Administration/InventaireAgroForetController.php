<?php

namespace App\Controller\Administration;

use App\Controller\Services\AdministrationService;
use App\Controller\Services\Utils;
use App\Entity\Administration\FicheProspection;
use App\Entity\Administration\FicheProspectionFc;
use App\Entity\Administration\InventaireForestier;
use App\Entity\Administration\ProspectionTemp;
use App\Entity\Autorisation\Attribution;
use App\Entity\DocStats\Saisie\Lignepagecp;
use App\Entity\References\Essence;
use App\Entity\References\Exploitant;
use App\Entity\References\Foret;
use App\Entity\References\TypeForet;
use App\Entity\References\ZoneHemispherique;
use App\Entity\User;
use App\Events\Administration\AddFicheProspectionEvent;
use App\Events\Administration\AddFicheProspectionFcEvent;
use App\Form\Administration\FicheProspectionFcType;
use App\Form\Administration\FicheProspectionType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class InventaireAgroForetController extends AbstractController
{

    public function __construct(private SluggerInterface $slugger,
                                private EventDispatcherInterface $dispatcher,
                                private AdministrationService $administrationService,
                                private Utils $utils,
                                private ManagerRegistry $registry)
    {
    }

    #[Route('snvlt/admin/inventaire/AgroForet', name: 'app_inv_agroforet')]
    public function index(
        Request                       $request,
        MenuRepository                $menus,
        MenuPermissionRepository      $permissions,
        UserRepository                $userRepository,
        ManagerRegistry               $registry,
        NotificationRepository        $notification
    ): Response
    {

            if (!$request->getSession()->has('user_session') or !$this->getUser() or !$this->getUser()) {
                return $this->redirectToRoute('app_login');
            } else {
                if ($this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_MINEF')) {
                    try {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();

                    $mes_forets = $this->registry->getRepository(Foret::class)->findBy(['code_type_foret'=>2]);
                    //dd($mes_attributions);
                    $fiche_prospection =new FicheProspectionFc();

                    $form = $this->createForm(FicheProspectionFcType::class, $fiche_prospection);

                    $form->handleRequest($request);

                    if ($form->isSubmitted() && $form->isValid()) {

                        if ($this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMIN')){

                            $donnees_forets = $registry->getRepository(Foret::class)->findAll();
                            if($donnees_forets){
                                foreach ($donnees_forets as $foret){
                                    $donnees_fiches = $registry->getRepository(FicheProspectionFc::class)->findBy(['code_foret'=>$foret]);

                                    //dd($donnees_fiches);
                                    if($donnees_fiches){
                                        foreach ($donnees_fiches as $fiche){
                                            $donnees_prospection = $registry->getRepository(ProspectionTemp::class)->findBy(['code_fichefc'=>$fiche]);
                                            if($donnees_prospection){
                                                foreach ($donnees_prospection as $prospection){
                                                    $registry->getManager()->remove($prospection);
                                                }
                                            }

                                            if($fiche->getInventaireForestiers()->count() == 0){
                                                $registry->getManager()->remove($fiche);
                                            }
                                        }
                                    }
                                }
                                $registry->getManager()->flush();
                            }
                        }



                        $createdDate = new \DateTimeImmutable();

                        $fichier = $form->get('fichier')->getData();
                        //dd($form->get('code_attribution')->getData());
                        $foret = $registry->getRepository(Foret::class)->find($form->get('code_foret')->getData());
                        if ($fichier) {$originalFilename = pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME);
                            // this is needed to safely include the file name as part of the URL
                            $safeFilename = $this->slugger->slug($originalFilename);
                            $newFilename =$this->utils->uniqidReal(30).'.'.$fichier->guessExtension();

                            // Move the file to the directory where brochures are stored
                            try {
                                $fichier->move(
                                    $this->getParameter('prospections_csv_directory'),
                                    $newFilename
                                );
                                //sleep(4);
                            } catch (FileException $e) {
                                $this->addFlash("error", "Erreur lors du chargement du fichier! Vérifiez l'extension du fichier SVP.");
                            }

                            // updates the 'brochureFilename' property to store the PDF file name
                            // instead of its contents
                            $fiche_prospection->setFichier($newFilename);
                            $fiche_prospection->setLienComplet($this->getParameter('prospections_csv_directory'). "/".$newFilename);
                        }

                        //dd($this->getParameter('prospections_csv_directory'),);

                        $fiche_prospection->setCreatedAt($createdDate);
                        $fiche_prospection->setCreatedBy($user);

                        $fiche_prospection->setCodeForet($foret);
                        $fiche_prospection->setUserId($user);
                        $fiche_prospection->setInventaireCharge(false);


                        $manager = $registry->getManager();
                        $manager->persist($fiche_prospection);
                        $manager->flush();
                        //dd($fiche_prospection);
                        // Créé l'évènement d'enregistrement du contenu du fichier dans la table ProspectionTem
                        $addProspectionEvent = new AddFicheProspectionFcEvent($fiche_prospection);

                        //Dispatcher l'evenement
                        $this->dispatcher->dispatch($addProspectionEvent, AddFicheProspectionFcEvent::ADD_FICHE_PROSPECTION_EVENT);


                        return $this->redirectToRoute("app_inv_agroforet");
                    } else {
                        return $this->render('administration/inventaire_agro_foret/index.html.twig',
                            [
                                'liste_menus' => $menus->findOnlyParent(),
                                "all_menus" => $menus->findAll(),
                                'menus' => $permissions->findBy(['code_groupe_id' => $code_groupe]),
                                'mes_notifs' => $notification->findBy(['to_user' => $user, 'lu' => false], [], 5, 0),
                                'groupe' => $code_groupe,
                                'forets' => $mes_forets,
                                'liste_parent' => $permissions,
                                'form'=>$form->createView(),
                                'operateurs'=>$this->registry->getRepository(Exploitant::class)->findAll()
                            ]);
                    }
                    }catch (\Throwable $throwable){
                        $this->addFlash("error", "Une erreur est survenue" . " \n" . $throwable->getMessage());
                        return $this->render('administration/inventaire_agro_foret/index.html.twig',
                            [
                                'liste_menus' => $menus->findOnlyParent(),
                                "all_menus" => $menus->findAll(),
                                'menus' => $permissions->findBy(['code_groupe_id' => $code_groupe]),
                                'mes_notifs' => $notification->findBy(['to_user' => $user, 'lu' => false], [], 5, 0),
                                'groupe' => $code_groupe,
                                'forets' => $mes_forets,
                                'liste_parent' => $permissions,
                                'form'=>$form->createView(),
                                'operateurs'=>$this->registry->getRepository(Exploitant::class)->findAll()
                            ]);
                    }
                }
                else {
                    return $this->redirectToRoute('app_no_permission_user_active');
                }
            }
    }

    #[Route('snvlt/admin/inventaireMenu', name: 'menu_inv')]
    public function menu_inv(
        Request                       $request,
        MenuRepository                $menus,
        MenuPermissionRepository      $permissions,
        UserRepository                $userRepository,
        ManagerRegistry               $registry,
        NotificationRepository        $notification
    ): Response
    {
        try {
            if (!$request->getSession()->has('user_session') or !$this->getUser() or !$this->getUser()) {
                return $this->redirectToRoute('app_login');
            } else {
                if ($this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_MINEF')) {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();


                    return $this->render('administration/inventaire_agro_foret/menu.html.twig',
                        [
                            'liste_menus' => $menus->findOnlyParent(),
                            "all_menus" => $menus->findAll(),
                            'menus' => $permissions->findBy(['code_groupe_id' => $code_groupe]),
                            'mes_notifs' => $notification->findBy(['to_user' => $user, 'lu' => false], [], 5, 0),
                            'groupe' => $code_groupe,
                            'liste_parent' => $permissions,
                            'operateurs'=>$this->registry->getRepository(Exploitant::class)->findAll()
                        ]);
                }
                else {
                    return $this->redirectToRoute('app_no_permission_user_active');
                }

            }
        } catch (\Throwable $throwable){
            $this->addFlash("error", "Une erreur est survenue lors du chargement de la page Inventaire");
            return $this->redirect($request->server->get('HTTP_REFERER'));
        }


    }

    #[Route('/snvlt/inventaires/fc/', name:'fc_inventaire')]
    public function fc_inventaire(
        ManagerRegistry $registry,
        Request $request,
        UserRepository $userRepository,
        User $user = null,
        NotificationRepository $notifications
    ){

        if(!$request->getSession()->has('user_session') or !$this->getUser() or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_MINEF')) {
                try {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();
                    $liste_foret = array();

                    $type_foret = $registry->getRepository(TypeForet::class)->find(2);
                    $forets = $registry->getRepository(Foret::class)->findBy(['code_type_foret'=>$type_foret]);

                    foreach ($forets as $foret){
                        $liste_foret[] = array(
                            'denomination' => $foret->getDenomination(),
                            'numero' => $foret->getNumeroForet(),
                            'id_foret' => $foret->getId()
                        );

                    }
                    sort($liste_foret);
                    return new JsonResponse(json_encode($liste_foret));
                } catch (\Throwable $throwable){
                    $this->addFlash("warning", "Erreur sur le chargement des forêts");
                }


            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
    #[Route('snvlt/admin/inventairefc_list/{code_foret}', name: 'inventairefc_list')]
    public function inventairefc_list(
        Request                       $request,
        UserRepository                $userRepository,
        int                           $code_foret,
        ManagerRegistry               $registry): Response
    {

        if (!$request->getSession()->has('user_session') or !$this->getUser() or !$this->getUser()) {
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or $this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMINISTRATIF')) {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $inventaire_temp = array();
                $exp = "-";

                $donnees_inventaire =  $registry->getRepository(InventaireForestier::class)->findBy(['code_foret'=>$registry->getRepository(Foret::class)->find($code_foret)], ['id'=>'DESC']);
                //dd($registry->getRepository(Attribution::class)->find($code_attibution)->getCodeForet());
                foreach ($donnees_inventaire as $donnee){
                    if($donnee->getCodeEssence()){
                        $essence = $donnee->getCodeEssence()->getNomVernaculaire();
                    } else {
                        $essence = "-";
                    }

                    if($donnee->getZoneh()){
                        $zone = $donnee->getZoneh()->getZone();
                    } else {
                        $zone = "-";
                    }

//                    $numero_cp_arbre = "";
//                    $cp_arbre = $registry->getRepository(Lignepagecp::class)->findOneBy(['code_inv'=>$donnee->getId()]);

//                    if ($cp_arbre){
//                        $numero_cp_arbre = $cp_arbre->getNumeroArbrecp();
//                    }

                    $dateinve = "-";
                    if ($donnee->getCodeFicheProspectionfc()->getDateInventaire()){
                        $dateinve = $donnee->getCodeFicheProspectionfc()->getDateInventaire()->format('d/m/Y');
                    }

                    $inventaire_temp[] = array(
                        'id_inv'=>$donnee->getId(),
                        'numero'=>$donnee->getNumeroArbre(),
                        'essence'=>$essence,
                        'zh'=>$zone,
                        'x'=>$donnee->getX(),
                        'y'=>$donnee->getY(),
                        'lng'=>$donnee->getLng(),
                        'dm'=>$donnee->getDm(),
                        'volume'=>$donnee->getVolume(),
                        'lac'=>$donnee->isLac(),
                        'cp'=>$donnee->isCp(),
                        'exp'=>$exp,
                        'statut'=>$donnee->isValide(),
                        'autorise'=>$donnee->getCodeEssence()->isAutorisation(),
                        'date_inv'=>$dateinve
                    );
                }



                return  new JsonResponse(json_encode($inventaire_temp));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

    #[Route('snvlt/admin/inv_agro/add/{code_fiche}', name: 'app_inv_agro_add')]
    public function app_inv_agro_add(
        Request                       $request,
        UserRepository                $userRepository,
        ManagerRegistry               $registry,
        MailerInterface               $mailer,
        int                           $code_fiche
    ): Response
    {

        if (!$request->getSession()->has('user_session') or !$this->getUser() or !$this->getUser()) {
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_MINEF')) {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $inventaire_temp = array();
                $fiche = $registry->getRepository(FicheProspectionFc::class)->find($code_fiche);

                if($fiche){
                    $donnees_temp =  $registry->getRepository(ProspectionTemp::class)->findBy(['code_fichefc'=>$fiche]);
                    $hesErreurs = false;
                    foreach ($donnees_temp as $donnee){
                        if ($donnee->isHasError()){
                            $hesErreurs = true;
                        }
                    }

                    if (!$hesErreurs){
                        foreach ($donnees_temp as $donnee){

                            $essence = $registry->getRepository(Essence::class)->findOneBy(['numero_essence'=>$donnee->getCodeEssence()]);
                            $foret = $registry->getRepository(Foret::class)->findOneBy(['numero_foret'=>$donnee->getForet()]);
                            $zone = $registry->getRepository(ZoneHemispherique::class)->findOneBy(['zone'=>$donnee->getZoneH()]);

                            // crée une ligne inventaire
                            $tbl_inventaire = new InventaireForestier();

                            $tbl_inventaire->setCodeEssence($essence);
                            $tbl_inventaire->setCodeForet($foret);

                            $tbl_inventaire->setCreatedAt(new \DateTimeImmutable());
                            $tbl_inventaire->setCreatedBy($user);
                            $tbl_inventaire->setLng($donnee->getLng());
                            $tbl_inventaire->setDm($donnee->getDm());
                            $tbl_inventaire->setVolume($donnee->getVolume());

                            $tbl_inventaire->setX($donnee->getX());
                            $tbl_inventaire->setY($donnee->getY());
                            $tbl_inventaire->setZoneh($zone);
                            $tbl_inventaire->setNumeroArbre($donnee->getNumero());

                            $tbl_inventaire->setValide(true);

                            $tbl_inventaire->setLac($donnee->isLac());
                            $tbl_inventaire->setStatut($donnee->getStatut());
                            $tbl_inventaire->setCodeFicheProspectionfc($fiche);


                            $registry->getManager()->persist($tbl_inventaire);

                        }

                        foreach ($donnees_temp as $donnee){
                            $registry->getManager()->remove($donnee);
                        }

                        $fiche->setValide(false);
                        $fiche->setInventaireCharge(true);
                        $registry->getManager()->persist($fiche);

                        $registry->getManager()->flush();

                        $inventaire_temp[] = array(
                            'code'=>'SUCCESS',
                            'numero_fiche'=>$fiche->getId()
                        );

                    } else {
                        $inventaire_temp[] = array(
                            'code'=>'FILE_ERROR'
                        );
                    }

                }


                return  new JsonResponse(json_encode($inventaire_temp));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

    #[Route('snvlt/admin/agro_foret/check/', name: 'app_agro_foret_check')]
    public function app_agro_foret_check(
        Request                       $request,
        UserRepository                $userRepository,
        ManagerRegistry               $registry): Response
    {

        if (!$request->getSession()->has('user_session') or !$this->getUser() or !$this->getUser()) {
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or
                $this->isGranted('ROLE_ADMIN') or
                $this->isGranted('ROLE_MINEF')) {
                try {
                    $user = $userRepository->find($this->getUser());

                    $inventaire_temp = array();

                        $fiche = $registry->getRepository(FicheProspectionFc::class)->findOneBy(['inventaire_charge'=>false], ['id'=>'DESC']);


                    if($fiche){

                            $donnees_temp =  $registry->getRepository(ProspectionTemp::class)->findBy(['code_fichefc'=>$fiche]);


                        $hesErreurs = false;
                        foreach ($donnees_temp as $donnee){
                            if ($donnee->isHasError()){
                                $hesErreurs = true;
                            }
                        }

                        if (!$hesErreurs){
                            $inventaire_temp[] = array(
                                'code'=>'FILE_SUCCESS'
                            );
                        }

                    }


                    return  new JsonResponse(json_encode($inventaire_temp));
                } catch (\Throwable $throwable){
                    $inventaire_temp[] = array(
                        'code'=>'ERROR',
                        'msg'=>$throwable->getMessage()
                    );
                    return  new JsonResponse(json_encode($inventaire_temp));
                }


            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

}
