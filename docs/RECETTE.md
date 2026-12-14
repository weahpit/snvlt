# Recette avant mise en production

Utiliser une base de test distincte avec configuration de test. Ne pas effectuer ces scénarios sur les données de production.

## Installation et conservation
- Vérifier migrations sur base vierge puis sur copie de base existante UUID.
- Comparer comptes, hachages, groupes, menus, permissions et image de connexion avant/après.
- Vérifier que `.env.local` et fichiers privés restent inchangés.
- Tester `app:configure` deux fois : aucun exercice supplémentaire ni écrasement de droits.
- Tester arrêt clair sur identifiants entiers et sur trois Super Admins historiques.

## Rôles et accès direct
- Un Admin accède aux utilisateurs/groupes/options/logs/APK ; il ne crée pas d’Admin et ne modifie pas de Super Admin.
- Menus, création/clôture/prolongation d’exercices, maintenance et délégations : Super Admin seulement.
- Une troisième création de Super Admin échoue ; tester aussi deux créations concurrentes.
- Tester modification d’un UUID dans chaque URL : pas de lecture/écriture d’une autre organisation.
- Retirer un droit parent : vérifier plafonnement des groupes locaux sans recréer les groupes.
- Les références gérées par un agent central demandent une permission ou une délégation explicite.
- Observateur : consultation du registre, rapport et alerte, pas de modification des opérations.
- Admin : intervention/correction refusée sans délégation, autorisée pendant celle-ci, refusée après expiration.

## Exercices et périmètres
- Admin peut consulter une archive ; opérateur ne peut pas la sélectionner hors prolongation.
- Accès métier avec exercice falsifié/expiré : refus ou choix requis.
- Créer l’exercice suivant : précédent clôturé. Prolonger au plus trois mois ; date supérieure refusée.
- Prolongation d’un exercice autre que le précédent : refus.
- Directions/organismes : descendants autorisés seulement ; société indépendante : uniquement sa propre organisation et transports à sa destination.
- Changer d’exercice : statistiques, opérations, rapports et reprise de forêt restent distincts.

## Adhésion et profil
- Inscription : compte inactif, aucun accès avant approbation.
- Manager d’une autre organisation ne peut pas approuver.
- Clic email GET ne valide rien ; POST sans CSRF est refusé ; double décision refusée.
- Approbation sans groupe local autorisé : refus ; refus conserve le compte inactif.
- SMTP indisponible : demande conservée et échec journalisé ; traitement depuis la liste possible.
- Changement d’email/mot de passe exige mot de passe actuel ; email en doublon refusé.
- Mot de passe inférieur à huit caractères refusé ; aucune valeur secrète dans les logs.
- Photo non image refusée, stockage non public.
- Double facteur requis avant authentification ; code expiré, incorrect, réutilisé et limites de tentatives testés.

## Interface, fichiers et portail
- Tester FR/EN et navigateur mobile, thèmes, exercice, menus déroulants et cloche.
- Notification : l’autre utilisateur ne peut pas l’ouvrir ; cible toujours locale.
- Portail accessible sans compte ; seuls documents publiés sont téléchargeables.
- Texte contenant HTML affiché comme texte, jamais exécuté.
- Réclamation soumise à anti-robot et limites de requêtes.
- APK invalide refusé ; nouvelle version active unique ; SHA-256 égal au fichier téléchargé ; ancienne version activable.
- Inactivité : accès refusé après délai ; appels de notifications ne prolongent pas la session ; déconnexion et révocation visibles.
- Erreurs : pas de pile d’appels exposée, référence technique corrélée au journal.

## Référentiels et registres
- Essences catégories/diamètres/taxes valides ; marteau trois lettres et unique.
- DR/DD/cantonnement cohérents ; parent cyclique refusé ; suppression d’une référence utilisée refusée.
- Groupements : sept/deux marteaux enregistrés distincts suivant la qualité.
- Usine rattachée à un transformateur autorisé.
- Transport avec destination distincte ; refus avec motif obligatoire ; décision d’un tiers non superviseur refusée.
- Correction avec motif et avant/après audités ; aucune modification de rôle via correction.
- Rapport : statut initial soumis, décision centrale/admin, pas de publication publique automatique.
