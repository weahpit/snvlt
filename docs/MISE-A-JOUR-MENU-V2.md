> Version actuelle : ARCHITECTURE-CLIENT-API-V3.md et CLIENT-API-VERIFICATION.json. Le document ci-dessous décrit un lot antérieur.

# SNVLT — Menu et interface V2

Fusionner les fichiers en conservant .env.local et var/snvlt-files. Aucun changement de schéma n’est ajouté par cette révision ; les migrations de la version précédente restent nécessaires. Vider le cache Symfony et rafraîchir les ressources du navigateur après déploiement.

## Connexion et exercice
Le formulaire proposait tous les exercices, y compris ceux interdits aux comptes ordinaires. La sélection automatique (par défaut) choisit maintenant le plus récent exercice autorisé pour le compte authentifié. Un exercice explicitement choisi mais interdit reste refusé. S’il n’existe aucun exercice ouvert ou prolongé à la date du serveur PostgreSQL, le Super Admin doit ouvrir le bon exercice ou prolonger le précédent selon les règles existantes. Aucun contournement du contrôle de périmètre n’est introduit.

## Interface
Menu figé au défilement par défaut, case Figer le menu pour le libérer (choix limité à la page). En-têtes cliquables : tri croissant/décroissant et filtre de colonne. Les actions des colonnes nommées Actions deviennent des icônes avec title, libellé accessible et infobulle CSS. Pour une colonne d’actions sans titre, renseigner Actions dans le template. Ces outils travaillent toujours sur le lot chargé, pas toute la base.

Choices.js 11.1.0 est livré localement avec sa licence, recherche et suppression des sélections ; les contrôles natifs restent disponibles si les scripts ne fonctionnent pas. Les rôles et permissions sont toujours contrôlés côté serveur.

Fenêtre de chargement pour soumissions et navigations ordinaires. Elle se masque au retour sur la page et après 20 secondes ; Masquer ne supprime ni n’annule la requête. Les téléchargements sont exclus. Un rafraîchissement manuel du navigateur ne permet pas de garantir l’affichage avant la destruction de la page.

Le menu Publications est dans Administration, également visible pour ROLE_EDITEUR, sans exposer les autres options administratives à ce rôle. Registre d’activité est retiré de la navigation sans supprimer les déclarations, les routes métier ni les journaux d’audit. Ce registre était la liste de saisie/consultation des déclarations métier, distincte des journaux techniques.

## Apparence
Couleurs de fond et texte au survol configurables. Les couleurs vives avec texte blanc ne sont plus bloquées par le seuil 4,5 : certains choix ne seront donc pas conformes aux critères de contraste WCAG. Le Super Admin choisit un thème global Blanc, Background image, ou laisse les thèmes personnels ; fond PNG/JPEG/WebP privé (5 Mo), image de forêt par défaut, couche claire pour la lecture.

## Sécurité JavaScript
La politique script-src none, incompatible avec Choices.js et la fenêtre de chargement, est remplacée par une liste stricte de deux empreintes SHA-256 des fichiers externes livrés. Aucun unsafe-inline, unsafe-eval, CDN d’exécution ou accès au stockage navigateur n’est ajouté. Le serveur/reverse proxy ne doit pas imposer en plus une ancienne politique script-src none. Si les fichiers JavaScript sont modifiés, recalculer leurs empreintes CSP et integrity. Navigateurs modernes compatibles CSP3 requis.

## Vérifications
Les résultats actuels sont dans INTERFACE-V2-VERIFICATION.json. Pas de PHP/Composer/PostgreSQL disponibles ici : connexion réelle, migrations, upload et tests Symfony/PHPUnit restent à valider sur le serveur. Les aperçus et tests navigateur utilisent uniquement des données fictives.
