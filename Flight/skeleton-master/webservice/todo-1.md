# Todo — TP Webservices REST avec versions

Répartition selon les parties 0 à 10 de `TP-Webservice-Versions.md` et le tableau de `Suivi-TP-Webservice.md`. Chaque partie comporte des tâches pour ETU 1 et ETU 2 ; terminez les deux attributions avant de passer à la suivante.

## Règle de livraison pour chaque partie

1. Terminer les tâches des deux binômes et effectuer les vérifications prévues.
2. Créer **un commit de livraison pour la partie** avec le message indiqué sous sa liste.
3. Relever son hash court avec `git rev-parse --short HEAD`.
4. Reporter dans la ligne correspondante de `Suivi-TP-Webservice.md` le statut, le temps réellement passé et le hash du commit. Ne pas inventer de durée ou de hash.
5. Garder les mises à jour du suivi dans le prochain commit de livraison. À la fin, enregistrer les dernières mises à jour dans `docs: finaliser le suivi du TP`.

Le hash inscrit dans le tableau désigne le commit qui livre le travail de la partie. Pour la partie 10, facultative, indiquer dans le suivi si elle n’a pas été réalisée.

## Partie 0 — Préparation

**ETU 2**

- [x] Vérifier que l’application et la page web `/commandes` fonctionnent ; noter leur comportement de départ.
- [x] Relever les champs et statuts de commande utilisés par le projet.

**Constat du contrôle initial :** `/connexion` s’affiche, mais `/commandes` renvoie une erreur `500` après connexion. La base locale `database.sqlite` ne contient pas la colonne `date_echeance`, pourtant référencée par le code de la page et présente dans `sql/schema.sql`. La vérification de la page reste donc à faire après mise à niveau de la base. La base locale n’a pas été réinitialisée afin de préserver ses données.

Dans `sql/schema.sql`, `commandes` contient `id`, `numero`, `client_id`, `utilisateur_id`, `statut_id`, `date_commande`, `notes`, `date_creation`, `cle_soumission` et `date_echeance`. `lignes_commande` contient `id`, `commande_id`, `produit_id`, `reference_produit`, `nom_produit`, `quantite`, `prix_unitaire` et `date_creation`. Les statuts définis dans `sql/seed.sql` sont `En attente`, `Confirmée`, `Expédiée`, `Terminée` et `Annulée`. La base locale contient actuellement zéro commande et ces cinq statuts.

**ETU 1**

- [ ] Créer la branche `etape-1-webservice` et poser le tag `v0` sur l’état initial.
- [ ] Vérifier l’accès à l’application avec `curl` ou Postman.

**Après ces tâches :** renseigner la ligne `0 — Préparation` du suivi après le commit.

**Commit :** `chore: préparer le TP webservice`

## Partie 1 — Isoler le modèle

**ETU 1**

- [ ] Regrouper dans le modèle partagé les opérations SQLite de lecture, recherche, création, modification et suppression des commandes.
- [ ] Faire appeler le modèle par les pages web concernées.

**ETU 2**

- [ ] Vérifier les méthodes et les champs du modèle par rapport au schéma et aux pages existantes.
- [ ] Vérifier que les pages web fonctionnent comme avant et qu’aucun SQL ne se trouve dans les routes ou les vues.

**Après ces tâches :** renseigner la ligne `1 — Isoler le modèle` du suivi après le commit.

**Commit :** `refactor: isoler le modèle commande`

## Partie 2 — Première route API v1

**ETU 1**

- [ ] Créer `GET /api/v1/commandes` et `GET /api/v1/commandes/{id}` dans le contrôleur et les routes API.
- [ ] Retourner les données du modèle au format brut de la v1.

**ETU 2**

- [ ] Vérifier avec `curl` la liste et une commande existante.
- [ ] Contrôler le statut `200`, le type `application/json` et la validité du JSON.
- [ ] Répondre dans le suivi aux questions sur la table vide et les différences avec la page HTML.

**Après ces tâches :** ajouter la preuve `curl` et renseigner la ligne `2 — Première route API v1` du suivi après le commit.

**Commit :** `feat(api): ajouter les lectures de la v1`

## Partie 3 — Codes HTTP et erreurs JSON

**ETU 1**

- [ ] Créer `api/Reponse.php` pour uniformiser les réponses et erreurs JSON.
- [ ] Renvoyer `404` et un corps JSON si une commande demandée n’existe pas.

**ETU 2**

- [ ] Faire renvoyer du JSON pour les URL inconnues sous `/api`, sans changer la page 404 HTML du site.
- [ ] Vérifier avec `curl` la commande absente et une route API inconnue, avec leur code et leur corps.

**Après ces tâches :** ajouter la preuve `curl` et renseigner la ligne `3 — Codes HTTP et erreurs JSON` du suivi après le commit.

**Commit :** `feat(api): uniformiser les erreurs JSON`

## Partie 4 — POST, PUT et DELETE

**ETU 1**

- [ ] Ajouter `POST /api/v1/commandes`, avec `201` et l’en-tête `Location` de la nouvelle ressource.
- [ ] Ajouter `PUT /api/v1/commandes/{id}`, avec `200` ou `404` selon le résultat.
- [ ] Ajouter `DELETE /api/v1/commandes/{id}`, avec `204` sans corps ou `404` si l’élément manque.

**ETU 2**

- [ ] Préparer et exécuter les appels `curl` de création, modification et suppression selon le schéma réel.
- [ ] Vérifier les codes, l’en-tête `Location` et l’absence de corps pour `204`.
- [ ] Recharger `/commandes` et confirmer que les changements apparaissent dans le site.

