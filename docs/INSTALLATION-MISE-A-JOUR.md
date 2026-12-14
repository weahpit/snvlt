# SNVLT — Mise à jour du projet actualisé

## Avant toute installation

Cette livraison modifie le **code source**, pas votre serveur. Faites une sauvegarde PostgreSQL complète, une copie du projet et des fichiers privés. Testez d’abord sur une copie de la base.

Conservez impérativement votre `.env.local`, vos secrets, votre configuration SMTP, les répertoires `var/login-images` et `var/snvlt-files` et les autres fichiers de stockage de votre installation. L’archive ne contient aucun `.env.local` et aucun compte ou mot de passe prédéfini. Fusionnez les fichiers ; ne remplacez pas le projet ou `public` par suppression préalable.

Prérequis : environnement compatible avec le verrou Composer fourni (Symfony 8.2, PHP de votre installation), PostgreSQL 13 ou ultérieur, extensions PDO PostgreSQL, mbstring, ctype, iconv et **zip** pour les APK. Sodium n’est pas requis. Pour les images, Century Gothic sera utilisée si disponible ; sinon Arial. Aucun téléchargement de police propriétaire n’est effectué.

La limite d’upload PHP doit être adaptée aux APK : `upload_max_filesize = 100M`, `post_max_size = 110M`. Les limites du serveur web doivent aussi être cohérentes. Le stockage privé doit être accessible en écriture au processus PHP, jamais publié comme un répertoire web.

## Procédure pour une installation existante

Dans le dossier de votre projet, avec votre PHP habituel :

```console
composer validate --no-check-publish
composer install
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate --dry-run
php bin/console doctrine:migrations:migrate
php bin/console app:configure --year=2026
php bin/console cache:clear
php bin/console lint:container
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console doctrine:schema:validate
php bin/console debug:router
php vendor/bin/phpunit
```

`app:configure` ajoute uniquement les menus et les profils manquants, ainsi qu’un premier exercice si aucun n’existe. Il ne remplace pas les droits des groupes déjà présents et ne réaffecte pas automatiquement les utilisateurs. Le paramètre `--year` est à adapter à votre exercice de démarrage.

`doctrine:schema:validate` peut signaler des différences de contraintes supplémentaires gérées en SQL (notamment les clés étrangères des rattachements). Faites examiner ces différences ; ne les corrigez pas par mise à jour destructive du schéma.

Si une commande échoue, **arrêtez la procédure** et conservez le message exact. Ne marquez pas des migrations comme exécutées pour contourner l’erreur. Ne lancez pas `doctrine:schema:update --force` : les tables métier JSONB et de sécurité sont gérées par migrations SQL, pas par les entités ORM.

### Cas historiques

- Les nouvelles migrations sont additives. Le socle accepte des tables existantes avec identifiants UUID et ne supprime pas leurs comptes.
- Les anciennes migrations présentes dans `src/Migrations` sont conservées comme historique non chargé ; le chargement effectif reste limité à `migrations`.
- Si des identifiants entiers sont détectés, la migration s’arrête : une migration adaptée à votre historique est nécessaire.
- Une ancienne table `"user"` n’est pas importée automatiquement dans `app_user`. Elle est conservée. L’import exige un rapprochement explicite des identités et mots de passe pour ne pas perdre de données.
- Le rattachement des utilisateurs existants est créé à partir de la paire `structure_name` / `operator_key`. Vérifiez les homonymes, les variations orthographiques et les responsables sélectionnés dans **Administration → Organisations**.
- Plus de deux Super Admins existants bloque la migration. Régularisez les rôles sur la copie de base avant de poursuivre.
- La migration historique `application_setting` a été rendue idempotente pour tolérer une table déjà créée, sans supprimer les données.

## Nouvelle installation uniquement

Après les migrations, utilisez `php bin/console app:install`. La commande demande les informations du premier Super Admin, puis initialise les menus, les profils et l’exercice courant. Aucun utilisateur n’est créé par une requête web. Sur une installation contenant déjà des utilisateurs, ne relancez pas cette commande ; utilisez `app:configure`.

## Après installation

1. Se connecter avec l’exercice autorisé.
2. Vérifier les organisations et leurs liens de tutelle.
3. Compléter nom/prénoms des comptes historiques sans les déduire automatiquement d’un nom affiché.
4. Créer les responsables et affecter leur groupe système ; chaque responsable crée ensuite ses groupes locaux.
5. Configurer SMTP et `MAIL_FROM` ; tester l’email de double authentification et l’email d’adhésion.
6. Définir les permissions des groupes, notamment Références et Registre d’activité.
7. Définir l’inactivité, l’image de connexion, les publications et les éventuelles délégations.
8. Tester tous les rôles avant d’ouvrir le service.

La racine `/` est le portail public. Le tableau de bord authentifié est désormais `/espace`. L’accès aux archives est réservé aux Admins et Super Admins ; les autres comptes n’obtiennent que l’exercice ouvert dans ses dates ou le précédent prolongé.

## Retour arrière

Les migrations contenant des données métier sont irréversibles. En cas de problème, restaurez ensemble le code, la base et le stockage privé sauvegardés. Une simple suppression de tables n’est pas une procédure de retour arrière.
