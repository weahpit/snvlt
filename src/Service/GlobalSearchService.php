<?php

namespace App\Service;

use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\AutorisationPv;
use App\Entity\DocStats\Entetes\Documentbcbp;
use App\Entity\DocStats\Entetes\Documentbrh;
use App\Entity\References\Cantonnement;
use App\Entity\References\Direction;
use App\Entity\References\Essence;
use App\Entity\References\Exploitant;
use App\Entity\References\Foret;
use App\Entity\References\Usine;
use App\Entity\User;
use App\Repository\MenuPermissionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Recherche globale SNVLT.
 *
 * Les modules retournés dépendent des menus autorisés pour le groupe de
 * l'utilisateur et de ses rôles. Les enregistrements sensibles sont en plus
 * limités au périmètre de l'utilisateur (exploitant, usine, groupe, etc.).
 */
class GlobalSearchService
{
    private const LIMIT = 6;

    private const MODULES = [
        'forets' => [
            'label' => 'Forêts',
            'icon' => 'mdi-forest-outline',
            'routes' => ['ref_forets', 'app_liste_forets'],
            'roles' => [],
        ],
        'exploitants' => [
            'label' => 'Exploitants',
            'icon' => 'mdi-account-tie-outline',
            'routes' => ['ref_exploitants'],
            'roles' => [],
        ],
        'usines' => [
            'label' => 'Usines',
            'icon' => 'mdi-factory',
            'routes' => ['ref_usines', 'liste_usines'],
            'roles' => [],
        ],
        'attributions' => [
            'label' => 'Attributions',
            'icon' => 'mdi-file-sign',
            'routes' => ['app_attribution', 'stock_attributions'],
            'roles' => [],
        ],
        'autorisations_pv' => [
            'label' => 'Autorisations bois de plantation',
            'icon' => 'mdi-file-tree-outline',
            'routes' => ['app_autorisation_pv'],
            'roles' => [],
        ],
        'documents_brh' => [
            'label' => 'Documents BRH',
            'icon' => 'mdi-file-document-outline',
            'routes' => ['app_op_docbrh', 'app_validation_chargements'],
            'roles' => [],
        ],
        'documents_bcbp' => [
            'label' => 'Documents BCBP',
            'icon' => 'mdi-file-table-outline',
            'routes' => ['app_op_docbcbp'],
            'roles' => [],
        ],
        'directions' => [
            'label' => 'Directions',
            'icon' => 'mdi-office-building-outline',
            'routes' => ['ref_directions'],
            'roles' => [],
        ],
        'cantonnements' => [
            'label' => 'Cantonnements',
            'icon' => 'mdi-map-marker-outline',
            'routes' => ['ref_cantonnements'],
            'roles' => [],
        ],
        'essences' => [
            'label' => 'Essences',
            'icon' => 'mdi-tree-outline',
            'routes' => ['ref_essences'],
            'roles' => [],
        ],
        'utilisateurs' => [
            'label' => 'Utilisateurs',
            'icon' => 'mdi-account-search-outline',
            'routes' => ['app_utilisateur', 'app_users_admin', 'app_my_users'],
            'roles' => ['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ROLE_MINEF', 'ROLE_ADMINISTRATIF', 'ROLE_GESTIONNAIRE'],
        ],
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private MenuPermissionRepository $menuPermissionRepository,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    /**
     * @return array{query:string,total:int,items:array<int,array<string,mixed>>}
     */
    public function search(User $user, string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return ['query' => $query, 'total' => 0, 'items' => []];
        }
        if (mb_strlen($query) > 100) {
            $query = mb_substr($query, 0, 100);
        }

        $roles = array_map('strval', $user->getRoles());
        $group = $user->getCodeGroupe();
        $privileged = in_array('ROLE_SUPER_ADMIN', $roles, true)
            || in_array('ROLE_ADMIN', $roles, true)
            || ($group && (int) $group->getId() === 1);
        $allowedRoutes = $this->allowedRoutes($user, $privileged);

        $items = [];
        foreach (array_keys(self::MODULES) as $module) {
            if (!$this->canUseModule($module, $allowedRoutes, $roles, $privileged)) {
                continue;
            }
            try {
                $items = array_merge($items, $this->searchModule($module, $user, $query, $privileged));
            } catch (\Throwable $e) {
                // Un module en erreur ne doit pas bloquer les autres résultats.
                continue;
            }
        }

        return ['query' => $query, 'total' => count($items), 'items' => $items];
    }

