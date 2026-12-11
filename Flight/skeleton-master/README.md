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
php runway migrate
composer start
```

L’application est ensuite accessible à l’adresse <http://localhost:8000>.

Les migrations créent et mettent à jour la base SQLite. Pour repartir d’une base vide, supprimer le fichier `database.sqlite`, puis relancer `php runway migrate`.

## Comptes et rôles

- **Visiteur** : consulte la vitrine et le catalogue public.
- **Utilisateur** : possède un compte et consulte ses propres commandes.
- **Gestionnaire** : gère les clients, produits, catégories et commandes.
- **Administrateur** : dispose aussi de la gestion des comptes et de la corbeille.

Compte administrateur de démonstration : **admin / admin**. Il est réservé à une base locale de démonstration ; changez son mot de passe avant tout déploiement.

Un compte Utilisateur peut être créé depuis la page **Inscription**. Les comptes nouvellement créés doivent vérifier leur adresse e-mail avant de consulter les commandes ou d’utiliser les fonctions privées ; le profil, le renvoi du lien et la déconnexion restent accessibles. Le lien expire au bout de 24 heures. Changer l’adresse dans le profil ne remplace pas l’adresse actuelle avant la confirmation de la nouvelle. Les comptes présents avant cette fonctionnalité sont considérés comme vérifiés par la migration.

La page **Mot de passe oublié** permet de demander un lien de réinitialisation : il expire au bout de 30 minutes, ne peut être utilisé qu’une fois et le nouveau mot de passe doit faire au moins 12 caractères. Les demandes sont limitées à une toutes les 60 secondes, avec un maximum de 3 par adresse et par heure et de 10 par adresse IP et par heure. La réponse affichée est la même qu’un compte existe ou non.

### Envoi local simulé des liens de sécurité

Aucun serveur de messagerie n’est configuré. En environnement `development`, avec `APP_DEBUG=true`, les liens de vérification et de réinitialisation sont inscrits dans `app/log/email-links.log`. Ouvrez ce fichier et utilisez le lien sur l’origine locale de l’application (par exemple `http://localhost:8000`). Le fichier contient des jetons de sécurité : il est ignoré par Git, créé avec des permissions privées et situé hors du dossier public. Supprimez-le après vos essais. L’envoi simulé est désactivé hors des environnements locaux ; configurez un véritable service d’e-mail avant de proposer ces fonctions en production.

## Base de données

- `sql/schema.sql` décrit les tables et leurs relations.
- `sql/seed.sql` contient les rôles, statuts et données de démonstration.
- `migrations/` contient les évolutions appliquées par `php runway migrate`.

Les mots de passe sont enregistrés sous forme hachée. Les suppressions normales de clients, produits et catégories passent par la corbeille ; la suppression définitive est réservée à l’administrateur.
