# SNVLT — Correctifs cumules V21 : reconstruction complete de l'archive

Archive cumulative fusionnable a la racine du projet. Elle reprend les correctifs V1 a V20 et remplace l'archive V19 dont certains fichiers etaient vides.

## Reconstruction V21
- Reconstruction complete a partir de l'arborescence source : 1221 fichiers applicatifs, 311 dossiers, aucune entree vide.
- Les 11 fichiers qui etaient a 0 octet dans les archives precedentes (6 gabarits Twig et 5 fichiers `.gitignore`) contiennent desormais un commentaire inoffensif : plus aucun fichier vide a l'extraction.
- Les entrees de dossiers sont incluses dans le ZIP pour une extraction fiable sur Windows, macOS et Linux.
- Un manifeste `MANIFESTE_SHA256.txt` liste l'empreinte de chaque fichier ; il permet de verifier l'integrite apres transfert ou extraction.
- Les dossiers `public/` et `templates/` existants ne doivent pas etre supprimes lors de la fusion.

## Correctifs V20 (inclus)
- Session unique : lecture et ecriture du jeton compatibles avec une entite `User` non mise a jour, afin d'eviter l'erreur `getCurrentSessionToken`.
- Remplacer `src/Entity/User.php`, `src/Service/Security/SingleSessionService.php` et `src/EventSubscriber/SingleSessionSubscriber.php`.

## Correctifs V19 (inclus)
- Carnets de Chantier : chargement JSON tolerant, rendu securise, DataTables protege, export Excel/CSV local, doublons de scripts retires.
- Liste des exercices : select natif style dans la barre superieure.

# SNVLT — Correctifs cumulés V20 : jeton de session sur l'entité User

Archive cumulative fusionnable a la racine du projet. Elle reprend les correctifs V1 a V19 et corrige l'erreur `getCurrentSessionToken` de la page de connexion.

## Correctifs V20

### 1. Erreur « Attempted to call an undefined method getCurrentSessionToken of class App\Entity\User »
- Cause : le code de session unique (V12) appelle le jeton sur `src/Entity/User.php`, mais le fichier de l'entité déployé sur le serveur est resté dans une version antérieure, ou le cache Symfony de production n'a pas été vidé. Le getter existe pourtant dans l'archive V19.
- Le service de session unique lit maintenant le jeton avec une compatibilité progressive : getter de l'entité, puis propriété par réflexion, puis lecture directe de la colonne `current_session_token`. L'écriture utilise le setter si présent, sinon une mise à jour SQL directe. La page ne tombe plus en erreur même si `User.php` n'a pas été remplacé.
- L'abonné de session unique passe par ce service et ne dépend plus directement de la méthode du getter.

### 2. Correction à faire lors du déploiement
- Bien remplacer `src/Entity/User.php` par celui de l'archive (il contient `getCurrentSessionToken()` et `setCurrentSessionToken()`).
- Vérifier la présence de la méthode : `grep -n "getCurrentSessionToken" src/Entity/User.php`.
- Vérifier que la colonne existe : `php bin/console doctrine:migrations:status` ou contrôler `current_session_token` dans `information_schema.columns`.
- Si le message persiste après copie complète, supprimer le cache de production puis le reconstruire : `php bin/console cache:clear --env=prod`.

## Correctifs V19 (rappel)
### 1. Carnets de Chantier
- Chargement JSON via fetch tolérant aux réponses déjà/double encodées, rendu du tableau sécurisé, DataTables protégé et export Excel/CSV local.
- Suppression des chargements jQuery/DataTables/Bootstrap/utilitaires en doublon pour éviter les conflits et l'erreur de parsing.

### 2. Liste déroulante des exercices
- Select natif stylé dans la barre supérieure : ouverture garantie sur tous les navigateurs et changement d'exercice conservé.

## Deploiement
1. Fusionner l'archive a la racine du projet, sans supprimer les dossiers `public/` et `templates/` existants.
2. Copier `src/Entity/User.php`, `src/Service/Security/SingleSessionService.php` et `src/EventSubscriber/SingleSessionSubscriber.php` en remplaçant les fichiers existants.
3. Vider le cache Symfony de production : `php bin/console cache:clear --env=prod`.
4. Recharger le navigateur avec Ctrl+F5.

## Controles effectues
- Controles statiques uniquement : cohérence des classes PHP, imports, signatures et appels du service de session unique.
- Aucun test PHP, PostgreSQL ou navigateur reel n'a ete execute dans cet environnement.
- Ne pas utiliser `doctrine:schema:update --force` sur la base de production.

