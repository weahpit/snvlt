<?php

namespace App\Controller\Autorisation;

use App\Controller\Services\AdministrationService;
use App\Entity\Admin\Exercice;
use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\Reprise;
use App\Entity\References\DocumentOperateur;
use App\Entity\References\Exploitant;
use App\Entity\References\Foret;
use App\Entity\References\TypeOperateur;
use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\Autorisations\AttributionRepository;
use App\Repository\DocumentOperateurRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\TypeAutorisationRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class AttributionController extends AbstractController
{

    public function __construct(
        private TranslatorInterface $translator,
        private AdministrationService $administrationService
    )
    {}

    #[Route('/snvlt/admin/att', name: 'app_attribution')]
    public function index(AttributionRepository $attributionRepository,
                          MenuRepository $menus,
                          ManagerRegistry $doctrine,
                          ManagerRegistry $registry,
                          MenuPermissionRepository $permissions,
                          GroupeRepository $groupeRepository,
                          Request $request,
                          UserRepository $userRepository,
                          User $user = null,
                          NotificationRepository $notification
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
            $user = $userRepository->find($this->getUser());
            $code_groupe = $user->getCodeGroupe()->getId();
            $titre = $this->translator->trans("Add an attribution");

                $exo = $request->getSession()->get("exercice");
                $exercice = $registry->getRepository(Exercice::class)->find((int) $exo);
                $attributions = $attributionRepository->findBy([
                    'exercice'=>$exercice
                ]);
                $attributionsData = $this->buildAttributionRows($attributions);
            return $this->render('autorisation/attribution/index.html.twig', [
                'attributions' => $attributions,
                'attributions_data' => $attributionsData,
                'liste_menus'=>$menus->findOnlyParent(),
                "all_menus"=>$menus->findAll(),
                'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                'groupe'=>$code_groupe,
                'titre'=>$titre,
                'liste_parent'=>$permissions,
                'exploitants'=>$doctrine->getRepository(Exploitant::class)->findBy([], ['raison_sociale_exploitant'=>'ASC']),
                'forets'=>$doctrine->getRepository(Foret::class)->findBy(['attribue'=>false], ['denomination'=>'ASC'])
            ]);
        } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
    #[Route('snvlt/att/addnew', name: 'json_add_att')]
        public function json_add_att(
              ManagerRegistry $registry,
              Request $request,
              UserRepository $userRepository
        ): Response
        {
            if(!$request->getSession()->has('user_session') or !$this->getUser()){
                return $this->redirectToRoute('app_login');
            } else {

                if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
                {
                    try{
                        $response = array();
                        $user = $userRepository->find($this->getUser());

                        $foret = $request->request->get('foret');
                        $exploitant = $request->request->get('exploitant');
                        $numero_decision = $request->request->get('numero_decision');
                        $date_decision = $request->request->get('date_decision');

                        $Foret = $registry->getRepository(Foret::class)->find($foret);
                        $Exploitant = $registry->getRepository(Exploitant::class)->find($exploitant);


                        if ($Foret && $Exploitant){

                            $exo = $this->administrationService->getAnnee();

                            $date_creation = new \DateTimeImmutable();

                            $attribution = new Attribution();

                            $attribution->setExercice($exo);
                            $attribution->setStatut(true);
                            $attribution->setCreatedBy($user);
                            $attribution->setCreatedAt($date_creation);

                            $attribution->setCodeForet($Foret);
                            $attribution->setCodeExploitant($Exploitant);

                            $attribution->setNumeroDecision($numero_decision);
                            $attribution->setDateDecision(\DateTimeImmutable::createFromFormat('!Y-m-d', $date_decision));

                            $attribution->setReprise(false);
                            $attribution->setRetire(false);

                            $registry->getManager()->persist($attribution);

                            // Mise à jour de la forêt
                            $attribution->getCodeForet()->setAttribue(true);

                            //Enregistrement des transactions
                            $registry->getManager()->flush();

                            $response = array(
                                'code'=>1,
                                'msg'=>'Attribution enregistrée avec succès'
                            );

                        } else {
                            $response = array(
                                'code'=>2,
                                'msg'=>'Merci de sélectionner une forêt et un exploitant'
                            );
                        }

                    } catch (\Throwable $throwable){
                        $response = array(
                            'code'=>0,
                            'msg'=>'Erreur ! ' . $throwable->getMessage()
                        );
                    }
                    return new JsonResponse($response);
            } else {
                    return  $this->redirectToRoute('app_no_permission_user_active');
                }
            }
        }

    #[Route('snvlt/ref/edit/att/', name: 'attribution.edit')]
    public function edit_attribution(
        Reprise $reprise = null,
        ManagerRegistry $doctrine,
        Request $request,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        UserRepository $userRepository,
        User $user = null,
        NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMINISTRATIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                return $this->render('autorisation/attribution/add-attribution.html.twig',[

                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user],[],5,0),
                    'liste_parent'=>$permissions,
                    'exploitants'=>$doctrine->getRepository(Exploitant::class)->findBy([], ['raison_sociale_exploitant'=>'ASC']),
                    'forets'=>$doctrine->getRepository(Foret::class)->findBy(['attribue'=>false], ['denomination'=>'ASC'])
                ]);

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }
    #[Route('snvlt/att/edit/{id_att}/{data}', name: 'json_edit_attribution', methods: ['POST'])]
    public function json_edit_attribution(
        ManagerRegistry $registry,
        Request $request,
        UserRepository $userRepository,
        int $id_att,
        string $data
    ): JsonResponse {
        if (!$request->getSession()->has('user_session') || !$this->getUser()) {
            return new JsonResponse(['code' => 'ERROR', 'message' => 'Session expirée.'], 401);
        }
        if (!$this->isGranted('ROLE_MINEF') && !$this->isGranted('ROLE_ADMIN')) {
            return new JsonResponse(['code' => 'ERROR', 'message' => 'Accès refusé.'], 403);
        }

        $user = $userRepository->find($this->getUser());
        $attribution = $registry->getRepository(Attribution::class)->find($id_att);
        $arraydata = json_decode($data);
        if (!$attribution || !is_object($arraydata)) {
            return new JsonResponse(['code' => 'ERROR', 'message' => 'Attribution introuvable ou données invalides.']);
        }

        $foret = $registry->getRepository(Foret::class)->find((int) ($arraydata->foret ?? 0));
        $exploitant = $registry->getRepository(Exploitant::class)->find((int) ($arraydata->exploitant ?? 0));
        if (!$foret || !$exploitant) {
            return new JsonResponse(['code' => 'ERROR', 'message' => 'Merci de sélectionner une forêt et un exploitant.']);
        }

        $numero = $arraydata->numero_decision ?? $arraydata->numero_contrat ?? '';
        $dateValue = $arraydata->date_decision ?? '';
        $dateDecision = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $dateValue);
        if ($numero === '' || !$dateDecision) {
            return new JsonResponse(['code' => 'ERROR', 'message' => 'Numéro ou date de décision invalide.']);
        }

        $attribution->setStatut(true);
        $attribution->setRetire(false);
        $attribution->setAbandonne(false);
        $attribution->setDateRetrait(null);
        $attribution->setDateAbandon(null);
        $attribution->setMotif('');
        $attribution->setCodeForet($foret);
        $attribution->setCodeExploitant($exploitant);
        $attribution->setNumeroDecision(str_replace('-', '/', (string) $numero));
        $attribution->setDateDecision($dateDecision);
        $foret->setAttribue(true);
        $registry->getManager()->persist($foret);
        $registry->getManager()->persist($attribution);
        $registry->getManager()->flush();

        $this->administrationService->save_action(
            $user,
            'ATTRIBUTION',
            'MISE A JOUR ATTRIBUTION',
            new \DateTimeImmutable(),
            "L'attribution N° " . $attribution->getNumeroDecision() . ' a été mise à jour par ' . $user
        );

        return new JsonResponse(['code' => 'SUCCESS', 'message' => 'Attribution enregistrée avec succès.']);
    }

    #[Route('snvlt/att/getAll', name: 'get_all_attributions', methods: ['POST'])]
    public function getAllAttributions(
        ManagerRegistry $registry,
        Request $request
    ): JsonResponse {
        if (!$request->getSession()->has('user_session') || !$this->getUser()) {
            return new JsonResponse(['CODE' => 'ERROR', 'message' => 'Session expirée.'], 401);
        }
        if (!$this->isGranted('ROLE_MINEF') && !$this->isGranted('ROLE_ADMIN')) {
            return new JsonResponse(['CODE' => 'ERROR', 'message' => 'Accès refusé.'], 403);
        }

        $exo = $request->getSession()->get('exercice');
        $exercice = $registry->getRepository(Exercice::class)->find((int) $exo);
        $attributions = $registry->getRepository(Attribution::class)->findBy(['exercice' => $exercice], ['id' => 'DESC']);

        return new JsonResponse($this->buildAttributionRows($attributions));
    }

    private function buildAttributionRows(array $attributions): array
    {
        $data = [];
        foreach ($attributions as $attribution) {
            $foret = $attribution->getCodeForet();
            $exploitant = $attribution->getCodeExploitant();
            $date = $attribution->getDateDecision();
            $data[] = [
                'id' => $attribution->getId(),
                'numero_decision' => $attribution->getNumeroDecision(),
                'date_decision' => $date ? $date->format('Y-m-d') : '',
                'decision' => $attribution->getNumeroDecision() . ' du ' . ($date ? $date->format('d/m/Y') : '-'),
                'foret' => $foret ? $foret->getDenomination() : '-',
                'foret_id' => $foret ? $foret->getId() : 0,
                'exploitant' => $exploitant ? ($exploitant->getSigle() ?: $exploitant->getRaisonSocialeExploitant()) : '-',
                'exploitant_id' => $exploitant ? $exploitant->getId() : 0,
                'statut' => (bool) $attribution->isStatut(),
                'retire' => (bool) $attribution->isRetire(),
                'abandonne' => (bool) $attribution->isAbandonne(),
                'motif' => $attribution->getMotif() ?? '',
            ];
        }

        return $data;
    }

    #[Route('snvlt/contrat/attr/search/{id_attr}', name: 'search_attr')]
    public function search_attr(
        ManagerRegistry $registry,
        Request $request,
        int $id_attr
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $reponse = array();
                $attribution = $registry->getRepository(Attribution::class)->find($id_attr);
                if ($attribution){
                    $reponse[] = array(
                        'numero_decision'=>$attribution->getNumeroDecision(),
                        'date_decision'=>$attribution->getDateDecision()->format('Y-m-d'),
                        'foret'=>$attribution->getCodeForet()->getId(),
                        'exploitant'=>$attribution->getCodeExploitant()->getId(),
                    );
                }
                return new JsonResponse($reponse);
            } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/docs_op/{id_exploitant}', name: 'docs_op.list')]
    public function affiche_docs_operateur(
        int $id_exploitant,
        Exploitant $exploitant = null,
        ManagerRegistry $registry,
        TypeAutorisationRepository $type_autorisations,
        DocumentOperateurRepository $doc_operateurRepository,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        User $user = null,
        Request $request,
        ){
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMINISTRATIF') or $this->isGranted('ROLE_ADMIN')) {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
            if($id_exploitant){
                $exploitant = $registry->getRepository(Exploitant::class)->find($id_exploitant);
                $typeOperateur = $registry->getRepository(TypeOperateur::class)->find(2);
                $doc_operateurRepository = $registry->getRepository(DocumentOperateur::class)->findBy(['type_operateur'=>$typeOperateur, 'codeOperateur'=>$exploitant->getId()]);


                $doc_attribution = $type_autorisations->find(1);
                $docs_attribution = $doc_attribution->getCodeDocGrille();

                $liste_docs = array();
                $recherche_doc = new DocumentOperateur();
                foreach ($docs_attribution as $doc) {
                    //foreach ($doc_operateurRepository as $doc_op) {
                    $recherche_doc = $registry->getRepository(DocumentOperateur::class)->searchDocOperateur(
                        $typeOperateur,
                        $exploitant->getId(),
                        $doc
                    );
                    //dd($recherche_doc);
                        if ($recherche_doc){
                            $liste_docs[] = array(
                                'id' => $recherche_doc[0]->getId(),
                                'libelle' => $recherche_doc[0]->getCodeDocumentGrille()->getLibelleDocument(),
                                'fichier' => $recherche_doc[0]->getImageName(),
                                'statut' => $recherche_doc[0]->getStatut() //ID de la grille de légalité
                            );
                        } else {
                            $liste_docs[] = array(
                                'id' => $doc->getId(),
                                'libelle' => $doc->getLibelleDocument(),
                                'fichier' => '-',
                                'statut' => '-' //ID de la grille de légalité
                            );
                        }

                    //}

                }
                return new JsonResponse(json_encode($liste_docs));

                } else {
                    $response = false;
                    return new JsonResponse(json_encode($response));
            }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/docs_exp', name: 'docs_attribution.list')]
    public function affiche_docs_attribution(
        ManagerRegistry $registry,
        TypeAutorisationRepository $type_autorisations,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        User $user = null,
        Request $request,
    ){
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();


                    $doc_attribution = $type_autorisations->find(1);
                    $docs_attribution = $doc_attribution->getCodeDocGrille();

                    $liste_docs_attribution = array();

                    foreach ($docs_attribution as $doc) {
                        $liste_docs_attribution[] = array(
                            'id' => $doc->getId(), //ID du document issu de la grille légalité
                            'libelle' => $doc->getLibelleDocument()
                        );
                    }
                    return new JsonResponse(json_encode($liste_docs_attribution));
                }
    }

    #[Route('snvlt/att/remove/{id_attribution}/{type_retrait}/{motif}', name: 'remove_att')]
    public function remove_att(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        User $user = null,
        int $id_attribution,
        int $type_retrait,
        string $motif,
        Request $request,
    ){
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $remove_attribution = array();
                $attribution = $registry->getRepository(Attribution::class)->find($id_attribution);
                if ($attribution){
                    $attribution->setStatut(false);
                    if ((int) $type_retrait == 1){
                        $retrait = "RETRAIT ATTRIBUTION";
                        $description = "L'attribution N° ". $attribution->getNumeroDecision()." du " .
                            $attribution->getDateDecision()->format('d/m/Y').
                            " a été retirée avec succès par ". $user;
                        $attribution->setRetire(true);
                        $attribution->setDateRetrait(new  \DateTime());



                    } else {
                        $retrait = "ABANDON ATTRIBUTION";
                        $description = "L'attribution N° ". $attribution->getNumeroDecision()." du " .
                            $attribution->getDateDecision()->format('d/m/Y').
                            " a été abandonnée avec succès par ". $user;
                        $attribution->setAbandonne(true);
                        $attribution->setDateAbandon(new  \DateTime());
                    }
                    $attribution->setMotif($motif);

                    $registry->getManager()->persist($attribution);

                    // Mise à jour Forêt
                    $foret = $attribution->getCodeForet();
                    $foret->setAttribue(false);
                    $foret->setReprise(false);
                    $registry->getManager()->persist($foret);

                    $registry->getManager()->flush();


                    $remove_attribution[] = array(
                        'CODE' => 'SUCCESS'
                    );
                    $this->administrationService->save_action(
                        $user,
                        'ATTRIBUTION',
                        $retrait,
                        new \DateTimeImmutable(),
                        $description
                    );
                } else {
                    $remove_attribution[] = array(
                        'CODE' => 'ERROR'
                    );
                }
            return new JsonResponse($remove_attribution);
        } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
    #[Route('snvlt/att/restaure/{id_attribution}', name: 'restaure_att')]
    public function restaure_att(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        User $user = null,
        int $id_attribution,
        Request $request,
    ){
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $remove_attribution = array();
                $attribution = $registry->getRepository(Attribution::class)->find($id_attribution);
                if ($attribution){
                    $attribution->setStatut(true);
                        $attribution->setRetire(false);
                        $attribution->setDateRetrait(null);
                        $attribution->setAbandonne(false);
                        $attribution->setDateAbandon(null);

                    $attribution->setMotif("");
                    $registry->getManager()->persist($attribution);

                    // Mise à jour Forêt
                    $foret = $attribution->getCodeForet();
                    $foret->setAttribue(true);
                    $registry->getManager()->persist($foret);

                    $registry->getManager()->flush();

                    $remove_attribution[] = array(
                        'CODE' => 'SUCCESS'
                    );
                    $this->administrationService->save_action(
                        $user,
                        'ATTRIBUTION',
                        'RESTAURATION ATTRIBUTION',
                        new \DateTimeImmutable(),
                        "L'attribution N° ". $attribution->getNumeroDecision()." du " .
                        $attribution->getDateDecision()->format('d/m/Y').
                        " a été restaurée avec succès par ". $user
                    );
                } else {
                    $remove_attribution[] = array(
                        'CODE' => 'ERROR'
                    );
                }
            return new JsonResponse($remove_attribution);
        } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

	#[Route('/snvlt/admin/att/getDispo', name: 'app_att_dispo')]
    public function app_att_dispo(AttributionRepository $attributionRepository,
                          MenuRepository $menus,
                          ManagerRegistry $doctrine,
                          ManagerRegistry $registry,
                          MenuPermissionRepository $permissions,
                          GroupeRepository $groupeRepository,
                          Request $request,
                          UserRepository $userRepository,
                          User $user = null,
                          NotificationRepository $notification
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $titre = $this->translator->trans("Add an attribution");

                $exo = $request->getSession()->get("exercice");
                $exercice = $registry->getRepository(Exercice::class)->find((int) $exo);
                $attributions = $registry->getRepository(Attribution::class)->findBy(['statut'=>false, 'reprise'=>false, 'exercice'=>$exercice]);
                $liste_forets = array();
                foreach ($attributions as $attribution){
                    $liste_forets[] = array(
                        'denomination'=>$attribution->getCodeForet()->getDenomination(),
                        'id'=>$attribution->getId()
                    ) ;
                }
                sort($liste_forets);
                return new JsonResponse(json_encode($liste_forets));
            } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
}
