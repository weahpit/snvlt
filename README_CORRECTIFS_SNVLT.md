# SNVLT — Correctifs cumules V4 : securite de connexion (reCAPTCHA + 2FA) et pages d'importation d'inventaire

Archive cumulative fusionnable a la racine du projet. Elle reprend les correctifs V1 a V3 et ajoute la verification robot reCAPTCHA, l'authentification a deux facteurs (2FA) et la refonte visuelle des pages d'importation d'inventaire.

## Nouveautes V4

### 1. Verification robot reCAPTCHA a la connexion
- La case reCAPTCHA est de nouveau affichee dans le panneau de connexion (`templates/security/_auth_panel.html.twig`).
- Le jeton est verifie cote serveur avant toute verification de mot de passe (`src/Service/ReCaptchaService.php`, `src/Security/AppCustomAuthenticator.php`).
- Le widget est charge dynamiquement et reinitialise apres un echec (`templates/security/login.html.twig`).

### 2. Authentification a deux facteurs (2FA / MFA)
- Champs ajoutes sur l'entite `User` : `two_factor_enabled`, `two_factor_secret`, `two_factor_backup_codes`, `two_factor_confirmed_at`, `two_factor_last_step`.
- Service TOTP + codes de secours haches : `src/Service/TwoFactorService.php`.
- A la connexion, si le mot de passe est valide et la 2FA active, un code a 6 chiffres (ou un code de secours) est demande avant la creation du jeton de securite.
- Nouvel ecran de gestion : `/snvlt/2fa` (`src/Controller/TwoFactorController.php`, `templates/security/2fa_setup.html.twig`) avec QR code, cle manuelle, activation, regeneration des codes de secours et desactivation par mot de passe.
- Lien « Gerer la 2FA » ajoute sur la page profil (`templates/administration/utilisateur/profile.html.twig`).
- Route publique `/snvlt/2fa/verifier` ajoutee dans `config/packages/security.yaml` ; les autres routes 2FA restent protegees par `ROLE_USER`.

### 3. Refonte des pages d'importation d'inventaire
- `templates/administration/inventaire_forestier/inventaire.html.twig` : nouvel en-tete, onglets stylises, carte d'import avec zone de depot, apercu du fichier, tableaux modernises et onglets LAAC / inventaire / archives harmonises.
- `templates/administration/inventaire_forestier/index.html.twig` : nouvelle interface d'import de prospection, cartes allocations et donnees, boutons et tableaux harmonises.
- Tous les identifiants et scripts existants sont conserves : `#images`, `#dropcontainer`, `.fichiername`, `#btn_temp`, `#liste_temp`, `#charger_btn`, `#liste_inv`, `#mon_inv`, `#tbl_archives`, `#body_archives`, `#liste_forets`, `.monfichier`, `.chargerBtn`, `#backDropModal`.

## Base de donnees

Une migration idempotente est fournie : `migrations/Version20261225120000.php`. Un script SQL manuel est aussi disponible : `migrations/20261225_two_factor.sql`.

Appliquer la migration :

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

Ne jamais utiliser `doctrine:schema:update --force` sur cette base de production.

## Variables d'environnement

Renseigner dans `.env.local` ou la configuration de l'hebergement :

```dotenv
GOOGLE_RECAPTCHA_SITE_KEY=...
GOOGLE_RECAPTCHA_SECRET_KEY=...
```

Sans cle secrete, la connexion est refusee par la verification robot. Les cles doivent etre configurees avant mise en production.

## Installation

1. Sauvegarder les fichiers actuels du projet.
2. Extraire cette archive a la racine du projet, sans supprimer `public/`, `templates/` ni les assets existants.
3. Appliquer la migration 2FA.
4. Vider le cache Symfony en production :

```bash
php bin/console cache:clear --env=prod
php bin/console cache:warmup --env=prod
```

5. Vider le cache navigateur (Ctrl+F5).

## Controles effectues

- Equilibre des blocs Twig des templates modifies.
- Syntaxe JavaScript des scripts en ligne verifiee avec Node.js.
- Equilibre des accolades CSS.
- Verification de la presence des identifiants et classes utilises par les scripts existants.
- Aucun test PHP/Symfony, PostgreSQL, reCAPTCHA, TOTP ou navigateur reel n'a pu etre execute dans l'environnement de preparation.

## Controles restants sur l'hebergement cible

- Affichage et validation du widget reCAPTCHA sur le domaine de production (domaine autorise dans la console Google).
- Connexion avec un compte 2FA active : code TOTP valide, code invalide, code de secours, expiration apres 10 minutes.
- Activation / desactivation 2FA et regeneration des codes de secours.
- Rendu des pages d'importation d'inventaire sur ordinateur et mobile.
- Execution de la migration et verification des colonnes `two_factor_*` dans `information_schema.columns`.
