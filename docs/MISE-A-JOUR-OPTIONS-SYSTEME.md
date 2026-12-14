> Version actuelle : ARCHITECTURE-CLIENT-API-V3.md et CLIENT-API-VERIFICATION.json. Le document ci-dessous décrit un lot antérieur.

> Révision actuelle : lire MISE-A-JOUR-MENU-V2.md et INTERFACE-V2-VERIFICATION.json. Les limites ci-dessous sur les choix natifs, script-src none et le contraste sont historiques et remplacées par V2.

# Révision — Options système, contrôles SM et tableaux

## Installation

Fusionner avec le lot précédent. Conserver `.env.local`, les fichiers privés et les images de connexion. Aucune migration supplémentaire dans cette révision : les paramètres sont stockés dans `application_setting` déjà utilisée par le projet. Extension PHP `dom` requise pour les outils des tableaux ; les autres prérequis du lot précédent restent applicables.

```console
php bin/console cache:clear
php bin/console lint:container
php bin/console lint:twig templates
php vendor/bin/phpunit
```

Publier les nouveaux fichiers CSS avec la procédure habituelle, puis faire un rechargement forcé.

## Apparence globale

**Administration → Options système → Identité visuelle, logo, polices et CSS global**, réservé au **Super Admin**.

- Titre, sous-titre et logo public (PNG/JPEG/WebP, 5 Mo maximum).
- Police du système, du menu et du menu sélectionné : choix dans Arial, Century Gothic, Verdana, Tahoma, Trebuchet MS et Georgia. Les polices doivent être disponibles sur le poste de l’utilisateur ; sinon repli sur Arial/sans-serif. Aucun téléchargement externe de police.
- Fond et texte de la bannière ; fond, texte, taille et graisse du menu sélectionné.
- Taille des menus de 11 à 22 pixels, graisse de 400 à 800.
- Couleurs du pied de page et arrondi des gadgets de 0 à 24 pixels.
- Couleurs principales du menu/pied de page : contraste minimal 4,5 imposé.
- Jusqu’à 20 slogans, un par ligne. Un choix aléatoire est effectué à chaque rendu du tableau de bord.

La feuille CSS globale d’origine reste conservée. Une feuille dynamique applique les préférences partagées après les styles SM ; le champ CSS complémentaire ajoute des règles contrôlées. Il ne permet pas de réécrire librement le fichier physique ni d’introduire du contenu actif.

Sélecteurs CSS admis : `body`, `h1`, `h2`, `h3`, `.main-nav`, `.main-nav>a`, `.main-nav>details>summary`, `.main-nav>a.is-active`, `.main-nav>details.is-active>summary`, `.topbar`, `.dashboard`, `.panel`, `.metric`, `.dashboard-footer`, `.button`.

Propriétés admises : `color`, `background-color`, `border-color` (hexadécimal six chiffres), `font-size`, `border-radius`, `border-width`, `letter-spacing` (0 à 32 px), `font-weight` (400/500/600/700/800), `border-style` (solid/dashed/dotted/none), `font-family` (polices proposées). Pas de sélecteurs multiples, imports, URL, commentaires, expressions ou règles externes. Le contraste contrôlé des paramètres principaux ne constitue pas une validation de toute combinaison du CSS complémentaire : vérifier les règles personnalisées visuellement.

Exemple autorisé :
```css
.panel { border-radius: 14px; border-color: #b2c7b9; }
.metric { border-width: 2px; border-style: solid; }
```

Le logo est public : ne pas téléverser d’image confidentielle. Les anciens fichiers de logo sont conservés pour éviter de supprimer un fichier encore utilisé ailleurs.

## Interface SM et tableau de bord

Contrôles, boutons, champs, listes, tables et menus sont compacts. La taille du menu personnalisée par le Super Admin prévaut sur la valeur SM par défaut. Les descriptions gardent une zone de saisie utilisable ; les activités complémentaires et les rôles utilisent des listes à choix multiples compactes (Ctrl/Cmd + clic ou clavier), sans imposer une bibliothèque tierce.

Pied de page vert forêt avec marque et signature. Gadgets renforcés : bordure supérieure, fond léger, contours et ombre discrète. Graphique proportionnel aux **comptages réels du registre autorisé**, par exercice et périmètre. Pas de chiffres fictifs ni de volumes prétendument certifiés. Les utilisateurs privés de lecture du registre ne reçoivent pas le graphique.