    /**
     * @return array<int,string>
     */
    private function allowedRoutes(User $user, bool $privileged): array
    {
        if ($privileged) {
            return ['*'];
        }
        $group = $user->getCodeGroupe();
        if (!$group || !$group->getId()) {
            return [];
        }
        $routes = [];
        try {
            $permissions = $this->menuPermissionRepository->findBy(['code_groupe_id' => $group->getId()]);
            foreach ($permissions as $permission) {
                $route = trim((string) $permission->getClassnameMenu());
                if ($route !== '') {
                    $routes[$route] = true;
                }
            }
        } catch (\Throwable $e) {
            return [];
        }

        return array_keys($routes);
    }

    /**
     * @param array<int,string> $allowedRoutes
     * @param array<int,string> $roles
     */
    private function canUseModule(string $module, array $allowedRoutes, array $roles, bool $privileged): bool
    {
        if (!isset(self::MODULES[$module])) {
            return false;
        }
        if ($privileged) {
            return true;
        }
        $config = self::MODULES[$module];
        $routeOk = false;
        foreach ($config['routes'] as $route) {
            if (in_array($route, $allowedRoutes, true)) {
                $routeOk = true;
                break;
            }
        }
        if (!$routeOk) {
            return false;
        }
        if (!empty($config['roles']) && !array_intersect($roles, $config['roles'])) {
            return false;
        }

        return true;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function searchModule(string $module, User $user, string $query, bool $privileged): array
    {
        return match ($module) {
            'forets' => $this->searchForets($user, $query),
            'exploitants' => $this->searchExploitants($user, $query),
            'usines' => $this->searchUsines($user, $query),
            'attributions' => $this->searchAttributions($user, $query),
            'autorisations_pv' => $this->searchAutorisationsPv($user, $query),
            'documents_brh' => $this->searchDocumentsBrh($user, $query),
            'documents_bcbp' => $this->searchDocumentsBcbp($user, $query),
            'directions' => $this->searchDirections($query),
            'cantonnements' => $this->searchCantonnements($query),
            'essences' => $this->searchEssences($query),
            'utilisateurs' => $this->searchUtilisateurs($user, $query, $privileged),
            default => [],
        };
    }

    private function like(string $query): string
    {
        return '%' . mb_strtolower($query) . '%';
    }

    private function searchForets(User $user, string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('f')
            ->from(Foret::class, 'f')
            ->where('LOWER(f.denomination) LIKE :q OR LOWER(f.numero_foret) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        if ($user->getCodeCantonnement()) {
            $qb->andWhere('f.code_cantonnement = :scopeCantonnement')
                ->setParameter('scopeCantonnement', $user->getCodeCantonnement());
        } elseif ($user->getCodeDr()) {
            $qb->join('f.code_cantonnement', 'fc')
                ->andWhere('fc.code_dr = :scopeDr')
                ->setParameter('scopeDr', $user->getCodeDr());
        } elseif ($user->getCodeDdef()) {
            $qb->join('f.code_cantonnement', 'fc')
                ->andWhere('fc.code_ddef = :scopeDdef')
                ->setParameter('scopeDdef', $user->getCodeDdef());
        } elseif ($user->getCodeexploitant()) {
            $qb->andWhere('EXISTS (SELECT a.id FROM ' . Attribution::class . ' a WHERE a.code_foret = f AND a.code_exploitant = :scopeExploitant)')
                ->setParameter('scopeExploitant', $user->getCodeexploitant());
        }

        $results = [];
        foreach ($qb->getQuery()->getResult() as $foret) {
            if (!$foret instanceof Foret) {
                continue;
            }
            $parts = array_filter([
                $foret->getNumeroForet() ? 'N° ' . $foret->getNumeroForet() : null,
                $foret->getCodeCantonnement() ? $foret->getCodeCantonnement()->getNomCantonnement() : null,
                $foret->getCodeTypeForet() ? $foret->getCodeTypeForet()->getLibelle() : null,
            ]);
            $results[] = $this->item('forets', (string) $foret->getDenomination(), implode(' • ', $parts), $this->url('foret.edit', ['id_foret' => $foret->getId()]));
        }

        return $results;
    }

    private function searchExploitants(User $user, string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Exploitant::class, 'e')
            ->where('LOWER(e.raison_sociale_exploitant) LIKE :q OR LOWER(e.sigle) LIKE :q OR LOWER(e.ncc_exploitant) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        if ($user->getCodeexploitant()) {
            $qb->andWhere('e = :scopeExploitant')->setParameter('scopeExploitant', $user->getCodeexploitant());
        }

        $results = [];
        foreach ($qb->getQuery()->getResult() as $exploitant) {
            if (!$exploitant instanceof Exploitant) {
                continue;
            }
            $name = $exploitant->getSigle() ?: (string) $exploitant->getRaisonSocialeExploitant();
            $parts = array_filter([
                $exploitant->getRaisonSocialeExploitant(),
                $exploitant->getNccExploitant() ? 'NCC ' . $exploitant->getNccExploitant() : null,
            ]);
            $results[] = $this->item('exploitants', $name, implode(' • ', array_unique($parts)), $this->url('exploitant.edit', ['id_exploitant' => $exploitant->getId()]));
        }

        return $results;
    }