Archive cumulative fusionnable a la racine du projet. Elle reprend les correctifs V1 a V17 et corrige les points signales.

## Correctifs V18

### 1. Rôles dans Administration → Corrections
- Le sélecteur Choices.js des rôles est remplacé par une liste déroulante interne fiable : tous les rôles sont affichés, avec recherche et cases à cocher, sans blocage par les conteneurs du modal.

### 2. Recherche globale dans la barre de titre
- Le panneau de résultats est sorti des conteneurs de la barre de navigation et positionné en overlay fixe sous le champ, avec largeur minimale et z-index élevé.

### 3. Liste des exercices de la barre supérieure
- La liste est positionnée en overlay fixe au-dessus de la barre, sans être coupée ni bloquée par les conteneurs voisins ; fermeture au clic extérieur.

### 4. Génération de documents
- Vérification du script : garde DataTables, gestion d'erreur autour de l'initialisation du tableau et du chargement de la liste pour ne plus empêcher la liaison des boutons.
- Ouverture du modal « Générer le document » fiabilisée avec un repli si Bootstrap indisponible ou si l'ouverture standard échoue, plus fermeture par Échap/Annuler.

## Deploiement
1. Fusionner l'archive a la racine du projet, sans supprimer les dossiers `public/` et `templates/` existants.
2. Vider le cache Symfony de production : `php bin/console cache:clear --env=prod`.
3. Recharger le navigateur avec Ctrl+F5.

## Controles effectues
- Controles statiques uniquement : syntaxe JavaScript des scripts modifies, coherence des identifiants et des blocs Twig.
- Aucun test PHP, PostgreSQL ou navigateur reel n'a ete execute dans cet environnement. Aucune migration n'est necessaire.
- Ne pas utiliser `doctrine:schema:update --force` sur la base de production.



Archive cumulative fusionnable a la racine du projet. Elle reprend les correctifs V1 a V16 et corrige les points signales.

## Correctifs V17

### 1. Recherche globale : résultats filtres dans une liste deroulante
- La page de recherche affiche les resultats filtres dans une liste deroulante sous le champ de saisie, actualisee a la frappe (debounce 250 ms, 12 premiers resultats, navigation directe).
- Correction de l'erreur Twig HTTP 500 : suppression du `for ... if` invalide, remplace par une condition imbriquee compatible avec Twig 4.

### 2. Tableau de bord : menus replies au chargement
- Tous les menus lateraux ouverts sont replies automatiquement a l'arrivee sur le tableau de bord.

### 3. Choices.js des roles dans Corrections
- La liste deroulante n'est plus coupee par les conteneurs a overflow hidden du modal : elle est positionnee en overlay fixe au-dessus du modal, avec restauration a la fermeture.
- Le champ de recherche reste actif et la liste s'affiche pendant la saisie.

## Deploiement
1. Fusionner l'archive a la racine du projet, sans supprimer les dossiers `public/` et `templates/` existants.
2. Vider le cache Symfony de production : `php bin/console cache:clear --env=prod`.
3. Recharger le navigateur avec Ctrl+F5.

## Controles effectues
- Controles statiques uniquement : verification des blocs JavaScript, des balises Twig et des chaines injectees.
- Aucun test PHP, PostgreSQL ou navigateur reel n'a ete execute dans cet environnement. Aucune migration n'est necessaire.
- Ne pas utiliser `doctrine:schema:update --force` sur la base de production.



Archive cumulative fusionnable a la racine du projet. Elle reprend les correctifs V1 a V15 et ajoute les cinq demandes V16.

## Nouveautes V16

### 1. Choix des roles avec Choices.js
- Le selecteur multiple des roles de la popup « Modifier un utilisateur » utilise Choices.js, avec rafraichissement et reinitialisation a l'ouverture du modal.

### 2. Table et pages Foret restylees
- Les pages liste, ajout et modification de foret utilisent un theme visuel commun, avec les identifiants et champs Symfony existants conserves.

### 3. Recherche globale limitee par role et groupe
- Ajout d'une recherche globale pres de la photo utilisateur, avec resultats filtres selon le role, le groupe et le perimetre de l'utilisateur.
- Nouveaux elements : service et controleur de recherche, page de resultats, composant de recherche, styles et scripts.

### 4. Autorisation bois de plantation — [AJOUT]
- La page reprend la presentation de « Nouvelle attribution » tout en conservant ses routes, champs et regles metier.

### 5. Compatibilite des dates Symfony 8.2
- Les setters de dates des entites dont la propriete est nullable acceptent desormais explicitement null, evitant les erreurs DateTimeInterface lors des valeurs absentes.

