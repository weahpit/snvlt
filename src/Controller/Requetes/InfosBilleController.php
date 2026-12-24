<?php

namespace App\Controller\Requetes;

use App\Controller\Services\AdministrationService;
use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\AttributionPv;
use App\Entity\Autorisation\AutorisationPv;
use App\Entity\Autorisation\ContratBcbgfh;
use App\Entity\Autorisation\Reprise;
use App\Entity\DemandeAutorisation\TypeDocument;
use App\Entity\DocStats\Entetes\Documentbcbgfh;
use App\Entity\DocStats\Entetes\Documentbcbp;
use App\Entity\DocStats\Entetes\Documentbrh;
use App\Entity\DocStats\Entetes\Documentlje;
use App\Entity\DocStats\Pages\Pagebcbgfh;
use App\Entity\DocStats\Pages\Pagebcbp;
use App\Entity\DocStats\Pages\Pagebrh;
use App\Entity\DocStats\Pages\Pagelje;
use App\Entity\DocStats\Saisie\Lignepagebcbgfh;
use App\Entity\DocStats\Saisie\Lignepagebcbp;
use App\Entity\DocStats\Saisie\Lignepagebrh;
use App\Entity\DocStats\Saisie\Lignepagelje;
use App\Entity\References\Cantonnement;
use App\Entity\References\Foret;
use App\Entity\References\TypeDocumentStatistique;
use App\Entity\Transformation\FicheLotProd;
use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class InfosBilleController extends AbstractController
{
    public function __construct(private AdministrationService $administrationService, private ManagerRegistry $registry, private  LoggerInterface $logger)
    {
    }

    #[Route('snvlt/requetes/infos/bille', name: 'infos_bille')]
    public function index(
        Request $request,
        UserRepository $userRepository,
        ManagerRegistry $registry,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        User $user = null,
        NotificationRepository $notification
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or
                $this->isGranted('ROLE_INDUSTRIEL') or
                $this->isGranted('ROLE_ADMINISTRATIF') or
                $this->isGranted('ROLE_MINEF') or
                $this->isGranted('ROLE_ADMIN')
            ) {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();



                return $this->render('requetes/infos_bille/index.html.twig', [
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'liste_parent'=>$permissions,
                    'exercice'=>$this->administrationService->getAnnee()->getAnnee()
                ]);

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }

    #[Route('snvlt/requetes/infos/bille/print/{numero_bille}/{id_source}/{source}', name: 'bille_print')]
    public function bille_print(
        Request $request,
        UserRepository $userRepository,
        ManagerRegistry $registry,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        User $user = null,
        string $numero_bille,
        string $source,
        string $id_source,
        NotificationRepository $notification
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or
                $this->isGranted('ROLE_INDUSTRIEL') or
                $this->isGranted('ROLE_ADMINISTRATIF') or
                $this->isGranted('ROLE_MINEF') or
                $this->isGranted('ROLE_ADMIN')
            ) {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                return $this->render('requetes/infos_bille/bille_print.html.twig', [
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'groupe'=>$code_groupe,
                    'liste_parent'=>$permissions,
                    'exercice'=>$this->administrationService->getAnnee()->getAnnee(),
                    'numero_bille'=>$numero_bille,
                    'source'=>$source,
                    'id_source'=>$id_source
                ]);

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }
    #[Route('snvlt/rechercher_source/bille/{numero_bille}', name: 'recherche_concessions')]
    public function recherche_concessions(
        Request $request,
        UserRepository $userRepository,
        ManagerRegistry $registry,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        User $user = null,
        string $numero_bille,
        NotificationRepository $notification
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or
                $this->isGranted('ROLE_INDUSTRIEL') or
                $this->isGranted('ROLE_ADMINISTRATIF') or
                $this->isGranted('ROLE_MINEF') or
                $this->isGranted('ROLE_ADMIN')
            ) {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();


                $liste_concessions = array();


                $numero = substr(strtoupper($numero_bille), 0, -1) ;
                $lettre = substr(strtoupper($numero_bille), -1);

                /******************* Recherche MINEF **********************/
                if ($this->isGranted('ROLE_ADMINISTRATIF') or $this->isGranted('ROLE_MINEF') or $this->isGranted('ROLE_ADMIN')){
                    // Recherche Dans BCBGFH-PEF
                    /*      'denomination'=> Numero de la forêt
                            'id_source'=> ID de la forêt + ID Type Document
                            'source'=> Type de Document                                                 */

                    $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['numero_lignepagebrh'=>$numero, 'lettre_lignepagebrh'=>$lettre]);
                    foreach ($billes as $bille){
                        $liste_concessions[] = array(
                            'denomination'=>$bille->getCodePagebrh()->getCodeDocbrh()->getCodeReprise()->getCodeAttribution()->getCodeForet()->getNumeroForet(),
                            'id_source'=>$bille->getCodePagebrh()->getCodeDocbrh()->getCodeReprise()->getCodeAttribution()->getCodeForet()->getId(). "-". $bille->getCodePagebrh()->getCodeDocbrh()->getTypeDocument()->getId(),
                            'source'=>$bille->getCodePagebrh()->getCodeDocbrh()->getTypeDocument()->getAbv()
                        );
                    }
                    // Recherche Dans BCBGFH-FC
                    $billes = $registry->getRepository(Lignepagebcbgfh::class)->findBy(['numero_lignepagebcbgfh'=>$numero, 'lettre_lignepagebcbgfh'=>$lettre]);
                    foreach ($billes as $bille){
                        $liste_concessions[] = array(
                            'denomination'=>$bille->getCodePagebcbgfh()->getCodeDocbcbgfh()->getCodeContrat()->getCodeForet()->getNumeroForet(),
                            'id_source'=>$bille->getCodePagebcbgfh()->getCodeDocbcbgfh()->getCodeContrat()->getCodeForet()->getId(). "-". $bille->getCodePagebcbgfh()->getCodeDocbcbgfh()->getTypeDocument()->getId(),
                            'source'=>$bille->getCodePagebcbgfh()->getCodeDocbcbgfh()->getTypeDocument()->getAbv()
                        );
                    }

                    // Recherche Dans BCBP
                    $billes = $registry->getRepository(Lignepagebcbp::class)->findBy(['numero_bille'=>$numero, 'lettre'=>$lettre]);
                    foreach ($billes as $bille){
                        $liste_concessions[] = array(
                            'denomination'=>$bille->getCodePagebcbp()->getCodeDocbcbp()->getCodeAutorisationPv()->getCodeAttributionPv()->getCodeParcelle()->getNumeroForet(),
                            'id_source'=>$bille->getCodePagebcbp()->getCodeDocbcbp()->getCodeAutorisationPv()->getCodeAttributionPv()->getCodeParcelle()->getId(). "-". $bille->getCodePagebcbp()->getCodeDocbcbp()->getTypeDocument()->getId(),
                            'source'=>$bille->getCodePagebcbp()->getCodeDocbcbp()->getTypeDocument()->getAbv()
                        );
                    }
                    sort($liste_concessions);

                    /******************* Recherche DR **********************/
                } elseif ($user->getCodeDr()){
                    // Recherche les BCBGFH de la DR
                    $cefs = $registry->getRepository(Cantonnement::class)->findBy(['code_dr'=>$user->getCodeDr()]);
                        foreach ($cefs as $cef){
                            $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$cef]);
                            foreach ($forets as $foret){
                                $attrs = $registry->getRepository(Attribution::class)->findBy(['code_foret'=>$foret]);
                                foreach ($attrs as $attr){
                                    $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution'=>$attr]);
                                    foreach ($reprises as $repris){
                                        $documents = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise'=>$repris]);
                                        foreach ($documents as $doc){
                                            $pages = $registry->getRepository(Pagebrh::class)->findBy(['code_docbrh'=>$doc]);
                                            foreach ($pages as $page){
                                                $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh'=>$page, 'numero_lignepagebrh'=>$numero, 'lettre_lignepagebrh'=>$lettre]);
                                                foreach ($billes as $bille){
                                                    $liste_concessions[] = array(
                                                        'id_source'=>$attr->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                        'denomination'=>$attr->getCodeForet()->getNumeroForet(),
                                                        'source'=>$doc->getTypeDocument()->getAbv()
                                                    );
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }

                    // Recherche les BCBGFH-FC de la DR
                    $cefs = $registry->getRepository(Cantonnement::class)->findBy(['code_dr'=>$user->getCodeDr()]);
                    foreach ($cefs as $cef){
                        $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$cef]);
                        foreach ($forets as $foret){
                            $contrats = $registry->getRepository(ContratBcbgfh::class)->findBy(['code_foret'=>$foret]);
                                foreach ($contrats as $contrat){
                                    $documents = $registry->getRepository(Documentbcbgfh::class)->findBy(['code_contrat'=>$contrat]);
                                    foreach ($documents as $doc){
                                        $pages = $registry->getRepository(Pagebcbgfh::class)->findBy(['code_docbcbgfh'=>$doc]);
                                        foreach ($pages as $page){
                                            $billes = $registry->getRepository(Lignepagebcbgfh::class)->findBy(['code_pagebcbgfh'=>$page, 'numero_lignepagebcbgfh'=>$numero, 'lettre_lignepagebcbgfh'=>$lettre]);
                                            foreach ($billes as $bille){
                                                $liste_concessions[] = array(
                                                    'id_source'=>$contrat->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                    'denomination'=>$contrat->getCodeForet()->getNumeroForet(),
                                                    'source'=>$doc->getTypeDocument()->getAbv()
                                                );
                                            }
                                        }
                                    }
                            }
                        }
                    }

                    // Recherche les BCBP de la DR
                    $cefs = $registry->getRepository(Cantonnement::class)->findBy(['code_dr'=>$user->getCodeDr()]);
                    foreach ($cefs as $cef){
                        $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$cef]);
                        foreach ($forets as $foret){
                            $attrs = $registry->getRepository(AttributionPv::class)->findBy(['code_parcelle'=>$foret]);
                            foreach ($attrs as $attr){
                                $auto_pvs = $registry->getRepository(AutorisationPv::class)->findBy(['code_attribution_pv'=>$attr]);
                                foreach ($auto_pvs as $auto_pv){
                                    $documents = $registry->getRepository(Documentbcbp::class)->findBy(['code_reprise'=>$auto_pv]);
                                    foreach ($documents as $doc){
                                        $pages = $registry->getRepository(Pagebcbp::class)->findBy(['code_docbcbp'=>$doc]);
                                        foreach ($pages as $page){
                                            $billes = $registry->getRepository(Lignepagebcbp::class)->findBy(['code_pagebcbp'=>$page, 'numero_bille '=>$numero, 'lettre'=>$lettre]);
                                            foreach ($billes as $bille){
                                                $liste_concessions[] = array(
                                                    'id_source'=>$attr->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                    'denomination'=>$attr->getCodeForet()->getNumeroForet(),
                                                    'source'=>$doc->getTypeDocument()->getAbv()
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    sort($liste_concessions);

                    /******************* Recherche DDEF **********************/
                } elseif ($user->getCodeDdef()){
                    // Recherche les BCBGFH de la DR
                    $cefs = $registry->getRepository(Cantonnement::class)->findBy(['code_ddef'=>$user->getCodeDdef()]);
                    foreach ($cefs as $cef){
                        $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$cef]);
                        foreach ($forets as $foret){
                            $attrs = $registry->getRepository(Attribution::class)->findBy(['code_foret'=>$foret]);
                            foreach ($attrs as $attr){
                                $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution'=>$attr]);
                                foreach ($reprises as $repris){
                                    $documents = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise'=>$repris]);
                                    foreach ($documents as $doc){
                                        $pages = $registry->getRepository(Pagebrh::class)->findBy(['code_docbrh'=>$doc]);
                                        foreach ($pages as $page){
                                            $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh'=>$page, 'numero_lignepagebrh'=>$numero, 'lettre_lignepagebrh'=>$lettre]);
                                            foreach ($billes as $bille){
                                                $liste_concessions[] = array(
                                                    'id_source'=>$attr->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                    'denomination'=>$attr->getCodeForet()->getNumeroForet(),
                                                    'source'=>$doc->getTypeDocument()->getAbv()
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // Recherche les BCBGFH-FC de la DR
                    $cefs = $registry->getRepository(Cantonnement::class)->findBy(['code_ddef'=>$user->getCodeDdef()]);
                    foreach ($cefs as $cef){
                        $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$cef]);
                        foreach ($forets as $foret){
                            $contrats = $registry->getRepository(ContratBcbgfh::class)->findBy(['code_foret'=>$foret]);
                            foreach ($contrats as $contrat){
                                $documents = $registry->getRepository(Documentbcbgfh::class)->findBy(['code_contrat'=>$contrat]);
                                foreach ($documents as $doc){
                                    $pages = $registry->getRepository(Pagebcbgfh::class)->findBy(['code_docbcbgfh'=>$doc]);
                                    foreach ($pages as $page){
                                        $billes = $registry->getRepository(Lignepagebcbgfh::class)->findBy(['code_pagebcbgfh'=>$page, 'numero_lignepagebcbgfh'=>$numero, 'lettre_lignepagebcbgfh'=>$lettre]);
                                        foreach ($billes as $bille){
                                            $liste_concessions[] = array(
                                                'id_source'=>$contrat->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                'denomination'=>$contrat->getCodeForet()->getNumeroForet(),
                                                'source'=>$doc->getTypeDocument()->getAbv()
                                            );
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // Recherche les BCBP de la DR
                    $cefs = $registry->getRepository(Cantonnement::class)->findBy(['code_ddef'=>$user->getCodeDdef()]);
                    foreach ($cefs as $cef){
                        $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$cef]);
                        foreach ($forets as $foret){
                            $attrs = $registry->getRepository(AttributionPv::class)->findBy(['code_parcelle'=>$foret]);
                            foreach ($attrs as $attr){
                                $auto_pvs = $registry->getRepository(AutorisationPv::class)->findBy(['code_attribution_pv'=>$attr]);
                                foreach ($auto_pvs as $auto_pv){
                                    $documents = $registry->getRepository(Documentbcbp::class)->findBy(['code_reprise'=>$auto_pv]);
                                    foreach ($documents as $doc){
                                        $pages = $registry->getRepository(Pagebcbp::class)->findBy(['code_docbcbp'=>$doc]);
                                        foreach ($pages as $page){
                                            $billes = $registry->getRepository(Lignepagebcbp::class)->findBy(['code_pagebcbp'=>$page, 'numero_bille '=>$numero, 'lettre'=>$lettre]);
                                            foreach ($billes as $bille){
                                                $liste_concessions[] = array(
                                                    'id_source'=>$attr->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                    'denomination'=>$attr->getCodeForet()->getNumeroForet(),
                                                    'source'=>$doc->getTypeDocument()->getAbv()
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    sort($liste_concessions);


                    /******************* Recherche CEF **********************/
                } elseif ($user->getCodeCantonnement()){

                    // Recherche les BCBGFH de la DR
                   $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$user->getCodeCantonnement()]);
                        foreach ($forets as $foret){
                            $attrs = $registry->getRepository(Attribution::class)->findBy(['code_foret'=>$foret]);
                            foreach ($attrs as $attr){
                                $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution'=>$attr]);
                                foreach ($reprises as $repris){
                                    $documents = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise'=>$repris]);
                                    foreach ($documents as $doc){
                                        $pages = $registry->getRepository(Pagebrh::class)->findBy(['code_docbrh'=>$doc]);
                                        foreach ($pages as $page){
                                            $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh'=>$page, 'numero_lignepagebrh'=>$numero, 'lettre_lignepagebrh'=>$lettre]);
                                            foreach ($billes as $bille){
                                                $liste_concessions[] = array(
                                                    'id_source'=>$attr->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                    'denomination'=>$attr->getCodeForet()->getNumeroForet(),
                                                    'source'=>$doc->getTypeDocument()->getAbv()
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        }

                    // Recherche les BCBGFH-FC de la DR
                   $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$user->getCodeCantonnement()]);
                        foreach ($forets as $foret){
                            $contrats = $registry->getRepository(ContratBcbgfh::class)->findBy(['code_foret'=>$foret]);
                            foreach ($contrats as $contrat){
                                $documents = $registry->getRepository(Documentbcbgfh::class)->findBy(['code_contrat'=>$contrat]);
                                foreach ($documents as $doc){
                                    $pages = $registry->getRepository(Pagebcbgfh::class)->findBy(['code_docbcbgfh'=>$doc]);
                                    foreach ($pages as $page){
                                        $billes = $registry->getRepository(Lignepagebcbgfh::class)->findBy(['code_pagebcbgfh'=>$page, 'numero_lignepagebcbgfh'=>$numero, 'lettre_lignepagebcbgfh'=>$lettre]);
                                        foreach ($billes as $bille){
                                            $liste_concessions[] = array(
                                                'id_source'=>$contrat->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                'denomination'=>$contrat->getCodeForet()->getNumeroForet(),
                                                'source'=>$doc->getTypeDocument()->getAbv()
                                            );
                                        }
                                    }
                                }
                            }
                        }


                    // Recherche les BCBP de la DR
                    $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$user->getCodeCantonnement()]);
                        foreach ($forets as $foret){
                            $attrs = $registry->getRepository(AttributionPv::class)->findBy(['code_parcelle'=>$foret]);
                            foreach ($attrs as $attr){
                                $auto_pvs = $registry->getRepository(AutorisationPv::class)->findBy(['code_attribution_pv'=>$attr]);
                                foreach ($auto_pvs as $auto_pv){
                                    $documents = $registry->getRepository(Documentbcbp::class)->findBy(['code_reprise'=>$auto_pv]);
                                    foreach ($documents as $doc){
                                        $pages = $registry->getRepository(Pagebcbp::class)->findBy(['code_docbcbp'=>$doc]);
                                        foreach ($pages as $page){
                                            $billes = $registry->getRepository(Lignepagebcbp::class)->findBy(['code_pagebcbp'=>$page, 'numero_bille '=>$numero, 'lettre'=>$lettre]);
                                            foreach ($billes as $bille){
                                                $liste_concessions[] = array(
                                                    'id_source'=>$attr->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                    'denomination'=>$attr->getCodeForet()->getNumeroForet(),
                                                    'source'=>$doc->getTypeDocument()->getAbv()
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        }

                    sort($liste_concessions);

                    /******************* Recherche PF **********************/
                } elseif ($user->getCodePosteControle()){



                    // Recherche les BCBGFH de la DR
                    $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$user->getCodePosteControle()->getCodeCantonnement()]);
                    foreach ($forets as $foret){
                        $attrs = $registry->getRepository(Attribution::class)->findBy(['code_foret'=>$foret]);
                        foreach ($attrs as $attr){
                            $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution'=>$attr]);
                            foreach ($reprises as $repris){
                                $documents = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise'=>$repris]);
                                foreach ($documents as $doc){
                                    $pages = $registry->getRepository(Pagebrh::class)->findBy(['code_docbrh'=>$doc]);
                                    foreach ($pages as $page){
                                        $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh'=>$page, 'numero_lignepagebrh'=>$numero, 'lettre_lignepagebrh'=>$lettre]);
                                        foreach ($billes as $bille){
                                            $liste_concessions[] = array(
                                                'id_source'=>$attr->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                'denomination'=>$attr->getCodeForet()->getNumeroForet(),
                                                'source'=>$doc->getTypeDocument()->getAbv()
                                            );
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // Recherche les BCBGFH-FC de la DR
                    $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$user->getCodePosteControle()->getCodeCantonnement()]);
                    foreach ($forets as $foret){
                        $contrats = $registry->getRepository(ContratBcbgfh::class)->findBy(['code_foret'=>$foret]);
                        foreach ($contrats as $contrat){
                            $documents = $registry->getRepository(Documentbcbgfh::class)->findBy(['code_contrat'=>$contrat]);
                            foreach ($documents as $doc){
                                $pages = $registry->getRepository(Pagebcbgfh::class)->findBy(['code_docbcbgfh'=>$doc]);
                                foreach ($pages as $page){
                                    $billes = $registry->getRepository(Lignepagebcbgfh::class)->findBy(['code_pagebcbgfh'=>$page, 'numero_lignepagebcbgfh'=>$numero, 'lettre_lignepagebcbgfh'=>$lettre]);
                                    foreach ($billes as $bille){
                                        $liste_concessions[] = array(
                                            'id_source'=>$contrat->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                            'denomination'=>$contrat->getCodeForet()->getNumeroForet(),
                                            'source'=>$doc->getTypeDocument()->getAbv()
                                        );
                                    }
                                }
                            }
                        }
                    }


                    // Recherche les BCBP de la DR
                    $forets = $registry->getRepository(Foret::class)->findBy(['code_cantonnement'=>$user->getCodePosteControle()->getCodeCantonnement()]);
                    foreach ($forets as $foret){
                        $attrs = $registry->getRepository(AttributionPv::class)->findBy(['code_parcelle'=>$foret]);
                        foreach ($attrs as $attr){
                            $auto_pvs = $registry->getRepository(AutorisationPv::class)->findBy(['code_attribution_pv'=>$attr]);
                            foreach ($auto_pvs as $auto_pv){
                                $documents = $registry->getRepository(Documentbcbp::class)->findBy(['code_reprise'=>$auto_pv]);
                                foreach ($documents as $doc){
                                    $pages = $registry->getRepository(Pagebcbp::class)->findBy(['code_docbcbp'=>$doc]);
                                    foreach ($pages as $page){
                                        $billes = $registry->getRepository(Lignepagebcbp::class)->findBy(['code_pagebcbp'=>$page, 'numero_bille '=>$numero, 'lettre'=>$lettre]);
                                        foreach ($billes as $bille){
                                            $liste_concessions[] = array(
                                                'id_source'=>$attr->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                'denomination'=>$attr->getCodeForet()->getNumeroForet(),
                                                'source'=>$doc->getTypeDocument()->getAbv()
                                            );
                                        }
                                    }
                                }
                            }
                        }
                    }

                    sort($liste_concessions);

                    /******************* Recherche EXPLOITANT **********************/
                } elseif ($this->isGranted('ROLE_EXPLOITANT')){

                    //Recherche dans les BCBGFH
                    $attributions = $registry->getRepository(Attribution::class)->findBy(['code_exploitant'=>$user->getCodeexploitant()]);
                    foreach($attributions as $attribution){
                        $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution'=>$attribution]);
                        foreach ($reprises as $reprise) {
                            $documents = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise'=>$reprise]);
                            foreach ($documents as $doc){
                                $pages = $registry->getRepository(Pagebrh::class)->findBy(['code_docbrh'=>$doc]);
                                foreach ($pages as $page){
                                    $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh'=>$page, 'numero_lignepagebrh'=>$numero, 'lettre_lignepagebrh'=>$lettre]);
                                    foreach ($billes as $bille){
                                        $liste_concessions[] = array(
                                            'id_source'=>$attribution->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                            'denomination'=>$attribution->getCodeForet()->getNumeroForet(),
                                            'source'=>$doc->getTypeDocument()->getAbv()
                                        );
                                    }
                                }
                            }
                        }
                    }

                    //Recherche dans les BCBGFH-FC
                    $contrats = $registry->getRepository(ContratBcbgfh::class)->findBy(['code_exploitant'=>$user->getCodeexploitant()]);
                    foreach ($contrats as $contrat) {
                            $documents = $registry->getRepository(Documentbcbgfh::class)->findBy(['code_contrat'=>$contrat]);
                            foreach ($documents as $doc){
                                $pages = $registry->getRepository(Pagebcbgfh::class)->findBy(['code_docbcbgfh'=>$doc]);
                                foreach ($pages as $page){
                                    $billes = $registry->getRepository(Lignepagebcbgfh::class)->findBy(['code_pagebcbgfh'=>$page, 'numero_lignepagebcbgfh'=>$numero, 'lettre_lignepagebcbgfh'=>$lettre]);
                                    foreach ($billes as $bille){
                                        $liste_concessions[] = array(
                                            'id_source'=>$contrat->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                            'denomination'=>$contrat->getCodeForet()->getNumeroForet(),
                                            'source'=>$doc->getTypeDocument()->getAbv()
                                        );
                                    }
                                }
                            }

                    }

                    //Recherche dans les BCBP
                    $autorisations = $registry->getRepository(AutorisationPv::class)->findBy(['code_exploitant'=>$user->getCodeexploitant()]);
                    foreach ($autorisations as $autorisation) {
                            $documents = $registry->getRepository(Documentbcbp::class)->findBy(['code_autorisation_pv'=>$autorisation]);
                            foreach ($documents as $doc){
                                $pages = $registry->getRepository(Pagebcbp::class)->findBy(['code_docbcbp'=>$doc]);
                                foreach ($pages as $page){
                                    $billes = $registry->getRepository(Lignepagebcbp::class)->findBy(['code_pagebcbp'=>$page, 'numero_bille'=>$numero, 'lettre'=>$lettre]);
                                    foreach ($billes as $bille){
                                        $liste_concessions[] = array(
                                            'id_source'=>$attribution->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                            'denomination'=>$attribution->getCodeForet()->getNumeroForet(),
                                            'source'=>$doc->getTypeDocument()->getAbv()
                                        );
                                    }
                                }
                            }
                        }

                    sort($liste_concessions);

                    /******************* Recherche INDUSTRIEL **********************/
                } elseif ($this->isGranted('ROLE_INDUSTRIEL')){
                    $document_ljes = $registry->getRepository(Documentlje::class)->findBy([
                        'code_usine'=>$user->getCodeindustriel()
                    ]);
                    foreach ($document_ljes as $lje){
                        $pagesljes = $registry->getRepository(Pagelje::class)->findBy(['code_doclje'=>$lje]);
                        foreach ($pagesljes as $pageslje){
                            $billeslje = $registry->getRepository(Lignepagelje::class)->findBy(['numero_arbre'=>$numero, 'lettre'=>$lettre, 'code_pagelje'=>$pageslje]);
                            foreach ($billeslje as $bille){
                                if ($bille->getCodeTypeDoc()->getId() == "2"){
                                    if ($registry->getRepository(Pagebrh::class)->find($bille->getCodeFeuillet())){
                                        if ($registry->getRepository(Pagebrh::class)->find($bille->getCodeFeuillet())->getCodeDocbrh()){
                                            $att = $registry->getRepository(Pagebrh::class)->find($bille->getCodeFeuillet())
                                            ->getCodeDocbrh()->getCodeReprise()->getCodeAttribution();
                                            $doc = $registry->getRepository(Pagebrh::class)->find($bille->getCodeFeuillet())->getCodeDocbrh();
                                            $liste_concessions[] = array(
                                                'id_source'=>$att->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                'denomination'=>$att->getCodeForet()->getNumeroForet(),
                                                'source'=>$doc->getTypeDocument()->getAbv()
                                            );
                                        }
                                    }


                                }  elseif ($bille->getCodeTypeDoc()->getId() == "3"){
                                    if ($registry->getRepository(Pagebcbp::class)->find($bille->getCodeFeuillet())){
                                        if ($registry->getRepository(Pagebcbp::class)->find($bille->getCodeFeuillet())->getCodeDocbcbp()){
                                            $att = $registry->getRepository(Pagebcbp::class)->find($bille->getCodeFeuillet())
                                            ->getCodeDocbcbp()->getCodeAutorisationPv()->getCodeAttributionPv();
                                            $doc = $registry->getRepository(Pagebcbp::class)->find($bille->getCodeFeuillet())->getCodeDocbcbp();
                                            $liste_concessions[] = array(
                                                'id_source'=>$att->getCodeParcelle()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                'denomination'=>$att->getCodeParcelle()->getNumeroForet(),
                                                'source'=>$doc->getTypeDocument()->getAbv()
                                            );
                                        }
                                    }

                                } elseif ($bille->getCodeTypeDoc()->getId() == "21"){
                                    if ($registry->getRepository(Pagebcbgfh::class)->find($bille->getCodeFeuillet())){
                                        if ($registry->getRepository(Pagebcbgfh::class)->find($bille->getCodeFeuillet())->getCodeDocbcbgfh()){
                                            $att = $registry->getRepository(Pagebcbgfh::class)->find($bille->getCodeFeuillet())
                                                ->getCodeDocbcbgfh()->getCodeContrat();
                                            $doc = $registry->getRepository(Pagebcbgfh::class)->find($bille->getCodeFeuillet())->getCodeDocbcbgfh();
                                            $liste_concessions[] = array(
                                                'id_source'=>$att->getCodeForet()->getId(). "-". $doc->getTypeDocument()->getId(),
                                                'denomination'=>$att->getCodeForet()->getNumeroForet(),
                                                'source'=>$doc->getTypeDocument()->getAbv()
                                            );
                                        }
                                    }

                                }
                            }
                        }
                    }
                    sort($liste_concessions);
                }

                return  new JsonResponse(json_encode($liste_concessions));


            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }

    #[Route('snvlt/rechercher_bille/infos/{numero_bille}/{id_source}', name: 'recherche_bille_source')]
    public function recherche_bille_source(
        Request $request,
        UserRepository $userRepository,
        ManagerRegistry $registry,
        string $numero_bille,
        string $id_source
    ): Response
    {

        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_EXPLOITANT') or
                $this->isGranted('ROLE_INDUSTRIEL') or
                $this->isGranted('ROLE_ADMINISTRATIF') or
                $this->isGranted('ROLE_MINEF') or
                $this->isGranted('ROLE_ADMIN')
            ) {
                $reponse = array();
                try {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();


                    $info_bille = array();

                    // Recupère le numero de bille et la lettre
                    $numero = substr(strtoupper($numero_bille), 0, -1);
                    $lettre = strtoupper(substr(strtoupper($numero_bille), -1));

                    // Recupere les IDs de la forêt et du Type Document

                    $id_typeDoc = trim(explode("-", $id_source)[1]);
                    $id_foret = explode("-", $id_source)[0];

                    $foret = $registry->getRepository(Foret::class)->find($id_foret);
                    $typeDoc = $registry->getRepository(TypeDocumentStatistique::class)->find($id_typeDoc);
                    //dd($typeDoc->getAbv());
                    if ($foret && $typeDoc) {

                        if ($id_typeDoc == 2) {  // BCBGFH
                            $attributions = $registry->getRepository(Attribution::class)->findBy(['code_foret' => $foret]);
                            foreach ($attributions as $attribution) {
                                $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution' => $attribution]);
                                foreach ($reprises as $reprise) {
                                    $documents = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise' => $reprise]);
                                    foreach ($documents as $doc) {
                                        $pages = $registry->getRepository(Pagebrh::class)->findBy(['code_docbrh' => $doc]);
                                        foreach ($pages as $page) {
                                            $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh' => $page, 'numero_lignepagebrh' => $numero, 'lettre_lignepagebrh' => $lettre]);
                                            foreach ($billes as $bille) {
                                                $fiche_inventaire = "";
                                                $num_arbre_inventaire = "";
                                                $inventaire = "Aucun";
                                                if ($bille->getCodeLigneCp()) {
                                                    if ($bille->getCodeLigneCp()->getCodeInv()) {
                                                        if ($bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()) {
                                                            $fiche_inventaire = $bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()->getId() . " du " . $bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()->getCreatedAt()->format('d/m/Y');
                                                            $num_arbre_inventaire = $bille->getCodeLigneCp()->getCodeInv()->getNumeroArbre();
                                                            $inventaire = "Arbre N° " . $num_arbre_inventaire . " de la fiche de prospection forestière N° " . $fiche_inventaire;
                                                        }
                                                    }
                                                }
                                                /*declarations variable Transfo et Production */
                                                $doclje = "";
                                                $nb_billons = 0;
                                                $date_dechargement = "";
                                                $tronconnee = false;
                                                $liste_billon = "";
                                                /*Fin déclaration*/

                                                $ligne_lje = $registry->getRepository(Lignepagelje::class)->findOneBy(['code_feuillet' => $page, 'numero_arbre' => $numero, 'lettre' => $lettre]);
                                                $date_tronconnage = "";
                                                $info_billons = array();
                                                //dd($ligne_lje);
                                                if ($ligne_lje) {
                                                    $doclje = $ligne_lje->getCodePagelje()->getCodeDoclje()->getNumeroDoclje() . " [page N° " . $ligne_lje->getCodePagelje()->getNumeroPagelje() . "]";
                                                    $date_dechargement = $ligne_lje->getDateDechargement()->format('d/m/Y');
                                                    if ($ligne_lje->isTronconnee()) {
                                                        $tronconnee = true;
                                                    }
                                                    $nb_billons = $ligne_lje->getBillons()->count();

                                                    if ($nb_billons > 0) {
                                                        foreach ($ligne_lje->getBillons() as $billon) {
                                                            $date_tronconnage = $billon->getDateBillonnage()->format('d/m/Y');
                                                            $liste_billon = $liste_billon . " - " . $billon->getNumeroBillon();
                                                        }
                                                        $info_billons = $this->recherche_billons_source($ligne_lje->getId());
                                                    }

                                                }
                                                $info_bille[] = array(
                                                    'id_bille' => $bille->getId(),
                                                    'type_foret' => $foret->getCodeTypeForet()->getLibelle(),
                                                    'numero_bille' => $bille->getNumeroLignepagebrh() . $bille->getLettreLignepagebrh(),
                                                    'fiche_inventaire' => $inventaire,
                                                    'arbre_inv' => $num_arbre_inventaire,
                                                    'essence' => $bille->getNomEssencebrh()->getNomVernaculaire(),
                                                    'zh' => $bille->getZhLignepagebrh()->getZone(),
                                                    'x' => $bille->getXLignepagebrh(),
                                                    'y' => $bille->getYLignepagebrh(),
                                                    'lng' => $bille->getLongeurLignepagebrh(),
                                                    'dm' => $bille->getDiametreLignepagebrh(),
                                                    'cubage' => $bille->getCubageLignepagebrh(),
                                                    'operateur' => $attribution->getCodeExploitant()->getSigle() . " [code :" . $attribution->getCodeExploitant()->getNumeroExploitant() . " | Marteau :" . $attribution->getCodeExploitant()->getMarteauExploitant() . "]",
                                                    'cantonnement' => $foret->getCodeCantonnement()->getNomCantonnement(),
                                                    'dr' => $foret->getCodeCantonnement()->getCodeDr()->getDenomination(),
                                                    'source' => $foret->getDenomination(),
                                                    'chauffeur' => $page->getChauffeurbrh() ? $page->getChauffeurbrh() : "",
                                                    'immat' => $page->getImmatcamion() ? $page->getImmatcamion() : "",
                                                    'date_transport' => $page->getDateChargementbrh()->format('d/m/Y'),
                                                    'photo' => $page->getPhoto(),
                                                    'destination' => $page->getDestinationPagebrh(),
                                                    'parc_usine' => $page->getParcUsineBrh()->getSigle(),
                                                    'is_lje' => $page->isEntreLje(),
                                                    'lje' => $doclje,
                                                    'doc_exploitation' => $doc->getTypeDocument()->getAbv() . "  => " . $doc->getNumeroDocbrh(),
                                                    'date_dechargement' => $date_dechargement,
                                                    'tronconnee' => $tronconnee,
                                                    'nb_billons' => $nb_billons,
                                                    'billons' => $liste_billon,
                                                    'date_tronconnage' => $date_tronconnage,
                                                    'info_billons' => $info_billons
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        } elseif ($id_typeDoc == 3) {  // BCBP
                            $attributions = $registry->getRepository(Attribution::class)->findBy(['code_foret' => $foret]);
                            foreach ($attributions as $attribution) {
                                $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution' => $attribution]);
                                foreach ($reprises as $reprise) {
                                    $documents = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise' => $reprise]);
                                    foreach ($documents as $doc) {
                                        $pages = $registry->getRepository(Pagebrh::class)->findBy(['code_docbrh' => $doc]);
                                        foreach ($pages as $page) {
                                            $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh' => $page, 'numero_lignepagebrh' => $numero, 'lettre_lignepagebrh' => $lettre]);
                                            foreach ($billes as $bille) {
                                                $fiche_inventaire = "";
                                                $num_arbre_inventaire = "";
                                                $inventaire = "Aucun";
                                                if ($bille->getCodeLigneCp()) {
                                                    if ($bille->getCodeLigneCp()->getCodeInv()) {
                                                        if ($bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()) {
                                                            $fiche_inventaire = $bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()->getId() . " du " . $bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()->getCreatedAt()->format('d/m/Y');
                                                            $num_arbre_inventaire = $bille->getCodeLigneCp()->getCodeInv()->getNumeroArbre();
                                                            $inventaire = "Arbre N° " . $num_arbre_inventaire . " de la fiche de prospection forestière N° " . $fiche_inventaire;
                                                        }
                                                    }
                                                }
                                                /*declarations variable Transfo et Production */
                                                $doclje = "";
                                                $nb_billons = 0;
                                                $date_dechargement = "";
                                                $tronconnee = false;
                                                $liste_billon = "";
                                                /*Fin déclaration*/

                                                $ligne_lje = $registry->getRepository(Lignepagelje::class)->findOneBy(['code_feuillet' => $page, 'numero_arbre' => $numero, 'lettre' => $lettre]);
                                                $date_tronconnage = "";
                                                $info_billons = array();
                                                //dd($ligne_lje);
                                                if ($ligne_lje) {
                                                    $doclje = $ligne_lje->getCodePagelje()->getCodeDoclje()->getNumeroDoclje() . " [page N° " . $ligne_lje->getCodePagelje()->getNumeroPagelje() . "]";
                                                    $date_dechargement = $ligne_lje->getDateDechargement()->format('d/m/Y');
                                                    if ($ligne_lje->isTronconnee()) {
                                                        $tronconnee = true;
                                                    }
                                                    $nb_billons = $ligne_lje->getBillons()->count();

                                                    if ($nb_billons > 0) {
                                                        foreach ($ligne_lje->getBillons() as $billon) {
                                                            $date_tronconnage = $billon->getDateBillonnage()->format('d/m/Y');
                                                            $liste_billon = $liste_billon . " - " . $billon->getNumeroBillon();
                                                        }
                                                        $info_billons = $this->recherche_billons_source($ligne_lje->getId());
                                                    }

                                                }
                                                $info_bille[] = array(
                                                    'id_bille' => $bille->getId(),
                                                    'type_foret' => $foret->getCodeTypeForet()->getLibelle(),
                                                    'numero_bille' => $bille->getNumeroLignepagebrh() . $bille->getLettreLignepagebrh(),
                                                    'fiche_inventaire' => $inventaire,
                                                    'arbre_inv' => $num_arbre_inventaire,
                                                    'essence' => $bille->getNomEssencebrh()->getNomVernaculaire(),
                                                    'zh' => $bille->getZhLignepagebrh()->getZone(),
                                                    'x' => $bille->getXLignepagebrh(),
                                                    'y' => $bille->getYLignepagebrh(),
                                                    'lng' => $bille->getLongeurLignepagebrh(),
                                                    'dm' => $bille->getDiametreLignepagebrh(),
                                                    'cubage' => $bille->getCubageLignepagebrh(),
                                                    'operateur' => $attribution->getCodeExploitant()->getSigle() . " [code :" . $attribution->getCodeExploitant()->getNumeroExploitant() . " | Marteau :" . $attribution->getCodeExploitant()->getMarteauExploitant() . "]",
                                                    'cantonnement' => $foret->getCodeCantonnement()->getNomCantonnement(),
                                                    'dr' => $foret->getCodeCantonnement()->getCodeDr()->getDenomination(),
                                                    'source' => $foret->getDenomination(),
                                                    'chauffeur' => $page->getChauffeurbrh() ? $page->getChauffeurbrh() : "",
                                                    'immat' => $page->getImmatcamion() ? $page->getImmatcamion() : "",
                                                    'date_transport' => $page->getDateChargementbrh()->format('d/m/Y'),
                                                    'photo' => $page->getPhoto(),
                                                    'destination' => $page->getDestinationPagebrh(),
                                                    'parc_usine' => $page->getParcUsineBrh()->getSigle(),
                                                    'is_lje' => $page->isEntreLje(),
                                                    'lje' => $doclje,
                                                    'doc_exploitation' => $doc->getTypeDocument()->getAbv() . "  => " . $doc->getNumeroDocbrh(),
                                                    'date_dechargement' => $date_dechargement,
                                                    'tronconnee' => $tronconnee,
                                                    'nb_billons' => $nb_billons,
                                                    'billons' => $liste_billon,
                                                    'date_tronconnage' => $date_tronconnage,
                                                    'info_billons' => $info_billons
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        } elseif ($id_typeDoc == 4) {   // BCBP
                            $attributions = $registry->getRepository(AttributionPv::class)->findBy(['code_parcelle' => $foret]);
                            foreach ($attributions as $attribution) {
                                $reprises = $registry->getRepository(AutorisationPv::class)->findBy(['code_attribution_pv' => $attribution]);
                                foreach ($reprises as $reprise) {
                                    $documents = $registry->getRepository(Documentbcbp::class)->findBy(['code_autorisation_pv' => $reprise]);
                                    foreach ($documents as $doc) {
                                        $pages = $registry->getRepository(Pagebcbp::class)->findBy(['code_docbcbp' => $doc]);
                                        foreach ($pages as $page) {
                                            $billes = $registry->getRepository(Lignepagebcbp::class)->findBy(['code_pagebcbp' => $page, 'numero_bille' => $numero, 'lettre' => $lettre]);
                                            foreach ($billes as $bille) {

                                                /*declarations variable Transfo et Production */
                                                $doclje = "";
                                                $nb_billons = 0;
                                                $date_dechargement = "";
                                                $tronconnee = false;
                                                $liste_billon = "";
                                                /*Fin déclaration*/

                                                $ligne_lje = $registry->getRepository(Lignepagelje::class)->findOneBy(['code_feuillet' => $page, 'numero_arbre' => $numero, 'lettre' => $lettre]);
                                                $date_tronconnage = "";
                                                $info_billons = array();

                                                if ($ligne_lje) {
                                                    $doclje = $ligne_lje->getCodePagelje()->getCodeDoclje()->getNumeroDoclje() . " [page N° " . $ligne_lje->getCodePagelje()->getNumeroPagelje() . "]";
                                                    $date_dechargement = $ligne_lje->getDateDechargement()->format('d/m/Y');
                                                    if ($ligne_lje->isTronconnee()) {
                                                        $tronconnee = true;
                                                    }
                                                    $nb_billons = $ligne_lje->getBillons()->count();

                                                    if ($nb_billons > 0) {
                                                        foreach ($ligne_lje->getBillons() as $billon) {
                                                            $date_tronconnage = $billon->getDateBillonnage()->format('d/m/Y');
                                                            $liste_billon = $liste_billon . " - " . $billon->getNumeroBillon();
                                                        }
                                                        $info_billons = $this->recherche_billons_source($ligne_lje->getId());
                                                    }

                                                }
                                                $info_bille[] = array(
                                                    'id_bille' => $bille->getId(),
                                                    'type_foret' => $foret->getCodeTypeForet()->getLibelle(),
                                                    'numero_bille' => $bille->getNumeroLignepagebrh() . $bille->getLettreLignepagebrh(),
                                                    'fiche_inventaire' => '',
                                                    'arbre_inv' => "",
                                                    'essence' => $bille->getNomEssencebrh()->getNomVernaculaire(),
                                                    'zh' => $bille->getZhLignepagebrh()->getZone(),
                                                    'x' => $bille->getXLignepagebrh(),
                                                    'y' => $bille->getYLignepagebrh(),
                                                    'lng' => $bille->getLongeurLignepagebrh(),
                                                    'dm' => $bille->getDiametreLignepagebrh(),
                                                    'cubage' => $bille->getCubageLignepagebrh(),
                                                    'operateur' => $attribution->getCodeExploitant()->getSigle() . " [code :" . $attribution->getCodeExploitant()->getNumeroExploitant() . " | Marteau :" . $attribution->getCodeExploitant()->getMarteauExploitant() . "]",
                                                    'cantonnement' => $foret->getCodeCantonnement()->getNomCantonnement(),
                                                    'dr' => $foret->getCodeCantonnement()->getCodeDr()->getDenomination(),
                                                    'source' => $foret->getDenomination(),
                                                    'chauffeur' => $page->getChauffeurbrh() ? $page->getChauffeurbrh() : "",
                                                    'immat' => $page->getImmatcamion() ? $page->getImmatcamion() : "",
                                                    'date_transport' => $page->getDateChargementbrh()->format('d/m/Y'),
                                                    'photo' => $page->getPhoto(),
                                                    'destination' => $page->getDestinationPagebrh(),
                                                    'parc_usine' => $page->getParcUsineBrh()->getSigle(),
                                                    'is_lje' => $page->isEntreLje(),
                                                    'lje' => $doclje,
                                                    'doc_exploitation' => $doc->getTypeDocument()->getAbv() . "  => " . $doc->getNumeroDocbrh(),
                                                    'date_dechargement' => $date_dechargement,
                                                    'tronconnee' => $tronconnee,
                                                    'nb_billons' => $nb_billons,
                                                    'billons' => $liste_billon,
                                                    'date_tronconnage' => $date_tronconnage,
                                                    'info_billons' => $info_billons
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        } elseif ($id_typeDoc == 21) {   // BCBGFH-FC
                            $attributions = $registry->getRepository(Attribution::class)->findBy(['code_foret' => $foret]);
                            foreach ($attributions as $attribution) {
                                $reprises = $registry->getRepository(Reprise::class)->findBy(['code_attribution' => $attribution]);
                                foreach ($reprises as $reprise) {
                                    $documents = $registry->getRepository(Documentbrh::class)->findBy(['code_reprise' => $reprise]);
                                    foreach ($documents as $doc) {
                                        $pages = $registry->getRepository(Pagebrh::class)->findBy(['code_docbrh' => $doc]);
                                        foreach ($pages as $page) {
                                            $billes = $registry->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh' => $page, 'numero_lignepagebrh' => $numero, 'lettre_lignepagebrh' => $lettre]);
                                            foreach ($billes as $bille) {
                                                $fiche_inventaire = "";
                                                $num_arbre_inventaire = "";
                                                $inventaire = "Aucun";
                                                if ($bille->getCodeLigneCp()) {
                                                    if ($bille->getCodeLigneCp()->getCodeInv()) {
                                                        if ($bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()) {
                                                            $fiche_inventaire = $bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()->getId() . " du " . $bille->getCodeLigneCp()->getCodeInv()->getCodeFicheProspection()->getCreatedAt()->format('d/m/Y');
                                                            $num_arbre_inventaire = $bille->getCodeLigneCp()->getCodeInv()->getNumeroArbre();
                                                            $inventaire = "Arbre N° " . $num_arbre_inventaire . " de la fiche de prospection forestière N° " . $fiche_inventaire;
                                                        }
                                                    }
                                                }
                                                /*declarations variable Transfo et Production */
                                                $doclje = "";
                                                $nb_billons = 0;
                                                $date_dechargement = "";
                                                $tronconnee = false;
                                                $liste_billon = "";
                                                /*Fin déclaration*/

                                                $ligne_lje = $registry->getRepository(Lignepagelje::class)->findOneBy(['code_feuillet' => $page, 'numero_arbre' => $numero, 'lettre' => $lettre]);
                                                $date_tronconnage = "";
                                                $info_billons = array();
                                                //dd($ligne_lje);
                                                if ($ligne_lje) {
                                                    $doclje = $ligne_lje->getCodePagelje()->getCodeDoclje()->getNumeroDoclje() . " [page N° " . $ligne_lje->getCodePagelje()->getNumeroPagelje() . "]";
                                                    $date_dechargement = $ligne_lje->getDateDechargement()->format('d/m/Y');
                                                    if ($ligne_lje->isTronconnee()) {
                                                        $tronconnee = true;
                                                    }
                                                    $nb_billons = $ligne_lje->getBillons()->count();

                                                    if ($nb_billons > 0) {
                                                        foreach ($ligne_lje->getBillons() as $billon) {
                                                            $date_tronconnage = $billon->getDateBillonnage()->format('d/m/Y');
                                                            $liste_billon = $liste_billon . " - " . $billon->getNumeroBillon();
                                                        }
                                                        $info_billons = $this->recherche_billons_source($ligne_lje->getId());
                                                    }

                                                }
                                                $info_bille[] = array(
                                                    'id_bille' => $bille->getId(),
                                                    'type_foret' => $foret->getCodeTypeForet()->getLibelle(),
                                                    'numero_bille' => $bille->getNumeroLignepagebrh() . $bille->getLettreLignepagebrh(),
                                                    'fiche_inventaire' => $inventaire,
                                                    'arbre_inv' => $num_arbre_inventaire,
                                                    'essence' => $bille->getNomEssencebrh()->getNomVernaculaire(),
                                                    'zh' => $bille->getZhLignepagebrh()->getZone(),
                                                    'x' => $bille->getXLignepagebrh(),
                                                    'y' => $bille->getYLignepagebrh(),
                                                    'lng' => $bille->getLongeurLignepagebrh(),
                                                    'dm' => $bille->getDiametreLignepagebrh(),
                                                    'cubage' => $bille->getCubageLignepagebrh(),
                                                    'operateur' => $attribution->getCodeExploitant()->getSigle() . " [code :" . $attribution->getCodeExploitant()->getNumeroExploitant() . " | Marteau :" . $attribution->getCodeExploitant()->getMarteauExploitant() . "]",
                                                    'cantonnement' => $foret->getCodeCantonnement()->getNomCantonnement(),
                                                    'dr' => $foret->getCodeCantonnement()->getCodeDr()->getDenomination(),
                                                    'source' => $foret->getDenomination(),
                                                    'chauffeur' => $page->getChauffeurbrh() ? $page->getChauffeurbrh() : "",
                                                    'immat' => $page->getImmatcamion() ? $page->getImmatcamion() : "",
                                                    'date_transport' => $page->getDateChargementbrh()->format('d/m/Y'),
                                                    'photo' => $page->getPhoto(),
                                                    'destination' => $page->getDestinationPagebrh(),
                                                    'parc_usine' => $page->getParcUsineBrh()->getSigle(),
                                                    'is_lje' => $page->isEntreLje(),
                                                    'lje' => $doclje,
                                                    'doc_exploitation' => $doc->getTypeDocument()->getAbv() . "  => " . $doc->getNumeroDocbrh(),
                                                    'date_dechargement' => $date_dechargement,
                                                    'tronconnee' => $tronconnee,
                                                    'nb_billons' => $nb_billons,
                                                    'billons' => $liste_billon,
                                                    'date_tronconnage' => $date_tronconnage,
                                                    'info_billons' => $info_billons
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        // Log SNVLT
                        $description =  "L'utilisateur ".$user. " a exécuté une requête sur la  <b>recherche d\'informations grumes</b><br>  [<u>Bille</u> : <span style='color:red'>" . $numero_bille . "</span> - <u> Forêt </u> : <span style='color:red'>" . $foret->getNumeroForet() . "</span>]";
                        $this->administrationService->save_action(
                            $user,
                            "TRACABILITE_BILLE",
                            "CONSULTATION",
                            new \DateTimeImmutable(),
                            $description
                        );
                        // Logger
                        $this->logger->info($description);

                        return new JsonResponse(json_encode($info_bille));
                    }
                }catch (\Throwable $throwable){
                    return new JsonResponse(json_encode(['code'=>0, 'msg'=>$throwable->getTrace()]));
                }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }

    }


    public function recherche_billons_source(int $id_bille): array
    {

                $data = array();


                $bille = $this->registry->getRepository(Lignepagelje::class)->find($id_bille) ;
                if ($bille){
                // Vérifie si la bille a été tronçonnée
                    if ($bille->isTronconnee()){
                        //Recherche les billons
                        $billons = $bille->getBillons();
                        foreach ($billons as $billon){
                            $nb_elements = 0;
                            $type_transfo = "AUCUNE";
                            $info_deroulage = "";
                            if ($billon->getTypeTransformation()){
                                $type_transfo = $billon->getTypeTransformation()->getLibelle();

                            }
                            $vol_prod = 0;
                            $nb_elts_prod = 0;
                            if ($type_transfo == "DEROULAGE"){
                                //Recherche de la fiche de Tronconnage
                                    $fiche_T = $billon->getCodeLot();
                                // Recherche des fiches de Production liées à la fiche de tronçonnage
                                    $fiche_P = $fiche_T->getFicheLotProds();
                                    foreach ($fiche_P as $fiche){
                                        $vol_prod = $vol_prod + $fiche->getVolume();
                                        // Recupère le nombre d'éléments
                                        $elts = $fiche->getElements();
                                        foreach ($elts as $elt){
                                            $nb_elts_prod = $nb_elts_prod +  $elt->getNombre();
                                        }
                                        $info_deroulage = "FP du " . $fiche->getDateFiche()->format('d/m/Y').
                                            " [nb feuilles : " . $nb_elts_prod . " - Volume :".round($vol_prod,3);
                                    }


                            }

                            if ($billon->getCodeLot()){
                                $dateLot = $billon->getCodeLot()->getDateLot()->format('d/m/Y');
                            } else {
                                $dateLot = "-";
                            }
                            foreach ($billon->getElements() as $element){
                                $nb_elements = $nb_elements + $element->getNombre();
                            }

                            $data[] = array(
                                'numero_billon'=>$billon->getNumeroBillon(),
                                'id_billon'=>$billon->getId(),
                                'nb_elements'=>$nb_elements,
                                'type_transfo'=>$type_transfo,
                                'lng'=>$billon->getLng(),
                                'dm'=>$billon->getDm(),
                                'vol'=>$billon->getVolume(),
                                'code_fiche'=>$dateLot,
                                'fiche_prod'=>$info_deroulage
                            );
                        }

                    }
                }
                sort($data);
                return  $data;
    }
}