    private function searchUsines(User $user, string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from(Usine::class, 'u')
            ->where('LOWER(u.raison_sociale_usine) LIKE :q OR LOWER(u.sigle) LIKE :q OR LOWER(u.ville) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        if ($user->getCodeindustriel()) {
            $qb->andWhere('u = :scopeUsine')->setParameter('scopeUsine', $user->getCodeindustriel());
        }

        $results = [];
        foreach ($qb->getQuery()->getResult() as $usine) {
            if (!$usine instanceof Usine) {
                continue;
            }
            $name = $usine->getSigle() ?: (string) $usine->getRaisonSocialeUsine();
            $parts = array_filter([
                $usine->getRaisonSocialeUsine(),
                $usine->getVille(),
                $usine->getNumeroUsine() ? 'N° ' . $usine->getNumeroUsine() : null,
            ]);
            $results[] = $this->item('usines', $name, implode(' • ', array_unique($parts)), $this->url('usine.edit', ['id_usine' => $usine->getId()]));
        }

        return $results;
    }

    private function searchAttributions(User $user, string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('a')
            ->from(Attribution::class, 'a')
            ->leftJoin('a.code_exploitant', 'e')
            ->leftJoin('a.code_foret', 'f')
            ->where('LOWER(a.numero_decision) LIKE :q OR LOWER(e.raison_sociale_exploitant) LIKE :q OR LOWER(f.denomination) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        if ($user->getCodeexploitant()) {
            $qb->andWhere('a.code_exploitant = :scopeExploitant')->setParameter('scopeExploitant', $user->getCodeexploitant());
        }

        $results = [];
        foreach ($qb->getQuery()->getResult() as $attribution) {
            if (!$attribution instanceof Attribution) {
                continue;
            }
            $parts = array_filter([
                $attribution->getCodeExploitant() ? $attribution->getCodeExploitant()->getRaisonSocialeExploitant() : null,
                $attribution->getCodeForet() ? $attribution->getCodeForet()->getDenomination() : null,
                $attribution->getDateDecision() ? $attribution->getDateDecision()->format('d/m/Y') : null,
            ]);
            $results[] = $this->item('attributions', (string) $attribution->getNumeroDecision(), implode(' • ', $parts), $this->url('app_attribution'));
        }

        return $results;
    }

