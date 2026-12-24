<?php

namespace App\Controller;


use App\Entity\Groupe;
use App\Entity\Menu;
use App\Entity\MenuPermission;
use App\Entity\Permission;
use App\Entity\References\TypeOperateur;
use App\Entity\User;
use App\Form\GroupeType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\PermissionRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Util\Json;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Encoder\JsonDecode;
use Symfony\Contracts\Translation\TranslatorInterface;

class GroupeController extends AbstractController
{

    public function __construct(private TranslatorInterface $translator, private  ManagerRegistry $registry)
    {

    }

    #[Route('snvlt/admin/security/gr_rules', name: 'ref_groupes')]
    public function listing(GroupeRepository $groupes,
    MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        MenuRepository $menuRepository,
        Groupe $groupe = null,
        Groupe $groupe_encours = null,
        UserRepository $userRepository,
        NotificationRepository $notification,
        ManagerRegistry $doctrine,
        Request $request,
        User $user = null,
        ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

            $titre = $this->translator->trans("Edit Group");

                return $this->render('administration/groupe/index.html.twig', [
                    'ref_groupes' => $groupeRepository->findWithoutAucun(),
                    'all_groupes' => $groupeRepository->findAll(),
                    'menu_groupe'=>$menuRepository,
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'titre'=>$titre,
                    'liste_parent'=>$permissions,
                ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }

    #[Route('snvlt/admin/security/gr_rules/add/{id_groupe?99999}', name: 'group.add')]
    public function editGroups(
        ManagerRegistry $doctrine,
        Request $request,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        GroupeRepository $groupeRepository,
        int $id_groupe,
        NotificationRepository $notification): Response
    {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $doctrine->getRepository(User::class)->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $date_creation = new \DateTimeImmutable();

                $titre =  $this->translator->trans("Modifier un groupe");
                $groupe = $groupeRepository->find($id_groupe);

                $new = false;

                if(!$groupe){
                    $new = true;
                    $groupe = new Groupe();
                    $titre = $this->translator->trans("Ajouter un groupe");

                }




                    $form = $this->createForm(GroupeType::class, $groupe);

                    $form->handleRequest($request);

                    if ( $form->isSubmitted() && $form->isValid() ){

                        $groupe->setParentGroupe(0);
                        $groupe->setNomGroupe(strtoupper($form->getData('nom_groupe')));
                        $groupe->setUpdatedAt($date_creation);
                        $groupe->setUpdatedBy($this->getUser());
                        $groupe->setGroupeSystem(true);
                        $manager = $doctrine->getManager();
                        $manager->persist($groupe);
                        $manager->flush();



                        if ($new){
                            $this->addFlash('success',$this->translator->trans("Le groupe a été créé avec succès"));
                        } else {
                            $this->addFlash('success',$this->translator->trans("Le groupe a été mis à jour avec succès"));
                        }

                        return $this->redirectToRoute("ref_groupes");
                    } else {
                        return $this->render('administration/groupe/add.html.twig',[
                            'form' =>$form->createView(),
                            'titre'=>$titre,
                            'liste_menus'=>$menus->findOnlyParent(),
                            "all_menus"=>$menus->findAll(),
                            'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                            'groupe'=>$code_groupe,
                            'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                            'liste_parent'=>$permissions
                        ]);
                    }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

    #[Route('snvlt/admin/security/gr_rules/edit_permissions/{id_groupe?99999}', name: 'group.edit_permissions')]
    public function editGroupsPermissions(
        ManagerRegistry $doctrine,
        Request $request,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        GroupeRepository $groupeRepository,
        int $id_groupe,
        NotificationRepository $notification): Response
    {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $doctrine->getRepository(User::class)->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $groupe = $doctrine->getRepository(Groupe::class)->find($id_groupe);
                //dd($permissions->findMenuByGroupeAndMenu(1,43));
                    return $this->render('administration/groupe/edit_permissions.html.twig',[
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'groupe_selected'=>$groupe,
                        'groupe'=>$code_groupe,
                        'menu_groupe'=>$menus,
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                        'liste_parent'=>$permissions
                    ]);
                } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

    #[Route('/snvlt/ref/show_menu_parent', name: 'ref_groupe_menu_parent')]
    public function affiche_parent_menu(MenuRepository $doctrine): Response
    {
        $liste_parent = $doctrine->findOnlyParent();
        $MenuParentArray= array();

        foreach ($liste_parent as $parent){

                $MenuParentArray[] = array(
                    'id' => $parent->getId(),
                    'nom_menu' => $parent->getNomMenu(),
                    'classname_menyu' => $parent->getClassnameMenu(),
                    'icon_menu' => $parent->getIconMenu(),
                    'parent_menu' => $parent->getParentMenu()
                );

            }


        return new JsonResponse(json_encode($MenuParentArray));
    }

    #[Route('/snvlt/ref/show_menu/{id_groupe?0}', name: 'ref_groupe_show_menu')]
    public function affiche(MenuPermissionRepository $doctrine, $id_groupe): Response
    {


            $menus = $doctrine->showMenuByGroupe($id_groupe);

        $response = array();
        foreach ($menus as $menu) {
            $response[] = array(
                'id' => $menu->getIdPermission(),
                'nommenu' => $menu->getNomMenu(),
                'classname_menyu' => $menu->getClassnameMenu(),
                'code_groupe' => $menu->getCodeGroupe(),
                'icon_menu' => $menu->getIconMenu(),
                'parent_menu' => $menu->getParentMenu()
            );
        }

        return new JsonResponse(json_encode($response));
    }

    #[Route('/snvlt/ref/show_groupes', name: 'ref_groupe_show_all')]
    public function affiche_groupes(GroupeRepository $groupes, MenuRepository $menuRepository): Response
    {
        $groupes_list = $groupes->findBy(['groupe_system'=>true]);
        $response = array();

        foreach ($groupes_list as $groupe) {
            $AvailableMenuArray = array();
            $menuDispo = $menuRepository->findNotInPermissionAndByGroupe($groupe->getId());

            foreach ($menuDispo as $menu){

                $AvailableMenuArray[] = array(
                    'id_menu'=>$menu->getId(),
                    'nom_menu'=>$menu->getNomMenu(),
                    'icon_menu'=>$menu->getIconMenu()
                );
            }

            $response[] = array(
                'nom_groupe' => $groupe->getNomGroupe(),
                'id' => $groupe->getId(),
                'nb_users'=> $groupe->getUsers()->count(),
                'data'=>$AvailableMenuArray
            );
        }
        sort($response);
        return new JsonResponse(json_encode($response));
    }


    #[Route('/snvlt/ref/p_menu/{id_groupe}/{liste}', name: 'ref_groupe_persist_menu')]
    public function addPermission(
                                  $id_groupe,
                                  $liste,
                                  Request $request,
                                  GroupeRepository $groupeRepository,
                                  MenuRepository $menuRepository,
    ): Response
    {
        $reponse = array();
        try {
            if (!$request->getSession()->has('user_session') or !$this->getUser()) {
                return $this->redirectToRoute('app_login');
            } else {

                if ($this->isGranted('ROLE_MINEF') or
                    $this->isGranted('ROLE_ADMIN')) {


                    $groupe = $groupeRepository->find($id_groupe);
                    $listemenus = explode(",", $liste);
                    if ($groupe and $listemenus) {
                        foreach ($listemenus as $item){
                            $menu = $menuRepository->find((int) $item);
                            if ($menu){
                                $menuPermission = new Permission();
                                $menuPermission->setCodeGroupe($groupe);
                                $menuPermission->setCodeMenu($menu);
                                $date_en_cours = new \DateTime();

                                $menuPermission->setCreatedAt($date_en_cours);
                                $menuPermission->setCreatedBy($request->getUser());

                                $this->registry->getManager()->persist($menuPermission);
                            }
                        }

                        $this->registry->getManager()->flush();
                        $reponse = array(
                            'msg' => 'Element ajouté avec succès',
                            'code' => 1
                        );
                    } else {
                        $reponse = array(
                            'msg' => 'Aucun groupe sélectionné ou Erreur interne !',
                            'code' => 0
                        );
                    }

                } else {
                    $reponse = array(
                        'msg' => 'Vous n\'êtes pas autorisés à effectuer cette opération !',
                        'code' => 0
                    );
                }
            }

        } catch (\Throwable $throwable){
            $reponse = array(
                'msg'=>'Erreur ! La permission ne peut être crée ! => ' . $throwable->getMessage(),
                'code'=>0
            );
        }
        return new JsonResponse(json_encode($reponse));
    }

    #[Route('/snvlt/ref/r_menu/{id_permission}', name: 'ref_groupe_remove_menu')]
    public function remPermission(
                                  $id_permission,
                                  Request $request,
                                  PermissionRepository $permissionRepository,
                                  MenuRepository $menuRepository,
                                  Groupe $groupe = null,
                                  Menu $menu = null,
    ): Response
    {
        $reponse = array();
        try {
            if (!$request->getSession()->has('user_session') or !$this->getUser()) {
                return $this->redirectToRoute('app_login');
            } else {
                if ($this->isGranted('ROLE_MINEF') or
                    $this->isGranted('ROLE_ADMIN')) {

                    $menuPermission = $permissionRepository->find($id_permission);

                    $this->registry->getManager()->remove($menuPermission);
                    $this->registry->getManager()->flush();
                    $reponse = array(
                        'msg'=>'Element retiré avec succès',
                        'code'=>1
                    );
                } else {
                    $reponse = array(
                        'msg' => 'Vous n\'êtes pas autorisés à effectuer cette opération !',
                        'code' => 0
                    );
                }
            }
        }catch (\Throwable $throwable){
            $reponse = array(
                'msg'=>'Erreur ! Cet élément ne peut être supprimé ! ' . $throwable->getMessage(),
                'code'=>0
            );
        }
        return new JsonResponse(json_encode($reponse));
    }


    #[Route('/snvlt/ref/show_menu/liste/', name: 'menus')]
    public function menus(MenuRepository $menuRepo): Response
    {


        $menus = $menuRepo->findOnlyParent();

        $response = array();
        foreach ($menus as $menu) {
            $response[] = array(
                'id' => $menu->getId(),
                'nom_menu' => $menu->getNomMenu(),
                'classname_menyu' => $menu->getClassnameMenu(),
                'icon_menu' => $menu->getIconMenu()
            );
        }

        return new JsonResponse(json_encode($response));
    }

    #[Route('/snvlt/ref/showAvailableMenuByGroup/{id_group}', name: 'availaible_menus')]
    public function availaible_menus(MenuRepository $menuRepository, $id_group): Response
    {

        $AvailableMenuArray = array();
        $groupe = $this->registry->getRepository(Groupe::class)->find($id_group);
        if ($groupe){
            // Recherche des menus disponible
            $menuDispo = $menuRepository->findNotInPermissionAndByGroupe($id_group);

            foreach ($menuDispo as $menu){

                $AvailableMenuArray[] = array(
                    'id_menu'=>$menu->getId(),
                    'nom_menu'=>$menu->getNomMenu(),
                    'icon_menu'=>$menu->getIconMenu(),
                );
            }
        }

        return new JsonResponse(json_encode($AvailableMenuArray));
    }

    #[Route('/snvlt/ref/getTypeOp', name: 'get_type_op')]
    public function get_type_op(): Response
    {

        $reponse= array();
        $operateurs = $this->registry->getRepository(TypeOperateur::class)->findBy([], ['libelle_operateur'=>'ASC']);
            foreach ($operateurs as $operateur){
                $reponse[] = array(
                    'id_op'=>$operateur->getId(),
                    'libelle'=>$operateur->getLibelleOperateur()
                );
            }

        return new JsonResponse(json_encode($reponse));
    }

    #[Route('/snvlt/ref/getSingleGroup/{id_groupe}', name: 'getSingleGroup')]
    public function getSingleGroup(int $id_groupe, Request $request): Response
    {
        $reponse = array();
        try {
            if (!$request->getSession()->has('user_session') or !$this->getUser()) {
                return $this->redirectToRoute('app_login');
            } else {
                if ($this->isGranted('ROLE_MINEF') or
                    $this->isGranted('ROLE_ADMIN')) {
                    $groupe = $this->registry->getRepository(Groupe::class)->find($id_groupe);
                    $reponse = array(
                        'id_op' => $groupe->getId(),
                        'libelle' => $groupe->getNomGroupe(),
                        'code_operateur' => $groupe->getEnRelationAvec() ? $groupe->getEnRelationAvec()->getId() : 0,
                    );
                } else {
                    $reponse = array(
                        'msg'=>'Vous n\'avez pas accès à cette ressource',
                        'code'=>0
                    );
                }
            }

        } catch (\Throwable $throwable){
            $reponse = array(
                'msg'=>'Erreur ! ' . $throwable->getMessage(),
                'code'=>0
            );
        }
        return new JsonResponse(json_encode($reponse));
    }

    #[Route('/snvlt/ref/AddOrEditSingleGroup/{id_groupe}/{nom_groupe}/{operateur}/{groupe_heritage}', name: 'addOrEditSingleGroup')]
    public function addOrEditSingleGroup(
        int $id_groupe,
        string $nom_groupe,
        int $operateur,
        int $groupe_heritage,
        Request $request
    ): Response
    {
        $reponse = array();
        try {
            if (!$request->getSession()->has('user_session') or !$this->getUser()) {
                return $this->redirectToRoute('app_login');
            } else {
                if ($this->isGranted('ROLE_MINEF') or
                    $this->isGranted('ROLE_ADMIN')) {

                        if ($id_groupe == 0){
                            $groupe = new Groupe();
                        } else {
                            $groupe = $this->registry->getRepository(Groupe::class)->find($id_groupe);
                        }

                        $Operateur = $this->registry->getRepository(TypeOperateur::class)->find($operateur);
                        if ($Operateur){
                            $groupe->setGroupeSystem(true);
                            $groupe->setNomGroupe(strtoupper($nom_groupe));
                            $groupe->setEnRelationAvec($Operateur);
                            $this->registry->getManager()->persist($groupe);

                            // Vérifie si le groupe hérite des permissions d'un autre groupe
                            $grHeritage = $this->registry->getRepository(Groupe::class)->find($groupe_heritage);
                            if ($grHeritage and $groupe_heritage > 0){
                                $permHeritage = $this->registry->getRepository(Permission::class)->findBy(['code_groupe'=>$grHeritage]);

                                foreach ($permHeritage as $permission){

                                    $rechercheMenu = $this->registry->getRepository(Permission::class)->findBy(
                                        [
                                            'code_menu'=>$permission->getCodeMenu(),
                                            'code_groupe'=>$groupe
                                        ]);
                                      if (!$rechercheMenu){
                                            // Ajouter le permission car Menu non trouvé
                                          $perm = new Permission();
                                          $perm->setCodeGroupe($groupe);
                                          $perm->setCodeMenu($permission->getCodeMenu());
                                          $perm->setCreatedAt(new \DateTimeImmutable());
                                          $perm->setCreatedBy($this->getUser());

                                          $this->registry->getManager()->persist($perm);
                                      }

                                }

                            }

                            $this->registry->getManager()->flush();

                            $reponse = array(
                                'msg'=>'groupe créé avec succès',
                                'code'=>1
                            );

                        } else {
                            $reponse = array(
                                'msg'=>'Merci de sélectionner un opérateur',
                                'code'=>2
                            );
                        }

                    } else {
                    $reponse = array(
                        'msg'=>'Vous n\'avez pas accès à cette ressource',
                        'code'=>0
                    );
                }

           }

    } catch (\Throwable $throwable){
            $reponse = array(
                'msg'=>'Erreur ! ' . $throwable->getMessage(),
                'code'=>0
            );
        }
        return new JsonResponse(json_encode($reponse));
    }
}
