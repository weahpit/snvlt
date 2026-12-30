# SNVLT — Correctifs cumulés V22

Cette archive est **cumulative et fusionnable à la racine du projet**. Ne supprimez pas les dossiers `public/` et `templates/` : fusionnez le contenu en conservant l'arborescence.

## 1. Page CC — Carnet de contrôle des arbres abattus
- Refonte responsive de la page `/snvlt/doccp/op/pages/{id_cp}` : bandeau, 4 indicateurs (arbres saisis, volume, arbres chargés, fûts abandonnés), filtres compacts et actions.
- Séparation en deux onglets : **Contrôles des arbres** et **Cartographie des arbres abattus**.
- Cartographie Leaflet des tiges abattues (coordonnées X/Y, zone hémisphérique, essence, volume, périmètre forestier), avec légende, popups et ajustement automatique.
- Statistiques et carte recalculées à chaque changement de page / chargement des lignes.
- Identifiants et traitements existants conservés (sélecteurs page/mois/année/village, enregistrement entête, tableau, modales).

## 2. Tableaux de bord opérateurs
- Refonte compacte et responsive des tableaux de bord : Exploitant, Industriel, DR, Cantonnement (DDEF), CEF et Observateur Indépendant.
- Nouveau tableau de bord MINEF (code opérateur 10) avec KPI, accès rapides, opérateurs, directions régionales et derniers tickets.
- Grille responsive, cartes d'indicateurs, boutons d'action et tableaux défilants ; thème commun allégé.
- Données MINEF alimentées par le contrôleur (utilisateurs, opérateurs, DR, rapports OI, tickets).

## 3. Icônes MDI
- Restauration locale de Material Design Icons sous `public/assets/assets/vendors/mdi` (CSS + polices `woff2` et `woff`).
- Les icônes des bannières et des tableaux de bord s'affichent sans dépendre d'un CDN.

## Déploiement
1. Fusionner l'archive à la racine du projet, sans supprimer `public/` ni `templates/`.
2. Vider le cache : `php bin/console cache:clear --env=prod`.
3. Vider le cache navigateur (Ctrl+F5) puis vérifier la page CC et les tableaux de bord concernés.

> Ne jamais lancer `doctrine:schema:update --force` sur une base de production.

## Validation
Contrôles statiques effectués (structure, équilibre Twig/HTML, syntaxe JavaScript extraite, présence des fichiers et archive). Aucun test PHP, PostgreSQL ou navigateur réel n'a été exécuté dans cet environnement : la validation fonctionnelle finale doit être confirmée après déploiement.
