<?php

namespace App\Controller\Administration;

use App\Repository\Administration\NotificationRepository;
use App\Repository\Administration\StockDocRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ConnectedUsersController extends AbstractController
{
    #[Route('/administration/connected/users', name: 'app_administration_connected_users')]
    public function index (
                            UserRepository $userRepository,
                            MenuRepository  $menus,
                            MenuPermissionRepository          $permissions,
                            StockDocRepository                $stockDocRepository,
                            GroupeRepository                  $groupeRepository,
                            Request                                 $request,
                            NotificationRepository                  $notification  ): Response
        {
            if (!$request->getSession()->has('user_session') or !$this->getUser()) {
                return $this->redirectToRoute('app_login');
            } else {
                if ($this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMIN')) {
                    $users = $userRepository->findActiveUsers(10);
                    //dd($userRepository->findAll());
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();
                    return $this->render('administration/connected_users/index.html.twig', [
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user],[],5,0),
                        'groupe'=>$code_groupe,
                        'liste_parent'=>$permissions,
                        'users'=>$users,
                        'listeusers'=>$userRepository->findBy([],['last_activity'=>'ASC']),
                    ]);
                } else {
                    return $this->redirectToRoute('app_no_permission_user_active');
                }

            }
        }
    }