    private function searchAutorisationsPv(User $user, string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('a')
            ->from(AutorisationPv::class, 'a')
            ->leftJoin('a.code_exploitant', 'e')
            ->leftJoin('a.code_attribution_pv', 'att')
            ->where('LOWER(a.numero_autorisation) LIKE :q OR LOWER(e.raison_sociale_exploitant) LIKE :q OR LOWER(att.numero_decision) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        if ($user->getCodeexploitant()) {
            $qb->andWhere('a.code_exploitant = :scopeExploitant')->setParameter('scopeExploitant', $user->getCodeexploitant());
        }

        $results = [];
        foreach ($qb->getQuery()->getResult() as $autorisation) {
            if (!$autorisation instanceof AutorisationPv) {
                continue;
            }
            $parts = array_filter([
                $autorisation->getCodeExploitant() ? $autorisation->getCodeExploitant()->getRaisonSocialeExploitant() : null,
                $autorisation->getCodeAttributionPv() ? 'Attribution ' . $autorisation->getCodeAttributionPv()->getNumeroDecision() : null,
                $autorisation->getDateAutorisation() ? $autorisation->getDateAutorisation()->format('d/m/Y') : null,
            ]);
            $results[] = $this->item('autorisations_pv', (string) $autorisation->getNumeroAutorisation(), implode(' • ', $parts), $this->url('app_autorisation_pv'));
        }

        return $results;
    }

    private function searchDocumentsBrh(User $user, string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('d')
            ->from(Documentbrh::class, 'd')
            ->leftJoin('d.code_reprise', 'r')
            ->leftJoin('r.code_attribution', 'a')
            ->where('LOWER(d.numero_docbrh) LIKE :q OR LOWER(d.unique_doc) LIKE :q OR LOWER(d.num_foret) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        if ($user->getCodeexploitant()) {
            $qb->andWhere('a.code_exploitant = :scopeExploitant')->setParameter('scopeExploitant', $user->getCodeexploitant());
        }

        $results = [];
        foreach ($qb->getQuery()->getResult() as $document) {
            if (!$document instanceof Documentbrh) {
                continue;
            }
            $parts = array_filter([
                $document->getUniqueDoc(),
                $document->getNumForet() ? 'Forêt ' . $document->getNumForet() : null,
                $document->getVolume() !== null ? number_format((float) $document->getVolume(), 2, ',', ' ') . ' m³' : null,
            ]);
            $results[] = $this->item('documents_brh', (string) ($document->getNumeroDocbrh() ?: $document->getUniqueDoc()), implode(' • ', $parts), $this->url('app_op_docbrh'));
        }

        return $results;
    }

    private function searchDocumentsBcbp(User $user, string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('d')
            ->from(Documentbcbp::class, 'd')
            ->leftJoin('d.code_autorisation_pv', 'ap')
            ->where('LOWER(d.numero_docbcbp) LIKE :q OR LOWER(d.unique_doc) LIKE :q OR LOWER(ap.numero_autorisation) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        if ($user->getCodeexploitant()) {
            $qb->andWhere('ap.code_exploitant = :scopeExploitant')->setParameter('scopeExploitant', $user->getCodeexploitant());
        }

        $results = [];
        foreach ($qb->getQuery()->getResult() as $document) {
            if (!$document instanceof Documentbcbp) {
                continue;
            }
            $parts = array_filter([
                $document->getUniqueDoc(),
                $document->getCodeAutorisationPv() ? 'Autorisation ' . $document->getCodeAutorisationPv()->getNumeroAutorisation() : null,
            ]);
            $results[] = $this->item('documents_bcbp', (string) ($document->getNumeroDocbcbp() ?: $document->getUniqueDoc()), implode(' • ', $parts), $this->url('app_op_docbcbp'));
        }

        return $results;
    }

