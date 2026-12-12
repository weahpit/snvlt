# Document historique

La politique de mot de passe et l’administration sont remplacées par **ETAPE-02-ADMINISTRATION.md**.

# Mise à jour UUID

Cette version remplace le socle entier par des UUID. Lire **CORRECTIF-UUID.md** avant l’installation. Le guide ci-dessous décrit les fonctionnalités de l’étape initiale.

# SNVLT — Étape 01 : accès sécurisé et personnalisation

Cette livraison s’appuie sur le squelette joint, dont le verrou Composer déclare Symfony **8.2.1**. Elle conserve la cible `8.2.*`. Ce socle ne reprend pas l’ancien projet SNVLT ni ses données.

## Livré
- Login responsive avec illustration vectorielle tropicale originale en filigrane « forêt ivoirienne » (pas une photographie officielle).
- Email normalisé en minuscules, hachage de mot de passe Symfony, CSRF, session renouvelée à la connexion, cookies HttpOnly/SameSite et en-têtes de sécurité.
- Mot de passe de **8 caractères exactement par défaut**, sans troncature, avec majuscule, minuscule, chiffre et caractère spécial à la création. `PASSWORD_MAX_LENGTH=128` permet de lever le plafond ; minimum 8 conservé. Un plafond de 8 est moins sûr qu’une phrase secrète longue.
- Double authentification email facultative, proposée au login et gérable dans Sécurité du compte. Une fois activée, elle est obligatoire à chaque connexion ; décocher la case au login ne la désactive pas. L’activation et la désactivation sont confirmées par code.
- Code aléatoire à 6 chiffres, HMAC en base, durée 5 min, usage unique, maximum 3 essais. Aucun utilisateur authentifié avant la validation du code.
- Verrouillage PostgreSQL par compte **et IP** : 3 échecs → 5 min ; nouveau groupe de 3 échecs → 15 min. Les récidives suivantes restent à 15 min. Les compteurs/récidives vieillissent après 24 h sans échec. Une réussite ne remet pas l’historique de récidive à zéro. IP commune : un verrouillage peut concerner plusieurs utilisateurs du même réseau.
- Anti-robot local : question arithmétique à usage unique, expiration 10 min et champ piège. Cette protection légère n’est **pas équivalente à un CAPTCHA avancé** et n’empêche pas les robots capables de résoudre un calcul. Accessible sans JavaScript ni transfert à un tiers ; un service CAPTCHA externe nécessitera une intégration et des clés dédiées.
- Création du premier Super Admin uniquement en console, contrôlée par absence d’utilisateur et verrou PostgreSQL ; aucun compte/mot de passe par défaut ni inscription publique.
- Tableau de bord, menus horizontaux avec sous-menus natifs animés, utilisables au clic et au clavier ; adaptation mobile. Huit thèmes persistés par utilisateur : Forêt, Lagune, Savane, Cacao, Indigo, Ardoise, Ivoire et Nuit.
- Modules métier explicitement « prochaine étape » et indicateurs « — » : pas de statistiques inventées, ni gestion des utilisateurs encore implémentée.

## Installation, dans le dossier du projet
Les points d’entrée `bin/console` et `public/index.php`, absents de l’archive initiale, sont ajoutés. Les configurations de sécurité, de mail synchrone et de migrations ont été raccordées.

Prérequis : PHP >= 8.4.1, Composer 2, PostgreSQL 16 (ou version réelle renseignée dans DATABASE_URL), extensions pdo_pgsql, mbstring, ctype, iconv, intl et xml, serveur HTTPS pour la production.

1. Copier `.env.local.example` en `.env.local` et renseigner PostgreSQL, APP_SECRET, SMTP et l’adresse expéditrice. Générer le secret :
   ```sh
   php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
   ```
   Encoder les caractères réservés dans les identifiants des URL de connexion. `MAILER_DSN=null://null` ne livre aucun email : ne pas activer la 2FA sans SMTP fonctionnel.
