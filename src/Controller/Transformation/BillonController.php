<?php

namespace App\Controller\Transformation;

use App\Controller\Services\AdministrationService;
use App\Controller\Services\Utils;
use App\Entity\Administration\DocStatsGen;
use App\Entity\DocStats\Entetes\Documentlje;
use App\Entity\DocStats\Pages\Pagebcbgfh;
use App\Entity\DocStats\Pages\Pagebcbp;
use App\Entity\DocStats\Pages\Pagebrh;
use App\Entity\DocStats\Pages\Pagelje;
use App\Entity\DocStats\Saisie\Lignepagebrh;
use App\Entity\DocStats\Saisie\Lignepagelje;
use App\Entity\References\Essence;
use App\Entity\References\TypeTransformation;
use App\Entity\References\Usine;
use App\Entity\Transformation\Billon;
use App\Entity\Transformation\Elements;
use App\Entity\Transformation\FicheLot;
use App\Entity\Transformation\FicheLotProd;
use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\DocStats\Pages\PagebrhRepository;
use App\Repository\GroupeRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\References\PageDocGenRepository;
use App\Repository\Transformation\BillonRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Tests\TestApplication\Entity\Bill;
use PHPUnit\Util\Type;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\Date;
use Symfony\Contracts\Translation\TranslatorInterface;

class BillonController extends AbstractController
{

    public function __construct(private TranslatorInterface $translator, private Utils $utils, private AdministrationService $administrationService)
    {
    }


