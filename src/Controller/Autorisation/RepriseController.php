<?php

namespace App\Controller\Autorisation;

use App\Controller\Services\AdministrationService;
use App\Entity\Admin\Exercice;
use App\Entity\Admin\Option;
use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\Reprise;
use App\Entity\References\DocumentOperateur;
use App\Entity\References\Exploitant;
use App\Entity\References\Foret;
use App\Entity\References\TypeOperateur;
use App\Entity\User;
use App\Events\Autorisation\AddRepriseEvent;
use App\Form\Autorisation\RepriseType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\Autorisations\RepriseRepository;
use App\Repository\DocumentOperateurRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\TypeAutorisationRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class RepriseController extends AbstractController
{
    public function __construct(private EventDispatcherInterface $dispatcher,
                                private TranslatorInterface $translator,
                                private AdministrationService $administrationService
    )
    {}


    #[Route('/autorisation/reprises', name: 'app_reprises')]
    public function index(RepriseRepository $repriseRepository,
                          MenuRepository $menus,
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
                $titre = $this->translator->trans("Add an Authorisation");

                $exo = $request->getSession()->get("exercice");
                $exercice = $registry->getRepository(Exercice::class)->find((int) $exo);
                $reprises = $repriseRepository->findBy([
                    'exercice'=>$exercice,
                    'statut'=>true
                ]);

                return $this->render('autorisation/reprise/index.html.twig', [
                   // 'reprises' => $reprises,
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'titre'=>$titre,
                    'liste_parent'=>$permissions
                ]);
            } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/autorisation/ra/{id_reprise?0}', name: 'reprise.edit')]
    public function editReprise(
        Reprise $reprise = null,
        ManagerRegistry $doctrine,
        Request $request,
        RepriseRepository $reprises,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        User $user = null,
        int $id_reprise,
        TypeAutorisationRepository $type_autorisations,
        NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMINISTRATIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $exo = $request->getSession()->get("exercice");
                $exercice = $doctrine->getRepository(Exercice::class)->find((int) $exo);
                $date_creation = new \DateTimeImmutable();
                $code_att = new Attribution();
                $rep = false;
                $new = false;
                $numero_reprise = "";
                $titre = "Modifier la reprise d'activité";
                $reprise = $reprises->find($id_reprise);
                //dd($ddef);
                if(!$reprise){
                    $new = true;
                    $reprise = new Reprise();
                    $titre = "Ajouter une reprise d'activité";

                    $reprise->setCreatedAt($date_creation);
                    $reprise->setCreatedBy($this->getUser());
                    $reprise->setExercice($exercice);
                    $reprise->setStatut(true);
                } else {
                    $code_att = $reprise->getCodeAttribution();
                    $rep = true;
                    if ($reprise->getCodeAttribution()){
                        $numero_reprise = $reprise->getCodeAttribution()->getCodeForet()->getDenomination();
                    }
                }




                $form = $this->createForm(RepriseType::class, $reprise);

                $form->handleRequest($request);

                if ( $form->isSubmitted() && $form->isValid() ){



                    $reprise->setCreatedAt($date_creation);
                    $reprise->setCreatedBy($this->getUser());
                    if ($rep){
                        $reprise->setCodeAttribution($code_att);
                    }


                    $option = $doctrine->getRepository(Option::class)->findBy(['name'=>'autorisations_validation'])[0];

                    if($option->getValue() == "1"){
                        $reprise->setValidationDocument(true);
                    }else{
                        $reprise->setValidationDocument(false);
                    }


                    $manager = $doctrine->getManager();
                    $manager->persist($reprise);
                    $manager->flush();

                    //Crer l'evenement pour modifier la valeur REPRISE dans la table ATTRIBUTION à true
                    $addRepriseEvent = new AddRepriseEvent($reprise);

                    //Dispatcher l'evenement
                    $this->dispatcher->dispatch($addRepriseEvent, AddRepriseEvent::ADD_REPRISE_EVENT);

                    if ($titre = "Modifier la reprise d'activité"){
                        $this->addFlash('success',$this->translator->trans("La reprise a été modifiée avec succès"));
                    } else {
                        $this->addFlash('success',$this->translator->trans("La reprise a été ajoutée avec succès"));
                    }

                    return $this->redirectToRoute("app_reprises");
                } else {
                    return $this->render('autorisation/reprise/add-reprise.html.twig',[
                        'form' =>$form->createView(),
                        'titre'=>$titre,
                        'liste_ddefs' => $reprises->findAll(),
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'groupe'=>$code_groupe,
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user],[],5,0),
                        'liste_parent'=>$permissions,
                        'type_autorisations'=>$type_autorisations->find(1),
                        'reprise'=>$numero_reprise
                    ]);
                }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }

    #[Route('snvlt/docs_op/reprises/{id_attribution}', name: 'docs_op_reprises.list')]
    public function affiche_docs_operateur(
        int $id_attribution,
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
                if($id_attribution){
                    $attribution  = new Attribution();
                    $attribution = $registry->getRepository(Attribution::class)->find($id_attribution);

                    $exploitant = $registry->getRepository(Exploitant::class)->find($attribution->getCodeExploitant()->getId());

                    $typeOperateur = $registry->getRepository(TypeOperateur::class)->find(2);
                    $doc_operateurRepository = $registry->getRepository(DocumentOperateur::class)->findBy(['type_operateur'=>$typeOperateur, 'codeOperateur'=>$exploitant->getId()]);


                    $doc_reprise = $type_autorisations->find(1);
                    $docs_reprise = $doc_reprise->getCodeDocGrille();

                    $liste_docs = array();
                    $recherche_doc = new DocumentOperateur();
                    foreach ($docs_reprise as $doc) {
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
                                'statut' => $recherche_doc[0]->getStatut(), //ID de la grille de légalité
                                'exploitant'=>$exploitant->getRaisonSocialeExploitant()
                            );
                        } else {
                            $liste_docs[] = array(
                                'id' => $doc->getId(),
                                'libelle' => $doc->getLibelleDocument(),
                                'fichier' => '-',
                                'statut' => '-', //ID de la grille de légalité
                                'exploitant'=>$exploitant->getRaisonSocialeExploitant()
                            );
                        }

                        //}

                    }
                    return new JsonResponse($liste_docs);

                } else {
                    $response = false;
                    return new JsonResponse($response);
                }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/docs_exp/reprises/', name: 'docs_reprise.list')]
    public function affiche_docs_reprise(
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


            $doc_reprise = $type_autorisations->find(1);
            $docs_reprise = $doc_reprise->getCodeDocGrille();

            $liste_docs_reprise = array();

            foreach ($docs_reprise as $doc) {
                $liste_docs_reprise[] = array(
                    'id' => $doc->getId(), //ID du document issu de la grille légalité
                    'libelle' => $doc->getLibelleDocument()
                );
            }
            return new JsonResponse($liste_docs_reprise);
        }
    }

    #[Route('snvlt/reprise/suspendre/{id_reprise}/{motif}', name: 'suspendre_reprise')]
    public function suspendre_reprise(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        int $id_reprise,
        string $motif,
        Request $request,
    ){
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $suspendre_reprise = array();
                $reprise = $registry->getRepository(Reprise::class)->find($id_reprise);
                if ($reprise){
                    $reprise->setStatut(false);
                    $description = "La reprise N° ". $reprise->getNumeroAutorisation()." du " .
                        $reprise->getDateAutorisation()->format('d/m/Y').
                        " a été suspendue avec succès par ". $user;
                    $reprise->setMotif($motif);
                    $registry->getManager()->persist($reprise);
                    $registry->getManager()->flush();



                    $suspendre_reprise[] = array(
                        'CODE' => 'SUCCESS'
                    );
                    $this->administrationService->save_action(
                        $user,
                        'REPRISE',
                        "SUSPENSION DE LA REPRISE",
                        new \DateTimeImmutable(),
                        $description
                    );
                } else {
                    $suspendre_reprise[] = array(
                        'CODE' => 'ERROR'
                    );
                }
                return new JsonResponse($suspendre_reprise);
            } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
    #[Route('snvlt/reprise/suspendre', name: 'suspendre_reprise_ajax', methods: ['POST'])]
    public function suspendre_reprise_ajax(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        Request $request,
    ): JsonResponse {
        if (!$request->getSession()->has('user_session') || !$this->getUser()) {
            return new JsonResponse(['CODE' => 'ERROR', 'message' => 'Session expirée.'], 401);
        }
        if (!$this->isGranted('ROLE_MINEF') && !$this->isGranted('ROLE_ADMIN')) {
            return new JsonResponse(['CODE' => 'ERROR', 'message' => 'Accès refusé.'], 403);
        }

        $idReprise = (int) $request->request->get('id_reprise', 0);
        $motif = trim((string) $request->request->get('motif', ''));
        if ($idReprise <= 0 || $motif === '') {
            return new JsonResponse(['CODE' => 'ERROR', 'message' => 'Le motif de suspension est obligatoire.']);
        }

        $user = $userRepository->find($this->getUser());
        $reprise = $registry->getRepository(Reprise::class)->find($idReprise);
        if (!$reprise) {
            return new JsonResponse(['CODE' => 'ERROR', 'message' => 'Reprise introuvable.']);
        }

        $reprise->setStatut(false);
        $reprise->setMotif($motif);
        $registry->getManager()->persist($reprise);
        $registry->getManager()->flush();

        $this->administrationService->save_action(
            $user,
            'REPRISE',
            'SUSPENSION DE LA REPRISE',
            new \DateTimeImmutable(),
            'La reprise N° ' . $reprise->getNumeroAutorisation() . ' du ' .
            ($reprise->getDateAutorisation() ? $reprise->getDateAutorisation()->format('d/m/Y') : '') .
            ' a été suspendue avec succès par ' . $user . '. Motif : ' . $motif
        );

        return new JsonResponse(['CODE' => 'SUCCESS', 'message' => 'Reprise suspendue avec succès.']);
    }

    #[Route('snvlt/reprise/restaure/{id_reprise}', name: 'restaure_reprise')]
    public function restaure_reprise(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        User $user = null,
        int $id_reprise,
        Request $request,
    ){
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $restaure_reprise = array();
                $reprise = $registry->getRepository(Reprise::class)->find($id_reprise);
                if ($reprise){
                    $reprise->setStatut(true);

                    $reprise->setMotif("");
                    $registry->getManager()->persist($reprise);
                    $registry->getManager()->flush();

                    $restaure_reprise[] = array(
                        'CODE' => 'SUCCESS'
                    );
                    $this->administrationService->save_action(
                        $user,
                        'REPRISE',
                        'RESTAURATION REPRISE',
                        new \DateTimeImmutable(),
                        "L'attribution N° ". $reprise->getNumeroAutorisation()." du " .
                        $reprise->getDateAutorisation()->format('d/m/Y').
                        " a été restaurée avec succès par ". $user
                    );
                } else {
                    $restaure_reprise[] = array(
                        'CODE' => 'ERROR'
                    );
                }
                return new JsonResponse($restaure_reprise);
            } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/reprise/getInfosById/{id_reprise}', name: 'get_infos_reprise')]
    public function get_infos_reprise(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        User $user = null,
        int $id_reprise,
        Request $request,
    ){
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $infos = array();
                $reprise = $registry->getRepository(Reprise::class)->find($id_reprise);
                if ($reprise){
                    $infos[] = array(
                        'id' => $reprise->getId(),
                        'numero_autorisation' => $reprise->getNumeroAutorisation(),
                        'date_autorisation' => $reprise->getDateAutorisation()->format('Y-m-d'),
                        'foret'=>$reprise->getCodeAttribution()->getId(),
                        'denomination'=>$reprise->getCodeAttribution()->getCodeForet()->getDenomination(),
                    );
                } else {
                    $infos[] = array(
                        'CODE' => 'ERROR'
                    );
                }
                return new JsonResponse($infos);
            } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
    #[Route('snvlt/reprise/getAllReprises', name: 'getAllreprises')]
    public function getAllreprises(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        User $user = null,
        Request $request,
        RepriseRepository $repriseRepository,
    ): JsonResponse {
        if (!$request->getSession()->has('user_session') || !$this->getUser()) {
            return new JsonResponse(['CODE' => 'ERROR', 'message' => 'Session expirée.'], 401);
        }
        if (!$this->isGranted('ROLE_MINEF') && !$this->isGranted('ROLE_ADMIN')) {
            return new JsonResponse(['CODE' => 'ERROR', 'message' => 'Accès refusé.'], 403);
        }

        $exo = $request->getSession()->get('exercice');
        $exercice = $registry->getRepository(Exercice::class)->find((int) $exo);
        $reprises = $repriseRepository->findBy(['exercice' => $exercice], ['id' => 'DESC']);

        $infos = [];
        foreach ($reprises as $reprise) {
            $attribution = $reprise->getCodeAttribution();
            $foret = $attribution ? $attribution->getCodeForet() : null;
            $exploitant = $attribution ? $attribution->getCodeExploitant() : null;
            $date = $reprise->getDateAutorisation();

            $attributaire = '-';
            if ($exploitant) {
                $attributaire = $exploitant->getSigle() ?: $exploitant->getRaisonSocialeExploitant();
            }

            $infos[] = [
                'id' => $reprise->getId(),
                'numero_autorisation' => $reprise->getNumeroAutorisation(),
                'date_autorisation' => $date ? $date->format('Y-m-d') : '',
                'autorisation' => $reprise->getNumeroAutorisation() . ' du ' . ($date ? $date->format('d/m/Y') : '-'),
                'date_reprise' => $date ? $date->format('d/m/Y') : '-',
                'foret' => $foret ? $foret->getDenomination() : '-',
                'foret_id' => $attribution ? $attribution->getId() : 0,
                'attributaire' => $attributaire,
                'statut' => (bool) $reprise->isStatut(),
                'motif' => $reprise->getMotif() ?? '',
            ];
        }

        return new JsonResponse($infos);
    }

    #[Route('snvlt/reprise/editData/{data}', name: 'json_add_reprise')]
    public function json_add_reprise(
        ManagerRegistry $registry,
        Request $request,
        UserRepository $userRepository,
        User $user = null,
        string $data
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                if ($data){
                    $arraydata = json_decode($data);
                    $response = array();

                    $reprise = $registry->getRepository(Reprise::class)->find($arraydata->id_reprise);
                    if ($reprise){
                        $date_creation = new \DateTimeImmutable();
                        $reprise->setUpdatedAt($date_creation);
                        $reprise->setNumeroAutorisation(str_replace("-", "/", $arraydata->numero_autorisation));
                        $reprise->setDateAutorisation(new \DateTime($arraydata->date_autorisation));

                        if ((int) $arraydata->modif == 1){
                            $foret = $registry->getRepository(Attribution::class)->find((int)$arraydata->foret);
                            //dd($foret);
                            if ($foret){

                                    // Mise à jour de l'attribution'
                                    $ancienne_attr = $reprise->getCodeAttribution();
                                    $ancienne_attr->setStatut(false);
                                    $ancienne_attr->setReprise(false);
                                    $registry->getManager()->persist($ancienne_attr);

                                    // Mise à jour de la forêt precedente
                                    $ancienne_foret = $ancienne_attr->getCodeForet();
                                    $ancienne_foret ->setAttribue(false);
                                    $registry->getManager()->persist($ancienne_foret);

                                    // Mise à jour de la reprise
                                    $reprise->setCodeAttribution($foret);
                                    $registry->getManager()->persist($reprise);

                                    // Mise à jour de la nouvelle attribution
                                    $nvlle_att = $reprise->getCodeAttribution();
                                    $nvlle_att->setStatut(true);
                                    $nvlle_att->setReprise(true);
                                    $registry->getManager()->persist($nvlle_att);

                                    // Mise à jour de la nouvelle forêt
                                    $nouvelle_foret = $nvlle_att->getCodeForet();
                                    $nouvelle_foret ->setAttribue(true);
                                    $registry->getManager()->persist($nouvelle_foret);
                            }
                        }

                        $registry->getManager()->flush();
                        $response = array(
                            'code'=>"success"
                        );
                    } else {
                        $response = array(
                            'code'=>"echec"
                        );
                    }

                } else {
                    $response = array(
                        'code'=>"bad_data"
                    );
                }
                return new JsonResponse($response);
            } else {
                return  $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
}
