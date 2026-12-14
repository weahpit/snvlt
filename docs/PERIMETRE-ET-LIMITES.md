# Périmètre réel de la livraison

## Fonctions ajoutées au code

- Portail public, bannières tournantes (quatre maximum), mot du ministre, actualités, publications, statistiques éditoriales et téléchargements publics.
- Réclamations avec anti-robot, limitation des requêtes et suivi administratif.
- Adhésion à une organisation, compte inactif avant approbation, email au responsable, décision authentifiée protégée par CSRF, attribution d’un groupe local.
- Organisations hiérarchiques, périmètre territorial basé sur les relations de tutelle et distinction des pouvoirs Admin/Super Admin.
- Création, clôture et prolongation du précédent exercice, sélection à la connexion et vérification serveur à chaque accès métier.
- Limite de deux Super Admins dans l’application et par déclencheur PostgreSQL ; Admin ne crée pas d’Admin ni de Super Admin.
- Profil (nom, prénoms, mobile, email, mot de passe, langue et photo), conservation des préférences de thème et double facteur.
- Menu orange, exercice actif, recherche, compte et cloche de notifications privées.
- Inactivité configurable, révocation de sessions, présence indicative et journal d’activité.
- Délégations temporaires accordées par le Super Admin ; correction contrôlée du registre avec avant/après et justification.
- Upload/version active unique d’APK, contrôle structurel et SHA-256 ; téléchargement authentifié.
- Quinze référentiels demandés : tables UUID distinctes, données structurées JSONB validées côté serveur, relations contrôlées, codes/numéros/marteaux uniques, création/modification/suppression/impression selon permissions.
- État de reprise et dernier numéro d’arbre de chaque forêt distincts par exercice ; les autres données de référence sont des données maîtres communes.
- Tableaux de bord par profil avec comptages réels du registre, filtrés par exercice et périmètre.
- Registre déclaratif d’inventaire, abattage, transport, réception, transformation, colis et alertes ; décisions du destinataire ou du superviseur ; rapports soumis à validation.
- Pages d’erreur avec référence technique, détails sensibles réservés aux journaux.
- Choix FR/EN, catalogues et traduction des principaux écrans et libellés. Les valeurs métier, les noms des opérateurs et certains messages de validation demeurent en français.

## Interprétation des exercices

Créer un nouvel exercice **ouvre le nouveau et clôture le précédent**. Le précédent peut être prolongé jusqu’à trois mois après sa date de fin. Cette interprétation applique la proposition de l’analyse, la formulation du document étant ambiguë. Une clôture manuelle est également possible.

## Ce qui n’est PAS annoncé comme terminé

Le registre est déclaratif, pas un moteur complet de traçabilité forestière. Une acceptation ne délivre aucun agrément ni titre administratif. Ne pas utiliser ces formulaires comme remplacement de documents réglementaires.

Restent des modules métier à construire/valider : inventaire arbre par arbre et géolocalisation, contrôle automatique des essences/diamètres/quotas, documents officiels BCBGFH/BCBG/BCBP/BTGU et autres actes, stocks de grumes et colis avec mouvements physiques, outils de sciage/déroulage, stocks de deuxième/troisième transformation, contrats industriels, coupons clients, intégration GUCE et application mobile de saisie hors ligne. Le module APK **stocke des APK fournis** ; il ne construit pas l’application Android.

La règle « deux postes forestiers par forêt et par cantonnement » n’est pas appliquée comme cardinalité automatique : le référentiel relie les postes au cantonnement, mais l’affectation des postes aux forêts nécessitera la règle métier détaillée.

Le plafond d’utilisateurs Super Admin est global, indépendamment de l’activité. Les profils opérateurs ne forment pas une hiérarchie Symfony donnant automatiquement tous les droits des profils suivants. Chaque organisation porte une activité principale et peut recevoir des activités complémentaires. Le registre propose les types de déclaration correspondant au cumul ; les permissions de groupe restent nécessaires. Les modules réglementaires détaillés multi-activité restent à construire.

Les corrections ne permettent jamais du SQL libre ni la modification universelle de tous les documents. Elles couvrent le registre livré ; utilisateurs, références et publications se modifient dans leurs écrans protégés.

Les statistiques publiques sont éditoriales, explicitement publiées. Les statistiques internes proviennent de déclarations, pas de stocks ni de volumes certifiés. La recherche couvre les 500 déclarations les plus récentes du périmètre.

La présence est une estimation issue des requêtes et sessions serveur. Un onglet ouvert sans requête n’est pas une preuve de présence ; l’inactivité est appliquée à la requête suivante, pas par fermeture immédiate du navigateur.

L’indicateur de force affiche le score calculé lors de la dernière soumission et des conseils permanents ; il n’est pas une jauge temps réel JavaScript. Les scripts sont interdits par la politique de sécurité existante.

Un échec d’envoi d’email d’adhésion est journalisé ; la demande reste dans la liste du responsable. Les liens email ne changent jamais l’état d’un compte au simple clic.

Le contrôle APK est structurel. Vérification de signature, antivirus, distribution privée, certificat Android et tests sur appareils restent à votre charge. Il ne s’agit pas d’un APK généré ou testé.

## Validation effectuée ici

La syntaxe PHP a été vérifiée avec un analyseur externe, pas par l’interpréteur PHP. Les templates ont été compilés et certains rendus avec un moteur Twig compatible utilisé pour des aperçus statiques, pas par Symfony. Les instructions SQL littérales ont été analysées avec un parseur PostgreSQL ; cela ne prouve pas l’application des migrations.

**PHP, Composer et PostgreSQL ne sont pas disponibles dans cet environnement.** Aucune migration, aucun email et aucun test PHPUnit/Symfony n’ont été exécutés. Les aperçus utilisent uniquement un compte fictif de démonstration, jamais ajouté à la base.

Les procédures et tests fournis doivent être exécutés sur votre copie de projet avant production. La livraison ne prétend pas couvrir intégralement tous les modules métier du recueil.
