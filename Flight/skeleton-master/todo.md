# Todo de codage — ElectroBoutique


## Ordre de réalisation

1. **Mir** commence les routes, l’authentification et les rôles.
2. **Itiela** commence les catégories et les produits en parallèle.
3. **Mir** poursuit avec la gestion des clients.
4. **Itiela** commence les commandes dès que les clients et le catalogue sont disponibles, puis réalise le tableau de bord, ainsi que le profil et les paramètres.


## 1. Routes et navigation

### Mir

- [x] Définir les URL de connexion, inscription, déconnexion, clients, produits, catégories, commandes, dashboard et profil dans `app/config/routes.php`.
- [x] Créer une page d’accueil ElectroBoutique qui oriente l’utilisateur vers les fonctions autorisées selon son rôle.
- [x] Créer une navigation principale cohérente et indiquer la page active.
- [x] Ajouter les pages 404 pour une URL inconnue et les identifiants inexistants.
- [x] Vérifier que chaque écran métier possède une URL directe et que le rafraîchissement de la page conserve l’écran demandé.
- [x] Retirer de la navigation les liens de démonstration `posts` qui ne font pas partie de la boutique.

## 2. Inscription, connexion et gestion des rôles

### Mir

- [x] Créer l’inscription avec prénom, nom, e-mail et mot de passe ; valider les champs côté serveur et afficher les erreurs à côté des champs concernés.
- [x] Vérifier le format et l’unicité de l’adresse e-mail, hacher le mot de passe et ne jamais accepter un rôle fourni par le formulaire d’inscription.
- [ ] Ajouter les champs et jetons d’e-mail pour la vérification et la réinitialisation lorsque ces fonctions seront reprises.
- [x] Attribuer le rôle initial `Utilisateur` depuis le serveur ; l’inscription ne doit pas permettre de créer un gestionnaire ou un administrateur.
- [ ] Ajouter la vérification de l’adresse e-mail et empêcher l’accès aux fonctions privées avant sa validation.
- [x] Créer la connexion avec vérification du mot de passe haché et message générique en cas d’échec.
- [x] Après connexion, enregistrer dans la session `auth_user` avec au minimum `id`, `prenom` et le libellé `role`, pour alimenter la navigation ElectroBoutique.
- [x] Limiter les tentatives répétées de connexion et gérer l’expiration de session.
- [x] Créer la déconnexion et invalider la session.
- [x] Protéger les pages privées contre les visiteurs non connectés et rediriger vers la connexion avec un retour clair.
- [x] Créer un contrôle d’autorisation côté serveur pour les rôles Utilisateur, Gestionnaire et Administrateur ; contrôler chaque route et chaque action.
- [x] Interdire à un utilisateur de changer son rôle ou d’accéder aux données d’un autre en modifiant un identifiant dans l’URL.
- [x] Créer la gestion des comptes réservée à l’administrateur : liste, détail, activation/désactivation et attribution d’un rôle.
- [ ] Ajouter la réinitialisation du mot de passe par e-mail avec jeton à usage unique et durée limitée.
- [ ] Vérifier les parcours visiteur, utilisateur, gestionnaire et administrateur, y compris les tentatives d’accès direct à une route interdite.

## 3. Catégories et catalogue de produits

### Itiela

- [x] Créer les opérations de création, liste, détail, modification et suppression des catégories.
- [x] Créer la liste des produits avec pagination côté serveur, recherche, tri et filtres par catégorie et niveau de stock.
- [x] Conserver les filtres et la page courante lorsqu’on revient d’une fiche produit à la liste.
- [x] Créer la fiche détaillée d’un produit avec sa catégorie, sa référence, son prix et son stock ; répondre proprement si le produit n’existe pas.
- [x] Créer les formulaires d’ajout et de modification d’un produit avec validation serveur : référence unique, prix positif ou nul, quantité et seuil valides, catégorie existante.
- [x] Conserver les valeurs saisies après une erreur et afficher une erreur précise près du champ concerné.
- [x] Empêcher les doubles soumissions des formulaires et afficher un retour clair après enregistrement.
- [x] Ajouter une confirmation avant la suppression d’une catégorie ou d’un produit.
- [x] Préserver les informations du produit déjà enregistrées dans une commande si le produit est retiré du catalogue.
- [x] Afficher un état vide lorsque le catalogue n’a aucun produit et un message lorsque la recherche ne donne aucun résultat.
- [x] Signaler les produits en rupture ou sous le seuil minimal de stock.
- [x] Restreindre la création, la modification et la suppression aux rôles autorisés, avec vérification côté serveur.

## 4. Gestion des clients

### Mir

- [x] Créer la liste des clients avec pagination côté serveur, recherche, tri et filtres.
- [x] Conserver les filtres et la page courante lorsqu’on revient d’une fiche client.
- [x] Créer la fiche détaillée du client avec ses commandes ; répondre proprement si le client n’existe pas.
- [x] Créer les formulaires d’ajout et de modification avec validation côté serveur des coordonnées.
- [x] Conserver les valeurs saisies après une erreur et afficher des messages précis près des champs concernés.
- [x] Empêcher les doubles soumissions et afficher un retour clair après l’enregistrement.
- [x] Ajouter une confirmation avant la suppression.
- [x] Empêcher la suppression d’un client qui possède des commandes, afin de préserver l’historique.
- [x] Afficher les états liste vide et recherche sans résultat.
- [x] Restreindre chaque action selon les rôles et vérifier les droits côté serveur.