## Deploiement
1. Fusionner l'archive a la racine du projet, sans supprimer les dossiers `public/` et `templates/` existants.
2. Vider le cache Symfony de production : `php bin/console cache:clear --env=prod`.
3. Recharger le navigateur avec Ctrl+F5.

## Controles effectues
- Controles statiques uniquement : verification des scripts JavaScript ajoutes/modifies, equilibre des balises Twig, routes et identifiants de formulaires, coherence des filtres de recherche.
- Aucun test PHP, PostgreSQL ou navigateur reel n'a ete execute dans cet environnement. Aucune migration de base de donnees n'est necessaire.
- Ne pas utiliser `doctrine:schema:update --force` sur la base de production.



Archive cumulative fusionnable à la racine du projet. Elle reprend les correctifs V1 à V14 et ajoute les trois évolutions demandées.

## Nouveautés V15

### 1. Popup de la bille : essence, coordonnées, forêt, longueur, diamètre et volume
- `templates/cartographie/index.html.twig` : la popup de la bille affiche désormais l'essence, la forêt, les coordonnées X/Y, la latitude/longitude, la longueur, le diamètre et le volume. L'appel à l'API utilise maintenant le paramètre attendu `id_chargement` (et non `code`).
- `src/Controller/Carto/ProjectionsController.php` : la requête `getPointBrh` joint `pagebrh`, `documentbrh`, `reprise`, `attribution` et `foret` (jointures gauche pour ne pas exclure les billes sans forêt) et retourne le numéro/la dénomination de la forêt.
- `templates/spacial_data_layer/index.html.twig` : la popup de la bille affiche explicitement l'essence et « Volume » (au lieu de « Cubage »), avec les coordonnées, la forêt, la longueur et le diamètre ; la popup de recherche de bille reprend les mêmes champs.
- `templates/doc_stats/entetes/_carto_partial.html.twig` : le composant de carte des pages BRH, BCBP et BCBGFH-FC ajoute l'essence, la longueur et le diamètre dans la popup de la bille ; les clés de longueur/diamètre sont transmises depuis `affiche_brh.html.twig`, `affiche_bcbp.html.twig` et `affiche_bcbgfh.html.twig`.

### 2. Filtre des listes déroulantes intégré dans la liste
- `templates/_snvlt_select_filter.html.twig` : le champ de recherche n'est plus affiché au-dessus du select. Un panneau déroulant unique est ouvert sous chaque liste, avec le champ de recherche à l'intérieur du panneau et la liste filtrée en dessous (navigation clavier, Échap, clic extérieur).
- Le composant fonctionne sans dépendance externe, reste compatible avec les listes Select2 déjà initialisées (ignorées), les selects multiples et les options chargées en AJAX (observer DOM). Les listes de moins de 3 options ne sont pas transformées.
- Le composant est chargé sur la page Corrections et reste disponible sur toutes les pages qui incluent déjà `_snvlt_select_filter.html.twig` (dont la page BRH).

### 3. Corrections → Administration : modifier et ajouter un utilisateur
- `templates/administration/corrections/index.html.twig` : le bouton « Ajouter » ouvre une nouvelle popup d'ajout d'utilisateur (au lieu de la page séparée) et le modal « Modifier un utilisateur » reprend les scripts de modification et d'ajout utilisateur.
- Les modals d'ajout, de modification et de suppression sont restylés en vert forêt (en-tête dégradé, champs compacts, boutons harmonisés), avec une zone de formulaire défilante.
- Scripts fiabilisés : correction de la faute `innerHTLM`, suppression du contrôle inexistant `txt_contact`, contrôle de l'email et du téléphone, gestion des rôles, des rattachements DIRECTION/SERVICE, des structures (y compris l'option commerçant `json_commercants`), message de succès/erreur et mot de passe provisoire à la création.
- Les routes, identifiants et règles métier existants sont conservés.

## Déploiement
1. Fusionner l'archive à la racine du projet, sans supprimer les dossiers `public/` et `templates/` existants.
2. Vider le cache Symfony de production : `php bin/console cache:clear --env=prod`.
3. Recharger le navigateur avec Ctrl+F5.

## Contrôles effectués
- Contrôles statiques uniquement : syntaxe JavaScript des scripts modifiés (Node), équilibre des balises Twig, vérification des routes Twig utilisées, comparaison des fichiers modifiés.
- Aucun test PHP, PostgreSQL ou navigateur réel n'a été exécuté dans cet environnement. Aucune migration de base de données n'est nécessaire pour ces correctifs.
- Ne pas utiliser `doctrine:schema:update --force` sur la base de production.

