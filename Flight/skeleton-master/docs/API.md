# API ElectroBoutique

Base URL de développement : `http://localhost:8000`. Les réponses sont du JSON (`Content-Type: application/json`). Les routes `/api/v1` sont publiques et dépréciées ; ne les exposez pas à des données sensibles sans contrôle d'accès. La réponse v1 reflète encore les colonnes brutes de `commandes`, dont `cle_soumission` : sa projection publique reste à sécuriser.

## Versions disponibles

`GET /api` décrit les versions et leur état.

```bash
curl -i http://localhost:8000/api
```

Réponse indicative :

```json
{"data":[{"version":"v1","state":"deprecated","url":"/api/v1/commandes","sunset":"2027-06-30"},{"version":"v2","state":"stable","url":"/api/v2/commandes","sunset":null}]}
```

## API v1 — dépréciée

Toutes les réponses sous `/api/v1` portent `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT`, `Link: </api/v2/commandes>; rel="successor-version"` et `X-API-Version: 1`.

| Verbe et route | Description | Réponses |
|---|---|---|
| `GET /api/v1/commandes` | Liste les colonnes brutes des commandes, par identifiant. | `200`, `404` |
| `GET /api/v1/commandes/{id}` | Renvoie une commande. | `200`, `404` |
| `POST /api/v1/commandes` | Crée une commande. Champs obligatoires : `numero`, `client_id`, `statut_id`. | `201` avec `Location`, `400` |
| `PUT /api/v1/commandes/{id}` | Modifie les champs autorisés de la commande. | `200`, `400`, `404` |
| `DELETE /api/v1/commandes/{id}` | Supprime une commande sans lignes ni historique associés. | `204`, `404` |

```bash
curl -i http://localhost:8000/api/v1/commandes
curl -i http://localhost:8000/api/v1/commandes/1
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -d '{"numero":"CMD-API-001","client_id":1,"statut_id":1}'
curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H 'Content-Type: application/json' -d '{"notes":"Commande mise à jour"}'
curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
```

Une création renvoie `201`, un en-tête `Location: /api/v1/commandes/{id}` et l'objet créé. Les erreurs de validation sont de la forme `{"erreur":"message"}`. Une ressource absente renvoie `404` et `{"error":"order_not_found"}`. Une suppression réussie n'a pas de corps.

## API v2 — stable

`GET /api/v2/commandes?page=1&limite=10&statut=En%20attente` renvoie une enveloppe paginée. `page` et `limite` sont des entiers positifs ; le filtre de statut est facultatif.

```bash
curl -i 'http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=En%20attente'
```

```json
{"data":[{"id":1,"client":"Prénom Nom","montant":{"valeur":15000,"devise":"MGA"},"statut":"En attente","date_commande":"2026-12-15"}],"meta":{"page":1,"limite":5,"total":1}}
```

Les erreurs de paramètres renvoient `400` avec le détail des champs :

```json
{"erreur":{"code":"VALIDATION","message":"Les paramètres de la requête sont invalides.","champs":{"page":"La page doit être un entier positif."}}}
```

La réponse v2 inclut `X-API-Version: 2`.

## Négociation par `Accept`

La route de liste `/api/commandes` sélectionne la version selon l'en-tête. Sans type v2, elle conserve la v1 dépréciée ; avec le type média v2, elle renvoie le format v2.

```bash
curl -i -H 'Accept: application/vnd.electroboutique.v2+json' http://localhost:8000/api/commandes
```

## Différences de contrat

| Élément | v1 | v2 |
|---|---|---|
| Liste | Tableau JSON brut | `{ "data": [...], "meta": {...} }` |
| Date | `date_commande` (nom de colonne brut) | `date_commande` au format `AAAA-MM-JJ` |
| Montant | Colonnes brutes de la table, sans total de lignes calculé | Objet `{ "valeur": nombre, "devise": "MGA" }` |
| Pagination et filtre | Aucun | `page`, `limite`, `statut` |
| Erreur de validation | `{ "erreur": "message" }` pour les erreurs de validation | Objet `erreur` avec `code`, `message` et `champs` |
| Écriture | GET, POST, PUT, DELETE | Liste uniquement |

## Dépréciation et migration

La dépréciation de v1 est annoncée par les en-têtes dès maintenant. La date de retrait prévue (`Sunset`) est le **30 juin 2027**. La route de liste v2 est stable ; les opérations d'écriture v2 et le détail v2 ne sont pas encore implémentés.

Migration en cinq étapes :

1. Lire `data` au lieu du tableau racine et exploiter `meta` pour la pagination.
2. Lire `date_commande` au format ISO `AAAA-MM-JJ`.
3. Lire le montant dans `montant.valeur` et sa monnaie dans `montant.devise`.
4. Envoyer `page`, `limite` et, au besoin, `statut` dans la requête.
5. Adapter l'affichage des erreurs au nouvel objet `erreur` avant le retrait prévu.
