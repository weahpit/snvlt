# SNVLT — Correctifs cumulés V23

Cette archive est **cumulative et fusionnable à la racine du projet**. Ne supprimez pas les dossiers `public/` et `templates/` : fusionnez le contenu en conservant l'arborescence.

## 1. Sélecteur d'exercice — splash et changement à chaud
- Correction de la cause racine : le script du sélecteur d'exercice n'était pas fermé dans le template de base, ce qui invalidait le JavaScript de la page.
- Ajout d'un **splash plein écran** au changement d'exercice (anneau de chargement, message, blocage des sélecteurs).
- Le changement d'exercice appelle le traitement existant en AJAX puis **met à jour le contenu de la page sans rechargement navigateur** : récupération du contenu courant, remplacement de la zone de contenu et réexécution des scripts de page.
- Gestion des erreurs avec message et restauration de l'exercice précédent ; mise à jour de l'exercice courant après succès.
- Les sélecteurs et le traitement existant sont conservés.

## 2. Harmonisation visuelle BRH / BCBP / BTGU / LJE / BCBGFH-FC
- Nouveau thème partagé `_snv_doc_theme.html.twig`, inspiré des pages CC : bandeau héros vert, pastilles d'informations, actions à droite.
- Filtres compacts en grille responsive, champs et listes harmonisés, panneaux blancs arrondis, onglets modernisés, tableaux avec en-têtes collants vert clair et lignes aérées.
- Cartographie harmonisée (hauteur, coins arrondis), onglet photo nettoyé.
- Application à **BRH, BCBP, BTGU, LJE** et à la page **BCBGFH-FC** (pour couvrir le doublon probable de la demande).
- Identifiants et traitements existants conservés (sélecteurs de page, boutons, tableaux, cartes, modales).
- Petits correctifs BTGU associés : syntaxe JavaScript de vérification des dates, identifiant du bouton de sauvegarde et mise à jour des libellés.

## 3. Icônes via CDN
- Chargement du CDN **Material Design Icons 7.4.47** (jsDelivr) dans le template principal et les bases secondaires.
- Le CSS MDI local reste présent en secours ; les classes `mdi` existantes continuent de fonctionner sans modification des pages.

## Déploiement
1. Fusionner l'archive à la racine du projet, sans supprimer `public/` ni `templates/`.
2. Vider le cache : `php bin/console cache:clear --env=prod`.
3. Vider le cache navigateur (Ctrl+F5), puis vérifier le sélecteur d'exercice, les pages BRH/BCBP/BTGU/LJE/BCBGFH-FC et les icônes.

> Ne jamais lancer `doctrine:schema:update --force` sur une base de production.

## Validation
Contrôles statiques effectués : équilibre Twig/HTML, syntaxe JavaScript extraite, cohérence des identifiants et présence des fichiers. Aucun test PHP, PostgreSQL ou navigateur réel n'a été exécuté dans cet environnement : la validation fonctionnelle finale doit être confirmée après déploiement.
