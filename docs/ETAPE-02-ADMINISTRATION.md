# Document historique — lire le nouveau correctif

Les passages Sodium et choix 2FA au login sont remplacés par **CORRECTIF-INTERFACE-SANS-SODIUM.md**.

# SNVLT — Étape 02 : menus, groupes et habilitations

## Règles de cette livraison
- Le mot de passe contient **au minimum 8 caractères**, et non 8 au maximum. Aucune obligation de composition n’est ajoutée : une phrase secrète longue est recommandée. Limite technique anti-abus de 4096 octets. Le hachage Sodium/Argon2id évite le plafond/troncature de bcrypt pour les nouvelles créations. Les anciens hashes restent vérifiables grâce au hasher de migration `legacy_auto` ; ils ne sont pas remplacés sans connaître le mot de passe. Extension PHP `sodium` requise.
- Toutes les nouvelles clés primaires/étrangères applicatives sont UUID natifs PostgreSQL (UUID v7 générés par PHP).
- Le Super Admin crée/modifie/supprime les menus : nom, icône de catalogue sûr, parent, **classname = nom de route Symfony**, ordre d’affichage. Les parents sont des rubriques sans page possible. Cycles interdits, profondeur maximale 4 niveaux. Pas de HTML utilisateur, pas de nom de classe PHP exécuté.
- Le Super Admin crée des groupes systèmes racines. Les groupes n’ont aucun droit par défaut.
- Chaque groupe dispose d’une matrice par menu : lecture, écriture, impression, suppression. Lecture indispensable pour les autres droits. Lecture = menu octroyé ; masquer un menu ne remplace jamais le contrôle serveur.
- Le Super Admin crée/modifie les responsables principaux en renseignant nom, email unique, mot de passe initial, structure, opérateur clé et un groupe système. Il n’accorde pas le rôle Super Admin par ce formulaire. Le compte initial est protégé contre une modification par ce formulaire.
- Un responsable crée des sous-groupes rattachés à son groupe ou à ses propres sous-groupes (maximum 8 niveaux). Il ne peut pas créer un groupe racine, adopter un groupe d’une autre structure ou modifier les droits d’un autre responsable.
- Héritage **vivant** : droits effectifs d’un sous-groupe = droits du parent ∩ droits actuels du groupe du responsable créateur ∩ restrictions propres. Sans restrictions explicites, héritage intégral. Une case à zéro explicite supprime le droit ; « Revenir à l’héritage intégral » enlève les restrictions propres.
- Une réduction des droits du groupe système est prise en compte immédiatement dans les sous-groupes. Aucun droit supérieur au plafond ne peut être enregistré, y compris via POST falsifié. Le périmètre est l’identifiant du responsable créateur, pas le libellé du type d’opérateur.
- Toutes les écritures utilisent POST + CSRF et un verrou transactionnel commun. Les suppressions de menus avec enfants et de groupes avec enfants/utilisateurs sont refusées.

## Opérateurs clés, valeurs exactes
MINEF ; EXPLOITANT FORESTIER ; TRANSFORMATEUR DU BOIS ; EXPORTATEUR ; DIRECTION REGIONALE ; DIRECTION DEPARTEMENTALE ; CANTONNEMENT FORESTIER ; COMMERCANT ; OBSERVATEUR INDEPENDANT ; POSTE DE CONTROLE ; SODEFOR.

Le Super Admin initial est MINEF / Administration centrale par défaut. Les responsables doivent sélectionner une des 11 valeurs. Le type d’opérateur ne confère pas de droits par lui-même.

## Installation / mise à jour
1. Sauvegarder la base. Fusionner le projet sans écraser votre `.env.local`, les fichiers téléversés et les données. Ce guide remplace la règle « 8 caractères exactement » des documents précédents.
2. Vérifier PHP >=8.4.1, PostgreSQL 16, `sodium`, `pdo_pgsql`, `mbstring`, puis exécuter dans le dossier du projet :
   ```sh
   composer update
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:status
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console app:database:status
   php bin/console doctrine:schema:validate
   php bin/console lint:container
   php bin/console lint:twig templates
   php bin/console cache:clear
   ```
   En production, même environnement que le serveur web, avec `--env=prod`. Les deux premières migrations restent inchangées ; `Version20261212000300` ajoute l’administration. Sur base vide, exécuter ensuite `app:install`. Si un Super Admin existe déjà, conserver son compte.
3. Nouvelle session requise après cette évolution, par changement du nom du cookie. Double facteur, verrouillage, anti-robot et thèmes sont conservés.

