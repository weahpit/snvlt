<?php

namespace App\Controller;

use App\Entity\Diffusion;
use App\Entity\User;
use App\Form\DiffusionType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\TypeDiffusionRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class DiffusionController extends AbstractController
{

    public function __construct(private TranslatorInterface $translator, private SluggerInterface $slugger, private LoggerInterface $logger)
    {
    }

    #[Route('/snvlt/infos', name: 'app_diffusion')]
    public function index(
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

                    return $this->render('diffusion/index.html.twig', [
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                        'liste_parent'=>$permissions
                    ]);

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/ref/Difusion/edit', name: 'diffusion.add')]
    public function edittypeDiffusion(

        ManagerRegistry $doctrine,
        Request $request,
        TypeDiffusionRepository $Diffusions,
        MenuPermissionRepository $permissions,
        MenuRepository $menus,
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
                try {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();


                    $diffusion = new Diffusion();
                    $titre = "Diffuser une information";


                    $form = $this->createForm(DiffusionType::class, $diffusion);

                    $form->handleRequest($request);

                    if ( $form->isSubmitted() && $form->isValid() ){

                        $diffusion->setCreatedAt(new \DateTimeImmutable());
                        $diffusion->setDateEmission(new \DateTime());
                        $duree = (int) $form->get('duree')->getData();
                        $diffusion->setDateArret($diffusion->getDateEmission()->modify("+$duree days"));
                        $diffusion->setCreatedBy($user);



                        $fichier = $form->get("fichier")->getData();

                        if ($fichier) {$originalFilename = pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME);
                            // this is needed to safely include the file name as part of the URL
                            $safeFilename = $this->slugger->slug($originalFilename);
                            $newFilename = $safeFilename.'-'.uniqid().'.'.$fichier->guessExtension();

                            // Move the file to the directory where brochures are stored
                            try {
                                $fichier->move(
                                    $this->getParameter('diffusion_directory'),
                                    $newFilename
                                );
                            } catch (FileException $e) {
                                // ... handle exception if something happens during file upload
                            }

                            // updates the 'brochureFilename' property to store the PDF file name
                            // instead of its contents
                            $diffusion->setFichier($newFilename);
                        }

                        // source
                        $op = $user->getCodeOperateur()->getId();
                        $source = "AUCUNE";
                        if      ($op = 1 or $op = 5 or $op = 6 or $op = 7 or $op = 10){
                            $source = "MINEF";
                        } elseif ($op = 2){
                            $source = "EXPLOITANT";
                        } elseif ($op = 3){
                            $source = "INDUSTRIEL";
                        } elseif ($op = 4){
                            $source = "EXPORTATEUR";
                        } elseif ($op = 9){
                            $source = "OI";
                        }
                        $diffusion->setSourceDiffusion($source);
                        $diffusion->setTypeDiffusion( $form->get('codeTypeDiffusion')->getData()->getLibelle());
                        $manager = $doctrine->getManager();
                        $manager->persist($diffusion);
                        $manager->flush();

                        $this->addFlash('success',"L'information a été diffusée avec succès");
                        $this->logger->info("L'information a été diffusée avec succès");
                        return $this->redirectToRoute("app_diffusion");
                    } else {
                        return $this->render('diffusion/add-diffusion.html.twig',[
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

                    } catch (\Throwable $throwable){
                        $this->addFlash('error',"Erreur dans l'envoi de votre demande. \n " . $throwable->getMessage());
                        return $this->redirectToRoute("diffusion.add");
                    }
                } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }

    #[Route('/ListeDiffusion', name: 'liste_diffusion')]
    public function liste(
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
             $liste = array();
             $diffusion = $doctrine->getRepository(Diffusion::class)->findAll();
            foreach ($diffusion as $element){
                $liste[] = array(
                        'id'=>$element->getId(),
                        'titre'=>$element->getTitre(),
                        'type_diffusion'=>$element->getTypeDiffusion(),
                        'duree'=>$element->getDuree(),
                        'date_emission'=>$element->getDateEmission()->format('d/m/Y'),
                        'date_arret'=>$element->getDateArret()->format('d/m/Y'),
                        'contenu'=>$element->getContenu(),
                        'rubrique'=>$element->getRubrique()
                    );
                }

                return  new JsonResponse(json_encode($liste));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

}
