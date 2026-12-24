<?php

namespace App\Controller\Administration;

use App\Controller\Services\SendSMS;
use App\Controller\Services\Utils;
use App\Entity\Administration\ApkVer;
use App\Entity\User;
use App\Form\Administration\ApkVerType;
use App\Form\Administration\ProfileFormType;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use App\Security\AppCustomAuthenticator;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ApkVerController extends AbstractController
{

    public function __construct(private SluggerInterface $slugger)
    {
    }

    #[Route('/administration/apk/ver', name: 'app_administration_apk_ver')]
    public function index(ManagerRegistry $registry,
                          GroupeRepository $groupe,
                          Request $request,
                          MenuRepository $menus,
                          UserRepository $userRepository,
                          MenuPermissionRepository $permissions,
                          NotificationRepository $notification): Response
    {
        $session = $request->getSession();
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            $user = $userRepository->find($this->getUser());
            $code_groupe = $user->getCodeGroupe()->getId();

                return $this->render('administration/apk_ver/index.html.twig', [
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'liste_parent'=>$permissions,
                    'versions_apk'=>$registry->getRepository(ApkVer::class)->findBy([],['statut'=>'DESC']),
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0)
                ]);

        }
    }
    #[Route('snvlt/deleteAPK/{id_apk}', name: 'deleteAPK')]
    public function deleteAPK(ManagerRegistry $registry,
                          GroupeRepository $groupe,
                          Request $request,
                          int $id_apk,
                          MenuRepository $menus,
                          UserRepository $userRepository,
                          MenuPermissionRepository $permissions,
                          NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMIN'))
            {
            $reponse = array();
            try {
                $apk = $registry->getRepository(ApkVer::class)->find($id_apk);
                if ($apk){
                    $registry->getManager()->remove($apk);
                    $registry->getManager()->flush();
                    $reponse = array('code'=>'SUCCESS');
                } else {
                    $reponse = array('code'=>'ERROR');
                }
            }catch (\Throwable $throwable){
                $reponse = array('code'=>'ERROR' . $throwable->getMessage());
            }
            return new JsonResponse(json_encode($reponse));
        } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/administration/apk/ver/AddEdit/{id_apk?0}', name: 'add_apk')]
    public function add_apk (ManagerRegistry $registry,
                             GroupeRepository $groupe,
                             Request $request,
                             MenuRepository $menus,
                             int $id_apk,
                             UserRepository $userRepository,
                             MenuPermissionRepository $permissions,
                             NotificationRepository $notification)
    {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $date_creation = new \DateTimeImmutable();
                $new = false;
                $titre =  "Mettre à jour la version";

                $apk = $registry->getRepository(ApkVer::class)->find($id_apk);


                if(!$apk){
                    $new = true;
                    $apk = new ApkVer();
                    $titre = "Ajouter une version APK";

                    $apk->setCreatedAt($date_creation);
                    $apk->setCreatedBy($this->getUser());

                    // Rénitialise le statut a false
                    $liste_apk = $registry->getRepository(ApkVer::class)->findAll();
                    foreach ($liste_apk as $single_apk){
                        $single_apk->setStatut(false);
                    }
                    // Affection du statut TRUE au nouvel APK
                    $apk->setStatut(true);
                }

                $form = $this->createForm(ApkVerType::class, $apk);

                $form->handleRequest($request);

                if ( $form->isSubmitted() && $form->isValid() ){

                    $fichier = $form->get('fichier')->getData();

                    if ($fichier) {$originalFilename = pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME);
                        $safeFilename = $this->slugger->slug($originalFilename);
                        $newFilename = $safeFilename.".apk";
                        $apk->setVersion($originalFilename);
                        // Move the file to the directory where brochures are stored
                        try {
                            $fichier->move(
                                $this->getParameter('apk_directory'),
                                $newFilename
                            );
                        } catch (FileException $e) {
                            // ... handle exception if something happens during file upload
                        }

                        // updates the 'brochureFilename' property to store the PDF file name
                        // instead of its contents
                        $apk->setFichier($newFilename);
                    }

                    $registry->getManager()->persist($apk);
                    $registry->getManager()->flush();

                    if ($new){
                        $this->addFlash('success', "La nouvelle version APK  vient d'être enregistrée.");
                    } else {
                        $this->addFlash('success', "Vous avez modifié avec succès la version APK " . $apk->getVersion());
                    }
                    return $this->redirectToRoute("app_administration_apk_ver");
                } else {
                    return $this->render('administration/apk_ver/add-apk.html.twig',[
                        'form' =>$form->createView(),
                        'titre'=>$titre,
                        'liste_menus'=>$menus->findOnlyParent(),
                        "all_menus"=>$menus->findAll(),
                        'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                        'groupe'=>$code_groupe,
                        'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                        'liste_parent'=>$permissions,
                        'new_item'=>$new
                    ]);
                }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }
}
