<?php

namespace App\Controller\References;

use App\Entity\References\Direction;
use App\Entity\References\TypeDiffusion;
use App\Entity\User;
use App\Form\References\DirectionType;
use App\Form\References\TypeDiffusionType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\DemandeOperateurRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\DirectionRepository;
use App\Repository\TypeDiffusionRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class TypeDiffusionController extends AbstractController
{
    public function __construct(private TranslatorInterface $translator, private LoggerInterface $logger)
    {
    }

    #[Route('snvlt/ref/typeDiffusion', name: 'app_type_diffusion')]
    public function index(
        TypeDiffusionRepository $Diffusions,
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        User $user = null,
        NotificationRepository $notification): Response
    {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_ADMIN') or  $this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMINISTRATIF'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                return $this->render('references/type_diffusion/index.html.twig',
                    [
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                        'groupe'=>$code_groupe,
                        'types_diffusions'=>$Diffusions->findAll(),
                        'liste_parent'=>$permissions
                    ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

    #[Route('snvlt/ref/typeDifusion/edit/{id_type?0}', name: 'type_diffusion.edit')]
    public function edittypeDiffusion(
        TypeDiffusion $Diffusion = null,
        ManagerRegistry $doctrine,
        Request $request,
        TypeDiffusionRepository $Diffusions,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
        GroupeRepository $groupeRepository,
        int $id_type,
        UserRepository $userRepository,
        User $user = null,
        NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_ADMIN') or  $this->isGranted('ROLE_MINEF') or  $this->isGranted('ROLE_ADMINISTRATIF'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();



                $titre = "Modifier le type";
                $Diffusion = $Diffusions->find($id_type);

                if(!$Diffusion){
                    $new = true;
                    $Diffusion = new TypeDiffusion();
                    $titre = "Ajouter un type Diffusion";
                }

                $form = $this->createForm(TypeDiffusionType::class, $Diffusion);

                $form->handleRequest($request);

                if ( $form->isSubmitted() && $form->isValid() ){

                    $Diffusion->setCreatedAt(new \DateTimeImmutable());
                    $Diffusion->setCreatedBy($user);

                    $manager = $doctrine->getManager();
                    $manager->persist($Diffusion);
                    $manager->flush();

                    $this->addFlash('success',"Le type DIffusion a été mis à jour avec succès");
                    $this->logger->info($this->translator->trans("Le type DIffusion a été mis à jour avec succès"));
                    return $this->redirectToRoute("app_type_diffusion");
                } else {
                    return $this->render('references/type_diffusion/add-type_diffusion.html.twig',[
                        'form' =>$form->createView(),
                        'titre'=>$titre,
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'groupe'=>$code_groupe,
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user],[],5,0),
                        'type_Diffusions'=>$Diffusions->findAll(),
                        'liste_parent'=>$permissions,
                    ]);
                }
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }

}
