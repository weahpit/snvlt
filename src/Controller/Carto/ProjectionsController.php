<?php

namespace App\Controller\Carto;

use App\Controller\Services\AdministrationService;

use App\Entity\Administration\InventaireForestier;
use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\Reprise;
use App\Entity\DocStats\Entetes\Documentbrh;
use App\Entity\DocStats\Pages\Pagebrh;
use App\Entity\DocStats\Saisie\Lignepagebrh;
use App\Entity\References\Foret;

use App\Repository\Administration\NotificationRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;

use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ManagerRegistry;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ProjectionsController extends AbstractController
{
    public function __construct(
        private readonly AdministrationService $administrationService
    ) {
    }

    /**
     * Vérification des droits cartographiques.
     */
    private function hasCartoAccess(): bool
    {
        return $this->isGranted('ROLE_MINEF')
            || $this->isGranted('ROLE_ADMINISTRATIF')
            || $this->isGranted('ROLE_ADMIN');
    }

    /**
     * Page principale des projections cartographiques.
     */
    #[Route(
        '/carto/projections',
        name: 'app_carto_projections'
    )]
    public function index(
        Request $request,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        UserRepository $userRepository,
        NotificationRepository $notification,
        Connection $connection,
        UrlGeneratorInterface $urlGenerator
    ): Response {

        if (
            !$request->getSession()->has('user_session')
            || !$this->getUser()
        ) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->hasCartoAccess()) {
            return $this->redirectToRoute(
                'app_no_permission_user_active'
            );
        }

        $user = $this->getUser();

        $codeGroupe = $user->getCodeGroupe()?->getId();

        /*
         * Recherche des forêts associées aux PEF.
         */
        $sql = "
            SELECT
                f.id AS id_foret,
                f.numero_foret
            FROM metier.foret f
            INNER JOIN public.pef p
                ON f.numero_foret = p.numero_pef::text
        ";

        $results = $connection
            ->executeQuery($sql)
            ->fetchAllAssociative();

        /*
         * Récupération des géométries PostGIS.
         */
        $sqlLayer = "
            SELECT
                numero_pef,
                zone_,
                ST_AsGeoJSON(geom) AS geom
            FROM public.pef
        ";

        $resultsLayer = $connection
            ->executeQuery($sqlLayer)
            ->fetchAllAssociative();

        /*
         * Routes API utilisées par la carte.
         */
        $apiRoute = [
            'pef' => $urlGenerator->generate(
                'app_spacial_data_layer_polygon',
                [],
                UrlGeneratorInterface::ABSOLUTE_URL
            ),
        ];

        return $this->render(
            'spacial_data_layer/index.html.twig',
            [
                'liste_menus' => $menus->findOnlyParent(),

                'all_menus' => $menus->findAll(),

                'menus' => $permissions->findBy([
                    'code_groupe_id' => $codeGroupe
                ]),

                'mes_notifs' => $notification->findBy(
                    [
                        'to_user' => $user,
                        'lu' => false
                    ],
                    [],
                    5,
                    0
                ),

                'groupe' => $codeGroupe,

                'liste_parent' => $permissions,

                'data' => $results,

                'data_layer' => $resultsLayer,

                'api_route' => $apiRoute,
            ]
        );
    }

    /**
     * Retourne un périmètre forestier sous forme GeoJSON.
     */
    #[Route(
        '/api/spacial-data-layer/polygon',
        name: 'app_spacial_data_layer_polygon'
    )]
    public function polygon(
        Request $request,
        Connection $connection,
        ManagerRegistry $registry
    ): JsonResponse {

        $idForet = $request->query->get('id_foret');

        if (!$idForet) {
            return $this->json([
                'success' => false,
                'error' => 'Le paramètre "id_foret" est requis.'
            ], 400);
        }

        /*
         * Recherche du périmètre.
         */
        $sql = "
            SELECT
                f.id AS id_foret,
                p.numero_pef,
                p.zone_ AS zone_h,
                ST_AsGeoJSON(p.geom) AS geom
            FROM public.pef p
            INNER JOIN metier.foret f
                ON to_number(
                    f.numero_foret,
                    '999999'
                ) = p.numero_pef
            WHERE f.id = :id_foret
        ";

        $result = $connection
            ->executeQuery(
                $sql,
                ['id_foret' => $idForet]
            )
            ->fetchAllAssociative();

        if (empty($result)) {
            return $this->json([
                'success' => false,
                'message' => 'Aucun périmètre trouvé.'
            ], 404);
        }

        /*
         * Recherche de la forêt.
         */
        $foret = $registry
            ->getRepository(Foret::class)
            ->find($idForet);

        if (!$foret) {
            return $this->json([
                'success' => false,
                'message' => 'Forêt introuvable.'
            ], 404);
        }

        $foretNumero = $foret->getNumeroForet();

        $foretSuperficie = $foret->getSuperficie();

        $quota = ((float) $foretSuperficie) / 4;

        $nombreArbres = 0;

        $volumeArbres = 0.0;

        $raisonSociale = null;

        /*
         * Statistiques des attributions forestières.
         */
        foreach ($foret->getAttributions() as $attribution) {

            $exploitant = $attribution->getCodeExploitant();

            if (
                $attribution->getCodeForet()?->getNumeroForet()
                == $foretNumero
            ) {
                $raisonSociale = $exploitant
                    ? $exploitant->getRaisonSocialeExploitant()
                    : null;
            }

            /*
             * Exercice en cours uniquement.
             */
            if (
                $attribution->getExercice()
                != $this->administrationService->getAnnee()
            ) {
                continue;
            }

            foreach ($attribution->getReprises() as $reprise) {

                foreach ($reprise->getDocumentbrhs() as $document) {

                    foreach ($document->getPagebrhs() as $page) {

                        foreach ($page->getLignepagebrhs() as $bille) {

                            if (
                                $bille->getLettreLignepagebrh() === 'A'
                            ) {
                                $nombreArbres++;
                            }

                            $volumeArbres +=
                                (float) $bille->getCubageLignepagebrh();
                        }
                    }
                }
            }
        }

        $details = [
            'foretNumero' => $foretNumero,

            'foretSuperficie' => $foretSuperficie,

            'quota' => $quota,

            'RaisonSocial' => $raisonSociale,

            'nombre_arbre' => $nombreArbres,

            'cubage_exploite' => round(
                $volumeArbres,
                3
            ),
        ];

        /*
         * Conserve la structure de données historique :
         * lignes SQL indexées numériquement et détails associés.
         */
        $results = array_merge($result, $details);

        return $this->json([
            'success' => true,
            'layer' => 'Périmètre trouvé avec succès !',
            'data' => $results,
        ]);
    }

    /**
     * Recherche d'un périmètre par numéro de forêt.
     */
    #[Route(
        '/api/spacial-data-layer/polygon/numero',
        name: 'app_spacial_data_layer_polygon_numero'
    )]
    public function polygon_numero(
        Request $request,
        Connection $connection
    ): JsonResponse {

        $numeroForet = $request->query->get('id_foret');

        if (!$numeroForet) {
            return $this->json([
                'success' => false,
                'error' => 'Le numéro de forêt est requis.'
            ], 400);
        }

        $sql = "
            SELECT
                f.id AS id_foret,
                p.numero_pef,
                p.zone_ AS zone_h,
                ST_AsGeoJSON(p.geom) AS geom
            FROM public.pef p
            INNER JOIN metier.foret f
                ON to_number(
                    f.numero_foret,
                    '999999'
                ) = p.numero_pef
            WHERE f.numero_foret = :numero_foret
        ";

        $results = $connection
            ->executeQuery(
                $sql,
                ['numero_foret' => $numeroForet]
            )
            ->fetchAllAssociative();

        if (empty($results)) {
            return $this->json([
                'success' => false,
                'message' => 'Aucun périmètre trouvé.'
            ], 404);
        }

        return $this->json([
            'success' => true,
            'layer' => 'Périmètre trouvé avec succès !',
            'data' => $results,
        ]);
    }

    /**
     * Retourne les arbres LAAC d'une forêt pour la projection cartographique.
     */
    #[Route(
        '/api/spacial-data-layer/lac',
        name: 'app_spacial_data_layer_lac'
    )]
    public function lac(
        Request $request,
        ManagerRegistry $registry
    ): JsonResponse {

        if (!$this->hasCartoAccess()) {
            return $this->json([
                'success' => false,
                'message' => 'Accès non autorisé.'
            ], 403);
        }

        $idForet = $request->query->get('id_foret');

        if (!$idForet) {
            return $this->json([
                'success' => false,
                'message' => 'Le paramètre "id_foret" est requis.'
            ], 400);
        }

        $foret = $registry
            ->getRepository(Foret::class)
            ->find($idForet);

        if (!$foret) {
            return $this->json([
                'success' => false,
                'message' => 'Forêt introuvable.'
            ], 404);
        }

        $inventaires = $registry
            ->getRepository(InventaireForestier::class)
            ->findBy(
                [
                    'code_foret' => $foret,
                    'lac' => true
                ],
                ['numero_arbre' => 'ASC']
            );

        $data = [];

        foreach ($inventaires as $inventaire) {
            if ($inventaire->getX() === null || $inventaire->getY() === null) {
                continue;
            }

            $data[] = [
                'id' => $inventaire->getId(),
                'numero_arbre' => $inventaire->getNumeroArbre(),
                'essence' => $inventaire->getCodeEssence()
                    ? $inventaire->getCodeEssence()->getNomVernaculaire()
                    : null,
                'x' => $inventaire->getX(),
                'y' => $inventaire->getY(),
                'lng' => $inventaire->getLng(),
                'dm' => $inventaire->getDm(),
                'volume' => $inventaire->getVolume(),
                'zone' => $inventaire->getZoneh()
                    ? $inventaire->getZoneh()->getZone()
                    : null,
                'valide' => $inventaire->isValide()
            ];
        }

        return $this->json([
            'success' => true,
            'foret' => [
                'id' => $foret->getId(),
                'numero_foret' => $foret->getNumeroForet(),
                'denomination' => $foret->getDenomination()
            ],
            'total' => count($data),
            'data' => $data
        ]);
    }

    /**
     * Retourne les positions géographiques des billes BRH.
     */
    #[Route(
        '/api/spacial-data-layer/getPointBrh',
        name: 'app_spacial_data_layer_getbille'
    )]
    public function layer_getbille(
        Request $request,
        Connection $connection,
        ManagerRegistry $registry
    ): JsonResponse {

        $idChargement = $request->query->get('id_chargement');

        if (!$idChargement) {
            return $this->json([
                'success' => false,
                'error' => 'Le paramètre id_chargement est requis.'
            ], 400);
        }

        $page = $registry
            ->getRepository(Pagebrh::class)
            ->find($idChargement);

        if (!$page) {
            return $this->json([
                'success' => false,
                'message' => 'Chargement introuvable.'
            ], 404);
        }

        $docBrh = $page
            ->getCodeDocbrh()
            ?->getNumeroDocbrh();

        $feuillet = $page->getNumeroPagebrh();

        /*
         * Recherche de la zone UTM.
         */
        $premiereBille = $registry
            ->getRepository(Lignepagebrh::class)
            ->findOneBy([
                'code_pagebrh' => $page
            ]);

        if (!$premiereBille) {
            return $this->json([
                'success' => false,
                'message' => 'Aucune bille trouvée.'
            ], 404);
        }

        $zone = $premiereBille
            ->getZhLignepagebrh()
            ?->getZone();

        if (!$zone) {
            return $this->json([
                'success' => false,
                'message' => 'Zone géographique non renseignée.'
            ], 422);
        }

        /*
         * Détermination du système de projection.
         */
        $srid = $zone === '30N'
            ? 32630
            : 32629;

        /*
         * Transformation UTM vers WGS84.
         */
        $sql = "
            SELECT
                e.*,
                l.*,
                f.id AS foret_id,
                f.numero_foret AS foret_numero,
                f.denomination AS foret_denomination,
                d.num_foret AS document_num_foret,

                ST_AsGeoJSON(
                    ST_Transform(
                        ST_SetSRID(
                            ST_MakePoint(
                                l.x_lignepagebrh,
                                l.y_lignepagebrh
                            ),
                            {$srid}
                        ),
                        4326
                    )
                ) AS geom

            FROM metier.lignepagebrh l

            INNER JOIN metier.essence e
                ON l.nom_essencebrh_id = e.id

            LEFT JOIN metier.pagebrh p
                ON p.id = l.code_pagebrh_id

            LEFT JOIN metier.documentbrh d
                ON d.id = p.code_docbrh_id

            LEFT JOIN metier.reprise r
                ON r.id = d.code_reprise_id

            LEFT JOIN metier.attribution a
                ON a.id = r.code_attribution_id

            LEFT JOIN metier.foret f
                ON f.id = a.code_foret_id

            WHERE l.code_pagebrh_id = :id_chargement
        ";

        $results = $connection
            ->executeQuery(
                $sql,
                [
                    'id_chargement' => $idChargement
                ]
            )
            ->fetchAllAssociative();

        if (empty($results)) {
            return $this->json([
                'success' => false,
                'message' => 'Aucune bille géolocalisée.'
            ], 404);
        }

        return $this->json([
            'success' => true,
            'layer' => 'Billes trouvées avec succès !',
            'data' => $results,
            'docBrh' => $docBrh,
            'feuillet' => $feuillet,
        ]);
    }

    /**
     * Informations sur l'exploitant d'une forêt.
     */
    #[Route(
        '/snvlt/page/pef/{id_foret}',
        name: 'search_brh_page'
    )]
    public function search_brh_page(
        Request $request,
        int $id_foret,
        ManagerRegistry $registry
    ): Response {

        if (
            !$request->getSession()->has('user_session')
            || !$this->getUser()
        ) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->hasCartoAccess()) {
            return $this->redirectToRoute(
                'app_no_permission_user_active'
            );
        }

        $foret = $registry
            ->getRepository(Foret::class)
            ->find($id_foret);

        if (!$foret) {
            return new JsonResponse([]);
        }

        $attribution = $foret
            ->getAttributions()
            ->first();

        if (!$attribution) {
            return new JsonResponse([]);
        }

        $exploitant = $attribution->getCodeExploitant();

        if (!$exploitant) {
            return new JsonResponse([]);
        }

        $nomExploitant = $exploitant->getSigle()
            ?: $exploitant->getRaisonSocialeExploitant();

        return new JsonResponse([
            [
                'exploitant' => $nomExploitant
            ]
        ]);
    }

    /**
     * Liste des chargements associés à une forêt.
     */
    #[Route(
        '/snvlt/chargements/lst/{id_foret}',
        name: 'search_chargements'
    )]
    public function search_chargements(
        Request $request,
        int $id_foret,
        ManagerRegistry $registry
    ): Response {

        if (
            !$request->getSession()->has('user_session')
            || !$this->getUser()
        ) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->hasCartoAccess()) {
            return $this->redirectToRoute(
                'app_no_permission_user_active'
            );
        }

        $foret = $registry
            ->getRepository(Foret::class)
            ->find($id_foret);

        if (!$foret) {
            return new JsonResponse([]);
        }

        $attributions = $registry
            ->getRepository(Attribution::class)
            ->findBy([
                'code_foret' => $foret
            ]);

        $mesPages = [];

        foreach ($attributions as $attribution) {

            $reprises = $registry
                ->getRepository(Reprise::class)
                ->findBy([
                    'code_attribution' => $attribution
                ]);

            foreach ($reprises as $reprise) {

                $documents = $registry
                    ->getRepository(Documentbrh::class)
                    ->findBy([
                        'code_reprise' => $reprise
                    ]);

                foreach ($documents as $document) {

                    $pages = $registry
                        ->getRepository(Pagebrh::class)
                        ->findBy([
                            'code_docbrh' => $document,
                            'fini' => true
                        ]);

                    foreach ($pages as $page) {

                        $mesPages[] = [
                            'pageid' => $page->getId(),

                            'numero_page' =>
                                $page->getNumeroPagebrh()
                        ];
                    }
                }
            }
        }

        return new JsonResponse($mesPages);
    }

    /**
     * Liste des billes d'un chargement BRH.
     */
    #[Route(
        '/snvlt/chargement_info/{id_page}',
        name: 'search_chargement_billes'
    )]
    public function search_chargement_billes(
        Request $request,
        int $id_page,
        ManagerRegistry $registry
    ): Response {

        if (
            !$request->getSession()->has('user_session')
            || !$this->getUser()
        ) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->hasCartoAccess()) {
            return $this->redirectToRoute(
                'app_no_permission_user_active'
            );
        }

        $page = $registry
            ->getRepository(Pagebrh::class)
            ->find($id_page);

        if (!$page) {
            return new JsonResponse([]);
        }

        $lignes = $registry
            ->getRepository(Lignepagebrh::class)
            ->findBy([
                'code_pagebrh' => $page
            ]);

        $mesBilles = [];

        foreach ($lignes as $ligne) {

            $mesBilles[] = [
                'id_bille' => $ligne->getId(),

                'numero_bille' =>
                    $ligne->getNumeroLignepagebrh()
                    . $ligne->getLettreLignepagebrh(),

                'x' => $ligne->getXLignepagebrh(),

                'y' => $ligne->getYLignepagebrh(),

                'zh' => $ligne
                    ->getZhLignepagebrh()
                    ?->getZone(),

                'essence' => $ligne
                    ->getNomEssencebrh()
                    ?->getNomVernaculaire(),

                'lng' => $ligne->getLongeurLignepagebrh(),

                'dm' => $ligne->getDiametreLignepagebrh(),

                'vol' => $ligne->getCubageLignepagebrh(),
            ];
        }

        return new JsonResponse($mesBilles);
    }

    /**
     * Recherche des forêts contenant un numéro de bille.
     */
    #[Route(
        '/api/spacial-data-layer/billes-recherche/',
        name: 'recherche_bille_carto'
    )]
    public function recherche_bille_carto(
        Request $request,
        ManagerRegistry $registry
    ): Response {

        if (
            !$request->getSession()->has('user_session')
            || !$this->getUser()
        ) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->hasCartoAccess()) {
            return $this->redirectToRoute(
                'app_no_permission_user_active'
            );
        }

        $billeNum = trim(
            (string) $request->query->get('billeNum', '')
        );

        if ($billeNum === '') {
            return $this->json([
                'success' => false,
                'message' => 'Numéro de bille requis.'
            ], 400);
        }

        $billeNum = strtoupper($billeNum);

        $numero = substr($billeNum, 0, -1);

        $lettre = substr($billeNum, -1);

        $billes = $registry
            ->getRepository(Lignepagebrh::class)
            ->findBy([
                'numero_lignepagebrh' => $numero,
                'lettre_lignepagebrh' => $lettre
            ]);

        $pef = [];

        foreach ($billes as $bille) {

            $numeroForet = $bille
                ->getCodePagebrh()
                ?->getCodeDocbrh()
                ?->getCodeReprise()
                ?->getCodeAttribution()
                ?->getCodeForet()
                ?->getNumeroForet();

            if (
                $numeroForet !== null
                && !in_array($numeroForet, $pef, true)
            ) {
                $pef[] = $numeroForet;
            }
        }

        return $this->json([
            'success' => true,

            'message' => 'Recherche effectuée avec succès.',

            'data' => [
                'billeNum' => $billeNum,
                'pef' => $pef
            ]
        ]);
    }

    /**
     * Recherche d'une bille et de ses coordonnées géographiques.
     */
    #[Route(
        '/api/spacial-data-layer/find-bille/',
        name: 'recherche_find_bille'
    )]
    public function recherche_find_bille(
        Request $request,
        ManagerRegistry $registry,
        Connection $connection
    ): Response {

        if (
            !$request->getSession()->has('user_session')
            || !$this->getUser()
        ) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->hasCartoAccess()) {
            return $this->redirectToRoute(
                'app_no_permission_user_active'
            );
        }

        $billeNum = trim(
            (string) $request->query->get('billeNum', '')
        );

        $foretNum = $request->query->get('id_foret');

        if ($billeNum === '' || !$foretNum) {
            return $this->json([
                'success' => false,
                'message' => 'Numéro de bille ou forêt manquant.'
            ], 400);
        }

        $billeNum = strtoupper($billeNum);

        $numero = substr($billeNum, 0, -1);

        $lettre = substr($billeNum, -1);

        $billes = $registry
            ->getRepository(Lignepagebrh::class)
            ->findBy([
                'numero_lignepagebrh' => $numero,
                'lettre_lignepagebrh' => $lettre
            ]);

        $data = [];

        foreach ($billes as $bille) {

            $numeroForet = $bille
                ->getCodePagebrh()
                ?->getCodeDocbrh()
                ?->getCodeReprise()
                ?->getCodeAttribution()
                ?->getCodeForet()
                ?->getNumeroForet();

            if ((string) $numeroForet !== (string) $foretNum) {
                continue;
            }

            $zone = $bille
                ->getZhLignepagebrh()
                ?->getZone();

            if (!$zone) {
                continue;
            }

            /*
             * Détermination du système de coordonnées.
             */
            $srid = $zone === '30N'
                ? 32630
                : 32629;

            $x = $bille->getXLignepagebrh();

            $y = $bille->getYLignepagebrh();

            if ($x === null || $y === null) {
                continue;
            }

            /*
             * Conversion des coordonnées en WGS84.
             */
            $sql = "
                SELECT ST_AsGeoJSON(
                    ST_Transform(
                        ST_SetSRID(
                            ST_MakePoint(:x, :y),
                            {$srid}
                        ),
                        4326
                    )
                ) AS geojson
            ";

            $geom = $connection->fetchOne(
                $sql,
                [
                    'x' => $x,
                    'y' => $y
                ]
            );

            $page = $bille->getCodePagebrh();

            $document = $page?->getCodeDocbrh();

            $data = [
                'numeroForet' => $numeroForet,

                'geom' => $geom,

                'y' => $y,

                'essence' => $bille
                    ->getNomEssencebrh()
                    ?->getNomVernaculaire(),

                'numeroBille' =>
                    $bille->getNumeroLignepagebrh(),

                'lettre' =>
                    $bille->getLettreLignepagebrh(),

                'long' =>
                    $bille->getLongeurLignepagebrh(),

                'cub' =>
                    $bille->getCubageLignepagebrh(),

                'diam' =>
                    $bille->getDiametreLignepagebrh(),

                'zoneH' => $zone,

                'docBrh' =>
                    $document?->getNumeroDocbrh(),

                'feuillet' =>
                    $page?->getNumeroPagebrh(),
            ];

            /*
             * Respect du comportement historique :
             * une seule bille est renvoyée.
             */
            break;
        }

        return $this->json([
            'success' => true,

            'message' => empty($data)
                ? 'Aucune bille trouvée dans ce périmètre.'
                : 'Bille trouvée dans le périmètre avec succès !',

            'data' => $data
        ]);
    }
}
