# Sécurité SNVLT — Protection anti-bot et authentification à double facteur (2FA)

Cette livraison ajoute :

1. une protection anti-bot sur les formulaires publics (connexion, inscription, demande d'adhésion, mot de passe oublié) ;
2. une limitation des tentatives de connexion et des inscriptions par IP / compte ;
3. l'activation et la désactivation de l'authentification à double facteur (TOTP, compatible Google Authenticator, Microsoft Authenticator, Authy…) depuis le profil utilisateur, avec QR code et codes de secours.

Aucune dépendance Composer supplémentaire n'est requise : le TOTP est implémenté en PHP (RFC 6238 / RFC 4226) et le QR code utilise `endroid/qr-code` déjà présent dans le projet.

## 1. Fichiers livrés

### Nouveaux fichiers

- `src/Service/Security/TotpService.php` — génération du secret Base32, URI `otpauth://`, calcul et vérification des codes TOTP (fenêtre ±1 pas, protection anti-rejeu).
- `src/Service/Security/TwoFactorSecretCipher.php` — chiffrement AES-256-GCM des secrets TOTP avec une clé dérivée de `APP_SECRET`.
- `src/Service/Security/QrCodeService.php` — génération du QR code en data URI (compatible `endroid/qr-code` 4/5/6 ; repli sur la clé manuelle si indisponible).
- `src/Service/Security/TwoFactorService.php` — logique métier 2FA : démarrage, confirmation, vérification à la connexion, codes de secours, désactivation.
- `src/Service/Security/AntiBotService.php` — défi arithmétique à usage unique en session, champ honeypot, piège temporel (2 s), expiration 30 min.
- `src/Service/Security/SecurityRateLimiter.php` — compteur de tentatives dans `cache.app`.
- `src/Service/Security/LoginThrottler.php` — seuils de connexion (5 essais / 15 min par IP + email, 25 / 15 min par IP).
- `src/Twig/AntiBotExtension.php` — fonction Twig `antibot_challenge(contexte)`.
- `src/Security/Exception/RateLimitExceededException.php` — exception de limitation de tentatives.
- `src/Controller/Security/TwoFactorController.php` — page de vérification `2FA` après mot de passe (`/2fa/challenge`).
- `src/Controller/Security/TwoFactorProfileController.php` — actions de profil : activer, confirmer, annuler, régénérer les codes de secours, désactiver.
- `src/EventSubscriber/TwoFactorEnforcementSubscriber.php` — bloque l'accès aux pages tant que le code 2FA n'est pas validé pour la session courante.
- `src/Command/TwoFactorDisableCommand.php` — commande de secours administrateur `snvlt:2fa:disable`.
- `migrations/Version20261224090000.php` — migration Doctrine idempotente ajoutant les colonnes 2FA à la table `user`.
- `templates/security/2fa_challenge.html.twig` — page de saisie du code 2FA.
- `templates/administration/utilisateur/_two_factor.html.twig` — carte « Authentification à double facteur » du profil.

### Fichiers modifiés

- `src/Entity/User.php` — champs et accesseurs 2FA.
- `src/Security/AppCustomAuthenticator.php` — anti-bot, limitation des tentatives, redirection vers le défi 2FA, journalisation corrigée.
- `src/Controller/Administration/UtilisateurController.php` — le profil transmet l'état 2FA et les codes de secours à afficher une seule fois.
- `src/Controller/RegistrationController.php` — anti-bot sur `/register` et sur la demande d'adhésion AJAX `add_member_request`.
- `src/Controller/Administration/RegistrationMemberController.php` — anti-bot sur le formulaire d'adhésion secondaire.
- `src/Controller/ResetPasswordController.php` — anti-bot et limitation sur la demande de réinitialisation du mot de passe.
- `templates/security/login.html.twig` — widget anti-bot.
- `templates/registration/register.html.twig` — widget anti-bot + affichage de l'erreur.
- `templates/registration/registerMember.html.twig` — widget anti-bot + affichage de l'erreur.
- `templates/reset_password/request.html.twig` — widget anti-bot.
- `templates/administration/utilisateur/register_new.html.twig` — widget anti-bot et gestion de la réponse AJAX `ANTIBOT_FAILED` (nouveau défi).
- `templates/administration/utilisateur/profile.html.twig` — inclusion de la carte 2FA.

## 2. Déploiement

1. **Sauvegarde** de la base de données et du code avant toute opération.
2. **Fusionner l'archive à la racine du projet** (ne pas remplacer les dossiers `public/`, `templates/` ou `src/` existants : copier uniquement les fichiers livrés en conservant leur arborescence). Le dossier `migrations/` sera créé s'il n'existe pas.
3. **Vérifier la configuration des migrations** : `config/packages/doctrine_migrations.yaml` doit pointer vers `%kernel.project_dir%/migrations` avec le namespace `DoctrineMigrations` (c'est le cas dans le projet fourni).
4. **Appliquer la migration** (jamais `doctrine:schema:update --force` sur cette base de production) :

   ```bash
   php bin/console doctrine:migrations:status
   php bin/console doctrine:migrations:migrate --no-interaction
   ```

   La migration est idempotente (`ADD COLUMN IF NOT EXISTS`) et peut être rejouée sans risque. Elle ajoute : `two_factor_enabled`, `two_factor_secret`, `two_factor_backup_codes`, `two_factor_confirmed_at`, `two_factor_last_step`.

5. **Vider le cache de production** :

   ```bash
   php bin/console cache:clear --env=prod
   ```

6. Vérifier que le dossier `var/cache` et `var/log` sont inscriptibles par l'utilisateur web, et que le cache `cache.app` (système de fichiers par défaut) est partagé par tous les processus PHP.
7. Se déconnecter / reconnecter (ou vider les cookies de session) puis tester en navigation privée.

### Point d'attention : `APP_SECRET`

Les secrets TOTP sont chiffrés en base avec une clé dérivée de `APP_SECRET`. **Ne changez pas `APP_SECRET` après activation de la 2FA** : les secrets existants ne pourraient plus être déchiffrés et les utilisateurs concernés devraient réenrôler leur application (ou être désactivés par la commande ci-dessous). Conservez la valeur actuelle de `APP_SECRET` dans `.env.local` / la configuration de production.

## 3. Commande de secours administrateur

En cas de perte de téléphone et de codes de secours :

```bash
php bin/console snvlt:2fa:disable adresse@email.ci --force
```

Sans `--force`, la commande demande une confirmation. Elle remet à zéro tous les champs 2FA de l'utilisateur concerné.

## 4. Comportement attendu

### Anti-bot

- **Connexion** (`/snvlt` / page de connexion) : un défi arithmétique simple est demandé en plus du mot de passe. Un champ piège invisible (`ab_website`) et un délai minimal de 2 secondes sont contrôlés. Le défi est à usage unique et expire au bout de 30 minutes.
- **Inscription publique** (`Members/RegisterNew`, appel AJAX vers `snvlt/user/op/save_member/data/{data}`) : les champs `ab_answer`, `ab_token`, `ab_website` sont ajoutés à la requête ; en cas d'échec, le serveur répond `{"status":"ANTIBOT_FAILED", "message":"…", "question":"…", "token":"…"}` et le formulaire affiche un nouveau défi sans perdre la saisie.
- **Inscription secondaire** (`/register` et `/snvlt/registration/new-member`) : même widget, erreur affichée au-dessus du bouton.
- **Mot de passe oublié** (`/reset-password`) : même widget avant l'envoi du lien.
- **Limitation** : 5 échecs de connexion en 15 minutes par couple IP + email, 25 par IP ; 10 inscriptions par heure et par IP sur `/register` et le formulaire secondaire, 20 demandes d'adhésion par heure et par IP sur `Members/RegisterNew`, 10 demandes de réinitialisation par heure et par IP. Les compteurs sont stockés dans `cache.app` et se réinitialisent à l'expiration.

> Si le trafic passe par un proxy inverse, vérifier que les en-têtes `X-Forwarded-For` sont correctement configurés (`trusted_proxies`) pour que la limitation par IP reste pertinente.

### Double authentification (2FA)

- Depuis **Profil → Authentification à double facteur** :
  1. cliquer sur « Activer la double authentification » ;
  2. scanner le QR code (ou saisir la clé manuelle) dans l'application d'authentification ;
  3. saisir le code à 6 chiffres pour confirmer ;
  4. noter les 8 codes de secours affichés **une seule fois**.
- À la connexion suivante, après le mot de passe et l'anti-bot, l'utilisateur est redirigé vers `/2fa/challenge` et doit saisir un code TOTP (ou un code de secours). Aucune page n'est accessible avant validation, y compris les URL saisies directement ou les appels AJAX (réponse JSON 403 `two_factor_required`).
- Un code TOTP déjà utilisé ne peut pas être rejoué (protection par pas de temps). Chaque code de secours est invalidé après usage.
- La désactivation demande le mot de passe actuel et un code TOTP ou code de secours valide.
- En cas d'activation puis d'abandon avant confirmation, la configuration en attente peut être annulée depuis le profil.

## 5. Tests manuels recommandés après déploiement

1. Connexion sans remplir le défi anti-bot → message d'erreur, aucune connexion.
2. Connexion avec mauvaise réponse → refus ; après 5 essais → message de blocage temporaire.
3. Connexion normale → accès au tableau de bord.
4. Inscription `Members/RegisterNew` : mauvaise réponse → toast d'erreur et nouveau défi ; bonne réponse → demande envoyée.
5. Mot de passe oublié : mauvaise réponse → message d'erreur ; bonne réponse → email envoyé.
6. Profil → activer la 2FA : QR code ou clé manuelle visibles ; confirmation avec un code valide → badges « Activée » et codes de secours affichés une fois.
7. Se déconnecter, se reconnecter : le défi 2FA est demandé ; un accès direct à une URL interne est redirigé vers le défi.
8. Utiliser un code de secours → connexion acceptée, code consommé (compteur décrémenté).
9. Désactiver la 2FA depuis le profil avec mot de passe + code → reconnexion sans défi 2FA.
10. Commande `php bin/console snvlt:2fa:disable email --force` → 2FA réinitialisée.

## 6. Limites de validation

Les contrôles réalisés avant livraison sont **statiques** (revue du code, vérification des routes, des noms de champs et des templates) et l'algorithme TOTP a été vérifié hors ligne sur les vecteurs de test RFC 4226/6238 (secret `GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ`, t=59 → `287082`, etc.).

Aucun test d'exécution PHP, PostgreSQL, navigateur ou messagerie n'a pu être réalisé dans l'environnement de préparation. Il faut donc valider sur l'hébergement cible après fusion et migration : rendu visuel des formulaires, bon fonctionnement du QR code selon la version d'`endroid/qr-code` installée, envoi des emails, et comportement réel du cache `cache.app` en production. En cas de souci de QR code, la clé manuelle reste toujours affichée et permet l'enrôlement.
