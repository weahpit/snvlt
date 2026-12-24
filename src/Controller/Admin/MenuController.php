<?php

namespace App\Controller\Admin;

use App\Entity\Menu;
use App\Entity\Observateur\Ticket;
use App\Entity\References\Titre;
use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\DrRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\RouterInterface;

class MenuController extends AbstractController
{

    public function __construct(private ManagerRegistry $registry, private RouterInterface $router)
    {
    }

    #[Route('/admin/menu', name: 'app_admin_menu')]
    public function index(
        DrRepository $drs,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        Request $request,
        UserRepository $userRepository,
        NotificationRepository $notification,
        User $user = null
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_SUPER_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
            return $this->render('admin/menu/index.html.twig', [
                'liste_menus'=>$menus->findOnlyParent(),
                'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                "all_menus"=>$menus->findAll(),
                'liste_parent'=>$permissions,
              ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/admin/menu/GetAllMenu', name: 'get_all_menus')]
    public function get_all_menu(
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        Request $request,
        UserRepository $userRepository,
        NotificationRepository $notification
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_SUPER_ADMIN'))
            {
                $reponse = array();
                $les_menus = array();
                try {
                    $listeMenusPrincipaux = $this->registry->getRepository(Menu::class)->findBy(['classname_menu'=>null], ['ordre'=>'ASC']);
                    foreach ($listeMenusPrincipaux as $menu){
                        $nb_elements = $this->registry->getRepository(Menu::class)->count(['parent_menu'=>$menu->getId()]);
                        $elements = $this->registry->getRepository(Menu::class)->findBy(['parent_menu'=>$menu->getId()], ['ordre'=>'ASC']);
                        $data_elts = array();
                        foreach ($elements as $element){
                            $data_elts[] = array(
                                'id'=>$element->getId(),
                                'nom'=>$element->getNomMenu(),
                                'icon'=>$element->getIconMenu(),
                            );
                        }
                        $les_menus[] = array(
                            'id'=>$menu->getId(),
                            'nom'=>$menu->getNomMenu(),
                            'icon'=>$menu->getIconMenu(),
                            'nb_elements'=>$nb_elements,
                            'elements'=>$data_elts,
                            'ordre'=>$menu->getOrdre()
                        );
                        $reponse = array(
                            'code'=>1,
                            'msg'=>'Menus chargés',
                            'data'=>$les_menus
                        );
                    }
                    return  new JsonResponse(json_encode($reponse));
                }catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Erreur <br>'. $throwable->getMessage()
                    );
                    return  new JsonResponse(json_encode($reponse));
                }
            } else {
                $reponse = array(
                    'code'=>0,
                    'msg'=>"Vous n'êtes pas autorisé à gérer ce module !"
                );
                return  new JsonResponse(json_encode($reponse));
            }
        }
    }

