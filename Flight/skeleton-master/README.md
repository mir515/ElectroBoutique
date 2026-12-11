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

Un compte Utilisateur peut être créé depuis la page **Inscription**. La réinitialisation du mot de passe par e-mail est différée et n’est pas disponible pour le moment.

## Base de données

- `sql/schema.sql` décrit les tables et leurs relations.
- `sql/seed.sql` contient les rôles, statuts et données de démonstration.
- `migrations/` contient les évolutions appliquées par `php runway migrate`.

Les mots de passe sont enregistrés sous forme hachée. Les suppressions normales de clients, produits et catégories passent par la corbeille ; la suppression définitive est réservée à l’administrateur.
