> Révision actuelle : MISE-A-JOUR-INSCRIPTION-MENUS-V4.md et V4-VERIFICATION.json. Le contenu ci-dessous décrit la version précédente.

# SNVLT — Architecture client/API V3

## Principe

Le JavaScript devient le client commun de toutes les pages héritant du template de base. Symfony reste responsable de l’authentification, du contrôle des droits, du périmètre organisation/exercice, des validations et des enregistrements. Twig conserve la production des interfaces.

Parcours : lien ou formulaire → requête Ajax → contrôleur Symfony existant → rendu Twig → réponse JSON de présentation → mise à jour du contenu visible sans rechargement du document.

C’est une **API de présentation JSON avec fragments Twig**, pas une conversion de tous les modules en API REST CRUD indépendantes. Les routes existantes restent compatibles avec une ouverture directe et avec le fonctionnement HTML sans JavaScript.

## Client commun

- Interception des liens internes ordinaires et des formulaires GET/POST.
- Recherche, filtres, tri et pagination utilisant les mêmes routes et paramètres serveur.
- Soumission multipart des formulaires, avec jetons CSRF et valeur du bouton cliqué ; les pièces jointes restent transportées par FormData.
- Suivi des redirections internes après connexion, enregistrement ou changement de préférence.
- Mise à jour de l’adresse, des boutons précédent/suivant du navigateur et du titre.
- Conservation du document et des ressources JavaScript initiales ; remplacement du contenu du corps de page pour actualiser menu, exercice, notifications, profil et flashes.
- Réinitialisation de Choices.js et des filtres de colonnes après chaque rendu.
- Menu figé conservé pendant la session de page, sans stockage navigateur.
- Fenêtre de chargement, affichage des erreurs et absence de nouvelle soumission automatique après un résultat d’enregistrement incertain.
- Annulation des anciennes lectures pour éviter qu’un résultat tardif remplace la dernière recherche ; une écriture en cours n’est pas annulée par une autre interaction.
- Réactualisation de la feuille d’apparence dynamique.

## Contrat serveur

Le client envoie `X-SNVLT-Client: twig-api-v1` et accepte JSON/HTML. Le composant `ClientApiSubscriber` intervient après l’enrichissement des tableaux. Il transforme uniquement les réponses HTML complètes en enveloppes `snvlt.twig-api.v1`, contenant le statut, le titre, le corps Twig, la langue, le thème et la classe de page. Les réponses HTML ordinaires restent inchangées.

Les redirections, les réponses sans contenu et les pièces jointes ne sont pas converties. Les cookies de session et les jetons CSRF sont gérés par les mécanismes Symfony existants. Les statuts HTTP d’erreur sont conservés. Le client retire les balises actives des fragments et ne réexécute aucun script renvoyé par une page.

## Colonnes Actions

Les en-têtes et cellules Actions ont une largeur commune de 132 px, un alignement centré et vertical au milieu. Les boutons sont groupés horizontalement avec un espacement constant. Les icônes font 30 × 30 px ; les formulaires de ligne ne forcent plus de retour à la ligne. Les titres et libellés accessibles sont conservés. Un retour à la ligne reste possible si une cellule contient de nombreuses actions.

## Exceptions et limites

L’ouverture initiale, le rafraîchissement manuel, les liens externes, les nouveaux onglets et les liens explicitement marqués `data-native` restent des navigations normales. Les téléchargements et pièces jointes gardent un parcours adapté ; ils ne deviennent pas des pages JSON. Les tableaux travaillent toujours sur le lot chargé, pas sur une pagination SQL exhaustive.

Le client commun s’applique aux pages partageant le template de base. Les pages autonomes d’impression et les contenus binaires gardent leur comportement spécifique. Pour une future page, placer les ressources communes dans le template de base et éviter tout script intégré au fragment Twig. Une réponse JSON métier indépendante doit être consommée par son propre composant client, pas par le navigateur de pages.

## Mise à jour

1. Fusionner le lot V3 en conservant `.env.local`, les fichiers privés et les personnalisations métier.
2. Aucune migration nouvelle pour V3 ; les migrations requises par les lots précédents restent nécessaires.
3. Vider le cache Symfony, rafraîchir les ressources et vérifier que le serveur laisse passer les en-têtes du client.
4. Vérifier l’absence de politique CSP supplémentaire imposant `script-src 'none'` : la politique livrée autorise uniquement les empreintes des deux fichiers JavaScript externes. Aucune autorisation `unsafe-inline` ou `unsafe-eval` n’est ajoutée.
5. Après modification du JavaScript, recalculer l’empreinte dans le template de base et dans la politique CSP.
6. Activer l’extension PHP DOM pour l’enveloppe serveur et l’enrichissement des tableaux.

## Recette sur votre serveur

- Connexion normale, double authentification, erreur de mot de passe et expiration de session.
- Navigation entre les modules et retour/précédent sans rechargement du document.
- Recherche, filtres, tri, pagination et retour sur un écran filtré.
- Ajout/modification/suppression d’une ligne, validation refusée, droits insuffisants.
- Changement d’exercice autorisé et refus d’un exercice interdit.
- Enregistrement des thèmes, du logo et du fond ; uploads et téléchargements.
- Contrôle de l’alignement Actions sur chaque tableau.
- Impression et export, puis contrôle du contenu réel en base.

## Vérifications réalisées ici

Le rapport `CLIENT-API-VERIFICATION.json` contient les tests client sur un serveur de démonstration : navigation JSON sans rechargement, réinitialisation Choices, POST avec CSRF et bouton soumis, redirection, historique, recherche, erreur serveur, CSP et dimensions des icônes. Trois aperçus ont été inspectés.

Ces tests ne sont **pas** une recette Symfony/PostgreSQL : PHP, Composer et PostgreSQL ne sont pas disponibles ici. Les tests PHPUnit du composant serveur sont fournis mais non exécutés. Authentification réelle, sauvegardes, uploads et transformation PHP des tableaux restent à vérifier sur votre installation.
