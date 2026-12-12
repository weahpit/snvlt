# Vérification du correctif interface

## Réalisé
- Analyse grammaticale de 55 fichiers PHP, sans erreur détectée : ce n’est pas une exécution PHP.
- Configurations YAML validées contre le schéma fourni.
- 45 instructions SQL de migrations analysées selon la grammaire PostgreSQL ; trois migrations historiques inchangées.
- Vérification des références de routes, inclusions Twig et fichiers statiques.
- Vérification de la suppression de ext-sodium et de la configuration du hasher Sodium.
- Vérification de l’absence de choix 2FA dans le template et le traitement du login. Préférence utilisateur conservée.
- Palette uniquement dans l’en-tête des pages connectées ; suppression de l’ancien panneau du dashboard.
- Vérification indépendante Python du vecteur PBKDF2 inclus dans les tests, format du hash, longueur du sel et de la clé. Ce n’est pas une exécution du hasher PHP.
- Aperçus statiques login desktop/mobile, image personnalisée, dashboard desktop/mobile, options desktop/mobile et sécurité du compte. Revue visuelle sans défaut bloquant ; aucune largeur de page dépassant 390/1440 px.
- Contrôle navigateur de la présence des huit boutons de thème et de leur position au-dessus du contenu principal.

## Non réalisé ici
PHP, Composer et PostgreSQL ne sont pas disponibles : résolution réelle des dépendances, compilation du conteneur Symfony, tests PHPUnit, hachage PHP, migrations en base, upload réel et SMTP sont à valider sur votre installation Windows. La présence d’un aperçu ne prouve pas une requête Symfony authentifiée ni un téléversement réussi.

Lire CORRECTIF-INTERFACE-SANS-SODIUM.md pour la procédure et les limites des anciens hashes Argon2.
