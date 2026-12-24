<?php

namespace App\Controller\References;


use App\Entity\References\Cantonnement;
use App\Entity\User;
use App\Form\References\CantonnementType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\CantonnementRepository;
use App\Repository\References\UsineRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class CantonnementController extends AbstractController
{

    public function __construct(private TranslatorInterface $translator)
    {

    }

    #[Route('/snvlt/ref/cef', name: 'ref_cantonnements')]
    public function listing(
        CantonnementRepository $cantonnements,
        MenuRepository $menus,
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
                if ($this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_MINEF'))
                {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();
                    $titre = $this->translator->trans("Edit Cantonment");

                return $this->render('references/cantonnement/index.html.twig', [
                    'liste_cantonnements' => $cantonnements->findAll(),
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'titre'=>$titre,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'liste_parent'=>$permissions
                ]);
            } else {
            return $this->redirectToRoute('app_no_permission_user_active');
        }
        }
    }





    #[Route('/snvlt/cef/EditCef/{id_cantonnement}', name: 'cantonnement.edit')]
    public function editCantonnement(
        ManagerRegistry $doctrine,
        Request $request,
        CantonnementRepository $cantonnements,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        int $id_cantonnement,
        UserRepository $userRepository,
        NotificationRepository $notification): Response
    {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or  $this->isGranted('ROLE_ADMINISTRATIF') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_DPIF_SAISIE') )
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                    $date_creation = new \DateTimeImmutable();
                    $cantonnement = $cantonnements->find($id_cantonnement);

                    if($cantonnement && $id_cantonnement>0){
                        $cantonnement->setUpdatedAt($date_creation);
                        $cantonnement->setUpdatedBy($this->getUser());

                        $form = $this->createForm(CantonnementType::class, $cantonnement);
                        $form->handleRequest($request);
                        if ( $form->isSubmitted() && $form->isValid() ){

                        $cantonnement->setNomCantonnement(strtoupper($form->get('nom_cantonnement')->getData()));
                        $manager = $doctrine->getManager();
                        $manager->persist($cantonnement);
                        $manager->flush();

                        $this->addFlash('success', "Le cantonnement forestier " . $cantonnement->getNomCantonnement() . " a été mis à jour");
                        return $this->redirectToRoute("ref_cantonnements");
            } else {
                return $this->render('references/cantonnement/edit-cantonnement.html.twig',[
                    'form' =>$form->createView(),
                    'liste_cantonnements' => $cantonnements->findAll(),
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'liste_parent'=>$permissions
                ]);
            }
            } else {
                    $this->addFlash('error', "Le cantonnement forestier  n'existe pas !");
                    return $this->redirectToRoute("ref_cantonnements");
            }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/cef/AddCef', name: 'cantonnement.add')]
    public function addCantonnement(
        ManagerRegistry $doctrine,
        Request $request,
        CantonnementRepository $cantonnements,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        UserRepository $userRepository,
        NotificationRepository $notification): Response
    {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or  $this->isGranted('ROLE_ADMINISTRATIF') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_DPIF_SAISIE') )
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $date_creation = new \DateTimeImmutable();
                $titre =  "Ajouter un cantonnement";
                $cantonnement = new Cantonnement();
                $cantonnement->setCreatedAt($date_creation);
                $cantonnement->setCreatedBy($this->getUser());

                $form = $this->createForm(CantonnementType::class, $cantonnement);
                $form->handleRequest($request);
                if ( $form->isSubmitted() && $form->isValid() ){
                    $cantonnement->setNomCantonnement(strtoupper($form->get('nom_cantonnement')->getData()));
                    $manager = $doctrine->getManager();
                    $manager->persist($cantonnement);
                    $manager->flush();
                    $this->addFlash('success', "Le cantonnement forestier " . $cantonnement->getNomCantonnement() . " vient d'être créé.");
                return $this->redirectToRoute("ref_cantonnements");
            } else {
                return $this->render('references/cantonnement/add-cantonnement.html.twig',[
                    'form' =>$form->createView(),
                    'titre'=>$titre,
                    'liste_cantonnements' => $cantonnements->findAll(),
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

    #[Route('snvlt/ref/cantonnement/data_json', name: 'json_cantonnement')]
    public function json_cantonnement(CantonnementRepository $cantonnements,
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

                //------------------------- Filtre les CP par type Opérateur ------------------------------------- //

                $liste_cantonnements= $cantonnements->findBy([], ['nom_cantonnement'=>'ASC']);
                foreach ( $liste_cantonnements as $cantonnement){

                    $response[] =  array(
                        'id'=>$cantonnement->getId(),
                        'sigle'=>$cantonnement->getNomCantonnement(),
                        'rs'=>$cantonnement->getNomCantonnement(),
                    );

                }


                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
}
