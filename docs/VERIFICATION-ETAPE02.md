# Rapport historique

Le rapport courant est **VERIFICATION-INTERFACE.md**.

# Vérification — Étape 02

## Effectué dans l’environnement de préparation
- Analyse grammaticale de 46 fichiers PHP (aucune erreur détectée). Il ne s’agit pas d’une exécution PHP.
- Validation des YAML contre le schéma Symfony fourni dans le projet.
- Analyse grammaticale PostgreSQL de 42 instructions de migrations, sans exécution sur une base.
- Première et deuxième migrations conservées à l’identique.
- Vérification des références de routes, des inclusions Twig, des fichiers statiques, des 11 opérateurs et de l’usage des UUID dans les nouvelles entités.
- Tests de politique du mot de passe et d’héritage des permissions ajoutés/adaptés. Relecture des contrôles de propriété, des plafonds de délégation et des POST CSRF. Recontrôle des droits d’écriture sous verrou transactionnel.
- Rendus statiques : menus, groupes, permissions, responsables, sous-groupes et impression, avec variantes mobiles pour menus et permissions. Aucun débordement horizontal de page à 390/1440 pixels ; la matrice mobile défile dans son conteneur.
- Revue visuelle des rendus ; ajout d’une indication de défilement mobile et correction de l’aperçu responsable pour ne pas afficher l’administration Super Admin.

Les aperçus utilisent exclusivement des comptes et structures de démonstration, pas des données réelles ni des comptes installés. Ils sont produits à partir d’un rendu statique équivalent des templates, pas par une requête Symfony.

## Non exécuté ici
PHP, Composer et PostgreSQL n’étant pas disponibles, les migrations, la compilation Symfony/Twig, les tests PHPUnit, le hachage Sodium réel, le SMTP et la recette d’authentification ne sont pas exécutés. Ne pas considérer cette archive comme validée en production. Voir ETAPE-02-ADMINISTRATION.md pour la recette.
