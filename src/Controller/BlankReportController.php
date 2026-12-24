<?php

namespace App\Controller;

use App\Repository\Administration\NotificationRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BlankReportController extends AbstractController
{
    #[Route('/report/error', name: 'app_blank_report')]
    public function index(
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        ManagerRegistry $doctrine,
        Request $request,
        UserRepository $userRepository,
        NotificationRepository $notification
    ): Response
    {
        $user = $userRepository->find($this->getUser());
        $code_groupe = $user->getCodeGroupe()->getId();
        return $this->render('blank_report/index.html.twig', [
            'liste_menus'=>$menus->findOnlyParent(),
            "all_menus"=>$menus->findAll(),
            'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
            'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
            'liste_parent'=>$permissions
        ]);
    }
}
