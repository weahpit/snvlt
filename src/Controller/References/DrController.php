<?php

namespace App\Controller\References;


use App\Entity\References\Dr;
use App\Entity\User;
use App\Form\References\DrType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\CantonnementRepository;
use App\Repository\References\DrRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class DrController extends AbstractController
{

    public function __construct(private TranslatorInterface $translator)
    {

    }

    #[Route('snvlt/Dr/Listing', name: 'ref_drs')]
    public function index(
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        UserRepository $userRepository,
        NotificationRepository $notification,
        DrRepository $drs
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMINISTRATIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                return $this->render('references/dr/index.html.twig', [
                    'liste_drs' => $drs->findAll(),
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

    #[Route('snvlt/Dr/AddDr', name: 'dr.add')]
    public function addDr(
        ManagerRegistry $doctrine,
        Request $request,
        DrRepository $drs,
        CantonnementRepository $cantonnementRepository,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        UserRepository $userRepository,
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

                    $dr = new Dr();

                    $form = $this->createForm(DrType::class, $dr);

                    $form->handleRequest($request);

                    if ( $form->isSubmitted() && $form->isValid() ){
                        $dr->setDenomination(strtoupper($form->get('denomination')->getData()));
                        $manager = $doctrine->getManager();
                        $manager->persist($dr);
                        $manager->flush();

                        $this->addFlash('success', $this->translator->trans("La Direction Régionale a été créée avec succès"));
                        return $this->redirectToRoute("ref_drs");
                    } else {
                        return $this->render('references/dr/add.html.twig',[
                            'form' =>$form->createView(),
                            'ref_drs' => $drs->findAll(),
                            'liste_menus'=>$menus->findOnlyParent(),
                            "all_menus"=>$menus->findAll(),
                            'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                            'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                            'groupe'=>$code_groupe,
                            'liste_parent'=>$permissions,
                            'liste_cantonnement'=>$cantonnementRepository->findBy(['code_dr'=>$dr])
                        ]);
                    }
                    } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }#[Route('snvlt/Dr/EditDr/{id_dr}', name: 'dr.edit')]
    public function editDr(
        ManagerRegistry $doctrine,
        Request $request,
        DrRepository $drs,
        CantonnementRepository $cantonnementRepository,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        int $id_dr,
        UserRepository $userRepository,
        NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $dr = $drs->find($id_dr);
                //dd($dr);
                if($dr && $id_dr > 0){
                    $form = $this->createForm(DrType::class, $dr);
                    $form->handleRequest($request);
                    if ( $form->isSubmitted() && $form->isValid() ){
                        $dr->setDenomination(strtoupper($form->get('denomination')->getData()));
                        $manager = $doctrine->getManager();
                        $manager->persist($dr);
                        $manager->flush();

                        $this->addFlash('success', $this->translator->trans("La Direction Régionale vient dêtre éditée avec succès"));
                        return $this->redirectToRoute("ref_drs");
                    } else {
                        return $this->render('references/dr/edit-dr.html.twig',[
                            'form' =>$form->createView(),
                            'ref_drs' => $drs->findAll(),
                            'liste_menus'=>$menus->findOnlyParent(),
                            "all_menus"=>$menus->findAll(),
                            'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                            'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                            'groupe'=>$code_groupe,
                            'liste_parent'=>$permissions,
                            'liste_cantonnement'=>$cantonnementRepository->findBy(['code_dr'=>$dr])
                        ]);
                    }
                } else {
                    $this->addFlash('error', $this->translator->trans("La Direction Régionale n'existe pas !"));
                    return $this->redirectToRoute("ref_drs");
                }
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/ref/dr/data_json', name: 'json_dr')]
    public function json_Dr(DrRepository $Drs,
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

                $liste_Drs= $Drs->findBy([], ['denomination'=>'ASC']);
                foreach ( $liste_Drs as $Dr){

                    $response[] =  array(
                        'id'=>$Dr->getId(),
                        'sigle'=>$Dr->getDenomination(),
                        'rs'=>$Dr->getDenomination(),
                    );

                }


                return  new  JsonResponse(json_encode($response));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

}