**Après ces tâches :** inscrire les appels et codes obtenus, puis renseigner la ligne `4 — POST, PUT, DELETE` du suivi après le commit.

**Commit :** `feat(api): ajouter les écritures de la v1`

## Partie 5 — Validation et format d’erreur v1

**ETU 1**

- [ ] Ajouter au modèle la méthode de validation commune pour le client, le montant, le statut et la date.
- [ ] Utiliser cette validation dans l’API et le formulaire web.

**ETU 2**

- [ ] Renvoyer les erreurs v1 au format `{ "erreur": "..." }` avec le code `400`.
- [ ] Tester des données invalides avec `curl` et vérifier la réponse JSON.
- [ ] Vérifier que la règle de validation est définie une seule fois dans le modèle.

**Après ces tâches :** ajouter la preuve `curl` et renseigner la ligne `5 — Validation et format d’erreur v1` du suivi après le commit.

**Commit :** `feat(api): partager la validation des commandes`

## Partie 6 — Pourquoi versionner ?

**ETU 1**

- [ ] Classer les changements 1 à 3 de l’exercice comme compatibles ou cassants et justifier chaque réponse.

**ETU 2**

- [ ] Classer les changements 4 à 6 et justifier chaque réponse.
- [ ] Vérifier que les six justifications suivent la définition de compatibilité du sujet.

**Après ces tâches :** compléter le tableau de l’exercice dans le suivi et renseigner sa ligne `6 — Pourquoi versionner ?` après le commit.

**Commit :** `docs: répondre à l’exercice sur le versionnement`

## Partie 7 — Version 2

**ETU 1**

- [ ] Étendre la liste du modèle avec statut, limite et décalage facultatifs, et ajouter le comptage filtré.
- [ ] Créer le présentateur v1 sans changer le format de ses réponses.
- [ ] Écrire ou compléter `tests/v1.sh` avec au moins six appels et enregistrer les réponses de référence avant les changements v2.
- [ ] Répondre aux questions de réflexion de la partie dans le suivi.

**ETU 2**

- [ ] Créer le présentateur v2 : enveloppe `data`/`meta`, champ `date_commande` et montant `{ "valeur": ..., "devise": "MGA" }`.
- [ ] Créer les routes et contrôleurs v2 avec pagination, filtre par statut et erreurs détaillées par champ.
- [ ] Écrire `tests/v2.sh` pour la pagination, les filtres, les erreurs et les opérations prévues.

**Après ces tâches :** ajouter les preuves `curl`, réponses aux questions et résultats de non-régression ; renseigner la ligne `7 — Version 2` après le commit.

**Commit :** `feat(api): ajouter la version 2`

## Partie 8 — Dépréciation de la v1

**ETU 1**

- [ ] Créer `api/DeprecationMiddleware.php` et l’appliquer uniquement aux routes v1.
- [ ] Ajouter les en-têtes `Deprecation`, `Sunset` et `Link` demandés.

**ETU 2**

- [ ] Vérifier avec `curl` la présence des en-têtes sur la v1.
- [ ] Vérifier que `/api/v9/commandes` renvoie un `404` JSON.
- [ ] Relancer le test v1 et comparer les corps des réponses.

**Après ces tâches :** ajouter la preuve des en-têtes et renseigner la ligne `8 — Dépréciation de la v1` du suivi après le commit.

**Commit :** `feat(api): annoncer la dépréciation de la v1`

## Partie 9 — Documentation

**ETU 1**

- [ ] Vérifier les routes, verbes, paramètres et codes HTTP réels des deux versions.
- [ ] Confirmer les différences v1/v2 et les dates de dépréciation et de retrait retenues.

**ETU 2**

- [ ] Rédiger `docs/API.md` avec les routes, descriptions et codes de réponse.
- [ ] Ajouter un exemple `curl` et sa réponse pour chaque route, les différences entre versions et le calendrier.
- [ ] Ajouter un conseil de migration v1 vers v2 en cinq lignes maximum.
- [ ] Vérifier que la documentation suffit à une personne extérieure pour utiliser l’API.

**Après ces tâches :** renseigner la ligne `9 — Documentation` du suivi après le commit.

**Commit :** `docs(api): documenter les versions de l’API`

## Partie 10 — Facultatif

**ETU 1**

- [ ] Choisir et réaliser une amélioration facultative du sujet : `GET /api`, en-tête `X-API-Version`, négociation `Accept`, test automatisé complémentaire ou documentation OpenAPI.

**ETU 2**

- [ ] Vérifier l’amélioration choisie avec un test ou une requête reproductible.
- [ ] Mettre à jour `docs/API.md` si l’amélioration change l’usage de l’API.

**Après ces tâches :** renseigner la ligne `10 — Facultatif` après le commit, ou préciser dans le suivi que la partie n’a pas été réalisée.

**Commit si réalisée :** `feat(api): ajouter une amélioration facultative`

## Remise finale

- [ ] Vérifier que chaque partie réalisée a son statut, son temps réel et le hash court du commit de livraison dans le tableau de suivi.
- [ ] Enregistrer les dernières modifications de `Suivi-TP-Webservice.md` dans `docs: finaliser le suivi du TP`.
- [ ] Vérifier `docs/API.md`, `tests/v1.sh`, `tests/v2.sh` et le suivi rempli.
- [ ] Poser le tag final `v1.0-api` et vérifier la branche et l’historique Git.
