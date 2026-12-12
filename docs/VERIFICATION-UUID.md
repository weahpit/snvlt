# Rapport historique

Le rapport courant est **VERIFICATION-INTERFACE.md**.

# Rapport historique

Pour la livraison actuelle, lire **VERIFICATION-ETAPE02.md**.

# Vérification du correctif UUID

- 33 fichiers PHP analysés grammaticalement, sans erreur. Pas une exécution PHP.
- Configurations YAML validées contre le schéma fourni.
- 19 instructions SQL de migrations analysées avec une grammaire PostgreSQL ; aucune exécution sur une base réelle.
- Première migration inchangée ; nouvelle migration UUID transactionnelle.
- Suppression des anciennes signatures et opérations entières des services UUID.
- Tests UUID et absence de table ajoutés, test de code email adapté.

PHP, Composer, PostgreSQL et les tests PHPUnit ne sont pas exécutés ici. La recette sur votre installation est indispensable.

Les aperçus de connexion prêts et installation manquante ont été contrôlés visuellement. Le formulaire est absent dans le rendu « installation manquante » ; aucun débordement horizontal à 390 et 1440 pixels. Ce sont des rendus statiques, pas des requêtes Symfony exécutées.
