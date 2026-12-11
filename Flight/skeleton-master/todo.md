# Todo de codage — ElectroBoutique


## Ordre de réalisation

1. **mir515** commence les routes, l’authentification et les rôles.
2. **kefla-yup** commence les catégories et les produits en parallèle.
3. **mir515** poursuit avec la gestion des clients.
4. **kefla-yup** commence les commandes dès que les clients et le catalogue sont disponibles, puis réalise le tableau de bord, ainsi que le profil et les paramètres.


## 1. Routes et navigation

### mir515

- [x] Définir les URL de connexion, inscription, déconnexion, clients, produits, catégories, commandes, dashboard et profil dans `app/config/routes.php`.
- [x] Créer une page d’accueil ElectroBoutique qui oriente l’utilisateur vers les fonctions autorisées selon son rôle.
- [x] Créer une navigation principale cohérente et indiquer la page active.
- [x] Ajouter les pages 404 pour une URL inconnue et les identifiants inexistants.
- [x] Vérifier que chaque écran métier possède une URL directe et que le rafraîchissement de la page conserve l’écran demandé.
- [x] Retirer de la navigation les liens de démonstration `posts` qui ne font pas partie de la boutique.

## 2. Inscription, connexion et gestion des rôles

### mir515

- [x] Créer l’inscription avec prénom, nom, e-mail et mot de passe ; valider les champs côté serveur et afficher les erreurs à côté des champs concernés.
- [x] Vérifier le format et l’unicité de l’adresse e-mail, hacher le mot de passe et ne jamais accepter un rôle fourni par le formulaire d’inscription.
- [x] Prévoir une table dédiée aux futurs jetons de réinitialisation, avec empreinte, expiration et usage unique ; garder `utilisateurs` centré sur les données du compte.
- [x] Attribuer le rôle initial `Utilisateur` depuis le serveur ; l’inscription ne doit pas permettre de créer un gestionnaire ou un administrateur.
- [x] Connecter le nouvel utilisateur après l’inscription et l’orienter directement vers son profil.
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

### kefla-yup

- [x] Créer les opérations de création, liste, détail, modification et suppression des catégories.
- [x] Créer la liste des produits avec pagination côté serveur, recherche, tri et filtres par catégorie et niveau de stock.
- [x] Ajouter un déclenchement temporisé à la recherche, qui s’effectue actuellement à la soumission du formulaire.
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

### mir515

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

### kefla-yup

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
- [x] Limiter la consultation et les actions d’un utilisateur à ses propres commandes, si cette règle est exigée ; le bilan indique que le détail n’applique pas encore ce contrôle de propriété.
- [ ] Si la modification des lignes de commande est ajoutée, recalculer le total côté serveur à partir des lignes mises à jour ; les lignes ne sont actuellement pas modifiables.

## 6. Tableau de bord

### kefla-yup

- [x] Afficher un nombre limité d’indicateurs utiles : commandes, ventes et produits sous le seuil de stock.
- [x] Permettre de choisir une période et afficher clairement la période utilisée.
- [x] Ajouter un graphique adapté aux données de vente.
- [x] Ajouter des raccourcis vers les commandes à traiter et les produits à réapprovisionner.
- [x] Utiliser les mêmes règles de calcul que les listes et les fiches de commande.
- [x] Restreindre le tableau de bord aux rôles autorisés et gérer le cas où aucune donnée n’est disponible.

## 7. Profil et paramètres

### kefla-yup

- [x] Créer la page profil de l’utilisateur connecté.
- [x] Permettre la modification des informations personnelles avec validation serveur.
- [x] Permettre le changement du mot de passe après vérification de l’ancien.
- [x] Ne jamais permettre la modification du rôle depuis le profil.
- [x] Si des préférences sont proposées, les enregistrer pour qu’elles persistent après déconnexion.
- [x] Afficher les retours de succès et d’erreur, conserver les saisies valides et protéger la page contre l’accès d’un autre utilisateur.

## 8. Interface utilisateur (frontend)


### mir515 — navigation, authentification, clients et comptes

- [x] Préparer les maquettes des écrans d’authentification, d’accueil, de gestion des clients et des comptes, avec les principaux parcours et états d’écran.
- [x] Définir dans `public/css/app.css` les règles visuelles ElectroBoutique : couleurs, typographie, espacements, boutons, champs, tableaux, alertes et indicateurs de statut.
- [x] Finaliser le cadre commun des pages : navigation adaptée au rôle, page active, titre, fil d’Ariane lorsque nécessaire et pied de page cohérent.
- [x] Harmoniser les pages d’inscription et de connexion : champs lisibles, aide à la saisie, erreurs associées aux champs et retours après action.
- [x] Mettre en forme les listes, filtres, pagination, fiches et formulaires clients ; rendre les actions principales et les confirmations de suppression faciles à repérer.
- [x] Mettre en forme la liste et la fiche des comptes pour l’administrateur, en distinguant clairement rôle et état du compte.
- [x] Rendre les écrans attribués adaptés aux petits écrans, au clavier et aux lecteurs d’écran ; vérifier le contraste, le focus visible, les libellés et les tableaux défilants.

