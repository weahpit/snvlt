# Correctif sans Sodium et interface compacte

## Cause des erreurs
La livraison précédente imposait `ext-sodium` et un hasher Sodium. Votre PHP Windows ne charge pas cette extension : Composer refuse la résolution et Symfony échoue à l’initialisation du hasher. Ce correctif supprime cette dépendance et la configuration Sodium. Ne pas utiliser `--ignore-platform-req=ext-sodium` : cela ne résout pas l’erreur d’exécution.

## Hachage portable
`PortablePasswordHasher` utilise Argon2id natif si `password_algos()` le propose, sinon PBKDF2-HMAC-SHA256, 600 000 itérations, sel aléatoire de 16 octets et clé de 32 octets. Le hash embarque le sel et les paramètres. Comparaison constante et aucun plafond bcrypt à 72 octets pour les nouveaux hashes. Le mot de passe reste **8 caractères minimum**, avec limite technique de 4096 octets.

Les anciens bcrypt sont vérifiés avec `password_verify`. Un ancien hash Argon2id, créé avec Sodium, reste vérifiable uniquement si PHP prend en charge Argon2id. Sinon il n’est pas possible de le convertir sans le mot de passe : utiliser la commande locale autorisée `app:password:reset` pour réenregistrer le mot de passe avec le hasher portable, ou activer le support Argon2 sur ce PHP. La commande ne désactive pas la 2FA et ne crée aucun compte. Il n’y a pas de contournement web. La connexion ne re-hache pas automatiquement les hashes existants ; les nouvelles créations et réinitialisations utilisent le nouveau hasher.

## Installation sur votre projet Windows
Faire une sauvegarde de la base et fusionner cette archive sans écraser `.env.local`, les fichiers utilisateurs ni les images existantes dans `var/login-images`.

Dans PowerShell, à la racine de votre projet :
```powershell
composer update
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:database:status
php bin/console lint:container
php bin/console lint:twig templates
php bin/console doctrine:schema:validate
php bin/console cache:clear
```
La configuration Composer ne doit plus contenir `ext-sodium`. Si Composer la demande encore, l’ancien `composer.json` n’a pas été remplacé ou une autre dépendance l’impose : examiner le message. Ne pas renommer le verrou historique `composer.lock.original` en verrou actif. `composer update` doit générer/mettre à jour le verrou réel.

Les quatre migrations sont conservées dans l’ordre ; la quatrième ajoute la table UUID des options. Les trois premières restent inchangées. En production utiliser le même environnement que le serveur web et ajouter `--env=prod`. Redémarrer le serveur PHP si son cache opcode garde les anciens fichiers. Vérifier que CLI et serveur utilisent la même configuration PHP.

Si un compte existant ne peut pas vérifier son ancien hash :
```powershell
php bin/console app:password:reset votre-email@example.ci
```
Le nouveau mot de passe est saisi masqué, jamais passé comme argument de commande. Utiliser seulement une console administrateur autorisée.

## Interface demandée
- Titre du login : **Espace Connexion**.
- Palette des 8 thèmes dans l’en-tête de toutes les pages connectées, plus dans le tableau de bord. Boutons de couleur avec libellés accessibles et infobulles, préférence persistante.
- Styles **SM** : champs/selects d’environ 34 px, boutons compacts, tableaux plus resserrés.
- Police CSS : `Century Gothic`, puis `CenturyGothic`, puis **Arial**. Century Gothic n’est pas embarquée ; elle apparaît seulement si installée sur l’appareil. Aucun téléchargement de police tiers.
- Double authentification : aucune case ni choix au login. Activation/désactivation dans **Sécurité du compte**, après connexion, toujours confirmée par un code email. Si activée, code obligatoire à la connexion ; un paramètre POST falsifié `enable_2fa` est ignoré. Les préférences déjà enregistrées sont conservées.

## Image de connexion
Super Admin → Administration → **Options de l’application** → Image de connexion.
- Téléverser JPEG, PNG ou WebP, 5 Mo maximum ; dimensions entre 300 et 6000 px, 16 mégapixels maximum. Format réel vérifié par `getimagesize`, pas par le nom d’origine. SVG et fichiers exécutables refusés.
- Le nom du fichier est un UUID généré, stockage privé dans `var/login-images` (hors `public/`), données dans `application_setting` avec UUID.
- Image diffusée par `/connexion/image` avec MIME image contrôlé, sans exécution, `nosniff` et les en-têtes de sécurité de l’application. Le nom original n’est jamais utilisé. Cette image est publique par destination : ne pas fournir de contenu confidentiel.
- Le formulaire est réservé au Super Admin, POST + CSRF. Voile sombre conservé. Retour à la forêt par défaut disponible.
- Le serveur doit pouvoir écrire `var/login-images`. Adapter `upload_max_filesize` et `post_max_size` pour accepter un fichier de 5 Mo (par exemple 6M et 8M). L’image et la base doivent être sauvegardées ensemble.
- Sur plusieurs instances, prévoir un stockage partagé de ce dossier. Le correctif ne configure pas un stockage cloud.

## Recette
1. Composer sans Sodium et compilation du conteneur ; création/vérification d’un mot de passe >72 caractères, sans troncature.
2. Login sans choix 2FA ; compte sans 2FA : connexion directe ; compte avec 2FA : code obligatoire. Activation/désactivation depuis l’espace utilisateur.
3. Palette en haut sur desktop et mobile, sur dashboard et pages admin ; vérifier persistance et les 8 thèmes.
4. Options accessibles seulement au Super Admin. Upload JPEG/PNG/WebP, fichier trop grand, SVG, fichier non-image, puis retour au défaut.
5. Vérifier la nouvelle image sur le login dans une autre session, avec le voile et le titre demandés.

## Vérifications et limites
Des contrôles statiques PHP/configurations/migrations et des aperçus sont fournis. PHP, Composer et PostgreSQL ne sont pas disponibles dans l’environnement de préparation : le hasher réel, les téléversements Symfony, les migrations et la connexion SMTP ne sont pas exécutés ici. Tests de hachage portable et absence de choix 2FA ajoutés ; `vendor/bin/phpunit` à exécuter sur une base test indépendante. La validation sur votre PHP Windows reste indispensable.

Ce guide remplace les instructions historiques imposant Sodium et proposant la 2FA sur le login. Les groupes/permissions/UUID, le verrouillage et l’anti-robot restent conservés.