## Premier parcours de configuration
1. Super Admin → Administration → Rubriques de menus.
2. Créer une rubrique « Ma structure » sans route, puis un sous-menu « Mes sous-groupes », icône users, classname **structure_groups**.
3. Créer un groupe système (exemple : Responsables exploitants).
4. Ouvrir Permissions : donner lecture, et les autres actions souhaitées, au menu « Mes sous-groupes ». Les permissions du parent ne sont pas transmises implicitement aux enfants : le droit doit être octroyé au menu de la page. Une rubrique reste visible si un descendant autorisé est visible.
5. Créer le responsable principal, sélectionner son opérateur clé, sa structure et le groupe créé. Communiquer le mot de passe initial par un canal sûr ; ne pas le transmettre dans un email ordinaire.
6. Connexion du responsable : navigation filtrée, création de ses sous-groupes selon droit écriture ; restriction des droits, impression et suppression selon droits correspondants.
7. Revenir au Super Admin et réduire un droit système pour vérifier sa disparition effective chez le responsable et ses sous-groupes.

## Classname et contrôles de routes
Le catalogue affiche seulement les pages réellement implémentées et déclarées comme pages de menu, à ce stade `structure_groups`. Les écrans Super Admin restent réservés à son rôle et sont accessibles par la navigation administrative fixe ; on ne peut pas déléguer leur accès au moyen d’une matrice.

Pour une future page métier, déclarer la route GET avec les valeurs par défaut `_snvlt_menu=true`, `_snvlt_label=...`. Chaque action POST ou impression doit aussi déclarer `_snvlt_menu=true`, `_snvlt_base_route` égal au classname du menu et `_snvlt_action` égal à lecture/ecriture/impression/suppression. Le contrôleur central refuse une route sans droit ; les contrôleurs métier devront en plus filtrer les données de structure. L’absence de menu/grant implique un refus, jamais un accès automatique. La route n’est ni générée ni exécutée dynamiquement à partir d’un nom fourni.

Le tableau de bord, la sécurité du compte et la déconnexion sont des services personnels communs, non des droits métier. Les menus métier sont filtrés selon les droits actuels, pas selon les rôles affichés en session.

## Portée et limites explicites
- Cette étape gère les utilisateurs **principaux** et les sous-groupes. La création des collaborateurs secondaires et leur affectation par un responsable n’est pas demandée ici et reste la prochaine étape. Aucun compte secondaire ne peut être créé avec un rôle supérieur par une route cachée.
- Un utilisateur appartient à un seul groupe ; un responsable principal à un groupe système. Plusieurs responsables peuvent partager un groupe système, mais ne voient pas les sous-groupes des autres.
- Renommer/supprimer les groupes est disponible ; leur parent/propriétaire n’est pas modifiable après création afin d’éviter un changement de périmètre implicite. Les permissions et noms restent modifiables.
- La suppression des utilisateurs, le journal d’audit complet, les invitations email et l’obligation de renouvellement du mot de passe initial ne sont pas implémentés.
- Les anciennes données d’utilisateurs sans opérateur/structure sont conservées ; le Super Admin les renseigne via le formulaire. Le compte Super Admin existant reçoit MINEF si nécessaire par migration.
- La migration précédente UUID a les limites décrites dans CORRECTIF-UUID.md. Ne pas appliquer les migrations sur un schéma personnalisé sans vérifier les clés étrangères ajoutées.
- PHP/Composer/PostgreSQL ne sont pas exécutables dans l’environnement de livraison. Tests d’intégration, compilation Symfony, migrations et recette réelle restent à exécuter sur votre installation.

## Recette de sécurité à exécuter
- 7 caractères refusés ; 8 acceptés ; phrase >72 caractères acceptée et vérifiable sans troncature.
- Utilisateur ordinaire et responsable : `/admin/*` doit retourner 403, même avec URL directe ou POST falsifié.
- Groupe sans droits : aucun menu de structure visible et accès direct refusé.
- Lecture seule : liste consultable, création/renommage/permissions POST refusés.
- Impression seule sans lecture : enregistrement refusé. Lecture+impression : version imprimable accessible ; supprimer un groupe reste interdit.
- Responsable A : toute consultation/écriture d’un groupe de B est refusée, UUID compris.
- Sous-groupe sans restriction : hérite du parent ; restriction 0 coupe les droits ; réduction du parent s’applique immédiatement.
- POST avec un droit supérieur : 403 et transaction sans changement.
- Cycles de menus, profondeur excessive et suppression de parents non vides refusés.
- Tests sur base dédiée : migration en `test`, puis `vendor/bin/phpunit`. Ne jamais exécuter les tests sur production.
