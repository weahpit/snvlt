<?php

namespace App\Controller\Admin\Securite;

use App\Entity\Admin\LogSnvlt;
use App\Entity\Observateur\PublicationRapport;
use App\Entity\User;
use App\Repository\Admin\LogSnvltRepository;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\DrRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use phpDocumentor\Reflection\Types\This;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LogSnvltController extends AbstractController
{
    public function __construct(private ManagerRegistry $registry)
    {
    }

    #[Route('/admin/securite/logSnvlt', name: 'app_log_snvlt')]
    public function index(
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        Request $request,
        UserRepository $userRepository,
        NotificationRepository $notification,
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){

            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_SUPER_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                return $this->render('admin/securite/log_snvlt/index.html.twig', [
                    'liste_menus'=>$menus->findOnlyParent(),
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    "all_menus"=>$menus->findAll(),
                    'liste_parent'=>$permissions
                ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/admin/securite/logSnvlt/FindByPeriode/{date1}/{date2}', name: 'app_log_snvlt_by_periode')]
    public function app_log_snvlt_by_periode(
        Request $request,
        string $date1,
        string $date2,
        LogSnvltRepository $logSnvltRepository
    ): Response
    {
        $reponse = array();

        try {
            if(!$request->getSession()->has('user_session') or !$this->getUser()){
                $reponse = array(
                    'code'=>0,
                    'msg'=>'Désolé! Vous n\'êtes pas connecté'
                );
                return  new JsonResponse(json_encode($reponse));
            } else {
                if ($this->isGranted('ROLE_SUPER_ADMIN'))
                {
                    $array_data = array();
                    if ($date1 && $date2) {
                        $date_debut = \DateTime::createFromFormat("Y-m-d", $date1);
                        $date_fin = \DateTime::createFromFormat("Y-m-d", $date2);

                        $evenements = $logSnvltRepository->findByPeriode($date_debut->modify('-1 day'), $date_fin->modify('+1 day'));
                        foreach ($evenements as $evenement){
                            $array_data[] = array(
                                'cree_le'=>$evenement->getCreatedAt()->format('d/m/Y H:i:s'),
                                'action'=>$evenement->getAction(),
                                'source'=>$evenement->getTableConceree(),
                                'cree_par'=>$this->registry->getRepository(User::class)->find($evenement->getCreatedBy()) ? $this->registry->getRepository(User::class)->find($evenement->getCreatedBy())->getNomUtilisateur().
                                    $this->registry->getRepository(User::class)->find($evenement->getCreatedBy())->getPrenomsUtilisateur() : "-",
                                'description'=>$evenement->getDescription(),
                                'ip'=>$evenement->getIp(),
                            );
                        }
                        rsort($reponse);
                        $reponse = array(
                            'code'=>1,
                            'msg'=>'Liste Evènements chargée',
                            'data'=>$array_data
                        );
                        return  new JsonResponse(json_encode($reponse));
                    } else {
                        $reponse = array(
                            'code'=>2,
                            'msg'=>'Période invalide'
                        );
                        return  new JsonResponse(json_encode($reponse));
                    }
                } else {
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Vous n\'êtes pas autorisé à accéder à ce contenu'
                    );
                    return  new JsonResponse(json_encode($reponse));
                }
            }
        }catch (\Throwable $throwable){
            $reponse = array(
                'code'=>0,
                'msg'=>'Erreur Constatée! <br>' . $throwable->getMessage()
            );
            return  new JsonResponse(json_encode($reponse));
        }
    }

    #[Route('/admin/securite/logSnvlt/FindByPeriodeAndUser/{date1}/{date2}/{id_user}', name: 'app_log_snvlt_by_periode_and_user')]
    public function app_log_snvlt_by_periode_and_user(
        Request $request,
        string $date1,
        string $date2,
        int $id_user,
        LogSnvltRepository $logSnvltRepository
    ): Response
    {
        $reponse = array();

        try {
            if(!$request->getSession()->has('user_session') or !$this->getUser()){
                $reponse = array(
                    'code'=>0,
                    'msg'=>'Désolé! Vous n\'êtes pas connecté'
                );
                return  new JsonResponse(json_encode($reponse));
            } else {
                if ($this->isGranted('ROLE_SUPER_ADMIN'))
                {
                    $array_data = array();
                    if ($date1 && $date2 && $id_user) {
                        $user = $this->registry->getRepository(User::class)->find($id_user);
                        $date_debut = \DateTime::createFromFormat("Y-m-d", $date1);
                        $date_fin = \DateTime::createFromFormat("Y-m-d", $date2);
                        if ($user){
                            $evenements = $logSnvltRepository->findByPeriode($date_debut->modify('-1 day'), $date_fin->modify('+1 day'));
                            foreach ($evenements as $evenement){
                                if ($evenement->getCreatedBy() == $user){
                                    $array_data[] = array(
                                        'cree_le'=>$evenement->getCreatedAt()->format('d/m/Y H:i:s'),
                                        'cree_par'=>$this->registry->getRepository(User::class)->find($evenement->getCreatedBy()) ? $this->registry->getRepository(User::class)->find($evenement->getCreatedBy())->getNomUtilisateur().
                                            $this->registry->getRepository(User::class)->find($evenement->getCreatedBy())->getPrenomsUtilisateur() : "-",
                                        'source'=>$evenement->getTableConceree(),
                                        'action'=>$evenement->getAction(),
                                        'description'=>$evenement->getDescription(),
                                    );
                                }
                            }
                            rsort($array_data);
                            $reponse = array(
                                'code'=>1,
                                'msg'=>'Liste Evènements chargée',
                                'data'=>$array_data
                            );
                        } else {
                            $reponse = array(
                                'code'=>2,
                                'msg'=>'Aucun utilisateur sélectionné !' ,
                            );
                        }

                        return  new JsonResponse(json_encode($reponse));
                    } else {
                        $reponse = array(
                            'code'=>2,
                            'msg'=>'Période invalide'
                        );
                        return  new JsonResponse(json_encode($reponse));
                    }
                } else {
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Vous n\'êtes pas autorisé à accéder à ce contenu'
                    );
                    return  new JsonResponse(json_encode($reponse));
                }
            }
        }catch (\Throwable $throwable){
            $reponse = array(
                'code'=>0,
                'msg'=>'Erreur Constatée! <br>' . $throwable->getMessage()
            );
            return  new JsonResponse(json_encode($reponse));
        }
    }
}