    #[Route('/admin/menu/getSingleMenu/{id_menu?0}', name: 'getSingleMenu')]
    public function getSingleMenu(
        Request $request,
        int $id_menu
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_SUPER_ADMIN'))
            {
                $reponse = array();
                try {
                    $menu= $this->registry->getRepository(Menu::class)->find($id_menu);

                    if ($id_menu > 0){
                        if ($menu){
                            $reponse = array(
                                'code'=>1,
                                'msg'=>'Success',
                                'nom_menu'=>$menu->getNomMenu(),
                                'icon_menu'=>$menu->getIconMenu(),
                                'classname_menu'=>$menu->getClassnameMenu(),
                                'parent_menu'=>$menu->getParentMenu(),
                                'ordre_menu'=>$menu->getOrdre(),
                            );
                        } else {
                            $reponse = array(
                                'code'=>0,
                                'msg'=>'Erreur !'
                            );
                        }
                    } else {
                        $reponse = array(
                            'code'=>1,
                            'msg'=>'Success'
                        );
                    }

                    return  new JsonResponse(json_encode($reponse));
                }catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Erreur <br>'. $throwable->getMessage()
                    );
                    return  new JsonResponse(json_encode($reponse));
                }
            } else {
                $reponse = array(
                    'code'=>0,
                    'msg'=>"Vous n'êtes pas autorisé à gérer ce module !"
                );
                return  new JsonResponse(json_encode($reponse));
            }
        }
    }
    #[Route('/admin/menu/getParentMenu', name: 'getParentMenu')]
    public function getParentMenu(
        Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_SUPER_ADMIN'))
            {
                $reponse = array();
                $mes_menus = array();
                try {
                    $menus= $this->registry->getRepository(Menu::class)->findBy(['parent_menu'=>null], ['nom_menu'=>'ASC']);

                  foreach ($menus as $menu){
                      $mes_menus[] = array(
                            'id'=>$menu->getId(),
                            'menu'=>$menu->getNomMenu()
                        );
                    }
                    $reponse = array(
                        'code'=>1,
                        'msg'=>"Succès",
                        'data'=>$mes_menus
                    );
                    return  new JsonResponse(json_encode($reponse));
                }catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Erreur <br>'. $throwable->getMessage()
                    );
                    return  new JsonResponse(json_encode($reponse));
                }
            } else {
                $reponse = array(
                    'code'=>0,
                    'msg'=>"Vous n'êtes pas autorisé à gérer ce module !"
                );
                return  new JsonResponse(json_encode($reponse));
            }
        }
    }

    #[Route('/admin/menu/addSingleMenu/{data?0}', name: 'addSingleMenu')]
    public function addSingleMenu(
        Request $request,
        string $data
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_SUPER_ADMIN'))
            {
                $reponse = array();
                try {
                    $arraydata =  json_decode($data);
                    if ($arraydata){
                        if ($arraydata->id == 0){
                            if($arraydata->nom_menu){
                                $menu = new Menu();
                                if ($arraydata->classname_menu){
                                    $EstUneRoute = $this->checkRouteExists($arraydata->classname_menu, $this->router);
                                    if ($EstUneRoute){
                                        $menu->setClassnameMenu($arraydata->classname_menu);
                                    } else {
                                        $reponse = array(
                                            'code'=>0,
                                            'msg'=>'Le CLASSNAME fournit par le développeur n\'est pas correct !'
                                        );
                                        return  new JsonResponse(json_encode($reponse));
                                    }

                                }
                                if ($arraydata->parent_menu){$menu->setParentMenu($arraydata->parent_menu);}
                                $menu->setIconMenu($arraydata->icon_menu);
                                $menu->setNomMenu($arraydata->nom_menu);

                                $this->registry->getManager()->persist($menu);
                                $this->registry->getManager()->flush();
                                $reponse = array(
                                    'code'=>1,
                                    'msg'=>'Success'
                                );
                            }else{
                                $reponse = array(
                                    'code'=>0,
                                    'msg'=>'Le nom de menu ne peut être NULL'
                                );
                            }

                        } else {
                            $menu = $this->registry->getRepository(Menu::class)->find((int) $arraydata->id);
                            if ($menu){
                                // Enregistre les modifications

                                if ($arraydata->classname_menu){$menu->setClassnameMenu($arraydata->classname_menu);}
                                if ($arraydata->parent_menu){$menu->setParentMenu($arraydata->parent_menu);}
                                $menu->setIconMenu($arraydata->icon_menu);
                                $menu->setNomMenu($arraydata->nom_menu);

                                $this->registry->getManager()->persist($menu);
                                $this->registry->getManager()->flush();
                                $reponse = array(
                                    'code'=>1,
                                    'msg'=>'Success'
                                );
                            }
                        }
                    } else {
                        $reponse = array(
                            'code'=>0,
                            'msg'=>'Erreur !'
                        );
                    }
                    return  new JsonResponse(json_encode($reponse));
                }catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Erreur <br>'. $throwable->getMessage()
                    );
                    return  new JsonResponse(json_encode($reponse));
                }
            } else {
                $reponse = array(
                    'code'=>0,
                    'msg'=>"Vous n'êtes pas autorisé à gérer ce module !"
                );
                return  new JsonResponse(json_encode($reponse));
            }
        }
    }

    #[Route('snvlt/menu/ordreHaut/{id_menu}', name: 'up_ordre_menu')]
    public function up_ordre_titre(
        ManagerRegistry $registry,
        int $id_menu,
        UserRepository $userRepository,
        Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_SUPER_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $response = array();
                $menu = $registry->getRepository(Menu::class)->find($id_menu);
                if ($menu){
                    if (!$menu->getParentMenu()){ // Menu Principal
                        $ordrePrecedent = $registry->getRepository(Menu::class)->findOneBy(['ordre'=>$menu->getOrdre() - 1,'parent_menu'=>null]);
                        if ($ordrePrecedent){
                            $ordrePrecedent->setOrdre($menu->getOrdre());
                            $registry->getManager()->persist($ordrePrecedent);
                        }
                        // Change le numero du menu courant
                        $menu->setOrdre($menu->getOrdre() - 1);
                        $registry->getManager()->persist($menu);
                    } else {
                        $ordrePrecedent = $registry->getRepository(Menu::class)->findOneBy(['ordre'=>$menu->getOrdre() - 1,'parent_menu'=>$menu->getParentMenu()]);
                        if ($ordrePrecedent){
                            $ordrePrecedent->setOrdre($menu->getOrdre());
                            $registry->getManager()->persist($ordrePrecedent);
                        }
                        // Change le numero du menu courant
                        $menu->setOrdre($menu->getOrdre() - 1);
                        $registry->getManager()->persist($menu);
                    }
                    $registry->getManager()->flush();
                    $response = array(
                        'code'=>1,
                        'msg'=>'Succès'
                    );

                } else {
                    $response = array(
                        'code'=>0,
                        'msg'=>'Echec ! Aucun menu sélectionné'
                    );
                }
                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/menu/ordreBas/{id_menu}', name: 'down_ordre_menu')]
    public function down_ordre_titre(
        ManagerRegistry $registry,
        int $id_menu,
        UserRepository $userRepository,
        Request $request
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_SUPER_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $response = array();
                $menu = $registry->getRepository(Menu::class)->find($id_menu);
                if ($menu){
                    if (!$menu->getParentMenu()){ // Menu Principal
                        $ordrePrecedent = $registry->getRepository(Menu::class)->findOneBy(['ordre'=>$menu->getOrdre() + 1,'parent_menu'=>null]);
                        if ($ordrePrecedent){
                            $ordrePrecedent->setOrdre($menu->getOrdre());
                            $registry->getManager()->persist($ordrePrecedent);
                        }
                        // Change le numero du menu courant
                        $menu->setOrdre($menu->getOrdre() + 1);
                        $registry->getManager()->persist($menu);
                    } else {
                        $ordrePrecedent = $registry->getRepository(Menu::class)->findOneBy(['ordre'=>$menu->getOrdre() + 1,'parent_menu'=>$menu->getParentMenu()]);
                        if ($ordrePrecedent){
                            $ordrePrecedent->setOrdre($menu->getOrdre());
                            $registry->getManager()->persist($ordrePrecedent);
                        }
                        // Change le numero du menu courant
                        $menu->setOrdre($menu->getOrdre() + 1);
                        $registry->getManager()->persist($menu);
                    }
                    $registry->getManager()->flush();
                    $response = array(
                        'code'=>1,
                        'msg'=>'Succès'
                    );

                } else {
                    $response = array(
                        'code'=>0,
                        'msg'=>'Echec ! Aucun menu sélectionné'
                    );
                }
                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    public function checkRouteExists($routeName, $router)
    {
        try {
            $router->generate($routeName);
            return true; // La route existe
        } catch (RouteNotFoundException $e) {
            return false; // Route inconnue
        }
    }
}
