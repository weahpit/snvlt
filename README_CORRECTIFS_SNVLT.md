# Correctifs SNVLT — menu latéral, connexion, sécurité des URLs et envoi des e-mails

Cette archive contient uniquement les fichiers modifiés, aux chemins d'origine du projet.

## Fichiers modifiés

- `config/packages/security.yaml`
- `config/services.yaml`
- `src/LogoutIfInactiveListener.php`
- `templates/base.html.twig`
- `templates/security/login.html.twig`
- `src/Controller/Services/Utils.php`
- `src/Service/NotificationService.php`
- `src/Security/EmailVerifier.php`
- `src/Controller/RegistrationController.php`
- `src/Controller/Administration/RegistrationMemberController.php`
- `src/Controller/Observateur/TicketController.php`
- `src/Controller/Transformation/CouponAppController.php`
- `src/Controller/Administration/InventaireForestierController.php`
- `src/Controller/Administration/UtilisateurController.php`
- `src/Controller/SecurityController.php`
- `src/Controller/OuvertureController.php`
- `src/Security/AppCustomAuthenticator.php`

## Corrections apportées

### 1. Menu du portail : tiroir vertical coulissant depuis la droite

- Sur mobile et tablette (`max-width: 991.98px`), le bouton hamburger ouvre désormais un panneau vertical fixe qui glisse depuis le bord droit de l'écran.
- Le tiroir fait au maximum 320 px de large (88 % de la largeur sur petit écran), avec défilement interne si le contenu dépasse la hauteur.
- Un voile sombre couvre la page, le tiroir se ferme avec le voile, le bouton de fermeture ou la touche Échap.
- Les sous-menus « Informations publiques » restent ouvrables par clic dans le tiroir.
- Le menu desktop classique est conservé.

### 2. Écran de connexion : images restaurées et contrôles alignés

- Les images du portail de connexion (fond cartographique, logo et icônes) sont de nouveau visibles : les règles qui forçaient `background-image: none` sur le fond du splash ont été retirées.
- Le conteneur du formulaire est centré et limité en largeur ; les champs e-mail, mot de passe et le bouton de connexion occupent la même largeur, avec des libellés et titres centrés.
- Le sélecteur d'exercice est centré et aligné sur les boutons « Accéder » et « Sortir » ; le panneau de sélection est présenté dans la même largeur que le formulaire de connexion.
- Le bouton « Connexion » reprend la couleur et les états du thème vert.
- Un message informe l'utilisateur lorsque sa session a expiré pour inactivité.

### 3. Protection des URLs et déconnexion après inactivité

- Toutes les URLs applicatives `/snvlt...` exigent désormais un utilisateur authentifié (`ROLE_USER`), sauf les pages publiques explicitement listées : connexion, inscription, vérification d'e-mail/téléphone, mot de passe, envoi de demande d'adhésion et portail.
- La protection est appliquée par le pare-feu Symfony, et pas seulement par un contrôle dans les pages.
- Un écouteur déjà présent mais inopérant (`LogoutIfInactiveListener`) a été réécrit et enregistré comme service.
- Après 30 minutes sans activité (valeur paramétrable via `app.session_max_idle` dans `config/services.yaml`), la session est fermée, le jeton de sécurité est supprimé et le cookie « remember me » est effacé.
- La déconnexion s'applique aussi au retour sur la page de connexion `/snvlt` et aux reconnexions par cookie « remember me », afin que ce cookie ne contourne pas le délai d'inactivité.
- L'utilisateur est redirigé vers la page de connexion avec un message explicite.

### 4. Envoi des e-mails et notifications

- `Utils` centralise l'envoi via `sendMessage()` avec prise en charge de toutes les erreurs (SMTP, rendu Twig, destinataire) et journalisation ; l'adresse expéditrice est harmonisée sur `snvlt@system2is.com`.
- `EmailVerifier` protège la génération de signature et l'envoi, retourne un booléen et journalise les échecs.
- `NotificationService` enregistre la notification interne avant l'e-mail et n'interrompt plus l'action si l'e-mail échoue.
- `RegistrationController` et `RegistrationMemberController` : contrôle du responsable, conservation du nouvel utilisateur, enregistrement avant notification, e-mail au demandeur non écrasé.
- `TicketController` : destinataires contrôlés avant notification et envoi, plus d'appel `mailer->send()` non protégé.
- `CouponAppController`, `InventaireForestierController`, `UtilisateurController` : contrôles des destinataires et envoi via le service sécurisé.

### 5. Factorisation du code

- `Utils` centralise l'envoi d'e-mails templatés (`sendTemplatedMessage`) et la recherche de l'e-mail du responsable d'une structure (`getEmailResponsableStructure`).
- Les envois dispersés et les blocs de recherche du responsable dans `TicketController`, `CouponAppController`, `InventaireForestierController`, `UtilisateurController`, `RegistrationController` et `RegistrationMemberController` utilisent désormais ces méthodes communes.
- Les destinataires sont dédupliqués dans `TicketController` et les envois sont ignorés proprement lorsqu'un e-mail est absent.
- Les contrôleurs ne transportent plus de dépendance `MailerInterface` inutilisée.

## Installation

1. Sauvegarder les fichiers actuels du projet.
2. Extraire cette archive à la racine du projet, sans supprimer le dossier `public/` ni les assets existants.
3. Vider le cache Symfony en environnement de production :

```bash
php bin/console cache:clear --env=prod
php bin/console cache:warmup --env=prod
```

4. Vider le cache navigateur (Ctrl+F5) ou le cache mobile.

Aucune migration de base de données n'est nécessaire pour ce correctif. Ne pas utiliser `doctrine:schema:update --force`.

## Contrôles effectués

- Contrôle d'équilibre des blocs Twig des templates modifiés.
- Contrôle syntaxique JavaScript des scripts en ligne (Node.js).
- Contrôle d'équilibre des accolades CSS et PHP.
- Comparaison avec l'archive source pour vérifier que seuls les fichiers listés ont été modifiés.

## Contrôles restant à faire après déploiement

Aucun test Symfony/PHP, PostgreSQL, SMTP ou navigateur réel n'a pu être exécuté dans l'environnement de préparation. À valider sur l'hébergement cible :

- ouverture du tiroir depuis la droite sur téléphone, fermeture par voile/Échap, sous-menus cliquables ;
- affichage des images du portail de connexion et alignement des champs, du sélecteur d'exercice et des boutons ;
- accès direct à une URL `/snvlt/...` sans être connecté : redirection vers la page de connexion ;
- déconnexion après le délai d'inactivité, y compris lors d'un retour via le cookie « remember me » ;
- réception des e-mails sur les pages concernées ;
- vérification des logs Symfony et de la valeur `MAILER_DSN` en production pour confirmer le diagnostic SMTP.
