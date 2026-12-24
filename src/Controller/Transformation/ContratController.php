<?php

namespace App\Controller\Transformation;


use App\Controller\Services\AdministrationService;
use App\Controller\Services\Utils;
use App\Entity\Admin\Exercice;
use App\Entity\References\Essence;
use App\Entity\References\Pays;
use App\Entity\References\TypeTransformation;
use App\Entity\References\Usine;
use App\Entity\Transformation\Contrat;
use App\Entity\Transformation\TypeContrat;
use App\Entity\User;
use App\Form\Transformation\ContratType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\EssenceRepository;
use App\Repository\References\PaysRepository;
use App\Repository\Transformation\ContratRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class ContratController extends AbstractController
{
    public function __construct(private TranslatorInterface $translator,
                                private AdministrationService $administrationService,
                                private Utils $utils
    )
    {
    }

    #[Route('/transformation/contrat', name: 'app_transformation_contrat')]
    public function index(ManagerRegistry $registry,
                          ContratRepository $contratRepository,
                          Request $request,
                          MenuPermissionRepository $permissions,
                          MenuRepository $menus,
                          GroupeRepository $groupeRepository,
                          UserRepository $userRepository,
                          User $user = null,
                          NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $date_du_jour = new \DateTimeImmutable();

                return $this->render('transformation/contrat/index.html.twig', [
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'contrats'=>$contratRepository->findBy(['code_usine'=>$user->getCodeindustriel()]),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'liste_parent'=>$permissions,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'groupe'=>$code_groupe,
                    'usines'=>$registry->getRepository(Usine::class)->findBy([], ['sigle'=>'ASC']),
                    'types_contrats'=>$registry->getRepository(TypeContrat::class)->findAll()
                ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/ref/edit/contrat/{id_contrat?0}', name: 'contrat.edit')]
    public function edit_Contrat(
        Contrat $contrat = null,
        ManagerRegistry $doctrine,
        Request $request,
        ContratRepository $contrats,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        User $user = null,
        int $id_contrat,
        NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $date_creation = new \DateTimeImmutable();

                $titre = $this->translator->trans("Edit Contract");
                $contrat = $contrats->find($id_contrat);
                //dd($contrat);
                if(!$contrat){
                    $new = true;
                    $contrat = new Contrat();
                    $titre = $this->translator->trans("Add Contract");

                    $contrat->setCreatedAt($date_creation);
                    $contrat->setCreatedBy($this->getUser());
                } else {
                    $contrat->setUpdatedAt($date_creation);
                    $contrat->setUpdatedBy($this->getUser());
                }

                $session = $request->getSession();

                $form = $this->createForm(ContratType::class, $contrat);

                $form->handleRequest($request);

                if ( $form->isSubmitted() && $form->isValid() ){

                    $contrat->setCodeUsine($user->getCodeindustriel());
                    $contrat->setExercice($this->administrationService->getAnnee());
                    $contrat->setCloture(false);


                    $manager = $doctrine->getManager();
                    $manager->persist($contrat);
                    $manager->flush();

                    $this->addFlash('success',"Le Contrat a été mis à jour avec succès");
                    return $this->redirectToRoute("app_transformation_contrat");
                } else {
                    return $this->render('transformation/contrat/add-contrat.html.twig',[
                        'form' =>$form->createView(),
                        'titre'=>$titre,
                        'liste_contrats' => $contrats->findAll(),
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'groupe'=>$code_groupe,
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user],[],5,0),
                        'liste_parent'=>$permissions
                    ]);
                }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }

    #[Route('/snvlt/liste_contrats/{id_usine}', name: 'liste_contrats')]
    public function liste_contrats(ManagerRegistry $registry,
                          ContratRepository $contratRepository,
                          Request $request,
                          int $id_usine): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $reponse = array();
                $my_cnt  = array();


                try {
                    $usine = $registry->getRepository(Usine::class)->find($id_usine);
                    if($usine){
                        $contrats = $contratRepository->findBy(['code_usine'=>$usine]);
                        foreach($contrats as $contrat){
                            $essences_array  = array();
                            $essences = $contrat->getEssence();
                            foreach ($essences as $essence){
                                $essences_array[] = array(
                                    'ess'=>$essence->getNomVernaculaire()
                                );
                            }

                            $my_cnt[] = array(
                                'id_contrat'=> $contrat->getId(),
                                'numero_contrat'=>$contrat->getNumeroContrat(),
                                'pays'=>$contrat->getPays()->getDenomination(),
                                'client'=>$contrat->getRaisonSocialeClt(),
                                'personne'=>$contrat->getPersonneResource(),
                                'email'=>$contrat->getEmailPersonneRessource(),
                                'contact'=>$contrat->getRaisonSocialeClt(),
                                'destination'=>$contrat->getDestinationColis(),
                                'volume_demande'=>$contrat->getVolumeDemande(),
                                'type_transfo'=>$contrat->getTypeTransfo()? $contrat->getTypeTransfo()->getLibelle():"",
                                'essence'=>$essences_array
                            );
                        }
                        $reponse = array(
                            'code'=>1,
                            'msg'=>'Succès',
                            'data'=>$my_cnt
                        );
                    } else {
                        $reponse = array(
                            'code'=>0,
                            'msg'=>'Erreur ! <br> Merci de sélectionner l\'usine',
                            'data'=>$my_cnt
                        );
                    }

                } catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Erreur ! <br> '. $throwable->getMessage()
                    );
                }
                return new JsonResponse(json_encode($reponse));
            } else {
                $reponse = array(
                    'code'=>0,
                    'msg'=>'Erreur 302 ! <br>Vous n\'avez aucun droit pour exécuter cette routine'
                );
                return new JsonResponse(json_encode($reponse));
            }
        }
    }

    #[Route('/transformation/my_contracts/{id_usine?0}', name: 'my_contracts')]
    public function my_contracts(
                          ManagerRegistry $registry,
                          ContratRepository $contratRepository,
                          Request $request,
                           int $id_usine): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {

                $my_cnt  = array();

                $usine = $registry->getRepository(Usine::class)->find($id_usine);
                if ($usine){
                    $contrats = $contratRepository->findBy(['code_usine'=>$usine, 'cloture'=>false]);
                    foreach($contrats as $contrat){
                        $my_cnt[] = array(
                            'numero_contrat'=>$contrat->getNumeroContrat(),
                            'id_contrat'=> $contrat->getId(),
                            'pays'=>$contrat->getPays()->getDenomination()
                        );
                    }
                }
                sort($my_cnt);
                return  new JsonResponse(json_encode($my_cnt));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
    #[Route('transformation/ContractById/{id_usine}', name: 'ContractsById')]
    public function ContractsById(ManagerRegistry $registry,
                          ContratRepository $contratRepository,
                          Request $request,
                          MenuPermissionRepository $permissions,
                          MenuRepository $menus,
                          GroupeRepository $groupeRepository,
                          UserRepository $userRepository,
                          User $user = null,
                          int $id_usine,
                          NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if (
                $this->isGranted('ROLE_INDUSTRIEL') or
                $this->isGranted('ROLE_MINEF') or
                $this->isGranted('ROLE_ADMIN')
            )
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $usine = $registry->getRepository(Usine::class)->find($id_usine);
                $my_cnt  = array();

                if ($usine){
                    $contrats = $contratRepository->findBy(['code_usine'=>$usine], ['numero_contrat'=>'ASC']);
                    foreach($contrats as $contrat){
                        $my_cnt[] = array(
                            'id_contrat'=> $contrat->getId(),
                            'numero_contrat'=>$contrat->getNumeroContrat(),
                            'pays'=>$contrat->getPays()->getDenomination()
                        );
                    }
                }



                return  new JsonResponse(json_encode($my_cnt));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/contrat/search/{id_contrat}', name: 'single_contrat')]
    public function single_contrat(
                                ManagerRegistry $registry,
                                 Request $request,
                                 int $id_contrat): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF')  or $this->isGranted('ROLE_ADMIN') )
            {

                $reponse  = array();
                try {
                    $contrat = $registry->getRepository(Contrat::class)->find($id_contrat);
                    if ($contrat){
                        $reponse = array(
                            'code'=>1,
                            'msg'=>'Success',
                            'client'=> $contrat->getRaisonSocialeClt(),
                            'contact'=>$contrat->getContactPersonneRessource(),
                            'pays'=>$contrat->getPays()->getDenomination(),
                            'lead'=>$contrat->getPersonneResource()
                        );
                    }
                } catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Error<br>'. $throwable->getMessage()
                    );
                }

                return  new JsonResponse(json_encode($reponse));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/species/liste/contract/{id_contract}', name: 'essences_contract.json')]
    public function essences_contract_Json(
            ContratRepository $contratRepository,
            Request $request,
            int $id_contract,
            UserRepository $userRepository,
            User $user = null
        ): Response
        {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMINISTRATIF'))
            {
                $user = $userRepository->find($this->getUser());

                $essences = array();
                $mon_contrat = $contratRepository->find($id_contract);
                if ($mon_contrat){
                    $mes_essences = $mon_contrat->getEssence();
					if ($mes_essences){
						foreach ($mes_essences as $essence){
							$essences[] = array(
								'nom_vernaculaire'=>$essence->getNomVernaculaire(),
                                'essence_id'=>$essence->getId(),
								'code_essence'=>$essence->getNumeroEssence(),
								'dm'=>$essence->getDmMinima()
							);
						}
					}
                }
                return  new JsonResponse(json_encode($essences));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
   }

   #[Route('/snvlt/getPays', name: 'get_pays.json')]
    public function get_pays(
            PaysRepository $paysRepository,
            Request $request,
            UserRepository $userRepository,
        ): Response
        {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMINISTRATIF'))
            {
                $user = $userRepository->find($this->getUser());

                $reponse = array();
                $liste_pays = $paysRepository->findAll();
						foreach ($liste_pays as $pays){
                            $reponse[] = array(
								'pays'=>$pays->getDenomination(),
                                'id'=>$pays->getId()
							);
						}
                        sort($reponse);
                return  new JsonResponse(json_encode($reponse));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
   }

   #[Route('snvlt/save_contrat/{data}', name: 'save_contrat')]
    public function save_contrat(
            Request $request,
            ManagerRegistry $registry,
            string $data,
            UserRepository $userRepository,
        ): Response
        {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMINISTRATIF'))
            {
                $reponse = array();
                try {
                    $user = $userRepository->find($this->getUser());
                    if ($data){
                        $array_data = json_decode($data);
                        //dd($array_data->essences);

                        $id_usine = (int) $array_data->id_usine;
                        $id_transfo= (int) $array_data->typeTransfo;
                        $id_pays= (int) $array_data->pays;
                        $id_type_contrat= (int) $array_data->typeContrat;

                        $usine = $registry->getRepository(Usine::class)->find($id_usine);
                        $transfo = $registry->getRepository(TypeTransformation::class)->find($id_transfo);
                        $pays = $registry->getRepository(Pays::class)->find($id_pays);
                        $typeContrat = $registry->getRepository(TypeContrat::class)->find($id_type_contrat);

                        if ($usine && $transfo && $pays && $typeContrat){
                            $exo = $request->getSession()->get("exercice");
                            $exercice = $registry->getRepository(Exercice::class)->find($exo);
                            //dd((int) $array_data->id_contrat);
                            if ((int) $array_data->id_contrat == 0){
                                $contrat = new Contrat(); // Ajout du contrat
                            } else {
                                $contrat = $registry->getRepository(Contrat::class)->find((int) $array_data->id_contrat);
                            }


                            $contrat->setCodeUsine($usine);
                            $contrat->setTypeTransfo($transfo);

                            foreach ($array_data->essences as $valeur){
                                $essence = $registry->getRepository(Essence::class)->find((int) $valeur);
                                if ($essence){
                                    $contrat->addEssence($essence);
                                }
                            }

                            $contrat->setNumeroContrat(strtoupper($array_data->numeroContrat));
                            $contrat->setTypeContrat($typeContrat);
                            $contrat->setDateContrat(new \DateTime($array_data->dateContrat));

                            $contrat->setRaisonSocialeClt(strtoupper($array_data->client));
                            $contrat->setPays($pays);
                            $contrat->setVille(strtoupper($array_data->ville));
                            $contrat->setPersonneResource(strtoupper($array_data->personneRessource));
                            $contrat->setEmailPersonneRessource($array_data->email);
                            $contrat->setContactPersonneRessource(strtoupper($array_data->contact));
                            $contrat->setDestinationColis(strtoupper($array_data->destination));
                            $contrat->setConditions($array_data->conditions);
                            $contrat->setCloture(false);
                            $contrat->setCreatedAt(new \DateTimeImmutable());
                            $contrat->setCreatedBy(strtoupper($user));
                            $contrat->setExercice($exercice);

                            $registry->getManager()->persist($contrat);
                            $registry->getManager()->flush();
                            $reponse = array(
                                'code'=>1,
                                'msg'=>"Contrat enregistré avec succès !"
                            );
                        } else {
                            $reponse = array(
                                'code'=>0,
                                'msg'=>"Usine ou type transformation non sélectionné !"
                            );
                        }

                    } else {
                        $reponse = array(
                            'code'=>0,
                            'msg'=>"Données incorrectes !"
                        );
                    }

                } catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>"Erreur système ! <br>". $throwable->getMessage()
                    );
                }
                return  new JsonResponse(json_encode($reponse));
            } else {
                $reponse = array(
                    'code'=>0,
                    'msg'=>"Vous n'avez pas de permissions pour accéder à cette routine !"
                );
                return  new JsonResponse(json_encode($reponse));
            }
        }
   }

   #[Route('snvlt/get_contrat/{id_contrat}', name: 'get_contrat')]
    public function get_contrat(
            Request $request,
            ManagerRegistry $registry,
            int $id_contrat,
            UserRepository $userRepository,
        ): Response
        {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMINISTRATIF'))
            {
                $reponse = array();
                try {
                    $user = $userRepository->find($this->getUser());
                    $contrat = $registry->getRepository(Contrat::class)->find($id_contrat);
                    if ($contrat){
                        $essences_array = array();
                        foreach ($contrat->getEssence() as $essence) {
                            $essences_array[] = array('id_essence'=>$essence->getId());
                        }
                            $reponse = array(
                                'code'=>1,
                                'msg'=>"Succès !",
                                'id_contrat'=>$contrat->getId(),
                                'numero_contrat'=>$contrat->getNumeroContrat(),
                                'type_contrat'=>$contrat->getTypeContrat()? $contrat->getTypeContrat()->getId() : 0,
                                'date_contrat'=>$contrat->getDateContrat()->format("Y-m-d"),
                                'client'=>$contrat->getRaisonSocialeClt(),
                                'pays'=>$contrat->getPays()? $contrat->getPays()->getId() : 0,
                                'ville'=>$contrat->getVille(),
                                'destination'=>$contrat->getDestinationColis(),
                                'personne_ressource'=>$contrat->getPersonneResource(),
                                'email'=>$contrat->getEmailPersonneRessource(),
                                'mobile'=>$contrat->getContactPersonneRessource(),
                                'type_transfo'=>$contrat->getTypeTransfo()?$contrat->getTypeTransfo()->getId() : 0,
                                'liste_essences'=>$essences_array,
                                'conditions'=>$contrat->getConditions()
                            );
                        } else {
                        $reponse = array(
                            'code'=>0,
                            'msg'=>"Aucun contrat trouvé !"
                        );
                    }

                } catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>"Erreur système ! <br>". $throwable->getMessage()
                    );
                }
                return  new JsonResponse(json_encode($reponse));
            } else {
                $reponse = array(
                    'code'=>0,
                    'msg'=>"Vous n'avez pas de permissions pour accéder à cette routine !"
                );
                return  new JsonResponse(json_encode($reponse));
            }
        }
   }
}
