<?php

namespace App\Controller\References;


use App\Entity\References\Titre;
use App\Entity\User;
use App\Form\References\TitreType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\CantonnementRepository;
use App\Repository\References\TitreRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class TitreController extends AbstractController
{

    public function __construct(private TranslatorInterface $translator, private ManagerRegistry $rm)
    {

    }

    #[Route('snvlt/titre/All', name: 'ref_titres')]
    public function index(
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        UserRepository $userRepository,
        NotificationRepository $notification,
        TitreRepository $Titres
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMINISTRATIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                return $this->render('references/titre/index.html.twig', [
                    'titres' => $Titres->findBy([], ['ordre'=>'ASC']),
                    'liste_menus'=>$menus->findOnlyParent(),
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'liste_parent'=>$permissions
                ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }



    #[Route('snvlt/ref/titre/data_json', name: 'json_titre')]
    public function json_Titre(TitreRepository $Titres,
                            MenuRepository $menus,
                            MenuPermissionRepository $permissions,
                            GroupeRepository $groupeRepository,
                            UserRepository $userRepository,
                            ManagerRegistry $doctrine,
                            Request $request,
                            NotificationRepository $notificationRepository,
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $response = array();

                $liste_Titres= $Titres->findBy([], ['denomination'=>'ASC']);
                foreach ( $liste_Titres as $Titre){

                    $response[] =  array(
                        'id'=>$Titre->getId(),
                        'libelle'=>$Titre->getLibelle()
                    );

                }


                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/titre/deleteTitre/{id_titre}', name: 'supprime_titre')]
    public function supprime_titre(
                            ManagerRegistry $registry,
                            int $id_titre,
                            UserRepository $userRepository,
                            Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $response = array();

                $titre = $registry->getRepository(Titre::class)->find($id_titre);
                if ($titre){
                    if ($titre->getUsers()->count() > 0){
                        //dd($titre->getUsers()->count());
                        $response = array(
                            'code'=>"HAS_USERS"
                        );
                    } else {
                        // Réorganisation des autres titres
                        $tousLesTitres = $registry->getRepository(Titre::class)->findAll();
                        foreach ($tousLesTitres as $tit){
                            if ($tit->getOrdre() > $titre->getOrdre()){
                                $tit->setOrdre($tit->getOrdre() - 1);
                                $registry->getManager()->persist($tit);
                            }
                        }
                        $registry->getManager()->remove($titre);
                        $registry->getManager()->flush();

                        $response = array(
                            'code'=>"SUCCESS"
                        );

                    }
                } else {
                    $response = array(
                        'code'=>"FAILED"
                    );
                }
                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
 #[Route('snvlt/titre/editTitre/{id_titre}/{libelle}/{ordre}', name: 'edit_titre')]
    public function edit_titre(
                            ManagerRegistry $registry,
                            int $id_titre,
                            string $libelle,
                            int $ordre,
                            UserRepository $userRepository,
                            TitreRepository $titreRepository,
                            Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                try {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();
                    $new = false;
                    $response = array();
                    $nveNumeroOrdre = 0;
                    $allTitres  = $titreRepository->findAll();
                    ;foreach ($allTitres as $allTitre){
                        $nveNumeroOrdre = $nveNumeroOrdre + 1;
                    }

                    if ($id_titre == 0){
                        // Nouvel Ajout
                        $titre = new Titre();
                        $new = true;
                    } else{
                        $titre = $registry->getRepository(Titre::class)->find($id_titre);
                    }

                    $recherche_titre =  $registry->getRepository(Titre::class)->findOneBy(['libelle'=>strtoupper($libelle)]);
                    if ($recherche_titre && $new){
                        $response = array(
                            'code'=>"EXISTS"
                        );
                    } else {
                        $titre->setLibelle(strtoupper($libelle));
                        if ($ordre == 0){
                            $titre->setOrdre($nveNumeroOrdre + 1);
                        } else {
                            $titre->setOrdre($ordre);
                        }

                        $registry->getManager()->persist($titre);
                        $registry->getManager()->flush();

                        //$this->order_all($registry, $userRepository, $request);
                        $response = array(
                            'code'=>"SUCCESS"
                        );
                    }
                } catch (\Throwable $throwable){
                    $response = array(
                        'code'=>$throwable->getMessage()
                    );
                }
                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
    #[Route('snvlt/titre/ordreHaut/{id_titre}', name: 'up_ordre_titre')]
    public function up_ordre_titre(
        ManagerRegistry $registry,
        int $id_titre,
        UserRepository $userRepository,
        Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $response = array();

                $titre = $registry->getRepository(Titre::class)->find($id_titre);
                if ($titre){
                    // Change le numero du titre précédent (REDESCENT)
                    $titrePrecedent = $registry->getRepository(Titre::class)->findOneBy(['ordre'=>$titre->getOrdre() - 1]);
                    if ($titrePrecedent){
                        $titrePrecedent->setOrdre($titre->getOrdre());
                        $registry->getManager()->persist($titrePrecedent);
                    }

                    // Change le numero du titre courant
                    $titre->setOrdre($titre->getOrdre() - 1);
                    $registry->getManager()->persist($titre);

                    $registry->getManager()->flush();
                    $response = array(
                        'code'=>"SUCCESS"
                    );
                } else {
                    $response = array(
                        'code'=>"FAILED"
                    );
                }
                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
    #[Route('snvlt/titre/ordreBas/{id_titre}', name: 'down_ordre_titre')]
        public function down_ordre_titre(
            ManagerRegistry $registry,
            int $id_titre,
            UserRepository $userRepository,
            Request $request
        ): Response
        {
            if(!$request->getSession()->has('user_session') or !$this->getUser()){

                return $this->redirectToRoute('app_login');
            } else {
                if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
                {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();

                    $response = array();

                    $titre = $registry->getRepository(Titre::class)->find($id_titre);
                    if ($titre){
                        // Change le numero du titre suivant (REMONTE)
                        $titresuivant = $registry->getRepository(Titre::class)->findOneBy(['ordre'=>$titre->getOrdre() + 1]);
                        if ($titresuivant){
                            $titresuivant->setOrdre($titre->getOrdre());
                            $registry->getManager()->persist($titresuivant);
                        }

                        // Change le numero du titre courant
                        $titre->setOrdre($titre->getOrdre() + 1);
                        $registry->getManager()->persist($titre);

                        $registry->getManager()->flush();
                        $response = array(
                            'code'=>"SUCCESS"
                        );
                    } else {
                        $response = array(
                            'code'=>"FAILED"
                        );
                    }
                    return  new  JsonResponse(json_encode($response));

                } else {
                    return $this->redirectToRoute('app_no_permission_user_active');
                }
            }
        }

    #[Route('snvlt/titre/getAllTitres', name: 'get_all_titres')]
    public function get_all_titres(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $response = array();

                $titres = $registry->getRepository(Titre::class)->findAll();

                foreach ($titres as $titre){
                    $response[] = array(
                        'ordre'=>$titre->getOrdre(),
                        'id_titre'=>$titre->getId(),
                        'libelle'=>$titre->getLibelle()

                    );
                }
                sort($response);
                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/titre/OrderAll', name: 'order_all')]
    public function order_all(
        ManagerRegistry $registry,
        UserRepository $userRepository,
        Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $response = array();
                try {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();



                    $titres = $registry->getRepository(Titre::class)->findBy([], ['ordre'=>'ASC']);
                    $i = 0;
                    foreach ($titres as $titre){
                        $i = $i+ 1;
                        $titre->setOrdre($i);
                        $registry->getManager()->persist($titre);
                    }
                    $registry->getManager()->flush();

                    $response = array(
                        'code'=>"SUCCESS"
                    );
                } catch (\Throwable $throwable ){
                    $response = array(
                        'code'=>$throwable->getMessage()
                    );
                }


                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/titre/afficheTitre/{id_titre}', name: 'affiche_titre')]
    public function affiche_titre(
        ManagerRegistry $registry,
        int $id_titre,
        UserRepository $userRepository,
        Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $response = array();

                $titre = $registry->getRepository(Titre::class)->find($id_titre);
                if ($titre){
                    $response = array(
                        'code'=>"SUCCESS",
                        'id_titre'=>$titre->getId(),
                        'libelle'=>$titre->getLibelle(),
                        'ordre'=>$titre->getOrdre(),
                    );
                } else {
                    $response = array(
                        'code'=>"FAILED"
                    );
                }
                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    function retirerOrdre(int $ordre)
    {
         $tousLesTitres =  $this->rm->getRepository(Titre::class)->findAll();
         foreach ($tousLesTitres as $titre){
             if ($titre->getOrdre() >= $ordre){
                 $titre->setOrdre($ordre + 1);
                 $this->rm->getManager()->persist($titre);
             }
         }
        $this->rm->getManager()->flush();
    }
}