### kefla-yup — catalogue, commandes, dashboard et profil

- [x] Préparer les maquettes des écrans catégories, produits, commandes, dashboard et profil, avec les principaux parcours et états d’écran (`maquette/kefla-yup-ecrans.html`).
- [x] Harmoniser les pages catégories et produits : liste, recherche, filtres, pagination, détail, formulaires et confirmation de suppression.
- [x] Harmoniser les pages de commandes : liste filtrable, création, détail, changement de statut et confirmation d’annulation ; rendre les lignes et le total faciles à lire.
- [x] Présenter le dashboard avec une hiérarchie claire entre période, indicateurs, graphique, alertes de stock et raccourcis d’action.
- [x] Mettre en forme le profil et le changement de mot de passe, avec une séparation claire des informations personnelles et des actions sensibles.
- [x] Prévoir sur chaque écran attribué des états distincts de chargement, succès, erreur, liste vide et recherche sans résultat ; fournir un texte explicatif et une action utile lorsque possible.
- [x] Rendre les écrans attribués adaptés aux petits écrans, au clavier et aux lecteurs d’écran ; ajouter les libellés, le focus visible et les régions de tableaux défilantes. Contraste mesuré : texte principal 14,35:1, texte secondaire 6,06:1, liens 6,72:1 et focus 4,77:1 sur fond blanc.

### Validation frontend — attribuée à Mir

- [ ] Parcourir les écrans dans un navigateur avec les rôles Visiteur, Utilisateur, Gestionnaire et Administrateur ; vérifier que navigation, actions visibles et réponses d’accès refusé sont cohérentes.
- [ ] Vérifier les principaux écrans sur ordinateur et téléphone, avec clavier seul ; corriger les débordements, contrôles difficiles à atteindre et messages peu lisibles.
- [ ] Vérifier l’affichage des erreurs, succès, confirmation, état vide et absence de résultat sans dépendre uniquement de la couleur.

## 9. Retours et sécurité dans tous les modules

### mir515

- [x] Fournir des messages de succès et d’erreur compréhensibles sur inscription, connexion et clients.
- [x] Afficher les erreurs techniques dans les journaux en développement sans les exposer aux utilisateurs.
- [x] Vérifier que les formulaires ne signalent pas un état uniquement par la couleur et que les messages restent lisibles.

### kefla-yup

- [x] Fournir les états chargement, succès, erreur et liste vide sur le catalogue, les commandes, le tableau de bord et le profil.
- [x] Utiliser des requêtes préparées et échapper les données affichées dans les vues PHP.
- [x] Vérifier que les erreurs de validation ne font pas perdre les données saisies dans les formulaires produits, commandes et profil.

## 10. Vérifications de chaque responsable

### mir515

- [x] Vérifier par parcours HTTP l’inscription, la connexion et la déconnexion.
- [ ] Vérifier la réinitialisation du mot de passe (fonctionnalité toujours différée).
- [x] Vérifier les accès directs représentatifs : visiteur refusé, Utilisateur autorisé sur les clients mais interdit de suppression, Gestionnaire autorisé à gérer les clients mais interdit de gérer les comptes, Administrateur autorisé à gérer les comptes.
- [x] Vérifier par parcours HTTP la liste, la validation des formulaires, la fiche, la modification, la suppression et le 404 client ; confirmer également le blocage des clients liés à une commande.

### kefla-yup

- [x] Vérifier les listes, formulaires, détails et suppressions de catégories et produits.
- [x] Vérifier stocks, filtres, pagination, tri et recherche du catalogue.
- [x] Vérifier la création, le détail, les statuts, le total et l’annulation des commandes.
- [x] Vérifier les indicateurs du tableau de bord avec les données de démonstration du schéma SQL.
- [x] Vérifier le profil, la validation de l’ancien mot de passe et la protection des données personnelles.

### Vérification finale — attribuée à mir515

- [ ] Relancer les tests PHPUnit après intégration et analyser le résultat ; le bilan ne consigne pas encore cette vérification finale.
- [ ] Lancer PHPStan et corriger ou documenter les erreurs.
- [ ] Vérifier le parcours demandé : connexion, création d’un client, commande, filtre de liste, action interdite, suppression confirmée et tableau de bord.
- [ ] Vérifier les cas d’erreur : champs invalides, identifiant inexistant, liste vide, recherche sans résultat et stock insuffisant.
- [ ] Vérifier qu’aucun mot de passe n’est stocké en clair et qu’aucune donnée sensible n’est affichée à un rôle non autorisé.

## 11. Fonctions avancées du cahier des charges

À réaliser après les fonctions principales, chacune par son responsable, et à signaler comme non résolue si elle n’est pas terminée.

- [ ] Journal des actions d’administration — mir515.
- [ ] Historique détaillé des commandes — kefla-yup.
- [ ] Corbeille et restauration — kefla-yup.
- [ ] Clarifier avec l’enseignant si la suppression logique avec `deleted_at` est exigée pour les entités ; le projet utilise actuellement `actif` pour les produits et des règles de clés étrangères pour préserver les données liées.
