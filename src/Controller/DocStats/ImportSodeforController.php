<?php

namespace App\Controller\DocStats;

use App\Entity\References\Foret;
use App\Entity\References\TypeForet;
use App\Entity\References\Usine;
use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\DocStats\Entetes\DocumentbrhRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ImportSodeforController extends AbstractController
{
    #[Route('/doc/stats/import/sodefor', name: 'import_sodefor')]
    public function index(
      Request $request,
      MenuRepository $menus,
      MenuPermissionRepository $permissions,
      GroupeRepository $groupeRepository,
      UserRepository $userRepository,
      User $user = null,
      NotificationRepository $notification,
      DocumentbrhRepository $docs_brh,
      ManagerRegistry $registry): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or
                $this->isGranted('ROLE_INDUSTRIEL') or
                $this->isGranted('ROLE_ADMINISTRATIF') or
                $this->isGranted('ROLE_MINEF') or
                $this->isGranted('ROLE_ADMIN') or
                $this->isGranted('ROLE_DPIF_SAISIE') )
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

        return $this->render('doc_stats/import_sodefor/index.html.twig', [
            'liste_menus'=>$menus->findOnlyParent(),
            "all_menus"=>$menus->findAll(),
            'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
            'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
            'groupe'=>$code_groupe,
            'liste_parent'=>$permissions,
            'usines_dest'=>$registry->getRepository(Usine::class)->findOnlyManager(),
            'liste_forets'=>$registry->getRepository(Foret::class)->findBy(['code_type_foret'=>$registry->getRepository(TypeForet::class)->find(1)], ['numero_foret'=>'ASC']),
        ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
}
