# ElectroBoutique

ElectroBoutique est une application de boutique de matériel électrique. Les visiteurs peuvent parcourir le catalogue ; les comptes autorisés accèdent aux fonctions de gestion.

## Prérequis

- PHP 8.2 ou plus récent
- Composer
- SQLite avec l’extension PDO SQLite activée

## Installation et lancement

Ouvrir un terminal à la racine du dépôt, puis exécuter :

```bash
cd Flight/skeleton-master
composer install
test -f app/config/config.php || cp app/config/config_sample.php app/config/config.php
test -f .env || cp .env.example .env
php runway setup
composer start
```

L’application est ensuite accessible à l’adresse <http://localhost:8000>.

`php runway setup` initialise une base SQLite vide depuis `sql/schema.sql` et `sql/seed.sql`. La commande refuse d’écraser une base déjà initialisée. Pour repartir de zéro, sauvegardez puis supprimez `database.sqlite`, et relancez `php runway setup`.

## Comptes et rôles

- **Visiteur** : consulte la vitrine et le catalogue public.
- **Utilisateur** : possède un compte et consulte ses propres commandes.
- **Gestionnaire** : gère les clients, produits, catégories et commandes.
- **Administrateur** : dispose aussi de la gestion des comptes et de la corbeille.

Comptes de démonstration réservés à une base locale : **admin / admin** (Administrateur) et **gestionnaire / Gestionnaire123!** (Gestionnaire). Ils sont créés par `php runway setup` depuis `sql/seed.sql` ; changez ou supprimez ces comptes avant tout déploiement.

Un compte Utilisateur peut être créé depuis la page **Inscription**. Les comptes nouvellement créés doivent vérifier leur adresse e-mail avant de consulter les commandes ou d’utiliser les fonctions privées ; le profil, le renvoi du lien et la déconnexion restent accessibles. Le lien expire au bout de 24 heures. Changer l’adresse dans le profil ne remplace pas l’adresse actuelle avant la confirmation de la nouvelle. Les comptes de démonstration du seed sont considérés comme vérifiés.

La page **Mot de passe oublié** permet de demander un lien de réinitialisation : il expire au bout de 30 minutes, ne peut être utilisé qu’une fois et le nouveau mot de passe doit faire au moins 12 caractères. Les demandes sont limitées à une toutes les 60 secondes, avec un maximum de 3 par adresse et par heure et de 10 par adresse IP et par heure. La réponse affichée est la même qu’un compte existe ou non.

### Envoi local simulé des liens de sécurité

Aucun serveur de messagerie n’est configuré. En environnement `development`, avec `APP_DEBUG=true`, les liens de vérification et de réinitialisation sont inscrits dans `app/log/email-links.log`. Ouvrez ce fichier et utilisez le lien sur l’origine locale de l’application (par exemple `http://localhost:8000`). Le fichier contient des jetons de sécurité : il est ignoré par Git, créé avec des permissions privées et situé hors du dossier public. Supprimez-le après vos essais. L’envoi simulé est désactivé hors des environnements locaux ; configurez un véritable service d’e-mail avant de proposer ces fonctions en production.

### Démonstration du jalon sécurité

1. **Réinitialisation** : depuis « Mot de passe oublié », demander un lien pour un compte existant, ouvrir `app/log/email-links.log`, puis utiliser le lien local. La demande affiche la même réponse pour une adresse connue ou inconnue. Après validation, `security.password_reset` apparaît dans le journal.
2. **Vérification d’e-mail** : créer un compte, constater que le profil indique l’adresse non vérifiée et que les commandes sont bloquées, puis ouvrir le lien `verification` du fichier de simulation et confirmer. Après connexion, `security.email_verified` apparaît dans le journal. Pour vérifier un changement d’adresse, saisir la nouvelle adresse dans le profil : l’ancienne reste active jusqu’à confirmation.
3. **Journal** : ouvrir `/admin/journal` avec le compte administrateur local (`admin` / `admin`). Les événements de sécurité sont paginés et filtrables. Un compte non administrateur reçoit une réponse 403. Les tests automatisés couvrent ce refus et l’interdiction faite à un utilisateur de gérer les statuts.

Pour vérifier les accès directs, saisir `/clients` puis `/commandes/nouvelle` avec un visiteur et un compte Utilisateur : ils ne doivent pas accéder à la gestion. Ouvrir ensuite `/admin/journal` avec un compte Gestionnaire puis Administrateur : seul l’administrateur y accède. `/profil/preferences` est réservé aux comptes connectés.

Pour exécuter les contrôles automatisés : `composer test`. Ils utilisent une base SQLite en mémoire et n’envoient aucun e-mail réel.

## Base de données

- `sql/schema.sql` décrit les tables et leurs relations.
- `sql/seed.sql` contient les rôles, statuts et données de démonstration.
- `sql/schema.sql` est le schéma complet de référence et `sql/seed.sql` fournit les rôles, comptes et données de démonstration.

Les mots de passe sont enregistrés sous forme hachée. Les suppressions normales de clients, produits et catégories passent par la corbeille. Les éléments sont conservés au moins 90 jours ; après ce délai, un administrateur peut les supprimer définitivement depuis la corbeille. Aucune purge automatique n'est activée.
