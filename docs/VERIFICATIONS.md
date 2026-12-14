> Révision actuelle : MISE-A-JOUR-INSCRIPTION-MENUS-V4.md et V4-VERIFICATION.json. Le contenu ci-dessous décrit la version précédente.

> Version actuelle : ARCHITECTURE-CLIENT-API-V3.md et CLIENT-API-VERIFICATION.json. Le document ci-dessous décrit un lot antérieur.

> Révision actuelle : lire MISE-A-JOUR-MENU-V2.md et INTERFACE-V2-VERIFICATION.json. Les limites ci-dessous sur les choix natifs, script-src none et le contraste sont historiques et remplacées par V2.

# Vérifications — Options système et interface SM

- **82 fichiers PHP** et **42 templates Twig** analysés sans erreur par des analyseurs compatibles.
- Conservation des fichiers du lot précédent, migrations et fichiers Composer inchangés ; politique de sécurité JavaScript conservée.
- Routes littérales des templates contrôlées et absence de code actif dans le balisage généré.
- Neuf aperçus statiques ordinateur/mobile : tableau de bord, options d’apparence, organisations, utilisateurs, options système et portail. Aucun débordement global aux tailles contrôlées (390 et 1440 pixels). Le tableau utilisateurs mobile a un défilement interne pour conserver sa lisibilité.
- Contrôle structurel des champs à choix multiples, des filtres type/organisation, des six couleurs paramétrables et du graphique. Les chiffres des aperçus sont fictifs ; le code applicatif calcule ses valeurs à partir du registre autorisé.
- Module de force du mot de passe : huit cas de score testés et événement `input` testé dans un navigateur isolé, avec mise à jour du score et du message accessible. **Non activé dans les pages du projet.**
- Tests PHPUnit supplémentaires fournis pour l’apparence, les tableaux et les exceptions de normalisation ; non exécutés ici.

**Non vérifiés à l’exécution :** PHP natif, conteneur Symfony, migrations/PostgreSQL, sauvegarde des options et du logo, filtres et rôles multiples, transformation DOM des tableaux, export et impression réels. Les aperçus Twig compatibles ne constituent pas une recette fonctionnelle Symfony.

Lire `MISE-A-JOUR-OPTIONS-SYSTEME.md` : notamment limites des lots chargés, CSS contrôlé et module temps réel non activé. Les autres limites métier des lots précédents restent applicables.
