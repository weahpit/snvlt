# SNVLT — Inscriptions, menus et mots de passe V4

## Déploiement obligatoire

Fusionner le lot V4 en conservant `.env.local`, les fichiers privés et les personnalisations métier. Appliquer les migrations Doctrine, dont **Version20261215000100**, puis vider le cache Symfony avant l’ouverture du service. Cette migration ajoute `app_user.must_change_password` ; les comptes existants ne sont pas soumis automatiquement au changement obligatoire. La vérification de disponibilité détecte l’absence de cette colonne.

Configurer un transport mail opérationnel (`MAILER_DSN` et `MAIL_FROM`). Une remise au transport mail ne garantit pas la livraison dans la boîte du destinataire : faire une recette avec deux adresses de test, dont celle du responsable. Aucun mot de passe n’est inclus dans une réponse HTML/JSON, les notifications ou l’audit applicatif. Le mot de passe est présent dans les emails demandés ; protéger l’accès aux boîtes et aux journaux du transport mail.

## Icônes PNG dans Menus

Le Super Admin peut joindre un PNG dans le formulaire Menus : 1 Mo et 512 × 512 pixels maximum, validation MIME et dimensions côté serveur. Le fichier est stocké dans le stockage privé avec un nom UUID et servi comme image PNG avec `nosniff`. L’association est conservée dans les options système, sans modifier la colonne symbolique `app_menu.icon`.

L’icône PNG apparaît dans les branches et les liens du menu ainsi que dans le tableau de gestion. Sans image, le symbole existant reste utilisé. La case Rétablir le symbole retire l’association. Import et réinitialisation simultanés sont refusés. Les anciennes images remplacées restent dans le stockage privé ; ne pas supprimer globalement ce stockage lors de la fusion.

## Titre, menu et listes déroulantes

Le titre et le menu sont regroupés dans un seul en-tête figé au défilement. La case Figer le titre et le menu permet de libérer l’ensemble et conserve son état pendant la navigation Ajax. Les listes Exercice, Profil, thèmes et notifications appartiennent à une couche supérieure au menu horizontal. Les listes de l’en-tête sont opaques, non animées et scrollables sur les petites fenêtres.

## Adhésions

Le lien Adhésions est retiré du menu principal, y compris pour une entrée dynamique associée à cette route. Il est placé dans le menu du profil et dans la liste ouverte par la cloche. Il est visible pour le Super Admin et pour les utilisateurs effectivement responsables d’une organisation active. Les contrôles de responsabilité côté serveur restent obligatoires.

Une nouvelle demande crée également une notification à destination du responsable ; son ouverture conduit à la liste des adhésions.

## Inscription

La page publique est reconstruite avec un panneau explicatif, les étapes de l’adhésion, une fiche de coordonnées et une présentation mobile. Un bouton Créer ma demande d’inscription est ajouté sur la page de connexion, en plus du lien existant.

Le type opérateur filtre les organisations proposées. Changer de type remet à zéro le choix d’organisation ; seules les organisations actives avec un responsable actif sont proposées. Le serveur valide aussi la correspondance type opérateur/organisation : un paramètre modifié dans le navigateur ne peut pas sélectionner une autre catégorie.

Aucun mot de passe ni confirmation n’est demandé au moment de l’inscription. Après validation des informations et de l’anti-robot :

1. Le serveur génère un mot de passe provisoire aléatoire à partir d’un générateur cryptographique.
2. Il ne conserve dans le compte que le hash du mot de passe.
3. Le compte reste inactif, avec `ROLE_USER`, tant que le responsable n’a pas approuvé l’adhésion et affecté un groupe autorisé.
4. Les identifiants provisoires sont envoyés séparément à l’adhérent et au responsable ; le responsable reçoit également le lien d’examen de la demande.
5. À la première connexion après approbation, le profil impose un nouveau mot de passe différent du provisoire. Les autres pages métier restent inaccessibles jusqu’à ce changement.

Si un envoi échoue, la demande reste enregistrée, un avertissement est affiché et l’échec est audité sans inclure le secret. Le responsable peut utiliser Régénérer et envoyer les identifiants sur une demande en attente ou approuvée tant que le mot de passe est provisoire. Le précédent mot de passe devient invalide et les sessions du compte sont révoquées. Après changement personnel, cette réémission est interdite.

Les mots de passe provisoires n’ont pas de délai d’expiration automatique ajouté par ce lot ; le compte reste soumis à l’approbation et au changement obligatoire. Prévoir un délai organisationnel de traitement des demandes et de suppression des demandes obsolètes.

## Force du mot de passe

Le calcul est maintenant raccordé au client JavaScript commun, sur les nouveaux mots de passe des pages Profil et Utilisateurs. L’événement `input` actualise immédiatement le compteur et le libellé Trop court/Faible/Moyen/Bon/Fort ; les composants sont réinitialisés après chaque navigation Ajax.

Ce calcul est local : il ne transmet, ne journalise ni ne stocke le mot de passe. L’indicateur est informatif ; la politique de validation serveur reste la référence. La page d’inscription ne présente plus cet indicateur puisqu’elle ne demande plus de mot de passe.

## Vérifications et limites

Lire `V4-VERIFICATION.json`. Des tests navigateur sur un serveur de démonstration ont vérifié navigation Ajax, compteur sur événements input réels, réinitialisation après navigation, filtre opérateur, absence de champs de mot de passe à l’inscription, présence du formulaire PNG, visibilité des listes au-dessus du menu, emplacement des adhésions et en-tête figé. Cinq aperçus ciblés ont été inspectés.

Les analyseurs PHP/Twig n’ont signalé aucune erreur. **PHP, Composer, Symfony et PostgreSQL ne sont pas exécutables ici** : la migration, le conteneur Symfony, le transport SMTP, l’approbation réelle, la rotation de mot de passe et l’import PNG doivent être testés sur votre serveur. Les captures utilisent des données fictives et ne constituent pas une recette de votre installation.
