# Mise à jour — CSV, lisibilité et navigation

## Contenu

1. Import CSV disponible dans chaque rubrique de référence pour les utilisateurs autorisés à la modifier. Modèle téléchargeable depuis la rubrique.
2. Menus principaux en blanc, taille augmentée, fond orange soutenu et repère inférieur sur le menu actif, y compris lorsqu’une sous-page est ouverte. Sous-menus avec leur propre repère actif.
3. Suppression du terme technique relatif aux identifiants dans les libellés de l’interface ; aucune conversion ni modification des identifiants en base.
4. Icônes distinctes pour les quinze rubriques de référence.
5. Texte renforcé, tailles de champs et tables augmentées, contrastes améliorés pour les huit thèmes.
6. Favicon orange, blanc et vert ; palette de thèmes regroupée dans un bouton/icône déroulant.
7. Sélecteur d’exercice dans la bannière : choisir l’année puis cliquer **Basculer**, sans se déconnecter. La session authentifiée est conservée. Le tableau de bord est rechargé dans l’exercice sélectionné. Seuls les exercices autorisés sont proposés.

## Installation

Fusionner cette version avec le projet livré précédemment. Conserver `.env.local` et le stockage privé. Aucune nouvelle migration n’est ajoutée par cette révision. Si le précédent lot n’a pas encore été installé, suivre d’abord son guide de migrations.

```console
php bin/console cache:clear
php bin/console lint:container
php bin/console lint:yaml config
php bin/console lint:twig templates
php vendor/bin/phpunit
```

Si votre déploiement met les assets en cache ou les compile, republier les assets avec votre procédure habituelle. Faire un rechargement forcé du navigateur pour le CSS et le favicon.

## Import CSV

- Ouvrir **Références → rubrique → Importer un fichier CSV**.
- Télécharger le modèle correspondant. Il contient les noms des colonnes attendues ; les données sont à ajouter sous la première ligne.
- Choisir l’organisation propriétaire autorisée, le fichier et le mode.
- Séparateurs reconnus : point-virgule, virgule ou tabulation. UTF-8 recommandé ; les fichiers Windows-1252 sont convertis. UTF-16 est refusé.
- Maximum 5 Mo, 2 000 enregistrements et 500 caractères par cellule. Les lignes entièrement vides sont ignorées. Les colonnes inconnues/répétées et nombres de cellules incorrects sont refusés.
- Les dates utilisent `AAAA-MM-JJ`. Booléens : `oui/non`, `yes/no`, `true/false` ou `1/0`. Une cellule vide signifie « non » pour un booléen. Les décimales avec point ou virgule sont reconnues ; utiliser des guillemets lorsque la virgule est aussi le séparateur.
- Les relations utilisent le code, numéro, nom ou marteau de la donnée liée, dans le périmètre accessible. Une correspondance ambiguë est refusée. Les données liées doivent exister avant la ligne à importer : par exemple importer les directions régionales avant les directions départementales, puis les cantonnements et postes.
- Logos et photos ne s’importent pas en CSV : utiliser le formulaire avec fichier image.
- Mode **Créer seulement** : tout doublon est refusé.
- Mode **Créer et mettre à jour** : rapprochement par `code` si présent dans le référentiel, sinon `number`, sinon `name`, dans l’organisation sélectionnée. Un changement de clé crée une autre donnée ; il ne renomme pas automatiquement la donnée existante.
- En mise à jour, les colonnes absentes préservent les valeurs existantes. Une colonne présente avec cellule vide efface sa valeur si le champ est facultatif. Une création exige toutes les valeurs obligatoires.
- L’import est transactionnel : une ligne invalide annule toutes les créations/mises à jour du fichier. L’écran donne le numéro de l’enregistrement fautif ; une cellule multiligne peut occuper plusieurs lignes physiques.
- Les créations/mises à jour passent par les mêmes contrôles métier et de périmètre que le formulaire. Un résumé est journalisé.
- Les reprises de forêt et derniers numéros d’arbres s’appliquent à l’exercice sélectionné ; les données maîtres de référence restent communes aux exercices.

Exemples : voir `docs/exemples-csv`. Ils ne sont jamais chargés automatiquement en base. Adaptez les noms et codes avant utilisation.

## Vérifications à réaliser sur votre serveur

- Import valide, en-tête invalide, doublon, champ manquant, relation ambiguë et annulation complète lorsqu’une dernière ligne est invalide.
- Mise à jour partielle : champs absents conservés ; champ facultatif vide effacé.
- Accès direct à l’import sans droit d’écriture ou avec une organisation étrangère : refus.
- Repère actif sur références, sous-rubrique, groupes, permissions, activités et administration, pas sur Tableau de bord lorsque celui-ci n’est pas actif.
- Palette et exercice : ouverture au clic/clavier, choix de thème, bascule autorisée sans déconnexion, bascule falsifiée ou expirée refusée.
- Contrastes et menus sur mobile, thème clair et Nuit ; favicon après rechargement.

La révision est vérifiée statiquement et par aperçus. PHP/Symfony/PostgreSQL ne sont pas disponibles ici ; les tests PHPUnit et l’import réel restent à exécuter sur votre copie de serveur.
