<?php

namespace App\Controller\References;

use App\Entity\References\Foret;
use App\Entity\User;
use App\Form\References\ForetType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\ForetRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class ForetController extends AbstractController
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    #[Route('snvlt/Forets/Listing', name: 'ref_forets')]
    public function listing(ForetRepository $forets,
    MenuRepository $menus,
        MenuPermissionRepository $permissions,
        ManagerRegistry $doctrine,
        Request $request,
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

                return $this->render('references/foret/index.html.twig', [
                    'liste_forets' => $forets->findAll(),
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'liste_parent'=>$permissions,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                ]);
        }else {
            return $this->redirectToRoute('app_no_permission_user_active');
        }
      }
    }


    #[Route('snvlt/Forets/AddForet', name: 'foret.add')]
    public function addForet(
        ManagerRegistry $doctrine,
        Request $request,
        ForetRepository $forets,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        UserRepository $userRepository,
        NotificationRepository $notification): Response
    {
    if(!$request->getSession()->has('user_session') or !$this->getUser()){
        return $this->redirectToRoute('app_login');
    } else {
        try {
            if ($this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $foret = new Foret();

                $form = $this->createForm(ForetType::class, $foret);
                $form->handleRequest($request);
                if ( $form->isSubmitted() && $form->isValid() ){
                    $foret->setAttribue(false);
                    $foret->setCreatedAt(new \DateTimeImmutable());
                    $foret->setCreatedBy($user);
                    $foret->setDenomination(strtoupper($form->get('denomination')->getData()));
                    $manager = $doctrine->getManager();
                    $manager->persist($foret);
                    $manager->flush();

                    $this->addFlash('success', "La forêt " . $foret->getDenomination() . " vient d'être créé.");
                    return $this->redirectToRoute("ref_forets");
                } else {
                    return $this->render('references/foret/add-foret.html.twig',[
                        'form' =>$form->createView(),
                        'liste_forets' => $forets->findAll(),
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'groupe'=>$code_groupe,
                        'liste_parent'=>$permissions,
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0)
                    ]);
                }

            }else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }catch (\Throwable $throwable){
            $this->addFlash('error', "Erreur <br>" . $throwable->getMessage());
        }
      }
    }

    #[Route('snvlt/Forets/EditForet/{id_foret}', name: 'foret.edit')]
    public function editForet(
        ManagerRegistry $doctrine,
        Request $request,
        ForetRepository $forets,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        GroupeRepository $groupeRepository,
        int $id_foret,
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

            $foret = $forets->find($id_foret);
            if ($foret && $id_foret >0){
                $form = $this->createForm(ForetType::class, $foret);
                $form->handleRequest($request);
                if ( $form->isSubmitted() && $form->isValid() ){
                    $foret->setAttribue(false);
                    $foret->setCreatedAt(new \DateTimeImmutable());
                    $foret->setCreatedBy($user);
                    $foret->setDenomination(strtoupper($form->get('denomination')->getData()));
                    $manager = $doctrine->getManager();
                    $manager->persist($foret);
                    $manager->flush();

                    $this->addFlash('success', "La forêt " . $foret->getDenomination() . " a été mise à jour");
                    return $this->redirectToRoute("ref_forets");
                } else {
                    return $this->render('references/foret/edit-foret.html.twig',[
                        'form' =>$form->createView(),
                        'liste_forets' => $forets->findAll(),
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'groupe'=>$code_groupe,
                        'liste_parent'=>$permissions,
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0)
                    ]);
                }
            } else {
                $this->addFlash('error', "La forêt n'existe pas");
                return $this->redirectToRoute("ref_forets");
            }
        }else {
            return $this->redirectToRoute('app_no_permission_user_active');
        }
      }
    }


}