## Fichiers modifiés
- `src/Controller/Carto/ProjectionsController.php`
- `templates/_snvlt_select_filter.html.twig`
- `templates/administration/corrections/index.html.twig`
- `templates/cartographie/index.html.twig`
- `templates/doc_stats/entetes/_carto_partial.html.twig`
- `templates/doc_stats/entetes/documentbcbgfh/affiche_bcbgfh.html.twig`
- `templates/doc_stats/entetes/documentbcbp/affiche_bcbp.html.twig`
- `templates/doc_stats/entetes/documentbrh/affiche_brh.html.twig`
- `templates/spacial_data_layer/index.html.twig`

---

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


## Correctif V5 — reCAPTCHA « momentanement indisponible » en developpement

- Le service `ReCaptchaService` essaie deux adresses officielles : `www.google.com` puis `www.recaptcha.net`.
- En cas d'echec de connexion, il retente en IPv4 (reseau local resolvant Google en IPv6 sans connectivite).
- En developpement uniquement, si le bundle CA cURL est absent/invalide, il retente sans verification SSL apres un echec SSL ; la verification SSL reste active en production.
- Un repli sur le flux PHP est utilise si cURL est indisponible ou bloque.
- L'IP locale/privee n'est plus envoyee a Google (elle pouvait etre refusee en developpement).
- Le message d'erreur affiche desormais la cause technique uniquement en environnement `dev`, et la cause est ecrite dans le log PHP (`[SNVLT reCAPTCHA] ...`).
- Les cles sont lues de maniere plus tolerante (variable vide dans `$_ENV` ne masque plus `getenv`).

Pour diagnostiquer sur le poste de developpement :

```bash
php bin/console cache:clear
php -r "var_dump(extension_loaded('curl'));"
```

Puis relancer la connexion et consulter `var/log/dev.log` ou le log PHP pour la ligne `[SNVLT reCAPTCHA]`. Si le message indique `invalid-input-secret`, verifier que la cle secrete correspond bien au couple de cles reCAPTCHA v2 (et non v3) du domaine teste. Si le message indique `cURL 60` ou `certificate`, installer/mettre a jour un bundle CA PHP (par exemple `cacert.pem`) ou utiliser le correctif qui retente en dev.


## Mise a jour V7 — cartographie, style et LAAC