    private function searchDirections(string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('d')
            ->from(Direction::class, 'd')
            ->where('LOWER(d.denomination) LIKE :q OR LOWER(d.sigle) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        $results = [];
        foreach ($qb->getQuery()->getResult() as $direction) {
            if (!$direction instanceof Direction) {
                continue;
            }
            $results[] = $this->item('directions', (string) $direction->getDenomination(), (string) $direction->getSigle(), $this->url('ref_directions'));
        }

        return $results;
    }

    private function searchCantonnements(string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Cantonnement::class, 'c')
            ->leftJoin('c.code_dr', 'dr')
            ->where('LOWER(c.nom_cantonnement) LIKE :q OR LOWER(dr.denomination) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        $results = [];
        foreach ($qb->getQuery()->getResult() as $cantonnement) {
            if (!$cantonnement instanceof Cantonnement) {
                continue;
            }
            $results[] = $this->item('cantonnements', (string) $cantonnement->getNomCantonnement(), $cantonnement->getCodeDr() ? 'DR ' . $cantonnement->getCodeDr()->getDenomination() : '', $this->url('ref_cantonnements'));
        }

        return $results;
    }

    private function searchEssences(string $query): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Essence::class, 'e')
            ->where('LOWER(e.nom_vernaculaire) LIKE :q OR LOWER(e.nom_scientifique) LIKE :q OR LOWER(e.numero_essence) LIKE :q OR LOWER(e.famille_essence) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        $results = [];
        foreach ($qb->getQuery()->getResult() as $essence) {
            if (!$essence instanceof Essence) {
                continue;
            }
            $parts = array_filter([
                $essence->getNomScientifique(),
                $essence->getNumeroEssence() ? 'N° ' . $essence->getNumeroEssence() : null,
                $essence->getFamilleEssence(),
            ]);
            $results[] = $this->item('essences', (string) $essence->getNomVernaculaire(), implode(' • ', $parts), $this->url('ref_essences'));
        }

        return $results;
    }

    private function searchUtilisateurs(User $user, string $query, bool $privileged): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->leftJoin('u.code_groupe', 'g')
            ->where('LOWER(u.nom_utilisateur) LIKE :q OR LOWER(u.prenoms_utilisateur) LIKE :q OR LOWER(u.email) LIKE :q')
            ->setParameter('q', $this->like($query))
            ->setMaxResults(self::LIMIT);

        $group = $user->getCodeGroupe();
        if (!$privileged && $group && $group->getId()) {
            $qb->andWhere('u.code_groupe = :scopeGroupe')->setParameter('scopeGroupe', $group);
        }

        $results = [];
        foreach ($qb->getQuery()->getResult() as $compte) {
            if (!$compte instanceof User) {
                continue;
            }
            $name = trim(((string) $compte->getPrenomsUtilisateur()) . ' ' . ((string) $compte->getNomUtilisateur()));
            $parts = array_filter([
                $compte->getEmail(),
                $compte->getCodeGroupe() ? $compte->getCodeGroupe()->getNomGroupe() : null,
            ]);
            $results[] = $this->item('utilisateurs', $name ?: (string) $compte->getEmail(), implode(' • ', $parts), $this->url('my_profile', ['id_utilisateur' => $compte->getId()]));
        }

        return $results;
    }

    /**
     * @return array<string,mixed>
     */
    private function item(string $module, string $title, string $subtitle, string $url): array
    {
        $config = self::MODULES[$module];
        return [
            'module' => $module,
            'moduleLabel' => $config['label'],
            'icon' => $config['icon'],
            'title' => $title,
            'subtitle' => $subtitle,
            'url' => $url,
        ];
    }

    private function url(string $route, array $params = []): string
    {
        try {
            return $this->urlGenerator->generate($route, $params);
        } catch (\Throwable $e) {
            return '#';
        }
    }
}
