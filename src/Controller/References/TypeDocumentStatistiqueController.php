<?php

namespace App\Controller\References;


use App\Controller\Services\AdministrationService;
use App\Controller\Services\DocStatService;
use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\Reprise;
use App\Entity\DocStats\DocsStats;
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
use App\Entity\References\Exploitant;
use App\Entity\References\TypeDocumentStatistique;
use App\Entity\References\TypeOperateur;
use App\Entity\User;
use App\Form\References\TypeDocumentStatistiqueType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\Administration\StockDocRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\TypeDocumentStatistiqueRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Error;
use mysql_xdevapi\Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class TypeDocumentStatistiqueController extends AbstractController
{
    public function __construct(
        private TranslatorInterface $translator,
        private AdministrationService $adminservice,
        private DocStatService $docStatService,
        private  AdministrationService $administrationService
    )
    {
    }

    #[Route('snvlt/ref/tds', name: 'ref_type_document_statistiques')]
    public function listing(TypeDocumentStatistiqueRepository $type_document_statistiques,
                            MenuRepository                    $menus,
                            MenuPermissionRepository          $permissions,
                            StockDocRepository                $stockDocRepository,
                            GroupeRepository                  $groupeRepository,
                            Request                                 $request,
                            UserRepository                          $userRepository,
                            NotificationRepository                  $notification
        ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMIN')) {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $titre = $this->translator->trans("Edit statistical document type");

                return $this->render('references/type_document_statistique/index.html.twig', [
                    'liste_type_document_statistiques' => $type_document_statistiques->findAll(),
                    'stock_solde' => $stockDocRepository,
                    'liste_menus' => $menus->findOnlyParent(),
                    "all_menus" => $menus->findAll(),
                    'menus' => $permissions->findBy(['code_groupe_id' => $code_groupe]),
                    'groupe' => $code_groupe,
                    'titre' => $titre,
                    'liste_parent'=>$permissions,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0)
                ]);
            }
        }

    }


    #[Route('snvlt/ref/edit/tds/{id_type_document_statistique?0}', name: 'type_document_statistique.edit')]
    public function editTypeDocumentStatistique(
        TypeDocumentStatistique           $type_document_statistique = null,
        ManagerRegistry                   $doctrine,
        Request                           $request,
        TypeDocumentStatistiqueRepository $type_document_statistiques,
        MenuPermissionRepository          $permissions,
        MenuRepository                    $menus,
        GroupeRepository                  $groupeRepository,
        int                               $id_type_document_statistique,
        UserRepository                    $userRepository,
        User                              $user = null,
        NotificationRepository            $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $date_creation = new \DateTimeImmutable();
                $titre = $this->translator->trans("Edit statistical document type");
                $type_document_statistique = $type_document_statistiques->find($id_type_document_statistique);
                //dd($type_document_statistique);
                if(!$type_document_statistique){
                    $new = true;
                    $type_document_statistique = new TypeDocumentStatistique();
                    $titre = $this->translator->trans("Add statistical document type");

                    $type_document_statistique->setCreatedAt($date_creation);
                    $type_document_statistique->setCreatedBy($this->getUser());
        }

        $session = $request->getSession();
        if (!$session->has("user_session")){
            $this->addFlash('error', $this->translator->trans('You must log in first to access SNVLT'));
            return $this->redirectToRoute('app_login');
        } else {
            $action = "MODIFICATION";

            $new = false;
            if(!$type_document_statistique){
                $new = true;
                $action = "AJOUT";
            }
            $form = $this->createForm(TypeDocumentStatistiqueType::class, $type_document_statistique);

            $form->handleRequest($request);

            if ( $form->isSubmitted() && $form->isValid() ){


                $type_document_statistique->setUpdatedAt($date_creation);
                $type_document_statistique->setUpdatedBy($this->getUser());

                $manager = $doctrine->getManager();
                $manager->persist($type_document_statistique);
                $decription = "";
                if($new){
                    $decription = "Ajout du type Document statistique ". $type_document_statistique->getAbv() . " par ". $user->getPrenomsUtilisateur(). " ". $user->getNomUtilisateur();
                } else {
                    $decription = "Modification du type Document statistique ". $type_document_statistique->getAbv() . " par ". $user->getPrenomsUtilisateur(). " ". $user->getNomUtilisateur();
                }
                $this->adminservice->save_action(
                    $user,
                    "TYPE_DOCUMENT_STATISTIQUE",
                    $action,
                    $date_creation,
                    $decription
                );

                $manager->flush();

                $this->addFlash('success',$this->translator->trans("Statistical document type has been updated successfully"));
                return $this->redirectToRoute("ref_type_document_statistiques");
            } else {
                return $this->render('references/type_document_statistique/add-type_document_statistique.html.twig',[
                    'form' =>$form->createView(),
                    'titre'=>$titre,
                    'liste_type_document_statistiques' => $type_document_statistiques->findAll(),
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'liste_parent'=>$permissions,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0)
                ]);
            }
        }
    }
    }
    }

    #[Route('snvlt/docs_generated/stats/{date1}/{date2}', name: 'stats_docs_generated')]
    public function stats_docs_generated(
        ManagerRegistry $registry,
        string $date1,
        string $date2
    ): Response
    {

        $liste_docs= array();

        try {
            $type_docs =$registry->getRepository(TypeDocumentStatistique::class)->findBy(['statut'=>'ACTIF']);
            //dd($type_docs);
            $new_date_debut = \DateTime::createFromFormat("Y-m-d", $date1);
            $new_date_fin = \DateTime::createFromFormat("Y-m-d", $date2);
            $datedebut = \DateTime::createFromFormat("d/m/Y", $date1);
            $datefin = \DateTime::createFromFormat("d/m/Y", $date2);
            foreach ($type_docs as $type_doc){

                if ($type_doc->getId() == 1){
                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allcp = $registry->getRepository(Documentcp::class)->findAll();

                    foreach ($allcp as $cp){
                        if ($cp->getDelivreDoccp() >= $new_date_debut and $cp->getDelivreDoccp() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;
                            if ($this->docStatService->getVolumeCp($cp) > 0) {
                                $doc_saisis = $doc_saisis + 1;
                            }
                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 2){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allbrh = $registry->getRepository(Documentbrh::class)->findAll();

                    foreach ($allbrh as $brh){
                        if ($brh->getDelivreDocbrh() >= $new_date_debut and $brh->getDelivreDocbrh() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;
                            if ($this->docStatService->getVolumeBrh($brh) > 0) {
                                $doc_saisis = $doc_saisis + 1;
                            }
                        }
                    }
                    //dd($doc_generes);
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 3){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allbcbp = $registry->getRepository(Documentbcbp::class)->findAll();

                    foreach ($allbcbp as $bcbp){
                        if ($bcbp->getDelivreDocbcbp() >= $new_date_debut and $bcbp->getDelivreDocbcbp() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 4){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $alletatb = $registry->getRepository(Documentetatb::class)->findAll();

                    foreach ($alletatb as $etatb){
                        if ($etatb->getDelivreDocetatb() >= $new_date_debut and $etatb->getDelivreDocetatb() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;
                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 5){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $alllje = $registry->getRepository(Documentlje::class)->findAll();

                    foreach ($alllje as $lje){
                        if ($lje->getDelivreDoclje() >= $new_date_debut and $lje->getDelivreDoclje() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 6){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allbtgu = $registry->getRepository(Documentbtgu::class)->findAll();

                    foreach ($allbtgu as $btgu){
                        if ($btgu->getDelivreDocbtgu() >= $new_date_debut and $btgu->getDelivreDocbtgu() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 7){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allfp = $registry->getRepository(Documentfp::class)->findAll();

                    foreach ($allfp as $fp){
                        if ($fp->getDelivreDocfp() >= $new_date_debut and $fp->getDelivreDocfp() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 8){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $alletate = $registry->getRepository(Documentetate::class)->findAll();

                    foreach ($alletate as $etate){
                        if ($etate->getDelivreDocetate() >= $new_date_debut and $etate->getDelivreDocetate() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 9){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $alletate2 = $registry->getRepository(Documentetate2::class)->findAll();

                    foreach ($alletate2 as $etate2){
                        if ($etate2->getDelivreDocetate2() >= $new_date_debut and $etate2->getDelivreDocetate2() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 10){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $alletatg = $registry->getRepository(Documentetatg::class)->findAll();

                    foreach ($alletatg as $etatg){
                        if ($etatg->getDelivreDocetatg() >= $new_date_debut and $etatg->getDelivreDocetatg() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 11){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $alletath = $registry->getRepository(Documentetath::class)->findAll();

                    foreach ($alletath as $etath){
                        if ($etath->getDelivreDocetath() >= $new_date_debut and $etath->getDelivreDocetath() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 12){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $alldmp = $registry->getRepository(Documentdmp::class)->findAll();

                    foreach ($alldmp as $dmp){
                        if ($dmp->getDelivreDocdmp() >= $new_date_debut and $dmp->getDelivreDocdmp() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 13){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $alldmv = $registry->getRepository(Documentdmv::class)->findAll();

                    foreach ($alldmv as $dmv){
                        if ($dmv->getDelivreDocdmv() >= $new_date_debut and $dmv->getDelivreDocdmv() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 14){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allbth = $registry->getRepository(Documentbth::class)->findAll();

                    foreach ($allbth as $bth){
                        if ($bth->getDelivreDocbth() >= $new_date_debut and $bth->getDelivreDocbth() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 15){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allpdtdrv = $registry->getRepository(Documentpdtdrv::class)->findAll();

                    foreach ($allpdtdrv as $pdtdrv){
                        if ($pdtdrv->getDelivreDocpdtdrv() >= $new_date_debut and $pdtdrv->getDelivreDocpdtdrv() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 18){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allbcburb = $registry->getRepository(Documentbcburb::class)->findAll();

                    foreach ($allbcburb as $bcburb){
                        if ($bcburb->getDelivreDocbcburb() >= $new_date_debut and $bcburb->getDelivreDocbcburb() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 19){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allbrepf = $registry->getRepository(Documentbrepf::class)->findAll();

                    foreach ($allbrepf as $brepf){
                        if ($brepf->getDelivreDocbrepf() >= $new_date_debut and $brepf->getDelivreDocbrepf() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 20){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allrsdpf = $registry->getRepository(Documentrsdpf::class)->findAll();

                    foreach ($allrsdpf as $rsdpf){
                        if ($rsdpf->getDelivreDocrsdpf() >= $new_date_debut and $rsdpf->getDelivreDocrsdpf() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
                elseif ($type_doc->getId() == 21){

                    $doc_generes = 0;
                    $doc_saisis = 0;
                    $allbcbgfh = $registry->getRepository(Documentbcbgfh::class)->findAll();

                    foreach ($allbcbgfh as $bcbgfh){
                        if ($bcbgfh->getDelivreDocbcbgfh() >= $new_date_debut and $bcbgfh->getDelivreDocbcbgfh() <= $new_date_fin){
                            $doc_generes = $doc_generes + 1;

                        }
                    }
                    $liste_docs[] = array(
                        'code'=>'SUCCESS',
                        'generes'=>$doc_generes,
                        'doc'=>$type_doc->getAbv(),
                        'utilises'=>$doc_saisis,
                        'type_doc'=>$type_doc->getId()
                    );

                }
            }

            rsort($liste_docs);

            // Log SNVLT
            $description =  "L'utilisateur ".$this->getUser(). " a exécuté une requête basée sur la <b>Délivrance de documents [ <span class='alert-success'>Période : Du <span style='color: red'>". $date1 . "</span> au <span style='color: red'>" .  $date2 . "</span></span>]</b>" ;
            $this->administrationService->save_action(
                $this->getUser(),
                "REQ_STATS_GENERALES_SUR_DELIVRANCE_DOCUMENTS",
                "CONSULTATION",
                new \DateTimeImmutable(),
                $description
            );

        }catch (\Throwable $exception){
            $liste_docs[] = array(
                'code'=>0,
                'msg'=>"Erreur : " .$exception->getMessage()
            );
        }
		return  new JsonResponse(json_encode($liste_docs));
    }

    #[Route('snvlt/docs_generated/OperateursDocs/{code_op}/{id_op}/{date1}/{date2}', name: 'operateurs_docs_generated')]
    public function operateurs_docs_generated(
        ManagerRegistry $registry,
        int $code_op,
        int $id_op,
        string $date1,
        string $date2,
    ): Response
    {

        $liste_docs= array();

        try {
            $typeop = $registry->getRepository(TypeOperateur::class)->find($code_op);
            if ($typeop){
                $type_docs =$registry->getRepository(TypeDocumentStatistique::class)->findBy(['statut'=>'ACTIF', 'code_type_operateur'=>$typeop]);
                //dd($type_docs);
                $new_date_debut = \DateTime::createFromFormat("Y-m-d", $date1);
                $new_date_fin = \DateTime::createFromFormat("Y-m-d", $date2);

                foreach ($type_docs as $type_doc){

                    if ($type_doc->getId() == 1){
                        $operateur = $registry->getRepository(Exploitant::class)->find($id_op);
                        if ($operateur){
                            $attributions = $registry->getRepository(Attribution::class)->findBy(['code_exploitant'=>$operateur]);
                            foreach ($attributions as $attribution){
                                $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution'=>$attribution]);
                                foreach ($reprises as $reprise){
                                    $doc_generes = 0;
                                    $doc_saisis = 0;
                                    $allcp = $registry->getRepository(Documentcp::class)->findBy(['code_reprise'=>$reprise]);

                                    foreach ($allcp as $cp){
                                        if ($cp->getDelivreDoccp() >= $new_date_debut and $cp->getDelivreDoccp() <= $new_date_fin){
                                            $doc_generes = $doc_generes + 1;
                                            if ($this->docStatService->getVolumeCp($cp) > 0) {
                                                $doc_saisis = $doc_saisis + 1;
                                            }
                                        }
                                    }
                                    $liste_docs[] = array(
                                        'code'=>'SUCCESS',
                                        'generes'=>$doc_generes,
                                        'doc'=>$type_doc->getAbv(),
                                        'utilises'=>$doc_saisis,
                                        'type_doc'=>$type_doc->getId()
                                    );
                                }
                            }
                        }

                    }

                    elseif ($type_doc->getId() == 2){
                        $operateur = $registry->getRepository(Exploitant::class)->find($id_op);
                        if ($operateur){
                            $attributions = $registry->getRepository(Attribution::class)->findBy(['code_exploitant'=>$operateur]);
                            foreach ($attributions as $attribution){
                                $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution'=>$attribution]);
                                foreach ($reprises as $reprise){
                                    $doc_generes = 0;
                                    $doc_saisis = 0;
                                    $allbrh = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise'=>$reprise]);

                                    foreach ($allbrh as $brh){
                                        if ($brh->getDelivreDocbrh() >= $new_date_debut and $brh->getDelivreDocbrh() <= $new_date_fin){
                                            $doc_generes = $doc_generes + 1;
                                            if ($this->docStatService->getVolumeBrh($brh) > 0) {
                                                $doc_saisis = $doc_saisis + 1;
                                            }
                                        }
                                    }
                                    //dd($doc_generes);
                                    $liste_docs[] = array(
                                        'code'=>'SUCCESS',
                                        'generes'=>$doc_generes,
                                        'doc'=>$type_doc->getAbv(),
                                        'utilises'=>$doc_saisis,
                                        'type_doc'=>$type_doc->getId()
                                    );
                                }
                            }
                        }


                    }
                    elseif ($type_doc->getId() == 3){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allbcbp = $registry->getRepository(Documentbcbp::class)->findAll();

                        foreach ($allbcbp as $bcbp){
                            if ($bcbp->getDelivreDocbcbp() >= $new_date_debut and $bcbp->getDelivreDocbcbp() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 4){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $alletatb = $registry->getRepository(Documentetatb::class)->findAll();

                        foreach ($alletatb as $etatb){
                            if ($etatb->getDelivreDocetatb() >= $new_date_debut and $etatb->getDelivreDocetatb() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;
                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 5){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $alllje = $registry->getRepository(Documentlje::class)->findAll();

                        foreach ($alllje as $lje){
                            if ($lje->getDelivreDoclje() >= $new_date_debut and $lje->getDelivreDoclje() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 6){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allbtgu = $registry->getRepository(Documentbtgu::class)->findAll();

                        foreach ($allbtgu as $btgu){
                            if ($btgu->getDelivreDocbtgu() >= $new_date_debut and $btgu->getDelivreDocbtgu() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 7){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allfp = $registry->getRepository(Documentfp::class)->findAll();

                        foreach ($allfp as $fp){
                            if ($fp->getDelivreDocfp() >= $new_date_debut and $fp->getDelivreDocfp() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 8){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $alletate = $registry->getRepository(Documentetate::class)->findAll();

                        foreach ($alletate as $etate){
                            if ($etate->getDelivreDocetate() >= $new_date_debut and $etate->getDelivreDocetate() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 9){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $alletate2 = $registry->getRepository(Documentetate2::class)->findAll();

                        foreach ($alletate2 as $etate2){
                            if ($etate2->getDelivreDocetate2() >= $new_date_debut and $etate2->getDelivreDocetate2() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 10){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $alletatg = $registry->getRepository(Documentetatg::class)->findAll();

                        foreach ($alletatg as $etatg){
                            if ($etatg->getDelivreDocetatg() >= $new_date_debut and $etatg->getDelivreDocetatg() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 11){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $alletath = $registry->getRepository(Documentetath::class)->findAll();

                        foreach ($alletath as $etath){
                            if ($etath->getDelivreDocetath() >= $new_date_debut and $etath->getDelivreDocetath() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 12){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $alldmp = $registry->getRepository(Documentdmp::class)->findAll();

                        foreach ($alldmp as $dmp){
                            if ($dmp->getDelivreDocdmp() >= $new_date_debut and $dmp->getDelivreDocdmp() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 13){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $alldmv = $registry->getRepository(Documentdmv::class)->findAll();

                        foreach ($alldmv as $dmv){
                            if ($dmv->getDelivreDocdmv() >= $new_date_debut and $dmv->getDelivreDocdmv() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 14){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allbth = $registry->getRepository(Documentbth::class)->findAll();

                        foreach ($allbth as $bth){
                            if ($bth->getDelivreDocbth() >= $new_date_debut and $bth->getDelivreDocbth() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 15){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allpdtdrv = $registry->getRepository(Documentpdtdrv::class)->findAll();

                        foreach ($allpdtdrv as $pdtdrv){
                            if ($pdtdrv->getDelivreDocpdtdrv() >= $new_date_debut and $pdtdrv->getDelivreDocpdtdrv() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 18){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allbcburb = $registry->getRepository(Documentbcburb::class)->findAll();

                        foreach ($allbcburb as $bcburb){
                            if ($bcburb->getDelivreDocbcburb() >= $new_date_debut and $bcburb->getDelivreDocbcburb() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 19){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allbrepf = $registry->getRepository(Documentbrepf::class)->findAll();

                        foreach ($allbrepf as $brepf){
                            if ($brepf->getDelivreDocbrepf() >= $new_date_debut and $brepf->getDelivreDocbrepf() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 20){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allrsdpf = $registry->getRepository(Documentrsdpf::class)->findAll();

                        foreach ($allrsdpf as $rsdpf){
                            if ($rsdpf->getDelivreDocrsdpf() >= $new_date_debut and $rsdpf->getDelivreDocrsdpf() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                    elseif ($type_doc->getId() == 21){

                        $doc_generes = 0;
                        $doc_saisis = 0;
                        $allbcbgfh = $registry->getRepository(Documentbcbgfh::class)->findAll();

                        foreach ($allbcbgfh as $bcbgfh){
                            if ($bcbgfh->getDelivreDocbcbgfh() >= $new_date_debut and $bcbgfh->getDelivreDocbcbgfh() <= $new_date_fin){
                                $doc_generes = $doc_generes + 1;

                            }
                        }
                        $liste_docs[] = array(
                            'code'=>'SUCCESS',
                            'generes'=>$doc_generes,
                            'doc'=>$type_doc->getAbv(),
                            'utilises'=>$doc_saisis,
                            'type_doc'=>$type_doc->getId()
                        );

                    }
                }
            }

            rsort($liste_docs);
        }catch (\Throwable $exception){
            $liste_docs[] = array(
                'code'=>'ERREUR',
                'msg'=>$exception->getMessage()
            );
        }


        return  new JsonResponse(json_encode($liste_docs));

    }

    #[Route('snvlt/docs_generated/DetailsDocs/{code_doc}/{date1}/{date2}', name: 'details_docs_generated')]
    public function details_docs_generated(
        ManagerRegistry $registry,
        string $date1,
        int $code_doc,
        string $date2
    ): Response
    {

        $liste_docs= array();

        try {
            $type_doc =$registry->getRepository(TypeDocumentStatistique::class)->find($code_doc);
            //dd($type_docs);
            $new_date_debut = \DateTime::createFromFormat("Y-m-d", $date1);
            $new_date_fin = \DateTime::createFromFormat("Y-m-d", $date2);

            if ($type_doc){

                if ($type_doc->getId() == 1){

                    $allcp = $registry->getRepository(Documentcp::class)->findAll();

                    foreach ($allcp as $cp){
                        $volume = 0;
                        if ($cp->getDelivreDoccp() >= $new_date_debut and $cp->getDelivreDoccp() <= $new_date_fin){
                            if ($this->docStatService->getVolumeCp($cp) > 0) {
                                $volume = $volume + $this->docStatService->getVolumeCp($cp);
                            }
                            $exp = "-";
                            $exp = $cp->getCodereprise()->getCodeAttribution()->getCodeExploitant()->getSigle() ?
                                $cp->getCodereprise()->getCodeAttribution()->getCodeExploitant()->getSigle() :
                                $cp->getCodereprise()->getCodeAttribution()->getCodeExploitant()->getRaisonSocialeExploitant();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$cp->getNumeroDoccp(),
                                'date_delivrance'=>$cp->getDelivreDoccp()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,

                            );
                        }

                    }

                }
                elseif ($type_doc->getId() == 2){


                    $allbrh = $registry->getRepository(Documentbrh::class)->findAll();

                    foreach ($allbrh as $brh){
                        $volume = 0;
                        if ($brh->getDelivreDocbrh() >= $new_date_debut and $brh->getDelivreDocbrh() <= $new_date_fin){
                            if ($this->docStatService->getVolumeBrh($brh) > 0) {
                                $volume = $volume + $this->docStatService->getVolumeBrh($brh);
                            }
                            $exp = $brh->getCodereprise()->getCodeAttribution()->getCodeExploitant()->getSigle() ?
                                $brh->getCodereprise()->getCodeAttribution()->getCodeExploitant()->getSigle() :
                                $brh->getCodereprise()->getCodeAttribution()->getCodeExploitant()->getRaisonSocialeExploitant();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$brh->getNumeroDocbrh(),
                                'date_delivrance'=>$brh->getDelivreDocbrh()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 3){


                    $allbcbp = $registry->getRepository(Documentbcbp::class)->findAll();

                    foreach ($allbcbp as $bcbp){
                        $volume = 0;
                        if ($bcbp->getDelivreDocbcbp() >= $new_date_debut and $bcbp->getDelivreDocbcbp() <= $new_date_fin){

                            $exp = $bcbp->getCodeAutorisationPv()->getCodeExploitant()->getSigle() ?
                                $bcbp->getCodeAutorisationPv()->getCodeExploitant()->getSigle() :
                                $bcbp->getCodeAutorisationPv()->getCodeExploitant()->getRaisonSocialeExploitant();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$bcbp->getNumeroDocbcbp(),
                                'date_delivrance'=>$bcbp->getDelivreDocbcbp()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 4){


                    $alletatb = $registry->getRepository(Documentetatb::class)->findAll();

                    foreach ($alletatb as $etatb){
                        $volume = 0;
                        if ($etatb->getDelivreDocetatb() >= $new_date_debut and $etatb->getDelivreDocetatb() <= $new_date_fin){

                            $exp = $etatb->getCodeforet()->getAttributions()[0]->getCodeExploitant()->getSigle() ?
                                $etatb->getCodeforet()->getAttributions()[0]->getCodeExploitant()->getSigle() :
                                $etatb->getCodeforet()->getAttributions()[0]->getCodeExploitant()->getRaisonSocialeExploitant();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$etatb->getNumeroDocetatb(),
                                'date_delivrance'=>$etatb->getDelivreDocetatb()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 5){


                    $alllje = $registry->getRepository(Documentlje::class)->findAll();

                    foreach ($alllje as $lje){
                        $volume = 0;
                        if ($lje->getDelivreDoclje() >= $new_date_debut and $lje->getDelivreDoclje() <= $new_date_fin){

                            $exp = $lje->getCodeUsine()->getSigle() ?
                                $lje->getCodeUsine()->getSigle() :
                                $lje->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$lje->getNumeroDoclje(),
                                'date_delivrance'=>$lje->getDelivreDoclje()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 6){


                    $allbtgu = $registry->getRepository(Documentbtgu::class)->findAll();

                    foreach ($allbtgu as $btgu){
                        $volume = 0;
                        if ($btgu->getDelivreDocbtgu() >= $new_date_debut and $btgu->getDelivreDocbtgu() <= $new_date_fin){

                            $exp = $btgu->getCodeUsine()->getSigle() ?
                                $btgu->getCodeUsine()->getSigle() :
                                $btgu->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$btgu->getNumeroDocbtgu(),
                                'date_delivrance'=>$btgu->getDelivreDocbtgu()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 7){
                    $allfp = $registry->getRepository(Documentfp::class)->findAll();

                    foreach ($allfp as $fp){
                        $volume = 0;
                        if ($fp->getDelivreDocfp() >= $new_date_debut and $fp->getDelivreDocfp() <= $new_date_fin){

                            $exp = $fp->getCodeUsin()->getSigle() ?
                                $fp->getCodeUsin()->getSigle() :
                                $fp->getCodeUsin()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$fp->getNumeroDocfp(),
                                'date_delivrance'=>$fp->getDelivreDocfp()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 8){
                    $alletate = $registry->getRepository(Documentetate::class)->findAll();

                    foreach ($alletate as $etate){
                        $volume = 0;
                        if ($etate->getDelivreDocetate() >= $new_date_debut and $etate->getDelivreDocetate() <= $new_date_fin){

                            $exp = $etate->getCodeUsine()->getSigle() ?
                                $etate->getCodeUsine()->getSigle() :
                                $etate->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$etate->getNumeroDocetate(),
                                'date_delivrance'=>$etate->getDelivreDocetate()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 9){


                    $alletate2 = $registry->getRepository(Documentetate2::class)->findAll();

                    foreach ($alletate2 as $etate2){
                        $volume = 0;
                        if ($etate2->getDelivreDocetate2() >= $new_date_debut and $etate2->getDelivreDocetate2() <= $new_date_fin){

                            $exp = $etate2->getCodeUsine()->getSigle() ?
                                $etate2->getCodeUsine()->getSigle() :
                                $etate2->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$etate2->getNumeroDocetate2(),
                                'date_delivrance'=>$etate2->getDelivreDocetate2()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 10){
                    $alletatg = $registry->getRepository(Documentetatg::class)->findAll();

                    foreach ($alletatg as $etatg){
                        $volume = 0;
                        if ($etatg->getDelivreDocetatg() >= $new_date_debut and $etatg->getDelivreDocetatg() <= $new_date_fin){

                            $exp = $etatg->getCodeUsine()->getSigle() ?
                                $etatg->getCodeUsine()->getSigle() :
                                $etatg->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$etatg->getNumeroDocetatg(),
                                'date_delivrance'=>$etatg->getDelivreDocetatg()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 11){


                    $alletath = $registry->getRepository(Documentetath::class)->findAll();

                    foreach ($alletath as $etath){
                        $volume = 0;
                        if ($etath->getDelivreDocetath() >= $new_date_debut and $etath->getDelivreDocetath() <= $new_date_fin){

                            $exp = $etath->getCodeUsine()->getSigle() ?
                                $etath->getCodeUsine()->getSigle() :
                                $etath->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$etath->getNumeroDocetath(),
                                'date_delivrance'=>$etath->getDelivreDocetath()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 12){


                    $alldmp = $registry->getRepository(Documentdmp::class)->findAll();

                    foreach ($alldmp as $dmp){
                        $volume = 0;
                        if ($dmp->getDelivreDocdmp() >= $new_date_debut and $dmp->getDelivreDocdmp() <= $new_date_fin){

                            $exp = $dmp->getCodeUsine()->getSigle() ?
                                $dmp->getCodeUsine()->getSigle() :
                                $dmp->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$dmp->getNumeroDocdmp(),
                                'date_delivrance'=>$dmp->getDelivreDocdmp()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 13){


                    $alldmv = $registry->getRepository(Documentdmv::class)->findAll();

                    foreach ($alldmv as $dmv){
                        $volume = 0;
                        if ($dmv->getDelivreDocdmv() >= $new_date_debut and $dmv->getDelivreDocdmv() <= $new_date_fin){

                            $exp = $dmv->getCodeUsine()->getSigle() ?
                                $dmv->getCodeUsine()->getSigle() :
                                $dmv->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$dmv->getNumeroDocdmv(),
                                'date_delivrance'=>$dmv->getDelivreDocdmv()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 14){


                    $allbth = $registry->getRepository(Documentbth::class)->findAll();

                    foreach ($allbth as $bth){
                        $volume = 0;
                        if ($bth->getDelivreDocbth() >= $new_date_debut and $bth->getDelivreDocbth() <= $new_date_fin){

                            $exp = $bth->getCodeAutorisationExportateur()->getCodeAgreement()->getCodeExportateur()->getSigle() ?
                                $bth->getCodeAutorisationExportateur()->getCodeAgreement()->getCodeExportateur()->getSigle() :
                                $bth->getCodeAutorisationExportateur()->getCodeAgreement()->getCodeExportateur()->getRaisonSocialeExportateur();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$bth->getNumeroDocbth(),
                                'date_delivrance'=>$bth->getDelivreDocbth()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 15){
                    $allpdtdrv = $registry->getRepository(Documentpdtdrv::class)->findAll();

                    foreach ($allpdtdrv as $pdtdrv){
                        $volume = 0;
                        if ($pdtdrv->getDelivreDocpdtdrv() >= $new_date_debut and $pdtdrv->getDelivreDocpdtdrv() <= $new_date_fin){

                            $exp = $pdtdrv->getCodeUsine()->getSigle() ?
                                $pdtdrv->getCodeUsine()->getSigle() :
                                $pdtdrv->getCodeUsine()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$pdtdrv->getNumeroDocpdtdrv(),
                                'date_delivrance'=>$pdtdrv->getDelivreDocpdtdrv()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 18){
                    $allbcburb = $registry->getRepository(Documentbcburb::class)->findAll();

                    foreach ($allbcburb as $bcburb){
                        $volume = 0;
                        if ($bcburb->getDelivreDocbcburb() >= $new_date_debut and $bcburb->getDelivreDocbcburb() <= $new_date_fin){

                            $exp = $bcburb->getPermis()->getCodeDossier()->getCodeAttributairePs()->getRaisonSociale();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$bcburb->getNumeroDocbcburb(),
                                'date_delivrance'=>$bcburb->getDelivreDocbcburb()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 19){
                    $allbrepf = $registry->getRepository(Documentbrepf::class)->findAll();

                    foreach ($allbrepf as $brepf){
                        $volume = 0;
                        if ($brepf->getDelivreDocbrepf() >= $new_date_debut and $brepf->getDelivreDocbrepf() <= $new_date_fin){

                            $exp = $brepf->getCodeAutorisationExportateur()->getCodeAgreement()->getCodeExportateur()->getSigle() ?
                                $brepf->getCodeAutorisationExportateur()->getCodeAgreement()->getCodeExportateur()->getSigle() :
                                $brepf->getCodeAutorisationExportateur()->getCodeAgreement()->getCodeExportateur()->getRaisonSocialeExportateur();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$brepf->getNumeroDocbrepf(),
                                'date_delivrance'=>$brepf->getDelivreDocbrepf()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 20){
                    $allrsdpf = $registry->getRepository(Documentrsdpf::class)->findAll();

                    foreach ($allrsdpf as $rsdpf){
                        $volume = 0;
                        if ($rsdpf->getDelivreDocrsdpf() >= $new_date_debut and $rsdpf->getDelivreDocrsdpf() <= $new_date_fin){

                            $exp = $rsdpf->getCodeCommercant()->getNom(). " ". $rsdpf->getCodeCommercant()->getPrenoms();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$rsdpf->getNumeroDocrsdpf(),
                                'date_delivrance'=>$rsdpf->getDelivreDocrsdpf()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }
                elseif ($type_doc->getId() == 21){


                    $allbcbgfh = $registry->getRepository(Documentbcbgfh::class)->findAll();

                    foreach ($allbcbgfh as $bcbgfh){
                        $volume = 0;
                        if ($bcbgfh->getDelivreDocbcbgfh() >= $new_date_debut and $bcbgfh->getDelivreDocbcbgfh() <= $new_date_fin){

                            $exp = $bcbgfh->getCodeContrat()->getCodeExploitant()->getSigle() ?
                                $bcbgfh->getCodeContrat()->getCodeExploitant()->getSigle() :
                                $bcbgfh->getCodeContrat()->getCodeExploitant()->getRaisonSocialeUsine();
                            $liste_docs[] = array(
                                'code'=>'SUCCESS',
                                'numero'=>$bcbgfh->getNumeroDocbcbgfh(),
                                'date_delivrance'=>$bcbgfh->getDelivreDocbcbgfh()->format('d/m/Y'),
                                'volume'=>$volume,
                                'type_doc'=>$type_doc->getAbv(),
                                'exploitant'=>$exp,
                            );
                        }
                    }
                }

            }
            rsort($liste_docs);
        }catch (\Throwable $exception){
            $liste_docs[] = array(
                'code'=>'ERREUR',
                'msg'=>$exception->getMessage()
            );
        }


        return  new JsonResponse(json_encode($liste_docs));

    }
}