## 5. Commandes et lignes de commande

### Itiela

**À commencer dès que les listes de clients et de produits permettent de sélectionner leurs données.**

- [x] Créer une commande pour un client avec une ou plusieurs lignes de produits.
- [x] Valider côté serveur le client, les produits, les quantités et le stock avant d’enregistrer.
- [x] Enregistrer dans chaque ligne le nom, la référence et le prix du produit au moment de la commande afin de préserver l’historique.
- [x] Calculer les montants côté serveur et afficher un total cohérent dans la liste et le détail.
- [x] Créer la liste des commandes avec pagination côté serveur, recherche, tri et filtres par client, statut et période.
- [x] Conserver les filtres et la page courante lors du retour depuis une commande.
- [x] Créer le détail d’une commande avec le client, les lignes, le total, la date et le statut.
- [x] Répondre proprement si une commande n’existe pas.
- [x] Utiliser les statuts de la table `statuts_commande` et ne proposer que les transitions autorisées.
- [x] Permettre aux rôles autorisés de modifier le statut et appliquer les règles de stock définies.
- [x] Ajouter une confirmation avant l’annulation ou la suppression et préserver l’historique des ventes.
- [x] Afficher les états liste vide, recherche sans résultat, chargement, succès et erreur.
- [x] Vérifier côté serveur les droits sur la consultation, la création, la modification et l’annulation.

## 6. Tableau de bord

### Itiela

**À terminer après la création des commandes et des produits.**

- [ ] Afficher un nombre limité d’indicateurs utiles : commandes, ventes et produits sous le seuil de stock.
- [ ] Permettre de choisir une période et afficher clairement la période utilisée.
- [ ] Ajouter un graphique adapté aux données de vente.
- [ ] Ajouter des raccourcis vers les commandes à traiter et les produits à réapprovisionner.
- [ ] Utiliser les mêmes règles de calcul que les listes et les fiches de commande.
- [ ] Restreindre le tableau de bord aux rôles autorisés et gérer le cas où aucune donnée n’est disponible.

## 7. Profil et paramètres

### Itiela

- [ ] Créer la page profil de l’utilisateur connecté.
- [ ] Permettre la modification des informations personnelles avec validation serveur.
- [ ] Permettre le changement du mot de passe après vérification de l’ancien.
- [ ] Ne jamais permettre la modification du rôle depuis le profil.
- [ ] Si des préférences sont proposées, les enregistrer pour qu’elles persistent après déconnexion.
- [ ] Afficher les retours de succès et d’erreur, conserver les saisies valides et protéger la page contre l’accès d’un autre utilisateur.

## 8. Retours et sécurité dans tous les modules

### Mir

- [ ] Fournir des messages de succès et d’erreur compréhensibles sur inscription, connexion et clients.
- [ ] Afficher les erreurs techniques dans les journaux en développement sans les exposer aux utilisateurs.
- [ ] Vérifier que les formulaires ne signalent pas un état uniquement par la couleur et que les messages restent lisibles.

### Itiela

- [ ] Fournir les états chargement, succès, erreur et liste vide sur le catalogue, les commandes, le tableau de bord et le profil.
- [ ] Utiliser des requêtes préparées et échapper les données affichées dans les vues PHP.
- [ ] Vérifier que les erreurs de validation ne font pas perdre les données saisies dans les formulaires produits, commandes et profil.

## 9. Vérifications de chaque responsable

### Mir

- [ ] Vérifier inscription, vérification d’e-mail, connexion, déconnexion et réinitialisation du mot de passe.
- [ ] Vérifier les rôles sur les pages et actions, y compris en saisissant directement les URL.
- [ ] Vérifier les listes, formulaires, détails et suppressions de clients.

### Itiela

- [ ] Vérifier les listes, formulaires, détails et suppressions de catégories et produits.
- [ ] Vérifier stocks, filtres, pagination et tri du catalogue.
- [ ] Vérifier la création, le détail, les statuts, le total et l’annulation des commandes.
- [ ] Vérifier les indicateurs du tableau de bord avec les données réelles de la base.
- [ ] Vérifier le profil, la validation de l’ancien mot de passe et la protection des données personnelles.

### Vérification finale — attribuée à Mir

- [ ] Lancer les tests PHPUnit et PHPStan disponibles dans le squelette après intégration et corriger les erreurs.
- [ ] Vérifier le parcours demandé : connexion, création d’un client, commande, filtre de liste, action interdite, suppression confirmée et tableau de bord.
- [ ] Vérifier les cas d’erreur : champs invalides, identifiant inexistant, liste vide, recherche sans résultat et stock insuffisant.
- [ ] Vérifier qu’aucun mot de passe n’est stocké en clair et qu’aucune donnée sensible n’est affichée à un rôle non autorisé.

## 10. Fonctions avancées du cahier des charges

À réaliser après les fonctions principales, chacune par son responsable, et à signaler comme non résolue si elle n’est pas terminée.

- [ ] Journal des actions d’administration — Mir.
- [ ] Historique détaillé des commandes — Itiela.
- [ ] Corbeille et restauration — Itiela.
