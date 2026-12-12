# Document historique

La politique de mot de passe et l’administration sont remplacées par **ETAPE-02-ADMINISTRATION.md**.

# Correctif UUID et absence de app_user

## Cause de l’erreur
`SQLSTATE[42P01]` signifie que PostgreSQL ne trouve pas `app_user` dans la base et le chemin de recherche utilisés par la requête. Les causes usuelles sont des migrations non exécutées, un mauvais `DATABASE_URL` ou un schéma non accessible dans `search_path`. Le correctif ne remplace pas l’exécution des migrations.

## Identifiants
Toutes les tables applicatives actuelles ont désormais une clé primaire **UUID PostgreSQL native** :
- `app_user.id` ;
- `auth_email_code.id` et sa clé étrangère `user_id` ;
- `auth_guard.id`, avec une contrainte unique distincte sur `guard_key` (empreinte HMAC de compte ou IP, pas un identifiant de ligne).
Les nouveaux identifiants sont des **UUID v7** générés par Symfony avant insertion. L’ORM utilise `type: guid`, type DBAL natif mappé à UUID sur PostgreSQL ; aucune extension Doctrine supplémentaire n’est nécessaire. Les UUID sont manipulés comme chaînes RFC 4122 dans les sessions, les comparaisons, les commandes et les tests. Plus d’addition ni de conversion entière des identifiants utilisateur dans les verrous d’email.

La table interne `doctrine_migration_versions` conserve la clé de version exigée par Doctrine. Ce n’est pas une table métier ; changer sa clé en UUID casserait le suivi des migrations. Les futures tables métier suivront le modèle UUID, ainsi que toutes leurs clés étrangères.

## Installer le correctif
1. Faire une sauvegarde si la base contient déjà des comptes. Mettre le site en maintenance pendant la mise à jour. Fusionner le contenu de cette archive avec le projet, **sans supprimer votre `.env.local`**, vos fichiers utilisateurs ni votre base. Ne pas utiliser `doctrine:schema:update --force`.
2. Vérifier `DATABASE_URL` dans `.env.local`, et éventuellement `.env.local.php` si les variables ont été compilées. Utiliser le même environnement pour la console et le serveur web. Exemple : `postgresql://utilisateur:mot-de-passe@127.0.0.1:5432/snvlt?serverVersion=16&charset=utf8`.
3. Dans le dossier du projet, exécuter :
   ```sh
   composer install
   php bin/console doctrine:database:create --if-not-exists
   php bin/console app:database:status
   php bin/console doctrine:migrations:status
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console app:database:status
   php bin/console doctrine:schema:validate
   php bin/console app:install
   php bin/console cache:clear
   ```
   `app:database:status` peut signaler « missing » avant migration : c’est le diagnostic attendu, pas une raison de sauter les commandes suivantes. La commande `app:install` refusera de créer un deuxième Super Admin si un compte existe déjà.
   Si vous n’avez pas encore de `composer.lock` actif, faire **`composer update` à la place de `composer install`** pour le générer. Le fichier `composer.lock.original` est une référence de la première livraison, pas un verrou à renommer sans nouvelle résolution.
4. En production, ajouter `--env=prod` aux commandes Symfony concernées et reconstruire les variables compilées si votre déploiement utilise `composer dump-env prod`. Ne pas lancer les commandes en `dev` contre une base différente de celle du serveur.
5. Tester `/connexion`, puis l’accès avec votre compte. Les anciennes sessions sont volontairement abandonnées par changement du nom du cookie de session ; chacun devra se reconnecter.

## Migrations
- `Version20261212000100` reste inchangée : socle initial déjà livré.
- `Version20261212000200` convertit le socle entier en UUID de manière transactionnelle.
- Base vide : les deux migrations s’exécutent dans cet ordre. Le schéma final est UUID.
- Base contenant déjà le socle initial : seule la nouvelle migration s’exécute. Les comptes, mots de passe, rôles, thèmes, préférences 2FA et compteurs de verrouillage sont conservés. Les identifiants existants sont réattribués en UUID v4 par `gen_random_uuid()` ; les nouveaux sont v7.
- **Les codes email temporaires sont supprimés** : ils doivent être redemandés. Les identifiants entiers précédents ne sont pas conservés ; une sauvegarde est nécessaire pour revenir en arrière. Aucune conversion inverse automatique n’est fournie.
- Cette migration vise strictement les trois tables de la première livraison. Si vous avez ajouté des tables ayant des clés étrangères vers les anciens IDs, ne la lancez pas sans adaptation de ces relations. Si une table a été créée manuellement ou si des migrations ont été marquées exécutées sans création de tables, consulter les états avant toute réparation ; ne pas forcer leur état dans la table de versions.

## Protection de la connexion
Avant tout `COUNT(*)`, la page vérifie la présence des trois tables et les types UUID. Si le socle est absent/ancien ou si la base est indisponible, elle affiche un message d’installation avec **HTTP 503**, et masque le formulaire au lieu de produire l’erreur 500 observée. Aucun DDL ni utilisateur n’est créé à partir d’une requête web. Les POST de connexion sont refusés tant que le schéma n’est pas prêt.

## Si app_user est encore absente après migration
Exécuter et transmettre les sorties (sans mot de passe ni URL contenant des secrets) :
```sh
php bin/console app:database:status
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:list
```
Si les migrations ne sont pas découvertes, vérifier que `config/packages/doctrine_migrations.yaml` pointe vers le dossier `migrations` avec l’espace de noms `DoctrineMigrations`. Si la console voit la table mais pas le site, vérifier l’environnement du serveur, ses variables compilées et son `search_path`.

## Vérification
Analyses statiques PHP/configuration et vérification syntaxique des instructions de migration effectuées lors de la préparation. Tests UUID et absence de table ajoutés ; tests email adaptés. **PHP, Composer et PostgreSQL ne sont pas exécutables ici : migrations et authentification réelle restent à valider sur votre installation.**