## Utilisateurs et rôles

Dans **Utilisateurs et responsables**, choisir d’abord le type opérateur et appliquer, puis sélectionner l’organisation et appliquer. Les choix d’organisation et la liste des utilisateurs sont limités au type sélectionné. Les filtres sont contrôlés côté serveur.

L’affectation utilise `roles[]` : plusieurs rôles possibles. `ROLE_USER` est toujours conservé explicitement. Un Admin ne peut pas attribuer les rôles Admin ou Super Admin, ni modifier un compte protégé. La limite de deux Super Admins et la conservation d’au moins un Super Admin actif restent appliquées. Le rôle responsable est reconnu même en présence d’autres rôles ; sa perte nettoie l’affectation de responsable.

Les champs usuels connus (noms, prénoms, dénominations, localisations, codes, familles, marteaux, responsables) sont normalisés en majuscules à l’enregistrement, y compris les références importées. Les emails, mots de passe, descriptions, textes libres et paramètres d’apparence ne sont pas convertis. Les anciennes données ne sont pas modifiées rétroactivement.

## Tableaux

Outils communs ajoutés après le rendu serveur des tableaux comportant un en-tête et un corps : recherche globale, filtre sur une colonne, tri naturel/numérique, sens, pagination 10/25/50/100, export CSV et vue imprimable. Pas de JavaScript requis. Les cellules contenant les formulaires/actions restent intactes sur les lignes affichées. Les colonnes d’action sont exclues du CSV et de l’impression.

**Périmètre important :** les outils travaillent sur le lot de données chargé par chaque écran, pas sur une extraction illimitée de la base. Les plafonds antérieurs subsistent (par exemple 500 références/opérations et les lots de journaux). Pour les journaux, charger le lot voulu via leur navigation existante. La barre indique « dans le lot chargé ». Les pages déjà dédiées à l’impression ne sont pas retraitées. Pour une pagination SQL exhaustive de millions de lignes, une adaptation de chaque requête métier reste nécessaire.

CSV avec BOM UTF-8, séparateur point-virgule, neutralisation des préfixes de formule. Export et impression réservés aux Admins ou aux utilisateurs possédant le droit d’impression du module. La recherche et le tri ne modifient jamais le périmètre d’accès du contrôleur. La vue imprimable utilise la commande native du navigateur (Ctrl/Cmd + P).

## Force du mot de passe — état exact

Le module `assets/password-strength.js` est fourni : fonction de score compatible avec le calcul PHP et écouteur **input** sur les champs `data-password-strength`. Il n’envoie, ne stocke et ne journalise aucun mot de passe. Il actualise le `meter` et le message accessible.

**Ce module n’est pas activé dans les pages livrées.** Le projet actuel interdit l’exécution JavaScript dans sa politique de sécurité et n’a pas de point d’entrée chargé dans ces pages. Cette révision conserve cette protection. Le score PHP après soumission reste actif. Pour activer le temps réel, votre équipe de déploiement doit raccorder le module à son point d’entrée JavaScript approuvé, appeler `attachPasswordStrength` sur la racine de la page et faire valider sa politique d’exécution. Aucun gestionnaire inline n’a été ajouté. Le temps réel n’est donc pas annoncé comme opérationnel dans cette archive.

## Recette avant production

1. Super Admin : sauvegarder l’apparence, actualiser un autre compte, vérifier le partage et le logo public.
2. Admin/utilisateur : accès direct à l’éditeur refusé ; tentative POST sans CSRF refusée.
3. Mauvaises couleurs, police, CSS avec URL/import et paramètres mal formés : refus.
4. Tests rôles multiples, retrait du rôle responsable, protection du dernier Super Admin et plafond de deux.
5. Filtrage type puis organisation ; choix falsifié hors du type : refus.
6. Tables : recherche, tri numérique, page vide, filtres combinés, export complet du lot filtré, accents, formules neutralisées et droit d’impression refusé.
7. Données usuelles en majuscules, email/description/mot de passe conservés.
8. Graphique zéro/sans accès/multi-activité et slogan renouvelé après plusieurs chargements.

Vérifications locales : analyseurs PHP/Twig, aperçus statiques et tests du module de score JavaScript et de vrais événements input dans un navigateur isolé. PHP, Composer et PostgreSQL n’étant pas disponibles ici, les tests PHPUnit et le fonctionnement Symfony réel restent à exécuter sur votre serveur.