    #[Route('/snvlt/trans/billon/gen', name: 'app_trans_ind_billon')]
    public function billon_interface_industriel(ManagerRegistry $registry,
                                                BillonRepository $billonRepository,
                                                Request $request,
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
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                // $billons = $registry->getRepository(Billon::class)->find($user->);

                //$response = new QrCodeResponse($doctrine->getUniqueDoc());
                return $this->render('transformation/billon/index.html.twig', [
                    //'qr_code_doc' => $response,
                    'billes_non_decoupes'=>$registry->getRepository(Lignepagelje::class)->findAll(),
                    'type_transfo'=>$registry->getRepository(TypeTransformation::class)->findAll(),
                    'billons'=>$registry->getRepository(Billon::class)->findAll(),
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'liste_parent'=>$permissions,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'groupe'=>$code_groupe,
                    'essences'=>$registry->getRepository(Essence::class)->findAll(),
                    'usines'=>$registry->getRepository(Usine::class)->findBy([], ['sigle'=>'ASC']),
                ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/trans/billon/stock', name: 'stock_billon')]
    public function stock_billon(ManagerRegistry $registry,
                                 BillonRepository $billonRepository,
                                 Request $request,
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
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                return $this->render('transformation/billon/stock.html.twig', [
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'liste_parent'=>$permissions,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'groupe'=>$code_groupe
                ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/trans/allbillon/stock/{date_debut}/{date_fin}', name: 'stock_billon_json')]
    public function stock_billon_json(ManagerRegistry $registry,
                                      BillonRepository $billonRepository,
                                      Request $request,
                                      string $date_debut,
                                      string $date_fin,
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
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $billons = array();

                if ($user->getCodeindustriel()){
                    $mes_lje = $registry->getRepository(Documentlje::class)->findBy(['code_usine'=>$user->getCodeindustriel()]);
                    foreach($mes_lje as $lje){
                        $mes_pages = $registry->getRepository(Pagelje::class)->findBy(['code_doclje'=>$lje]);
                        foreach($mes_pages as $page){
                            $mes_billes = $registry->getRepository(Lignepagelje::class)->findBy(['code_pagelje'=>$page]);
                            foreach($mes_billes as $bille){
                                $mes_billons = $registry->getRepository(Billon::class)->findBy(['code_lignepagelje'=>$bille]);


                                foreach($mes_billons as $billon){
                                    if (!$billon->isClotureProd()){
                                        $datedebut = \DateTime::createFromFormat('Y-m-d', $date_debut);
                                        $datefin = \DateTime::createFromFormat('Y-m-d', $date_fin);
                                        //dd($datedebut);
                                        if($billon->getDateBillonnage() >= $datedebut && $billon->getDateBillonnage() <= $datefin){
                                            $elts = $registry->getRepository(Elements::class)->findBy(['code_billon'=>$billon]);
                                            $nb_elts = 0;
                                            $vol_elts = 0;
                                            $type_transfo = "AUCUNE";

                                            if ($billon->getTypeTransformation()){
                                                $type_transfo = $billon->getTypeTransformation()->getLibelle();
                                            }

                                            foreach($elts as $elt){
                                                $nb_elts = $nb_elts + $elt->getNombre();
                                                $vol_elts = $vol_elts + $elt->getVolume();
                                            }
                                            $rendement = 0;
                                            if ($billon->getVolume()){
                                                $rendement = round(($vol_elts / $billon->getVolume()) * 100, 3);
                                            }

                                            $usine_prod = "";
                                            if ($billon->getCodeLignepagelje()->getCodePagelje()->getCodeDoclje()->getCodeUsine()->getSigle()){
                                                $usine_prod = $billon->getCodeLignepagelje()->getCodePagelje()->getCodeDoclje()->getCodeUsine()->getSigle();
                                            } else {
                                                $usine_prod = $billon->getCodeLignepagelje()->getCodePagelje()->getCodeDoclje()->getCodeUsine()->getRaisonSocialeUsine();
                                            }
                                            $exp = "";
                                            $ess = "";

                                            if ($billon->getCodeLignepagelje()->getRsOrigine())   {
                                                if ($billon->getCodeLignepagelje()->getRsOrigine()->getSigle()){
                                                    $exp = $billon->getCodeLignepagelje()->getRsOrigine()->getSigle();
                                                } else {
                                                    $exp = $billon->getCodeLignepagelje()->getRsOrigine()->getRaisonSocialeExploitation();
                                                }
                                            }

                                            if ($billon->getCodeLignepagelje()->getEssence())   {
                                                $ess = $billon->getCodeLignepagelje()->getEssence()->getNomVernaculaire();
                                            }
                                            if ($nb_elts == 0 & $vol_elts == 0){
                                                $billons[] = array(

                                                    'id_billon'=>$billon->getId(),
                                                    'numero_billon'=>$billon->getNumeroBillon(),
                                                    'date_billonage'=>$billon->getDateBillonnage()->format('Y-m-d'),
                                                    'exploitant'=>$exp,
                                                    'lng'=>$billon->getLng(),
                                                    'dm'=>$billon->getDm(),
                                                    'volume'=>round($billon->getVolume(), 3),
    //                                              'nb_elt'=> $nb_elts,
    //                                                'vol_elt'=>round($vol_elts,3),
////                                                'rendement'=>$rendement,
                                                    'type_transfo'=>$type_transfo,
                                                    'cloture'=>$billon->isCloture(),
                                                    'essence'=>$ess,
                                                    'usine'=>$usine_prod,
                                                    'rebus'=>$billon->isRebus()
                                                );
                                            }

                                        }
                                    }
                                }
                            }
                        }
                    }
                } elseif ($user->getCodeOperateur()->getId() == 1 or $user->getCodeGroupe()->getId() == 1){
                    $mes_billons = $registry->getRepository(Billon::class)->findAll();


                    foreach($mes_billons as $billon){

                        $datedebut = \DateTime::createFromFormat('Y-m-d', $date_debut);
                        $datefin = \DateTime::createFromFormat('Y-m-d', $date_fin);
                        //dd($datedebut);
                        if($billon->getDateBillonnage() >= $datedebut && $billon->getDateBillonnage() <= $datefin){
                            $elts = $registry->getRepository(Elements::class)->findBy(['code_billon'=>$billon]);
                            $nb_elts = 0;
                            $vol_elts = 0;
                            $type_transfo = "-";

                            if ($billon->getTypeTransformation()){
                                $type_transfo = $billon->getTypeTransformation()->getLibelle();
                            }

                            foreach($elts as $elt){
                                $nb_elts = $nb_elts + $elt->getNombre();
                                $vol_elts = $vol_elts + $elt->getVolume();
                            }
                            $rendement = 0;
                            if ($billon->getVolume()){
                                $rendement = round(($vol_elts / $billon->getVolume()) * 100, 3);
                            }

                            $usine_prod = "";
                            if ($billon->getCodeLignepagelje()->getCodePagelje()->getCodeDoclje()->getCodeUsine()->getSigle()){
                                $usine_prod = $billon->getCodeLignepagelje()->getCodePagelje()->getCodeDoclje()->getCodeUsine()->getSigle();
                            } else {
                                $usine_prod = $billon->getCodeLignepagelje()->getCodePagelje()->getCodeDoclje()->getCodeUsine()->getRaisonSocialeUsine();
                            }

                            $billons[] = array(

                                'id_billon'=>$billon->getId(),
                                'numero_billon'=>$billon->getNumeroBillon(),
                                'date_billonage'=>$billon->getDateBillonnage()->format('Y-m-d'),
                                'exploitant'=>$registry->getRepository(Pagebrh::class)->find($billon->getCodeLignepagelje()->getCodeFeuillet())->getCodeDocbrh()->getCodeReprise()->getCodeAttribution()->getCodeExploitant()->getSigle(),
                                'lng'=>$billon->getLng(),
                                'dm'=>$billon->getDm(),
                                'volume'=>round($billon->getVolume(), 3),
                                'nb_elt'=> $nb_elts,
                                'vol_elt'=>round($vol_elts,3),
                                'rendement'=>$rendement,
                                'type_transfo'=>$type_transfo,
                                'cloture'=>$billon->isCloture(),
                                'essence'=>$billon->getCodeLignepagelje()->getEssence()->getNomVernaculaire(),
                                'usine'=>$usine_prod
                            );
                        }


                    }
                }


                return new JsonResponse(json_encode($billons));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/search_bille/clipping/{numero_bille}/{id_usine}', name: 'search_bille')]
    public function search_bille(
        Request $request,
        string $numero_bille,
        UserRepository $userRepository,
        ManagerRegistry $registry,
        int $id_usine
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {

                $sources_forets = array();
                $usine   = $registry->getRepository(Usine::class)->find($id_usine);
                if(strval(intval($numero_bille)) && $usine){
                    $doc_ljes = $registry->getRepository(Documentlje::class)->findBy(['code_usine'=>$usine]);
                    foreach ($doc_ljes as $doc_lje){
                        $pages_lje = $registry->getRepository(Pagelje::class)->findBy(['code_doclje'=>$doc_lje]);
                        foreach ($pages_lje as $page_lje){
                            $numero = (int) substr(strtoupper($numero_bille), 0, -1) ;
                            $lettre = substr(strtoupper($numero_bille), -1);
                            //dd($numero. " - ". $lettre);
                            $lignes= $registry->getRepository(Lignepagelje::class)->findBy(['numero_arbre'=> $numero  , 'lettre'=>$lettre, 'code_pagelje'=>$page_lje]);

                            foreach ($lignes as $ligne){
                                $foret = "";
                                if ($ligne->getEssence()) { $ess = $ligne->getEssence()->getNomVernaculaire();} else { $ess = "-";}
                                if ($ligne->getCodeTypeDoc()){
                                    if ($ligne->getCodeTypeDoc()->getId() == 2){
                                        // Le document source est un BCBGFH-PEF
                                        $foret = $registry->getRepository(Pagebrh::class)->find($ligne->getCodeFeuillet())->getCodeDocbrh()->getCodeReprise()->getCodeAttribution()->getCodeForet()->getDenomination();
                                    } elseif ($ligne->getCodeTypeDoc()->getId() == 3){
                                        // Le document source est un BCBP
                                        $foret = $registry->getRepository(Pagebcbp::class)->find($ligne->getCodeFeuillet())->getCodeDocbcbp()->getCodeAutorisationPv()->getCodeAttributionPv()->getCodeParcelle()->getDenomination();
                                    } elseif ($ligne->getCodeTypeDoc()->getId() == 6){
                                        // Le document source est un BTGU
                                        $foret = $ligne->getForet();
                                    }elseif ($ligne->getCodeTypeDoc()->getId() == 21){
                                        // Le document source est un BCBGFH-FC
                                        //dd($registry->getRepository(Pagebcbgfh::class)->find($ligne->getCodeFeuillet()));
                                        $foret = $registry->getRepository(Pagebcbgfh::class)->find($ligne->getCodeFeuillet())->getCodeDocbcbgfh()->getCodeContrat()->getCodeForet()->getDenomination();
                                    }
                                    if ($foret){
                                        $concession = $foret;
                                    } else {
                                        $concession = $ligne->getForet();
                                    }
                                }

                                $sources_forets[] = array(
                                    //$registry->getRepository(Pagebrh::class)->find($ligne->getCodeFeuillet())->getCodeDocbrh()->getCodeReprise()->getCodeAttribution()->getCodeForet()->getDenomination(),
                                   'foret'=>$concession,
                                    'lng'=>$ligne->getLng(),
                                    'essence'=>$ess,
                                    'dm_lje'=>$ligne->getDm(),
                                    'code_bille_lje'=>$ligne->getId(),
                                    'tronconnee'=>$ligne->isTronconnee()
                                );
                            }
                        }
                    }

                    return  new JsonResponse(json_encode($sources_forets));

                } else {
                    return  new JsonResponse(json_encode($sources_forets));
                }

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

    #[Route('snvlt/billon/del/{id_billon}', name: 'delete_billon')]
    public function delete_billon(
        Request $request,
        string $id_billon,
        UserRepository $userRepository,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $reponse= array();

                $billon =$registry->getRepository(Billon::class)->find($id_billon);

                if ($billon){
                    // Recupere la fiche de tronçonnage
                    $fiche = $billon->getCodeLot();
                    $bille = $billon->getCodeLignepagelje();
                    $numero = $billon->getCodeLignepagelje()->getNumeroArbre(). $billon->getCodeLignepagelje()->getLettre();
                    $foret = $billon->getCodeLignepagelje()->getForet();

                    $registry->getManager()->remove($billon);
                    $registry->getManager()->flush();

                    // Vérifie que tous les billons restants n'ont aucun type de transformation
                    // Si c'est le cas alors nous ne renommons pas les billons
                    $isTransformed = false;
                    //dd($fiche);
                    $LotsBillons = $registry->getRepository(Billon::class)->findBy(['code_lignepagelje'=>$bille]);
                    if ($LotsBillons){
                        foreach ($LotsBillons as $bill){
                            if ($bill->getTypeTransformation()){
                                $isTransformed = true;
                            }
                        }

                        if (!$isTransformed) {
                            // Pour chaque billon il faudra renommer de nouveau
                            $i = 0;
                            // $num = array();
                            //dd($LotsBillons);
                            foreach ($LotsBillons as $bill) {
                                $i =  (int) $i + 1;
                                $numBillon = $numero . "-" . $foret . "-" . $i;

                                $bill->setNumeroBillon($numBillon);
                                $registry->getManager()->persist($bill);
                                $registry->getManager()->flush();
//                                $num[] = array(
//                                  'numero'=>  $numBillon
//                                );
                            }

                        }
                    }

                    $reponse = array(
                        'cpde'=>'SUCCESS'
                    );
                } else {
                    $reponse = array(
                        'cpde'=>'ERROR'
                    );
                }
                    return  new JsonResponse(json_encode($reponse));

                } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

    #[Route('/snvlt/liste_billes_dispo/clipping/{id_usine?0}', name: 'liste_billes_dispo_lje')]
    public function liste_billes_lje_dispo(
        Request $request,
        UserRepository $userRepository,
        ManagerRegistry $registry,
        int $id_usine,
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $reponse = array();
                $sources_forets = array();

                try {
                    $usine = $registry->getRepository(Usine::class)->find($id_usine);
                    if ($usine){
                        $mes_lje = $registry->getRepository(Documentlje::class)->findBy(['code_usine'=>$usine]);
                        foreach($mes_lje as $lje) {

                            $mes_pages = $registry->getRepository(Pagelje::class)->findBy(['code_doclje' => $lje]);
                            foreach ($mes_pages as $page) {
                                $lignes = $registry->getRepository(Lignepagelje::class)->findBy(['code_pagelje'=>$page, 'tronconnee' => false]);
                                foreach ($lignes as $ligne){
                                    if ($ligne->getEssence()){
                                        $ess = $ligne->getEssence()->getNomVernaculaire();
                                    } else {
                                        $ess = "-";
                                    }

                                    $sources_forets[] = array(
                                        'numero'=>$ligne->getNumeroArbre() . $ligne->getLettre(),
                                        'foret'=>$ligne->getForet() ,
                                        'lng_lje'=>$ligne->getLng(),
                                        'dm_lje'=>$ligne->getDm(),
                                        'vol_lje'=> round($ligne->getVolume(), 3),
                                        'essence'=>$ess,
                                        'code_bille_lje'=>$ligne->getId()
                                    );

                                }
                            }
                        }
                    }
                    sort($sources_forets);
                    $reponse = array(
                        'code'=>1,
                        'msg'=>'Succès',
                        'data'=>$sources_forets
                    );
                }catch (\Throwable $throwable){
                    $reponse = array(
                        'code'=>1,
                        'msg'=>'error',
                        'data'=>$throwable->getMessage()
                    );
                }

                return  new JsonResponse(json_encode($reponse));
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }

        }
    }

    #[Route('/snvlt/billon/add_data/{longueur}/{nombre}/{code_bille_lje}/{date_billonage}', name: 'add_billon')]
    public function add_billon(
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        int $longueur,
        int $nombre,
        int $code_bille_lje,
        string $date_billonage,
        User $user = null,
        NotificationRepository $notification,
        PagebrhRepository $pages_brh,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {

                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                if(strval(intval($longueur)) && strval(intval($nombre)) && strval(intval($code_bille_lje)) && $date_billonage){
                    $ligne_lje= $registry->getRepository(Lignepagelje::class)->find($code_bille_lje);

                    //Recherche de la foret
                   // $foret = $registry->getRepository(Pagebrh::class)->find($ligne_lje->getCodeFeuillet())->getCodeDocbrh()->getCodeReprise()->getCodeAttribution()->getCodeForet()->getDenomination();
                    $foret = $ligne_lje->getForet();
                    //Recherche la longueur totale utilisée
                    $lng_billons = 0;
                    $nombre_billons = 0;
                    if ($ligne_lje->getBillons()){
                        foreach($ligne_lje->getBillons() as $billon){
                            $lng_billons = $lng_billons + $billon->getLng();
                            $nombre_billons = $nombre_billons + 1;
                        }
                    }
                    $lng_restant = $ligne_lje->getLng() - $lng_billons;
                    $lng_demandee = $longueur * $nombre;

                    if ($lng_demandee < $lng_restant){
                        for($i =0 ; $i < $nombre; $i++){
                            $billon = new Billon();
                            $billon->setLng($longueur);
                            $billon->setDm($ligne_lje->getDm());

                            //$volume = (pow(($billon->getDm() / 2), 2) * $billon->getLng() * 3.14159 / 10000);
                            // $volume = ($billon->getLng() * $billon->getDm() * $billon->getDm() * 7854 / 10000000000);
                            $billon->setVolume($this->utils->calcul_volume(
                                $longueur,
                                $ligne_lje->getDm()
                            ));
                            $billon->setCloture(false);
                            $billon->setClotureProd(false);
                            $billon->setCodeLignepagelje($ligne_lje);
                            $billon->setDateBillonnage(\DateTime::createFromFormat('Y-m-d', $date_billonage));

                            //numero séquentiel du billon (N° arbre + Lettre + Foret + Nombre billons + 1)
                            $nombre_billons =  $nombre_billons + 1;
                            $num_billon = $ligne_lje->getNumeroArbre().$ligne_lje->getLettre()."-".$foret."-".$nombre_billons;
                            $billon->setNumeroBillon($num_billon);



                            $registry->getManager()->persist($billon);
                            $registry->getManager()->flush();
                        }

                        $ligne_lje->setTransforme(true);
                        $registry->getManager()->persist($ligne_lje);
                        $registry->getManager()->flush();

                    }
                }
                $lignes= $registry->getRepository(Lignepagelje::class)->findBy(['tronconnee'=>false]);

                $sources_forets = array();

                foreach ($lignes as $ligne){
                    $foret = "-";
                    $pagebrh = $registry->getRepository(Pagebrh::class)->find($ligne->getCodeFeuillet());
                    if ($pagebrh){
                        $foret = $registry->getRepository(Pagebrh::class)->find($ligne->getCodeFeuillet())->getCodeDocbrh()->getCodeReprise()->getCodeAttribution()->getCodeForet()->getDenomination();
                    }
                    if($ligne->getEssence()){
                        $ess = $ligne->getEssence()->getNomVernaculaire();
                    } else {
                        $ess = "-";
                    }
                    $sources_forets[] = array(

                        'foret'=>$foret,
                        'numero'=>$ligne->getNumeroArbre() . $ligne->getLettre(),
                        'lng_lje'=>$ligne->getLng(),
                        'dm_lje'=>$ligne->getDm(),
                        'essence'=>$ess
                    );
                }

                return  new JsonResponse(json_encode($sources_forets));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/liste_billons/{id_bille_lje}', name: 'liste_billons_dispo_lje')]
    public function liste_billons(
        Request $request,
        UserRepository $userRepository,
        int $id_bille_lje,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {

            $user = $userRepository->find($this->getUser());

            $bille = $registry->getRepository(Lignepagelje::class)->find($id_bille_lje);
            $cloture = false;
            if ($bille){
                if ($bille->isTronconnee()){
                    $cloture = true;
                }
                $lng_billons = 0;
                $nombre_billons = 0;
                if ($bille->getBillons()){
                    foreach($bille->getBillons() as $billon){
                        $lng_billons = $lng_billons + $billon->getLng();
                        $nombre_billons = $nombre_billons + 1;
                    }
                }
                $lng_restant = $bille->getLng() - $lng_billons;

                $billons= $registry->getRepository(Billon::class)->findBy(['code_lignepagelje'=>$bille, 'cloture'=>false]);
                $sources_forets = array();
                foreach ($billons as $elt){
                    $sources_forets[] = array(

                        'id_billon'=>$elt->getId(),
                        'numero_billon'=>$elt->getNumeroBillon(),
                        'lng_billon'=>$elt->getLng(),
                        'dm_billon'=>$elt->getDm(),
                        'volume_billon'=>round($elt->getVolume(), 3),
                        'date_billon'=>$elt->getDateBillonnage()->format('d/m/Y'),
                        'essence'=>$bille->getEssence()->getNomVernaculaire(),
                        'lng_restant'=>$lng_restant,
                        'nb_billons'=>$nombre_billons,
                        'rebus'=>$elt->isRebus(),
                        'cloture'=>$cloture
                    );
                }
            }


            return  new JsonResponse(json_encode($sources_forets));


        }
    }

    #[Route('/snvlt/lje_bille/lng_rest/{id_bille_lje}', name: 'lng_restant')]
    public function lng_restant(
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        int $id_bille_lje,
        User $user = null,
        NotificationRepository $notification,
        PagebrhRepository $pages_brh,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {

            $user = $userRepository->find($this->getUser());
            $code_groupe = $user->getCodeGroupe()->getId();

            $bille = $registry->getRepository(Lignepagelje::class)->find($id_bille_lje);
            if ($bille){

                $lng_billons = 0;
                $nombre_billons = 0;
                if ($bille->getBillons()){
                    foreach($bille->getBillons() as $billon){
                        $lng_billons = $lng_billons + $billon->getLng();
                        $nombre_billons = $nombre_billons + 1;
                    }
                }
                $lng_restant = $bille->getLng() - $lng_billons;

                $sources_forets[] = array(
                    'lng_restant'=>$lng_restant,
                    'nb_billons'=>$nombre_billons . $this->translator->trans(" cm remaining")
                );

            }


            return  new JsonResponse(json_encode($sources_forets));


        }
    }

    #[Route('/snvlt/mes_billons/{id_transfo}/{id_fiche_lot}', name: 'mes_billons')]
    public function mes_billons(
        Request $request,
        int $id_transfo,
        int $id_fiche_lot,
        UserRepository $userRepository,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $my_billons = array();

                $fiche_lot = $registry->getRepository(FicheLot::class)->find($id_fiche_lot);
                $liste_lje = $registry->getRepository(Documentlje::class)->findBy(['code_usine'=>$fiche_lot->getCodeUsine()]);
                foreach ($liste_lje as $doc_lje){
                    $pages_lje = $registry->getRepository(Pagelje::class)->findBy(['code_doclje'=>$doc_lje]);
                    foreach ($pages_lje as $page_lje){
                        $lignepageslje = $registry->getRepository(Lignepagelje::class)->findBy(['code_pagelje'=>$page_lje]);
                        $transfo = $registry->getRepository(TypeTransformation::class)->find($id_transfo);
                        foreach ($lignepageslje as $ligne){
                            $billons = $registry->getRepository(Billon::class)->findBy(['code_lignepagelje'=>$ligne, 'cloture'=>false, 'type_transformation'=>$transfo, 'code_lot'=>$fiche_lot]);

                            foreach ($billons as $billon){
                                $my_billons[] = array(
                                    'id_billon'=>$billon->getId(),
                                    'numero_billon'=>$billon->getNumeroBillon()
                                );
                            }
                        }
                    }
                }
                return  new JsonResponse(json_encode($my_billons));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/billon/info/{id_billon}', name: 'infos_billon')]
    public function infos_billon(
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        int $id_billon,
        User $user = null,
        NotificationRepository $notification,
        PagebrhRepository $pages_brh,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                $my_billon = array();
                $volume_elt = 0;
                $mon_billon = $registry->getRepository(Billon::class)->find($id_billon);
                $mes_elts = $registry->getRepository(Elements::class)->findBy(['code_billon'=>$mon_billon]);

                if ($mes_elts){
                    foreach($mes_elts as $elt){
                        $volume_elt = $volume_elt + $elt->getVolume();
                    }
                    $volume_elt = round($volume_elt, 3);
                }

                if($mon_billon){
                    $my_billon[] = array(
                        'id_billon'=>$mon_billon->getId(),
                        'essence'=>$mon_billon->getCodeLignepagelje()->getEssence()->getNomVernaculaire(),
                        'numero_billon'=>$mon_billon->getNumeroBillon(),
                        'lng_billon'=>$mon_billon->getLng(),
                        'dm_billon'=>$mon_billon->getDm(),
                        'vol_billon'=>round($mon_billon->getVolume(), 3),
                        'vol_elts'=>$volume_elt,
                        'vol_restant'=>round($mon_billon->getVolume() - $volume_elt, 3),
                        'rendement'=>round(($volume_elt / $mon_billon->getVolume() )* 100,2)
                    );
                }

                return  new JsonResponse(json_encode($my_billon));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/billon/clb/{id_bille}/{id_usine}', name: 'cloturer_billon')]
    public function cloturer_billon(
        Request $request,
        UserRepository $userRepository,
        int $id_bille,
        int $id_usine,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_DPIF'))
            {
                $my_billon = array();
                $volume_elt = 0;

                $usine = $registry->getRepository(Usine::class)->find($id_usine);
                $ma_bille = $registry->getRepository(Lignepagelje::class)->find($id_bille);

                if ($ma_bille && $usine){
                    if($ma_bille->getCodePagelje()->getCodeDoclje()->getCodeUsine() == $usine){
                        $ma_bille->setTronconnee(true);

                        $registry->getManager()->persist($ma_bille);

                        //Création du dernier billon
                        $billons = $registry->getRepository(Billon::class)->findBy(['code_lignepagelje'=>$ma_bille]);

                        $foret = $ma_bille->getForet();
                        $lng_billons = 0;
                        $nombre_billons = 0;
                        $date_billonnage = $ma_bille->getBillons()->get(0)->getDateBillonnage();
                        foreach ($billons as $billon){
                            $lng_billons = $lng_billons + $billon->getLng();
                            $nombre_billons = $nombre_billons + 1;
                        }
                        if ($lng_billons == 0){
                            $my_billon[] = array(
                                'code'=>'AUCUN_BILLON'
                            );
                        } else {
                            // Création du dernier billon (boût)
                            $new_billon = new Billon();
                            $new_billon->setLng($ma_bille->getLng() - $lng_billons);
                            $new_billon->setDm($ma_bille->getDm());

                            $new_billon->setVolume($this->utils->calcul_volume(
                                $ma_bille->getLng() - $lng_billons,
                                $ma_bille->getDm()
                            ));

                            //numero séquentiel du billon (N° arbre + Lettre + Foret + Nombre billons + 1)
                            $nombre_billons =  $nombre_billons + 1;
                            $num_billon = $ma_bille->getNumeroArbre().$ma_bille->getLettre()."-".$foret."-".$nombre_billons;
                            $new_billon->setNumeroBillon($num_billon);

                            $new_billon->setCloture(false);
                            $new_billon->setRebus(true);

                            $new_billon->setDateBillonnage($date_billonnage);

                            $new_billon->setCodeLignepagelje($ma_bille);
                            //Il faut noter que le bout de la bille n'a pas au préalable de type transfo

                            $registry->getManager()->persist($new_billon);

                        }
                        $registry->getManager()->flush();

                        // Création de la fiche LOT
                            $recherche_lot = $registry->getRepository(FicheLot::class)->findOneBy(['code_usine'=>$usine, 'date_lot'=>$date_billonnage]);
                            $volume_fiche_lot = 0;
                            if(!$recherche_lot){
                                $recherche_lot = new FicheLot();
                                $recherche_lot->setCodeUsine($usine);
                                $recherche_lot->setDateLot($date_billonnage);
                                $registry->getManager()->persist($recherche_lot);
                                $recherche_lot->setNumero($usine->getId()."-".$recherche_lot->getId());
                                $recherche_lot->setCloture(false);
                                $recherche_lot->setClotureProd(false);
                                foreach ($billons as $billon){
                                    $billon->setCodeLot($recherche_lot);
                                    $volume_fiche_lot = $volume_fiche_lot + $billon->getVolume();
                                }

                                $recherche_lot->setVolume($volume_fiche_lot);
                            } else {

                                foreach ($billons as $billon){
                                    $billon->setCodeLot($recherche_lot);
                                    $volume_fiche_lot = $volume_fiche_lot + $billon->getVolume();
                                }

                                $recherche_lot->setVolume($recherche_lot->getVolume() + $volume_fiche_lot);
                            }

                            $registry->getManager()->persist($recherche_lot);
                            $registry->getManager()->flush();

                        $my_billon[] = array(
                            'code'=>'SUCCESS'
                        );



                    } else {
                        $my_billon[] = array(
                            'code'=>'INVALID_DATA'
                        );
                    }

                }

                return  new JsonResponse(json_encode($my_billon));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/cloturer_billon/{id_billon?0}', name: 'cloturer_billon_clb')]
    public function cloturer_billon_clb(
        Request $request,
        UserRepository $userRepository,
        int $id_billon,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_DPIF'))
            {


                //Recherche le billon pour cloture
                $mon_billon = $registry->getRepository(Billon::class)->find($id_billon);

                if ($mon_billon){
                    $usine = $mon_billon->getCodeLignepagelje()->getCodePagelje()->getCodeDoclje()->getCodeUsine();
                    //vérifie si le billon est issu du sciage et a des éléments
                        if ($mon_billon->getTypeTransformation()->getId() == 1 or $mon_billon->getTypeTransformation()->getId() == 3){
                            $elts = $registry->getRepository(Elements::class)->findBy(['code_billon'=>$mon_billon]);
                            $volume_elts = 0;
                            foreach ($elts as $elt) {

                                $volume_elts = $volume_elts + $elt->getVolume();
                            }
                            if ( $volume_elts > 0){
                                $mon_billon->setCloture(true);
                                $registry->getManager()->persist($mon_billon);
                                $registry->getManager()->flush();

                                // Création de la fiche LOT Production
                                $date_elements = $mon_billon->getElements()->get(0)->getDateEnr();
                                $recherche_lot = $registry->getRepository(FicheLotProd::class)->findOneBy(['code_usine'=>$usine, 'date_fiche'=>$date_elements]);

                                $volume_fiche_lot = 0;


                                if(!$recherche_lot){
                                    $recherche_lot = new FicheLotProd();
                                    $recherche_lot->setCodeUsine($usine);
                                    $recherche_lot->setDateFiche($date_elements);
                                    $registry->getManager()->persist($recherche_lot);
                                    $recherche_lot->setNumero($usine->getId()."-".$recherche_lot->getId());

                                    foreach ($elts as $elt) {
                                        $elt->setCodeFicheProd($recherche_lot);
                                        $volume_fiche_lot = $volume_fiche_lot + $elt->getVolume();
                                    }

                                    $recherche_lot->setVolume($volume_fiche_lot);
                                } else {

                                    foreach ($elts as $elt) {
                                        $elt->setCodeFicheProd($recherche_lot);
                                        $volume_fiche_lot = $volume_fiche_lot + $elt->getVolume();
                                    }

                                    $recherche_lot->setVolume($recherche_lot->getVolume() + $volume_fiche_lot);
                                }

                                $registry->getManager()->persist($recherche_lot);
                                $registry->getManager()->flush();

                                $my_billon[] = array(
                                    'code'=>'SUCCESS'
                                );
                            }
                        }
                }

                return  new JsonResponse(json_encode($my_billon));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/billon/clb/sciage/{id_billon}', name: 'cloturer_billon_sciage')]
    public function cloturer_billon_sciage(
        Request $request,
        int $id_billon,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_ADMIN') or $this->isGranted('ROLE_DPIF'))
            {
                $my_billon = array();
                //Recherche le billon pour cloture
                $mon_billon = $registry->getRepository(Billon::class)->find($id_billon);

                if ($mon_billon){
                    //vérifie si le billon est issu du sciage et a des éléments
                    if ($mon_billon->getTypeTransformation()->getId() == 1 or $mon_billon->getTypeTransformation()->getId() == 3){
                        $elts = $registry->getRepository(Elements::class)->findBy(['code_billon'=>$mon_billon]);

                        $nb_elements = $mon_billon->getElements();
                        if ( $nb_elements){
                            $mon_billon->setCloture(true);
                            $registry->getManager()->persist($mon_billon);
                            $registry->getManager()->flush();

                            $my_billon[] = array(
                                'code'=>'SUCCESS'
                            );
                        }
                    }
                }

                return  new JsonResponse(json_encode($my_billon));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/type_transfo', name: 'type_transfo')]
    public function type_transfo(
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        User $user = null,
        NotificationRepository $notification,
        PagebrhRepository $pages_brh,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $usine = $registry->getRepository(Usine::class)->find($user->getCodeindustriel()->getId());
                $transfos = array();
                if($usine){
                    foreach ($usine->getTypeTransformation() as $typetransfo){
                        $transfos[] = array(
                            'id_transfo'=>$typetransfo->getId(),
                            'libelle'=>$typetransfo->getLibelle()
                        );
                    }
                }


                return  new JsonResponse(json_encode($transfos));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/fiches_lot/{id_usine}/{id_essence}/{id_transfo}', name: 'liste_lots_essences')]
    public function liste_lots_essences(
        Request $request,
        UserRepository $userRepository,
        int $id_essence,
        int $id_transfo,
        int $id_usine,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {


                $liste_fiches = array();
                $trouve = false;
                $usine = $registry->getRepository(Usine::class)->find($id_usine);
                $essence = $registry->getRepository(Essence::class)->find($id_essence);
                $transfo = $registry->getRepository(TypeTransformation::class)->find($id_transfo);
                $fiches_lot = $registry->getRepository(FicheLot::class)->findBy(['code_usine'=>$usine, 'cloture_prod'=>false]);
                foreach ($fiches_lot as $fiche){
                    $billons = $registry->getRepository(Billon::class)->findBy(['code_lot'=>$fiche, "type_transformation"=>$transfo, "cloture_prod"=>false]);
                    $trouve = false;
                    foreach ($billons as $billon){
                        if ($billon->getCodeLignepagelje()->getEssence()->getId() == $essence->getId()){
                            $trouve = true;
                        }
                    }

                    if ($trouve){
                        $liste_fiches[] = array(
                            'id_fiche'=>$fiche->getId(),
                            'numero_fiche'=>$fiche->getDateLot()->format("d/m/Y")
                        );
                    }

                }
                rsort($liste_fiches);

                return  new JsonResponse(json_encode($liste_fiches));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/fiches_lot/infos/{id_fiche}/{id_essence}/{id_transfo}', name: 'lot_essence_infos')]
    public function lot_essence_infos(
        Request $request,
        int $id_fiche,
        int $id_essence,
        int $id_transfo,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $infos_fiche = array();

                $essence = $registry->getRepository(Essence::class)->find($id_essence);
                $fiche= $registry->getRepository(FicheLot::class)->find($id_fiche);
                $transfo = $registry->getRepository(TypeTransformation::class)->find($id_transfo);

                if ($fiche && $essence){
                   $volume_essence = 0;
                   $max_billon_lng = 0;

                    $billons = $registry->getRepository(Billon::class)->findBy(['code_lot'=>$fiche, 'type_transformation'=>$transfo]);

                    foreach ($billons as $billon){
                        if ($billon->getCodeLignepagelje()->getEssence()->getId() == $essence->getId()){
                            $volume_essence = $volume_essence + $billon->getVolume();
                            if ($max_billon_lng < $billon->getLng()){
                                $max_billon_lng = $billon->getLng();
                            }
                        }
                    }

                    $infos_fiche[] = array(
                            'volume_fiche'=>round($fiche->getVolume(),3),
                            'essence'=>$essence->getNomVernaculaire(),
                            'volume_essence'=>round($volume_essence,3),
                            'lng_max'=>$max_billon_lng
                        );
                }

                return  new JsonResponse(json_encode($infos_fiche));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }


    #[Route('/snvlt/fiches_lot/affiche_billons/{id_fiche}', name: 'affiche_billons_fiche')]
    public function affiche_billons_fiche(
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        GroupeRepository $groupeRepository,
        UserRepository $userRepository,
        User $user = null,
        int $id_fiche,
        NotificationRepository $notification,
        PagebrhRepository $pages_brh,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN') )
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $infos_fiche = array();

                $fiche= $registry->getRepository(FicheLot::class)->find($id_fiche);

                if ($fiche){

                    $billons = $registry->getRepository(Billon::class)->findBy(['code_lot'=>$fiche]);

                    foreach ($billons as $billon){
                        $type_transfo = 0;
                        if($billon->getTypeTransformation()){
                            $type_transfo = $billon->getTypeTransformation()->getId();
                        }
                        $infos_fiche[] = array(
                            'numero_billon'=>$billon->getNumeroBillon(),
                            'essence'=>$billon->getCodeLignepagelje()->getEssence()->getNomVernaculaire(),
                            'lng'=>$billon->getLng(),
                            'dm'=>$billon->getDm(),
                            'vol'=>$billon->getVolume(),
                            'type_transfo'=>$type_transfo
                        );
                    }
                }



                return  new JsonResponse(json_encode($infos_fiche));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/liste_billons/fiche_lot/{id_fiche}', name: 'affiche_billons_fiche_date')]
    public function affiche_billons_fiche_date(
        Request $request,
        int $id_fiche,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {

                $reponse = array();
                $infos_transfo = array();
                $infos_fiche = array();

                $fiche= $registry->getRepository(FicheLot::class)->find($id_fiche);

                if ($fiche){
                    $billons = $registry->getRepository(Billon::class)->findBy(['code_lot'=>$fiche]);
                    foreach ($billons as $billon){
                        $type_transfo = "";
                        $billon_produit = false;

                        if($billon->getTypeTransformation()){
                            $type_transfo = $billon->getTypeTransformation()->getLibelle();
                        }

                        // Vérifie que le billon a déja été utilisé en production
                                if($billon->getTypeTransformation()){
                                    if($billon->getTypeTransformation()->getId() == 1 or $billon->getTypeTransformation()->getId() == 3){
                                        /* SCIAGE */
                                        $recherche_billon_produit = $registry->getRepository(Elements::class)->findOneBy(['code_billon'=>$billon]);
                                    } else {
                                        /* DEROULAGE */
                                        $recherche_billon_produit = $registry->getRepository(Elements::class)->findOneBy(['code_fiche_tronconnage'=>$fiche, 'code_essence'=>$billon->getCodeLignepagelje()->getEssence()]);
                                    }
                                if ($recherche_billon_produit){
                                    $billon_produit = true;
                                }
                                }


                        $infos_fiche[] = array(
                            'id_billon'=>$billon->getId(),
                            'numero_billon'=>$billon->getNumeroBillon(),
                            'essence'=>$billon->getCodeLignepagelje()->getEssence()->getNomVernaculaire(),
                            'lng'=>$billon->getLng(),
                            'dm'=>$billon->getDm(),
                            'vol'=>$billon->getVolume(),
                            'type_transfo'=>$type_transfo,
                            'cloture'=>$fiche->isCloture(),
                            'date_billonnage'=>$fiche->getDateLot()->format('d/m/Y'),
                            'billon_produit'=>$billon_produit
                        );
                    }
                    $usine = $fiche->getCodeUsine();
                    $type_transfo = $usine->getTypeTransformation();

                    foreach ($type_transfo as $transfo){
                        $infos_transfo[] = array(
                            'type'=>$transfo->getLibelle(),
                            'id'=>$transfo->getId()
                        );
                    }

                    $reponse = array(
                        'code'=>1,
                        'msg'=>'Succès',
                        'data'=>$infos_fiche,
                        'transfo'=>$infos_transfo
                    );
                } else {
                    $reponse = array(
                        'code'=>0,
                        'msg'=>'Erreur'
                    );
                }

                return  new JsonResponse(json_encode($reponse));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/fiche_lot/billon/cloture/{id_fiche}', name: 'cloture_fiche_tr')]
    public function cloture_fiche_tr(
        Request $request,
        UserRepository $userRepository,
        User $user = null,
        int $id_fiche,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $infos_fiche = array();


                $fiche= $registry->getRepository(FicheLot::class)->find($id_fiche);

                if ($fiche){
                    $fiche->setCloture(true);
                    $registry->getManager()->persist($fiche);
                    $registry->getManager()->flush();
                    $infos_fiche[] = array(
                        'CODE'=>"SUCCESS"
                    );
                }
                return  new JsonResponse(json_encode($infos_fiche));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/fiche_lot/billon/clotureProd/{id_fiche}/{type_transfo}/{essence}', name: 'cloture_fiche_tr_prod')]
    public function cloture_fiche_tr_prod(
        Request $request,
        UserRepository $userRepository,
        User $user = null,
        int $id_fiche,
        int $type_transfo,
        int $essence,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $infos_fiche = array();


                $fiche= $registry->getRepository(FicheLot::class)->find($id_fiche);
                $typeTransfo= $registry->getRepository(TypeTransformation::class)->find($type_transfo);
                $ess= $registry->getRepository(Essence::class)->find($essence);
                $i = 0;
                if ($fiche && $typeTransfo && $ess){
                    if ($typeTransfo->getId() == 2){ // Déroulage
                        // recherche les billons sur l'essence sélectionnée et le type de transfo
                        $billons = $fiche->getBillons();
                        foreach ($billons as $billon){
                            if ($billon->getTypeTransformation() == $typeTransfo){
                                // Recherche l'essence
                                $ess_billon = $billon->getCodeLignepagelje()->getEssence();
                                if ($ess_billon == $ess ){
                                    $i = $i + 1;
                                    $billon->setClotureProd(true);
                                    $registry->getManager()->persist($billon);
                                }
                            }
                        }
                    } else {
                        $fiche->setClotureProd(true);
                    }

                }
                //dd($ess);
                $registry->getManager()->flush();
                if ($i > 0){
                    $infos_fiche[] = array(
                        'CODE'=>"SUCCESS"
                    );
                } else {
                    $infos_fiche[] = array(
                        'CODE'=>"NOT_UPDATED"
                    );
                }

                return  new JsonResponse(json_encode($infos_fiche));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/fiche_lot/chk/{date_fiche}', name: 'infos_cloture_fiche_tr')]
        public function infos_cloture_fiche_tr(
            Request $request,
            UserRepository $userRepository,
            User $user = null,
            string $date_fiche,
            ManagerRegistry $registry
        ): Response
        {
            if(!$request->getSession()->has('user_session') or !$this->getUser()){
                return $this->redirectToRoute('app_login');
            } else {
                if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
                {
                    $user = $userRepository->find($this->getUser());
                    $code_groupe = $user->getCodeGroupe()->getId();

                    $infos_fiche = array();

                    $dateFiche =  \DateTime::createFromFormat('Y-m-d', $date_fiche);

                    $fiche= $registry->getRepository(FicheLot::class)->findOneBy(['date_lot'=>$dateFiche]);

                    if ($fiche){
                        if ($fiche->isCloture()){
                            $infos_fiche[] = array(
                                'CODE'=>true
                            );
                        } else {
                            $infos_fiche[] = array(
                                'CODE'=>false
                            );
                        }

                    } else {
                        $infos_fiche[] = array(
                            'CODE'=>"ERROR"
                        );
                    }
                    return  new JsonResponse(json_encode($infos_fiche));

                } else {
                    return $this->redirectToRoute('app_no_permission_user_active');
                }
            }
        }


    #[Route('/snvlt/trans/fiche_lot/all/', name: 'fiche_lot_all')]
    public function fiche_lot_all(ManagerRegistry $registry,
                                 BillonRepository $billonRepository,
                                 Request $request,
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
            if ($this->isGranted('ROLE_INDUSTRIEL') or $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();
                if ($this->isGranted('ROLE_INDUSTRIEL')){
                $fiches_lots = $registry->getRepository(FicheLot::class)->findBy(['code_usine'=>$user->getCodeindustriel()], ['date_lot'=>'DESC']);
                } else {
                    $fiches_lots = $registry->getRepository(FicheLot::class)->findBy([], ['date_lot'=>'DESC']);
                }

                return $this->render('transformation/billon/fiche_lot.html.twig', [
                    'liste_menus'=>$menus->findOnlyParent(),
                    "all_menus"=>$menus->findAll(),
                    'menus'=>$permissions->findBy(['code_groupe_id'=>$code_groupe]),
                    'liste_parent'=>$permissions,
                    'mes_notifs'=>$notification->findBy(['to_user'=>$user, 'lu'=>false],[],5,0),
                    'groupe'=>$code_groupe,
                    'fiches'=>$fiches_lots,
                    'usines'=>$registry->getRepository(Usine::class)->findBy([], ['sigle'=>'ASC']),
                ]);
            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
}

    #[Route('snvlt/liste_fiches_tronconnage/{id_usine?0}', name: 'get_fiches_tronconnage')]
    public function get_fiches_tronconnage(
        Request $request,
        int $id_usine,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {

                $reponse = array();
                $infos_fiche = array();
                $usine = $registry->getRepository(Usine::class)->find($id_usine);

                if ($usine){
                    $fiches = $registry->getRepository(FicheLot::class)->findBy(['code_usine'=>$usine], ['date_lot'=>'DESC']);
                    foreach ($fiches as $fiche){
                        $infos_fiche[] = array(
                            'fiche'=>$fiche->getDateLot()->format('d/m/Y'),
                            'id'=>$fiche->getId(),
                            'cloture'=>$fiche->isCloture()  ? 'OUI' : 'NON'
                        );
                    }

                    rsort($infos_fiche);
                    $reponse = array(
                        'code'=>1,
                        'msg'=>"Succès",
                        'data'=>$infos_fiche
                    );

                } else {
                    $reponse = array(
                        'code'=>0,
                        'msg'=>"Error"
                    );
                }
                return  new JsonResponse(json_encode($reponse));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/type_transfo/{id_usine?0}', name: 'get_type_transfo')]
    public function get_type_transfo(
        Request $request,
        int $id_usine,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {

                $reponse = array();
                $infos = array();
                $usine = $registry->getRepository(Usine::class)->find($id_usine);

                if ($usine){
                    $type_transfo = $usine->getTypeTransformation();
                    foreach ($type_transfo as $transfo){
                        $infos[] = array(
                            'type'=>$transfo->getLibelle(),
                            'id'=>$transfo->getId()
                        );
                    }
                    rsort($infos);
                    $reponse = array(
                        'code'=>1,
                        'msg'=>"Succès",
                        'data'=>$infos
                    );

                } else {
                    $reponse = array(
                        'code'=>0,
                        'msg'=>"Error"
                    );
                }
                return  new JsonResponse(json_encode($reponse));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('/snvlt/liste_billons/fiche_lot/billon/maj_transfo/{id_billon}/{id_type_transfo}', name: 'maj_transfo_billon')]
    public function maj_transfo_billon(
        Request $request,
        UserRepository $userRepository,
        int $id_billon,
        int $id_type_transfo,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $info_maj = array();


                $billon= $registry->getRepository(Billon::class)->find($id_billon);
                $type_transfo= $registry->getRepository(TypeTransformation::class)->find($id_type_transfo);

                if ($billon){

                    //$fiche_lot_prod = $registry->getRepository(Elements::class)->findOneBy(['code_billon'=>$billon]);
                    if ($id_type_transfo == 0){
                        $billon->setTypeTransformation(null);
                    } else {
                        if ($type_transfo){
                            $billon->setTypeTransformation($type_transfo);
                        }

                    }

                   $registry->getManager()->persist($billon);
                   $registry->getManager()->flush();
                    $info_maj[] = array(
                        'code'=>'SUCCESS'
                    );
                }
                return  new JsonResponse(json_encode($info_maj));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/EssenceTransfo/', name: 'essence_transfo')]
    public function EssenceTransfo(
        Request $request,
        UserRepository $userRepository,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $liste_essences = array();


                $essences = $registry->getRepository(Essence::class)->findAll();
                foreach ($essences as $essence){
                    $volume = 0;
                    //$fiche_lot_prod = $registry->getRepository(Elements::class)->findOneBy(['code_billon'=>$billon]);
                    if ($user->getCodeindustriel()){
                        // LJE de l'industriel
                        $mes_lje = $registry->getRepository(Documentlje::class)->findBy(['code_usine'=>$user->getCodeindustriel()]);
                        foreach($mes_lje as $lje){
                            $pageljes = $registry->getRepository(Pagelje::class)->findBy(['code_doclje'=>$lje]);
                            foreach($pageljes as $pagelje){
                                $lignepageljes = $registry->getRepository(Lignepagelje::class)->findBy(['code_pagelje'=>$pagelje, 'essence'=>$essence]);
                                if ($lignepageljes){
                                    foreach($lignepageljes as $ligne){
                                        $billons = $registry->getRepository(Billon::class)->findBy(['code_lignepagelje'=>$ligne, 'rebus'=>true]);
                                        foreach ($billons as $billon){
                                            $volume = $volume + $billon->getVolume();
                                        }
                                    }
                                }

                            }
                        }
                    }
                    if ($volume > 0){
                        $liste_essences[] = array(
                            'id'=>$essence->getId(),
                            'essence'=>$essence->getNomVernaculaire(),
                            'volume'=>round($volume, 3)
                        );
                    }

                }
                return  new JsonResponse(json_encode($liste_essences));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }

    #[Route('snvlt/Residus/Prod', name: 'essence_residus_prod')]
    public function EssenceResidusProd(
        Request $request,
        UserRepository $userRepository,
        ManagerRegistry $registry
    ): Response
    {
        if(!$request->getSession()->has('user_session') or !$this->getUser()){
            return $this->redirectToRoute('app_login');
        } else {
            if ($this->isGranted('ROLE_INDUSTRIEL') or  $this->isGranted('ROLE_DPIF') or $this->isGranted('ROLE_ADMIN'))
            {
                $user = $userRepository->find($this->getUser());
                $code_groupe = $user->getCodeGroupe()->getId();

                $liste_essences = array();


                $volume = 0;
                //$fiche_lot_prod = $registry->getRepository(Elements::class)->findOneBy(['code_billon'=>$billon]);
                $essences = $registry->getRepository(Essence::class)->findAll();
                foreach ($essences as $essence){
                    if ($user->getCodeindustriel()){
                        $volume_sciage = 0;
                        $volume_deroulage = 0;
                        $volume = 0;
                        $residus_sciage = 0;
                        $residus_deroulage = 0;
                        // LJE de l'industriel
                        $mes_lje = $registry->getRepository(Documentlje::class)->findBy(['code_usine'=>$user->getCodeindustriel()]);
                        foreach($mes_lje as $lje){
                            $pageljes = $registry->getRepository(Pagelje::class)->findBy(['code_doclje'=>$lje]);
                            foreach($pageljes as $pagelje){
                                $lignepageljes = $registry->getRepository(Lignepagelje::class)->findBy(['code_pagelje'=>$pagelje, 'essence'=>$essence]);
                                if ($lignepageljes){
                                    foreach($lignepageljes as $ligne){
                                        $billons = $registry->getRepository(Billon::class)->findBy(['code_lignepagelje'=>$ligne ]);
                                        foreach ($billons as $billon){
                                            // Vérifie que le billon est cloture
                                            if ($billon and $billon->getTypeTransformation()){
                                                // Cas de sciage
                                                if ($billon->isCloture()){

                                                    // Recherche des elements produits
                                                        $elements = $registry->getRepository(Elements::class)->findBy(['code_billon'=>$billon, 'code_essence'=>$essence]);

                                                        foreach ($elements as $element){
                                                            $volume_sciage = $volume_sciage + $element->getVolume();
                                                        }
                                                    $residus_sciage = $residus_sciage + ($billon->getVolume() -$volume_sciage);
                                                    //dd($residus_sciage);
                                                }
                                                elseif($billon->getTypeTransformation()->getId() == 2) {
                                                    // Recherche les fiches de production par la fiche de tronconnage
                                                    $fiches_prod = $registry->getRepository(FicheLotProd::class)->findBy(['code_fiche_lot'=>$billon->getCodeLot()]);
                                                    foreach ($fiches_prod as $fiche){
                                                        $deroulage = $registry->getRepository(TypeTransformation::class)->find(2);
                                                        $elements = $registry->getRepository(Elements::class)->findBy(['code_fiche_prod'=>$fiche, 'code_essence'=>$essence, 'code_type_transfo'=>$deroulage]);
                                                        foreach($elements as $element){
                                                            $volume_deroulage = $volume_deroulage + $element->getVolume();
                                                        }
                                                        $residus_deroulage = $residus_deroulage + ($fiche->getVolume() - $volume_deroulage);
                                                    }
                                                }

                                            }
                                        }
                                        $volume = $residus_deroulage + $residus_sciage;
                                        if ($volume > 0){
                                            $liste_essences[] = array(
                                                'id'=>$essence->getId(),
                                                'volume'=>round($volume, 3),
                                                'essence'=>$essence->getNomVernaculaire(),
                                                'residus_sciage'=>round($residus_sciage, 3),
                                                'residus_deroulage'=>round($residus_deroulage, 3)
                                            );
                                    }
                                }

                            }
                        }
                    }

                    }

                }
                return  new JsonResponse(json_encode($liste_essences));

            } else {
                return $this->redirectToRoute('app_no_permission_user_active');
            }
        }
    }
}