2. La modification des exigences PHP/extensions invalide le hash du verrou d’origine : il est conservé en `composer.lock.original` pour référence, pas utilisé à l’installation. Résoudre et verrouiller les dépendances sur votre machine :
   ```sh
   composer update
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console doctrine:schema:validate
   php bin/console app:install
   ```
   La résolution Composer n’a pas pu être exécutée ici. En cas de paquet 8.2 indisponible sur votre miroir, vérifier l’accès au dépôt avant toute modification de version ; aucune rétrogradation automatique n’est prévue. L’utilisateur PostgreSQL doit avoir les droits de migration dans la base.
3. Démarrer localement avec Symfony CLI ou votre serveur habituel ; ouvrir `/connexion`. Le répertoire web est **public/**.
4. Tester l’email, puis activer la double authentification et vérifier une déconnexion/reconnexion complète.
5. En production : `APP_ENV=prod`, secret unique, SMTP TLS et domaine expéditeur autorisé ; HTTPS, permissions minimales, sauvegardes, PostgreSQL non exposé. Exécuter :
   ```sh
   php bin/console cache:clear --env=prod
   php bin/console asset-map:compile --env=prod
   ```
   Servir les fichiers statiques de public/ directement. Ne pas exposer .env, sources ou fichiers de verrou. Ne faire confiance à X-Forwarded-For/Proto que via un proxy explicitement configuré et de confiance.

## Vérification à exécuter sur votre installation
```sh
php bin/console lint:container
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console doctrine:schema:validate
php bin/console debug:router
# Base test indépendante uniquement :
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test --no-interaction
vendor/bin/phpunit
```
Configurer le `DATABASE_URL` de test et ne jamais lancer les tests contre la production.

### Recette manuelle indispensable
- Trois mots de passe incorrects : 5 min ; après attente trois nouveaux échecs : 15 min. Vérifier depuis un deuxième navigateur et après redémarrage PHP. Les erreurs anti-robot et OTP comptent aussi ; les POST CSRF invalides ne comptent pas.
- Un mot de passe correct pendant le verrouillage ne donne aucun accès.
- 2FA activée : accès à `/` impossible avant le code. Code faux, expiré, réutilisé, quatrième essai et connexion concurrente à tester.
- Case 2FA au login : ne devient persistante qu’après confirmation du code. Désactivation dans Sécurité : confirmation email obligatoire.
- Envoi de code : 60 s minimum entre demandes, maximum 3 par 15 min et utilisateur, même entre navigateurs. Si expiré, recommencer la connexion après le délai autorisé ; il n’y a pas de bouton de renvoi immédiat.
- Vérifier les 8 thèmes, leur persistance après reconnexion, mobile, clavier et sous-menus.
- Installation seconde fois ou concurrente : refus si un utilisateur existe. Pas de route web d’installation.
- Logout : POST avec CSRF ; GET ne doit pas déconnecter.

## Limites et suite
Le navigateur a servi à vérifier des rendus statiques des templates. PHP, Composer et PostgreSQL n’étant pas disponibles dans l’environnement de création, **l’application Symfony et les tests d’intégration n’ont pas été exécutés ici**. Le rapport de vérification distingue les contrôles réalisés de ceux restant à exécuter. Ne pas considérer cette archive comme déjà validée en production.

Pas encore de récupération de mot de passe, de journal d’audit complet, de révocation centralisée des sessions, d’administration des comptes ni de module métier. L’email reste moins résistant au phishing que TOTP/WebAuthn ; recommander la 2FA au Super Admin. Pour un compte 2FA bloqué par SMTP, une procédure administrative de secours auditée reste à définir, sans accès de contournement public.

Les tables SQL de sécurité et de métadonnées de migration sont exclues de la comparaison de schéma ORM par `schema_filter`. Ne jamais utiliser `doctrine:schema:update --force` à la place des migrations.

Les tables de sécurité nécessitent une purge planifiée selon la politique de conservation : garder les gardes au moins 24 h après leur dernier échec et les codes au moins 15 min après leur création pour ne pas casser la limite d’envoi. Conserver des logs opérationnels sans mot de passe ni OTP. Les sessions ont une durée serveur indicative de 30 min via GC, pas un timeout applicatif strict.

Étape 02 suggérée : modèle des opérateurs, rôles/droits métier, administration des utilisateurs et audit. À définir ensemble avant de développer les entités forestières.
