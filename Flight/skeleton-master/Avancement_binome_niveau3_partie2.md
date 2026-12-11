# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Nom à renseigner (compte Git : `mir515`) |
| ETU 1 (numéro étudiant du membre 1) | 3927 |
| Membre 2 (nom, prénom) | Nom à renseigner (compte Git : `kefla-yup`) |
| ETU 2 (numéro étudiant du membre 2) | 3877 |
| Contexte choisi (gargote, papeterie, autre) | Autre : boutique de matériel électrique |
| Nom du projet | ElectroBoutique |
| Adresse du dépôt Git | https://github.com/mir515/ElectroBoutique.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis (7 tests, 34 assertions)

**Points de la partie 1 encore fragiles à corriger avant de continuer :** les suppressions et purges sont journalisées, mais pas encore les restaurations. PHPStan signale également deux erreurs à corriger ou à expliquer dans le bilan.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | En cours | — |
| 2 | Alertes du tableau de bord | En cours | — |
| 3 | Préférences de l'utilisateur | À faire | — |
| 4 | Gestion de la perte de connexion | À faire | — |
| 5 | Contrôle qualité final | En cours | — |
| 6 | Jalon final du niveau 3 et démonstration | À faire | — |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 | ETU 2 |
| Restauration d'un élément | [x] | 11/12/2026 | ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [ ] | — | — |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | ETU 2 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Les commandes d'un client restent dans l'historique lorsque le client est placé dans la corbeille. Un produit ne peut être restauré qu'après sa catégorie. Une suppression définitive de client reste bloquée tant qu'une commande le référence.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Pour le moment, aucune suppression automatique n'est configurée. La durée de conservation reste à fixer ; d'ici là, la purge manuelle évite de perdre un historique par surprise.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | ETU 2 |
| Alerte de commandes en retard | [ ] | — | — |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | ETU 2 |
| Lien de chaque alerte vers la liste filtrée correspondante | [ ] | — | — |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | ETU 2 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : propre à chaque produit, dans `seuil_alerte_stock` ; une alerte apparaît quand la quantité est inférieure ou égale à ce seuil.
- Critère d'une commande en retard : à définir ; les commandes n'ont pas encore de date d'échéance.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT id, reference, nom, quantite_en_stock, seuil_alerte_stock
FROM produits
WHERE actif = 1
  AND deleted_at IS NULL
  AND quantite_en_stock <= seuil_alerte_stock;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | — | — |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | — | — |
| Activation et désactivation des notifications | [ ] | — | — |
| Préférences enregistrées côté serveur | [ ] | — | — |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | — | — |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Ces préférences ne sont pas encore présentes dans l'application. Le binôme doit choisir les libellés à traduire et les notifications à proposer avant de commencer leur intégration.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | — | — |
| Saisie du formulaire conservée après l'échec | [ ] | — | — |
| Bouton pour réessayer | [ ] | — | — |
| Détection de l'état en ligne ou hors ligne | [ ] | — | — |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | — | — |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Le parcours hors ligne n'a pas encore été testé. Les essais seront faits depuis les outils réseau du navigateur, sur la création d'une commande et d'un client.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Après une perte de réseau, le navigateur peut ne pas savoir si le serveur a reçu le formulaire. Un nouvel envoi risque donc de créer une deuxième commande. Une clé de soumission unique permettra au serveur de reconnaître et réutiliser le premier résultat.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir de `sql/schema.sql` et `sql/seed.sql` en mémoire, sans erreur (3 rôles, 3 catégories et 3 produits)
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques (7 tests, 34 assertions)

**Faiblesses connues du projet, expliquées honnêtement :** les préférences, les alertes de retard et le fonctionnement hors ligne restent à développer. La restauration n'est pas encore inscrite au journal. Les vérifications visuelles sur appareil et au clavier restent à faire ; PHPStan relève deux erreurs dans la validation des lignes de commande et l'affichage d'une date.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

Le scénario complet reste à rejouer ; les préférences et le parcours hors ligne ne sont pas encore développés.

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Routes, authentification, clients et journal. Il commence cette partie en terminant la traçabilité des restaurations ; les préférences côté serveur et la protection contre les envois en double viendront ensuite. |
| Membre 2 (ETU 2) | Catalogue, commandes et tableau de bord. Pour cette partie, il prend l'alerte de retard, l'interface des préférences et les retours hors ligne. |

---

## Bilan final du projet

**Points réussis :** les suppressions logiques et la corbeille sont en place, le stock bas est déjà signalé sur le dashboard et les scripts de base se chargent correctement.

**Difficultés principales du projet :** cette partie demande de nouveaux choix de données pour les échéances et les préférences. Le mode hors ligne devra aussi empêcher les doublons au moment d'un nouvel essai.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** les routes protègent les actions selon le rôle, les formulaires transmettent les changements au serveur et les migrations font évoluer les tables à mesure que l'application grandit.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** confirmer le critère d'une commande en retard et la durée de conservation de la corbeille.