- Inventaire forestier : correction du voile de chargement qui restait affiche cote administration (ouverture du modal reservee a la branche exploitant, fermeture explicite dans l'autre branche).
- BRH, BCBP, BCBGFH-FC et Carnets de Chantier : ajout d'un onglet ou d'un bloc de cartographie X/Y (Leaflet en projection simple, points cliquables avec numero, essence et volume).
- Projections : ajout du bouton LAAC avec selection de la foret, nouvel endpoint JSON `/api/spacial-data-layer/lac` et affichage des arbres LAAC convertis depuis les coordonnees UTM.
- Harmonisation visuelle des pages Projections, Publication, Mediatheque, Gestion N° Arbres (et formulaires d'ajout associes) via une feuille de style partagee.
- Les identifiants, routes, scripts et regles metier existants sont conserves.

### Controles effectues
- Syntaxe JavaScript des scripts en ligne verifiee avec Node.js.
- Verification statique des fichiers PHP/Twig (sans PHP CLI disponible).
- Aucun test PHP/Symfony, PostgreSQL ou navigateur reel n'a pu etre execute dans l'environnement de preparation.


## Correctif V7.1 — cartographie X/Y et zone hémisphérique

- Les cartes BRH, BCBP, BCBGFH-FC et Carnets de Chantier utilisent désormais un fond OpenStreetMap et une projection UTM vers WGS84 à partir des colonnes X/Y et de la zone hémisphérique (zh_brh, zh, zh_arbre).
- La carte est recentrée après l'affichage de l'onglet Cartographie pour éviter un conteneur masqué sans dimensions.
- Les points restent cliquables avec numéro, essence, coordonnées X/Y, zone et volume.


## Mise a jour V8 — cartographie BRH et harmonisation « Attribution »

### Cartographie BRH / BCBGFH-PEF
- La carte BRH reste accessible par l'onglet Cartographie et affiche un fond OpenStreetMap avec conversion UTM vers WGS84 (zone hemisphérique).
- Ajout du perimetre de la foret depuis la table `public.pef` via l'endpoint existant `/api/spacial-data-layer/polygon/numero` ; le numero de foret est transmis par le controleur BRH.
- Recentrage automatique sur les billes et le perimetre, redimensionnement de la carte a l'ouverture de l'onglet.

### Harmonisation visuelle (style page Attribution)
- Pages Autorisation : AG Export, AG PS, Attribution PV, Auto PS, Auto Export, Auto Bois Plantation, Contrats BCBGFH-FC.
- Inventaires : Inventaire Admin (chargement LAAC et gestion des arbres inventories), Inventaires Forets Classees.
- Documentation : Documents BCBP (statistiques, filtres et tableau dynamiques harmonises).
- En-tetes, cartes, tableaux, badges, boutons et controles de recherche/filtre simples et modernes alignes sur la page Attribution ; routes, identifiants, scripts et regles metier conserves.

### Controles effectues
- Equilibre des blocs Twig et des accolades CSS.
- Syntaxe JavaScript des scripts en ligne verifiee avec Node.js.
- Verification statique des fichiers PHP/Twig modifies.
- Aucun test PHP/Symfony, PostgreSQL ou navigateur reel n'a pu etre execute dans l'environnement de preparation.

### Controles restants sur l'hebergement cible
- Ouvrir l'onglet Cartographie BRH et verifier le fond OSM, les billes, le polygone PEF et le redimensionnement.
- Verifier le rendu des pages harmonisees sur ordinateur et mobile, ainsi que les actions existantes (ajout, modification, export).
- Vider le cache Symfony en production : `php bin/console cache:clear --env=prod`, puis Ctrl+F5.


## Mise a jour V9 — correction d'affichage des CC et harmonisation « Attribution » (documents, transformation, references, parametrage)

### 1. Correction du bug d'affichage des Carnets de Chantier (CC)
- Cause identifiee dans `src/Controller/DocStats/Entetes/DocumentcpController.php` : les reponses des endpoints de liste des CC (`snvlt/doccp/op/{id_foret}` et `snvlt/doccp/op/cpParExploitant/{id_exploitant}`) etaient encodees deux fois en JSON (`json_encode` dans un `JsonResponse`). Le JavaScript recevait donc une chaine JSON au lieu d'un tableau et ne pouvait pas afficher les lignes.
- Correction : les deux endpoints renvoient maintenant directement le tableau JSON ; le traitement JavaScript existant (`JSON.parse(response)`) reste compatible sans modification.
- L'endpoint de groupement renvoie aussi les champs `exploitant` et `code_exploitant` attendus par les colonnes du tableau lorsque la liste est affichee par un profil administrateur.

### 2. Harmonisation visuelle sur le theme de la page Attribution
- Le theme partage `templates/_snvlt_attribution_theme.html.twig` est applique aux modules demandes : en-tetes en bandeau degrade, cartes, tableaux, badges, boutons, formulaires et modales.
- Documents : BCBGFH-FC, Carnets de Chantier (liste, fiche et page chantier), LJE, BTGU.
- Transformation et production : Mes Contrats, Tronconnage, Fiche Tronconnage, Stock Billons, Production / Fiche Production, Production Journaliere, Mes Colis, 2e/3e Transformation, Gestion des Coupons et Mes coupons.
- References : Titres, Pdts 2e/3e Transformation, Observateurs Independants, CAROI, Sous-prefectures, CG, UGF, Nationalites, Types de demandes, Circuit de verification des actes, Types de Diffusion, Espace Diffusion, Forets, Essences, Usines, Exploitants, Directions (DR, DD, Direction), Grille de legalite, Postes forestiers, Types de documents statistiques, Cantonnement, Services MINEF, Exportateurs, Circuit de Validation, Types d'autorisations, Attributaires PS, Nature PS.
- Parametrage : Utilisateurs, Groupes Systeme, Notifications / validation d'adhesion, Versions APK, Corrections, Menus, Journal Evenements, Nouvel Exercice, Utilisateurs connectes.
- Les formulaires d'ajout et de modification associes sont inclus. Les identifiants, routes, scripts et regles metier existants sont conserves.

### Controles effectues
- Verification statique Twig : equilibre des blocs `block`, `if` et `for` sur les 128 templates utilisant le theme.
- Verification de la presence de l'inclusion du theme dans le bloc de contenu de chaque page ciblee.
- Aucun test PHP/Symfony, PostgreSQL ou navigateur reel n'a pu etre execute dans l'environnement de preparation (PHP CLI et base indisponibles).

### Controles restants sur l'hebergement cible
- Vider le cache Symfony en production : `php bin/console cache:clear --env=prod`, puis Ctrl+F5.
- Ouvrir la page Carnets de Chantier et verifier que la liste des CC s'affiche pour un profil administrateur, exploitant et groupement.
- Verifier le rendu des pages harmonisees sur ordinateur et mobile, ainsi que les actions existantes (ajout, modification, suppression, export).


## Mise a jour V10 — etiquettes, legende, epingles et popups cartographiques

### Cartographie (BCBGFH-FC, BCBP, CC / Parc Chantier, BRH, LAAC / Webmapping)
- Ajout d'epingles cartographiques modernes (icone de position) pour les arbres et les billes, avec code couleur distinct (vert pour les arbres, ambre pour les billes, violet pour les arbres LAAC).
- Ajout d'etiquettes permanentes sur chaque point (numero d'arbre ou de bille) et d'une etiquette sur le perimetre forestier (PEF / foret).
- Ajout d'une legende dynamique sur les cartes : perimetre forestier, arbre/bille, LAAC et etiquettes.
- Nouveaux popups modernes au clic sur un perimetre ou un point : en-tete colore, icone, grille d'informations (essence, X/Y, zone hemispherique, volume, foret, document, feuillet) et pied de popup.
- Les perimetres sont charges automatiquement pour le BRH, le BCBGFH-FC, le BCBP et le Parc Chantier (CC) a partir du numero de foret, avec mise en cache par carte pour eviter les requetes repetees.
- La page LAAC / Webmapping affiche egalement les etiquettes, la legende enrichie, les epingles des billes et arbres LAAC ainsi que les popups au clic sur les PEF et les points.

### Controles effectues
- Syntaxe JavaScript verifiee avec Node.js sur les scripts cartographiques modifies.
- Equilibre des blocs Twig et des accolades CSS verifie.
- Aucun test PHP/Symfony, PostgreSQL ou navigateur reel n'a pu etre execute dans l'environnement de preparation.

### Controles restants sur l'hebergement cible
- Ouvrir les cartes BCBGFH-FC, BCBP, CC, BRH et LAAC, verifier les etiquettes, la legende, les epingles et les popups au clic sur un perimetre et sur une bille/arbre.
- Vider le cache Symfony en production : `php bin/console cache:clear --env=prod`, puis Ctrl+F5.


## Mise a jour V11 — theme global vert foret doux, tableaux de bord et pages d'Extraction

### 1. Theme global vert foret
- La palette globale de `templates/template_base.html.twig` passe du bleu a un vert foret doux et lumineux : fond legerement degrade, textes vert profond, bordures sage, cartes arrondies, tableaux et formulaires harmonises.
- La barre de navigation superieure et les en-tetes de page utilisent un degrade vert foret sobre.
- Le theme partage `templates/_snvlt_attribution_theme.html.twig` est entierement recolore (hero, boutons, cartes, tableaux, badges, onglets, modales). Les pages qui l'utilisent deja beneficient automatiquement du nouveau style.

### 2. Tableaux de bord
- Nouveau theme dedie `templates/_snvlt_dashboard_theme.html.twig`, applique a `templates/tdb_admin/index.html.twig`.
- Les tableaux de bord Admin, Exploitant, DR, MINEF (vue operateur 1), DD / DEF, CEF, Usine / Industriel, Exportateur et Observateur Independant sont harmonises : cartes de chiffres cles, titres de cartes, tableaux, alertes, boutons, formulaires et modales.
- Les identifiants, les scripts, les appels AJAX et les graphiques ApexCharts existants sont conserves.

### 3. Pages Requetes, Extraction et modules demandes
- Ajout du theme et d'un bandeau de titre harmonise sur : Requetes et Extraction de donnees, Suivi des saisies, Liste des reprises, Infos Billes, Infos Colis, Rebus, Residus de production, toutes les sous-requetes (arbres abattus, billes, chargements, cubages, documents delivres, liste des arbres, QTR, quotas, numero de feuillet, sous-diametres, statistiques), requetes Industrie (Colis, Production, Satisfaction contrat), Infos / Analyses CAROI (liste, analyse, reponse OI, ajout de fichier), BTH, BREPF, Journal Evenements.
- Les pages Parc Chantier (CC), Parc Usine (LJE), Parc Billon (stock) restent sur le theme partage et recoivent la nouvelle palette.
- `templates/doc_stats/import_sodefor/index.html.twig` n'est plus une page de demonstration : elle presente le parcours d'import SODEFOR et renvoie vers l'interface d'import e-bordereau existante et le modele officiel.
- `templates/documentation_operateur_admin/index.html.twig` (Aide SNVLT) devient un centre d'aide lisible : premiers pas, modules principaux, questions frequentes et assistance.
- Le template d'impression `templates/requetes/infos_bille/bille_print.html.twig` n'est pas modifie afin de conserver la mise en page d'impression.

### Controles effectues
- Equilibre des blocs Twig (`block`, `if`, `for`) sur les 45 templates modifies ou ajoutes.
- Equilibre des accolades CSS des themes partages et du theme des tableaux de bord.
- Syntaxe JavaScript des scripts en ligne verifiee avec Node.js (40 scripts controles).
- Presence du theme et du conteneur harmonise verifiee sur les 36 pages cibles.
- Aucun test PHP/Symfony, PostgreSQL ou navigateur reel n'a pu etre execute dans l'environnement de preparation.

### Controles restants sur l'hebergement cible
- Vider le cache Symfony en production : `php bin/console cache:clear --env=prod`, puis Ctrl+F5.
- Verifier chaque tableau de bord avec les profils concernes (Admin, Exploitant, DR, MINEF, DD/DEF, CEF, Usine, OI) : affichage des cartes, tableaux, graphiques ApexCharts et modales.
- Parcourir les pages Extraction de donnees, Infos Billes, Infos Colis, Rebus, Residus, Parc Chantier, Parc Billon, Parc Usine, BTH, BREPF, Analyses CAROI, Importation SODEFOR, Aide SNVLT et Journal Evenements sur ordinateur et mobile.
- Verifier que les filtres, exports, cartes et actions existants restent fonctionnels.


## Mise a jour V12 — banniere de titre neutre, etiquettes PEF, analyses spatiales et securite de connexion

### 1. Banniere de titre et icones
- Le bandeau `.snv-page-title` n'utilise plus le degrade vert : fond blanc, bordure sage et texte sombre, sur les pages qui utilisent le theme partage comme sur `templates/template_base.html.twig`.
- Les images / icones des titres passent de 48 px a 34 px et conservent leurs couleurs d'origine (plus de filtre blanc force).

### 2. Etiquettes PEF masquees sous le zoom 12
- Sur la page Projections (`templates/spacial_data_layer/index.html.twig`) et sur les cartes partagees (`templates/doc_stats/entetes/_carto_partial.html.twig`), les etiquettes `PEF ...` sont masquees lorsque le zoom est inferieur a 12.
- Elles redeviennent visibles automatiquement a partir du zoom 12 ; les etiquettes des billes et des arbres LAAC ne sont pas masquees.

### 3. Outils d'analyse spatiale sur la cartographie principale (Projections)
- Nouvelle barre d'outils au-dessus de la carte :
  - **Distance** : mesure cumulee en metres / kilometres en cliquant sur la carte.
  - **Surface** : calcul de la surface en m² / hectares a partir d'un contour, avec comptage des billes et des arbres LAAC presents dans la parcelle.
  - **Zone tampon** : saisie du rayon en metres, clic sur le centre, affichage du cercle et comptage des billes et arbres LAAC contenus dans la zone.
  - **Geocoder** : recherche d'une ville, d'un lieu ou d'une adresse via Nominatim (OpenStreetMap), puis centrage de la carte et ajout d'un repere.
  - **Imprimer** : impression de la carte avec mise en page dediee (masquage des menus, controles et panneaux).
  - **Plein ecran** : affichage de la carte en plein ecran avec bouton de sortie et redimensionnement Leaflet.
- Les boutons **Terminer** et **Effacer** permettent de quitter un outil ou de nettoyer les traces de mesure.

### 4. Blocage apres 3 echecs de connexion pendant 5 minutes
- La limitation existante (`src/Service/Security/LoginThrottler.php`) est activee dans l'authentification (`src/Security/AppCustomAuthenticator.php`) : apres 3 tentatives echouees, l'acces est bloque pendant 5 minutes.
- Le compteur est remis a zero apres une connexion reussie.
- Le meme controle s'applique a la validation du code 2FA (`src/Controller/TwoFactorController.php`).

### 5. Fermeture des autres sessions au nouveau login
- Nouveau service `src/Service/Security/SingleSessionService.php` : chaque connexion genere un jeton unique enregistre sur l'utilisateur et dans sa session.
- Nouvel abonne `src/EventSubscriber/SingleSessionSubscriber.php` : toute ancienne session dont le jeton ne correspond plus est fermee, le cookie `REMEMBERME` est supprime et l'utilisateur est renvoye vers la page de connexion avec un message explicite.
- Migration idempotente ajoutee : `migrations/Version20261228120000.php` (colonne `current_session_token` sur la table `"user"`). Un script SQL manuel est aussi disponible : `migrations/20261228_session_token.sql`.

### Installation et validation

1. Extraire l'archive a la racine du projet sans supprimer `public/`, `templates/` ni les assets existants.
2. Appliquer la migration :

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

Ne jamais utiliser `doctrine:schema:update --force` sur cette base de production.

3. Vider le cache Symfony en production puis recharger avec Ctrl+F5 :

```bash
php bin/console cache:clear --env=prod
```

### Controles effectues

- Syntaxe JavaScript des scripts en ligne verifiee avec Node.js sur les templates modifies.
- Equilibre des blocs Twig et des accolades CSS verifie.
- Verification statique des fichiers PHP ajoutes / modifies (PHP CLI indisponible dans l'environnement de preparation).
- Aucun test PHP/Symfony, PostgreSQL, navigateur reel, service Nominatim, impression ou plein ecran n'a pu etre execute dans l'environnement de preparation.

### Controles restants sur l'hebergement cible

- Executer la migration et verifier la colonne `current_session_token` dans `information_schema.columns`.
- Tester 3 mauvais mots de passe puis verifier le blocage de la 4e tentative pendant 5 minutes, et le meme comportement sur un mauvais code 2FA.
- Ouvrir une session sur deux navigateurs, se reconnecter sur le second et verifier que la premiere session est renvoyee a la page de connexion.
- Sur Projections : tester distance, surface, zone tampon (comptage billes / LAAC), geocodage Nominatim, impression et plein ecran.
- Verifier le masquage des etiquettes PEF sous zoom 12 et leur reapparition a partir de 12.


---

## V13 - Tableau de bord Admin, pages d'ajout et filtrage des listes

### Tableau de bord Admin
- Modal « Volume Exploitation » : chargement AJAX a l'ouverture du modal, tableau des essences et volumes de l'exercice (BCBGFH-PEF + BCBGFH-FC) via une requete groupee, plus de blocage sur le spinner.
- Graphique « Agreements/Authorization » : donnees reelles (PEF, PS, PV, EXPORT) renvoyees par `stats_auto`, mise a jour du graphique apres chargement ; suppression des valeurs fictives.
- Graphiques : rendu conditionnel si le conteneur n'existe pas (`#donnees_essences` n'est pas present en admin), plus d'erreur JS bloquant le reste de la page.
- Performance : utilisateurs et operateurs charges en requetes groupees (fini les N+1), suppression des requetes `type_rapports_oi` et `suivi_saisies` inutilisees.

### Pages d'ajout harmonisees (9)
AG Export, Attribution PEF, AG PS, attribution PV, autorisation PS, autorisation Export, autorisation PV, contrat BCBGFH-FC, reprise PEF : theme vert foret commun, cartes et champs harmonises, titres aux couleurs du theme, formulaires et scripts existants conserves.

### Filtrage des listes deroulantes
- Widget de recherche ajoute aux pages BRH, CP, BCBGFH-FC, BCBP, LJE, BTGU et pages associees (y compris listes alimentees par AJAX).
- Les listes Select2 deja en place sont laissees intactes ; les menus deroulants natifs de 5 options et plus affichent un champ « Filtrer les options... ».

### Controles effectues
- Controles statiques uniquement (PHP/Twig/JS) : PHP/PostgreSQL/navigateur non executes.
- Aucune migration ajoutee, aucune suppression de `public/` ni `templates/` : archive cumulative a fusionner a la racine du projet.
- Apres deploiement : `php bin/console cache:clear --env=prod` puis Ctrl+F5.


---

## V14 - Details des badges du tableau de bord et embellissement de Corrections

### Tableau de bord Admin
- Badge AUTORISATIONS : nouveau modal avec le detail par type (PEF, PS, PV, EXPORT) des agrements et autorisations, alimente par `stats_auto`.
- Badge VOLUME EXPLOITATION : modal de details conserve et alimente par les volumes groupes PEF + BCBGFH-FC.
- Badge VOLUME TRANSFORMATION : nouveau modal avec volume total, nombre de billons et volume par type de transformation via `transformation_details`.
- Les trois badges ouvrent desormais un modal de details ; aucune valeur fictive.

### Page Corrections
- Nouveau bandeau d'en-tete vert foret, onglets et cartes harmonises avec le theme SNVLT.
- Controles compacts privilegies (classes `-sm` et styles `form-control-sm`, `form-select-sm`, `btn-sm`), champs et boutons plus lisibles.
- Style des modales, alertes, tableaux et onglets harmonise ; aucune regle metier ni route modifiee.

### Controles effectues
- Controles statiques uniquement (PHP/Twig/JS) : PHP/PostgreSQL/navigateur non executes.
- Aucune migration ajoutee, aucune suppression de `public/` ni `templates/` : archive cumulative a fusionner a la racine du projet.
- Apres deploiement : `php bin/console cache:clear --env=prod` puis Ctrl+F5.
