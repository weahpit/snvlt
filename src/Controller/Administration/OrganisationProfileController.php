<?php

namespace App\Controller\Administration;

use App\Controller\Services\AdministrationService;
use App\Entity\References\Cantonnement;
use App\Entity\References\Ddef;
use App\Entity\References\Direction;
use App\Entity\References\Dr;
use App\Entity\References\Exploitant;
use App\Entity\References\Exportateur;
use App\Entity\References\Oi;
use App\Entity\References\ServiceMinef;
use App\Entity\References\TypeOperateur;
use App\Entity\References\Usine;
use App\Entity\Transformation\TypeContrat;
use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\Transformation\ContratRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class OrganisationProfileController extends AbstractController
{

    public function __construct(private ManagerRegistry $registry, private AdministrationService $administrationService)
    {
    }

    #[Route('/organisation/profile', name: 'app_organisation_profile')]
    public function  index(
                           ContratRepository $contratRepository,
                           Request $request,
                           MenuPermissionRepository $permissions,
                           MenuRepository $menus,
                           UserRepository $userRepository,
                           NotificationRepository $notification): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            $user = $userRepository->find($this->getUser());
            if (($this->isGranted('ROLE_USER') and $user->isIsResponsable()) or $this->isGranted("TOLE_ADMIN"))
            {
                $code_groupe = $user->getCodeGroupe()->getId();

        return $this->render('administration/organisation_profile/index.html.twig', [
            'liste_menus'=>$menus->findOnlyParent(),
            "all_menus"=>$menus->findAll(),
            'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
            'liste_parent'=>$permissions,
            'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
            'groupe'=>$code_groupe,
           ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/getOrganisationInfos/{codeOperateur}/{id_organisation}', name: 'getOrganisationInfos')]
    public function  getOrganisationInfos(
                           Request $request,
                           UserRepository $userRepository,
                            int $codeOperateur,
                            int $id_organisation,): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            $user = $userRepository->find($this->getUser());
            $reponse = array();
            if (($this->isGranted('ROLE_USER') and $user->isIsResponsable()) or $this->isGranted("ROLE_ADMIN"))
            {
                try {
                    $typeOperateur = $this->registry->getRepository(TypeOperateur::class)->find($codeOperateur);
                    if ($typeOperateur){
                        if ($typeOperateur->getId() == 1){ // MINEF
                            if ($user->getCodeService()){ // Service central MINEF
                                    $organisation = $this->registry->getRepository(ServiceMinef::class)->find($id_organisation);
                                    if ($organisation){
                                        $reponse = array(
                                            'code'=>1,
                                            'msg'=>'Success',
                                            'rs'=>$organisation->getLibelleService(),
                                            'sigle'=>$organisation->getSigle(),
                                            'email_pr'=>$organisation->getEmailPersonneRessource(),
                                            'personne_ressource'=>$organisation->getPersonneRessource(),
                                            'mobile_pr'=>$organisation->getMobilePersonneRessource()
                                        );
                                    } else {
                                        $reponse = array(
                                            'code'=>0,
                                            'msg'=>'Erreur ! <br> Aucune organisation'
                                        );
                                    }

                            } elseif ($user->getCodeDirection()) { // Direction centrale MINEF
                                $organisation = $this->registry->getRepository(Direction::class)->find($id_organisation);
                                if ($organisation) {
                                    $reponse = array(
                                        'code' => 1,
                                        'msg' => 'Success',
                                        'rs' => $organisation->getDenomination(),
                                        'sigle' => $organisation->getSigle(),
                                        'email_pr' => $organisation->getEmailPersonneRessource(),
                                        'personne_ressource' => $organisation->getPersonneRessource(),
                                        'mobile_pr' => $organisation->getMobilePersonneRessource(),
                                        'logo' => $organisation->getLogo()
                                    );
                                } else {
                                    $reponse = array(
                                        'code' => 0,
                                        'msg' => 'Erreur ! <br> Aucune organisation'
                                    );
                                }
                            }
                        } elseif ($typeOperateur->getId() == 2){ // Exploitant
                                $organisation = $this->registry->getRepository(Exploitant::class)->find($id_organisation);

                                if ($organisation){
                                    $codeQualite = array();
                                    foreach ($organisation->getCodeQualite() as $value) {
                                        $codeQualite[] = array(['id'=>$value->getId(), 'qualite'=>$value->getLibelle()]);
                                    }

                                        $reponse = array(
                                            'code'=>1,
                                            'msg'=>'Success',
                                            'rs'=>$organisation->getRaisonSocialeExploitant(),
                                            'sigle'=>$organisation->getSigle(),
                                            'email_pr'=>$organisation->getEmailPersonneRessource(),
                                            'personne_ressource'=>$organisation->getPersonneRessource(),
                                            'adresse'=>$organisation->getAdresseExploitant(),
                                            'marteau'=>$organisation->getMarteauExploitant(),
                                            'numero'=>$organisation->getNumeroExploitant(),
                                            'ncc'=>$organisation->getNccExploitant(),
                                            'capital'=>$organisation->getCapital(),
                                            'ca'=>$organisation->getCa(),
                                            'email'=>$organisation->getEmailInfo(),
                                            'fax'=>$organisation->getFax(),
                                            'latitude'=>$organisation->getLatitude(),
                                            'longitude'=>$organisation->getLongitude(),
                                            'qualite'=>$codeQualite,
                                            'rccim'=>$organisation->getRccim(),
                                            'tel'=>$organisation->getTelExploitant(),
                                            'nb_salaries'=>$organisation->getNbSalarie(),
                                            'export'=>$organisation->isExport()? "OUI" : "NON",
                                            'date_creation'=>$organisation->getDatecreation() ? $organisation->getDatecreation()->format("Y-m-d") : "",
                                            'logo'=>$organisation->getLogo()
                                        );
                                    //dd("test");
                                    } else {
                                    $reponse = array(
                                        'code'=>0,
                                        'msg'=>'Erreur ! <br> Aucune organisation'
                                    );
                                }

                                return  new  JsonResponse(json_encode($reponse));

                        }  elseif ($typeOperateur->getId() == 3){ // Service central MINEF
                                $organisation = $this->registry->getRepository(Usine::class)->find($id_organisation);
                                if ($organisation){
                                    $typeTransfo = array();
                                    foreach ($organisation->getTypeTransformation() as $value) {
                                        $typeTransfo[] = array('id'=>$value->getId(), 'value'=>$value->getLibelle());
                                    }
                                    $reponse = array(
                                        'code'=>1,
                                        'msg'=>'Success',
                                        'rs'=>$organisation->getRaisonSocialeUsine(),
                                        'sigle'=>$organisation->getSigle(),
                                        'email_pr'=>$organisation->getEmailPersonneRessource(),
                                        'personne_ressource'=>$organisation->getPersonneRessource(),
                                        'adresse'=>$organisation->getAdresseUsine(),
                                        'numero'=>$organisation->getNumeroUsine(),
                                        'ncc'=>$organisation->getCcUsine(),
                                        'capacite'=>$organisation->getCapaciteUsine(),
                                        'fax'=>$organisation->getFaxUsine(),
                                        'latitude'=>$organisation->getLatitude(),
                                        'longitude'=>$organisation->getLongitude(),
                                        'ville'=>$organisation->getVille(),
                                        'transformation'=>$typeTransfo,
                                        'agreement'=>$organisation->isAgree()? "OUI":"NON",
                                        'tel'=>$organisation->getTelUsine(),
                                        'export'=>$organisation->isExport()? "OUI" : "NON",
                                        'logo'=>$organisation->getLogo()
                                    );
                                } else {
                                    $reponse = array(
                                        'code'=>0,
                                        'msg'=>'Erreur ! <br> Aucune organisation'
                                    );
                                }
                            }elseif ($typeOperateur->getId() == 4){ // Expoertateur
                                $organisation = $this->registry->getRepository(Exportateur::class)->find($id_organisation);
                                if ($organisation){

                                    $reponse = array(
                                        'code'=>1,
                                        'msg'=>'Success',
                                        'rs'=>$organisation->getRaisonSocialeExportateur(),
                                        'sigle'=>$organisation->getSigle(),
                                        'email_pr'=>$organisation->getEmailPersonneRessource(),
                                        'personne_ressource'=>$organisation->getPersonneRessource(),
                                        'adresse'=>$organisation->getAdresseExportateur(),
                                        'numero'=>$organisation->getCodeExportateur(),
                                        'tel'=>$organisation->getTelExportateur(),
                                        'logo'=>$organisation->getLogo()
                                    );
                                } else {
                                    $reponse = array(
                                        'code'=>0,
                                        'msg'=>'Erreur ! <br> Aucune organisation'
                                    );
                                }
                            }elseif ($typeOperateur->getId() == 9){ // OI
                                $organisation = $this->registry->getRepository(Oi::class)->find($id_organisation);
                                if ($organisation){

                                    $reponse = array(
                                        'code'=>1,
                                        'msg'=>'Success',
                                        'rs'=>$organisation->getRaisonSociale(),
                                        'sigle'=>$organisation->getSigle(),
                                        'email_pr'=>$organisation->getEmailPersonneRessource(),
                                        'personne_ressource'=>$organisation->getPersonneRessource(),
                                        'adresse'=>$organisation->getAdresse(),
                                        'numero'=>$organisation->getCode(),
                                        'tel'=>$organisation->getMobilePersonneRessource(),
                                        'logo'=>$organisation->getLogo()
                                    );
                                } else {
                                    $reponse = array(
                                        'code'=>0,
                                        'msg'=>'Erreur ! <br> Aucune organisation'
                                    );
                                }
                            }elseif ($typeOperateur->getId() == 5){ // DR
                                $organisation = $this->registry->getRepository(Dr::class)->find($id_organisation);
                                if ($organisation){

                                    $reponse = array(
                                        'code'=>1,
                                        'msg'=>'Success',
                                        'rs'=>$organisation->getDenomination(),
                                        'sigle'=>$organisation->getSigle(),
                                        'email_pr'=>$organisation->getEmailPersonneRessource(),
                                        'personne_ressource'=>$organisation->getPersonneRessource(),
                                        'tel'=>$organisation->getTel()
                                    );
                                } else {
                                    $reponse = array(
                                        'code'=>0,
                                        'msg'=>'Erreur ! <br> Aucune organisation'
                                    );
                                }
                            }elseif ($typeOperateur->getId() == 6){ // DDEF
                                $organisation = $this->registry->getRepository(Ddef::class)->find($id_organisation);
                                if ($organisation){

                                    $reponse = array(
                                        'code'=>1,
                                        'msg'=>'Success',
                                        'rs'=>$organisation->getNomDdef(),
                                        'sigle'=>$organisation->getSigle(),
                                        'email_pr'=>$organisation->getEmailPersonneRessource(),
                                        'personne_ressource'=>$organisation->getPersonneRessource(),
                                        'tel'=>$organisation->getTel()
                                    );
                                } else {
                                    $reponse = array(
                                        'code'=>0,
                                        'msg'=>'Erreur ! <br> Aucune organisation'
                                    );
                                }
                            }elseif ($typeOperateur->getId() == 7){ // Cantonnement
                                $organisation = $this->registry->getRepository(Cantonnement::class)->find($id_organisation);
                                if ($organisation){

                                    $reponse = array(
                                        'code'=>1,
                                        'msg'=>'Success',
                                        'rs'=>$organisation->getNomCantonnement(),
                                        'sigle'=>$organisation->getSigle(),
                                        'email_pr'=>$organisation->getEmailPersonneRessource(),
                                        'personne_ressource'=>$organisation->getPersonneRessource(),
                                        'tel'=>$organisation->getTel()
                                    );
                                } else {
                                    $reponse = array(
                                        'code'=>0,
                                        'msg'=>'Erreur ! <br> Aucune organisation'
                                    );
                                }
                            }
                        return  new  JsonResponse(json_encode($reponse));
                        }

                } catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>0,
                        'msg'=>`Erreur ! <br> {$throwable->getMessage()}`
                    );
                }
                return  new JsonResponse(json_encode($reponse));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/saveOrganisation/{data}', name: 'save_organisation')]
    public function save_organisation(
        Request $request,
        ManagerRegistry $registry,
        string $data,
        UserRepository $userRepository
    ): Response
    {

        $reponse = array();
        $enregistre = false;
        try {
            if($data){
                $arraydata = json_decode($data);
                $user = $userRepository->find($this->getUser());
                $codeoperateur = 0;
                $typeOperateur = $user->getCodeOperateur();
               if($typeOperateur->getId() == 3){ // Industriel
                    $operateur = $registry->getRepository(Usine::class)->find((int) $arraydata->id);
                    if ($operateur){
                        // Enregistrement de l(organisation
                        $operateur->setVille($arraydata->ville);
                        $operateur->setAdresseUsine($arraydata->adresse);
                        $operateur->setTelUsine($arraydata->tel);
                        $operateur->setFaxUsine($arraydata->fax);
                        $operateur->setCcUsine($arraydata->ncc);

                        $file = $request->files->get('fichier');

                        if ($file) {
                            // Générer un nom unique
                            $logoFile = uniqid().'.'.$file->guessExtension();
                            $operateur->setLogo($logoFile);

                            // Déplacer le fichier vers un dossier (ex: public/uploads)
                            $file->move(
                                $this->getParameter('LOGOS_ORGANISATIONS'),
                                $logoFile
                            );
                        }

                        $registry->getManager()->persist($operateur);
                        $registry->getManager()->flush();
                        $reponse = array(
                            'code'=>1,
                            'msg'=>'Mise à jour Organisation effectuée avec succès !'
                        );
                        $enregistre = true;
                    }else {
                        $reponse = array(
                            'code'=>0,
                            'msg'=>'Erreur !<br> Aucun opérateur sélectionné !'
                        );
                    }
                } elseif($typeOperateur->getId() == 2) { // Exploitant
                   $operateurExploitant = $registry->getRepository(Exploitant::class)->find((int)$arraydata->id);
                   if ($operateurExploitant) {
                       // Enregistrement de l(organisation
                       $operateurExploitant->setCapital((int)$arraydata->capital);
                       $operateurExploitant->setCa((int)$arraydata->ca);
                       $operateurExploitant->setNbSalarie((int)$arraydata->nb_salaries);
                       $operateurExploitant->setDatecreation(new \DateTime($arraydata->date_creation));
                       $operateurExploitant->setNccExploitant($arraydata->ncc);
                       $operateurExploitant->setRccim($arraydata->rccim);
                       $operateurExploitant->setAdresseExploitant($arraydata->adresse);
                       $operateurExploitant->setFax($arraydata->fax);
                       $operateurExploitant->setTelExploitant($arraydata->tel);

                       $file = $request->files->get('fichier');

                       if ($file) {
                           // Générer un nom unique
                           $logoFile = uniqid() . '.' . $file->guessExtension();
                           $operateurExploitant->setLogo($logoFile);

                           // Déplacer le fichier vers un dossier (ex: public/uploads)
                           $file->move(
                               $this->getParameter('LOGOS_ORGANISATIONS'),
                               $logoFile
                           );
                       }

                       $registry->getManager()->persist($operateurExploitant);
                       $registry->getManager()->flush();
                       $reponse = array(
                           'code' => 1,
                           'msg' => 'Mise à jour Organisation effectuée avec succès !'
                       );
                       $enregistre = true;
                   } else {
                       $reponse = array(
                           'code' => 0,
                           'msg' => 'Erreur !<br> Aucun opérateur sélectionné !'
                       );
                   }
               } elseif($typeOperateur->getId() == 4) { // Exportateur
                   $operateurExportateurt = $registry->getRepository(Exportateur::class)->find((int)$arraydata->id);
                   if ($operateurExportateurt) {
                       // Enregistrement de l(organisation

                       $operateurExportateurt->setAdresseExportateur($arraydata->adresse);
                       $operateurExportateurt->setTelExportateur($arraydata->tel);

                       $file = $request->files->get('fichier');

                       if ($file) {
                           // Générer un nom unique
                           $logoFile = uniqid() . '.' . $file->guessExtension();
                           $operateurExportateurt->setLogo($logoFile);

                           // Déplacer le fichier vers un dossier (ex: public/uploads)
                           $file->move(
                               $this->getParameter('LOGOS_ORGANISATIONS'),
                               $logoFile
                           );
                       }

                       $registry->getManager()->persist($operateurExportateurt);
                       $registry->getManager()->flush();
                       $reponse = array(
                           'code' => 1,
                           'msg' => 'Mise à jour Organisation effectuée avec succès !'
                       );
                       $enregistre = true;
                   } else {
                       $reponse = array(
                           'code' => 0,
                           'msg' => 'Erreur !<br> Aucun opérateur sélectionné !'
                       );
                   }
               } elseif($typeOperateur->getId() == 9) { // OI
                   $operateurOI = $registry->getRepository(OI::class)->find((int)$arraydata->id);
                   if ($operateurOI) {
                       // Enregistrement de l(organisation

                       $operateurOI->setAdresse($arraydata->adresse);

                       $file = $request->files->get('fichier');

                       if ($file) {
                           // Générer un nom unique
                           $logoFile = uniqid() . '.' . $file->guessExtension();
                           $operateurOI->setLogo($logoFile);

                           // Déplacer le fichier vers un dossier (ex: public/uploads)
                           $file->move(
                               $this->getParameter('LOGOS_ORGANISATIONS'),
                               $logoFile
                           );
                       }

                       $registry->getManager()->persist($operateurOI);
                       $registry->getManager()->flush();
                       $reponse = array(
                           'code' => 1,
                           'msg' => 'Mise à jour Organisation effectuée avec succès !'
                       );
                       $enregistre = true;
                   } else {
                       $reponse = array(
                           'code' => 0,
                           'msg' => 'Erreur !<br> Aucun opérateur sélectionné !'
                       );
                   }
               }
               if ($enregistre){
                   $this->administrationService->save_action(
                       $user,
                       "ORGANISATION",
                       "MISE A JOUR",
                       new \DateTimeImmutable(),
                       "L'utilisateur ". $user . " a mis à jour les informations de son organisation !"
                   );
               }
                return new JsonResponse(json_encode($reponse));
                } else {
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Erreur  Données!'
                    );
                }
        } catch (\Throwable $throwable){
            $reponse = array(
                'code'=>0,
                'msg'=>$throwable->getMessage()
            );
        }
        return new JsonResponse($reponse);
    }
}
