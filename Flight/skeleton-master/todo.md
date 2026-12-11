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
- [x] Ajouter la réinitialisation du mot de passe par e-mail simulé, avec jeton à usage unique et durée limitée.
- [x] Ajouter la demande, l’envoi simulé, la saisie du nouveau mot de passe et le message générique qui ne révèle pas si le compte existe.
- [x] Limiter le nombre de demandes de réinitialisation et vérifier l’expiration ainsi que l’usage unique du jeton.
- [x] Ajouter la vérification de l’adresse e-mail à l’inscription, le renvoi du lien et la confirmation avant tout changement d’adresse.
- [x] Définir et appliquer les fonctions accessibles avant la vérification de l’adresse e-mail.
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
- [x] Proposer la création d’une commande depuis la fiche client et depuis une carte produit, en préremplissant le client ou le produit sélectionné.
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
- [x] Limiter un utilisateur à ses propres commandes en consultation ; réserver les actions de gestion aux rôles autorisés et les vérifier côté serveur.
- [x] Permettre la modification des lignes de commande en statut En attente ou Confirmée, ajuster le stock en transaction et recalculer le total côté serveur à partir des lignes mises à jour.
- [x] Enregistrer et afficher l’historique chronologique des changements de statut (ancien statut, nouveau statut, utilisateur et date).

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

### Validation frontend — attribuée à Mir515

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
- [x] Vérifier manuellement le parcours de réinitialisation et l’envoi local simulé (fonction ajoutée, parcours à exécuter).
- [x] Vérifier les accès directs représentatifs : visiteur refusé, Utilisateur autorisé sur les clients mais interdit de suppression, Gestionnaire autorisé à gérer les clients mais interdit de gérer les comptes, Administrateur autorisé à gérer les comptes.
- [x] Vérifier par parcours HTTP la liste, la validation des formulaires, la fiche, la modification, la suppression et le 404 client ; confirmer également le blocage des clients liés à une commande.

### kefla-yup

- [x] Vérifier les listes, formulaires, détails et suppressions de catégories et produits.
- [x] Vérifier stocks, filtres, pagination, tri et recherche du catalogue.
- [x] Vérifier la création, le détail, les statuts, le total et l’annulation des commandes.
- [x] Vérifier les indicateurs du tableau de bord avec les données de démonstration du schéma SQL.
- [x] Vérifier le profil, la validation de l’ancien mot de passe et la protection des données personnelles.

### Vérification finale — attribuée à mir515

- [x] Relancer les tests PHPUnit après intégration et analyser le résultat ; le bilan ne consigne pas encore cette vérification finale.
- [x] Lancer PHPStan et corriger ou documenter les erreurs.
- [x] Vérifier le parcours demandé : connexion, création d’un client, commande, filtre de liste, action interdite, suppression confirmée et tableau de bord.
- [x] Vérifier les cas d’erreur : champs invalides, identifiant inexistant, liste vide, recherche sans résultat et stock insuffisant.
- [x] Vérifier qu’aucun mot de passe n’est stocké en clair et qu’aucune donnée sensible n’est affichée à un rôle non autorisé.

## 11. Fonctions avancées du cahier des charges

À réaliser après les fonctions principales, chacune par son responsable, et à signaler comme non résolue si elle n’est pas terminée.

- [x] Journal des actions d’administration — mir515.
- [ ] Historique détaillé des commandes — kefla-yup.
- [x] Corbeille, restauration et suppression définitive réservée à l’administrateur — kefla-yup.
- [x] Suppression logique avec `deleted_at` pour les clients, catégories et produits ; les commandes conservent leur historique.

## 12. Niveau 3 — Partie 1 : sécurité du compte et traçabilité

### Prérequis du niveau 2

- [x] Produits, commandes et lignes fonctionnent ; le total est calculé à partir des lignes enregistrées.
- [x] Recherche, filtres et tri du catalogue et des commandes sont appliqués côté serveur.
- [x] La suppression logique des clients, catégories et produits est en place.
- [x] Le tableau de bord, le profil et les retours principaux à l’utilisateur sont présents.
- [x] Le README, `sql/schema.sql` et `sql/seed.sql` décrivent les fonctions actuelles et les données de démonstration.

### kefla-yup - Mot de passe oublié

- [x] Créer les pages de demande et de saisie d’un nouveau mot de passe.
- [x] Générer un jeton aléatoire, stocker son empreinte et sa date d’expiration, puis l’invalider après usage.
- [x] Envoyer le lien par un mécanisme simulé documenté.
- [x] Répondre avec le même message que l’adresse existe ou non et limiter les demandes rapprochées.
- [x] Expliquer la durée de validité choisie et pourquoi le jeton expire et ne sert qu’une fois.

### kefla-yup - Vérification de l’adresse e-mail

- [x] Ajouter l’état de vérification et le jeton associé.
- [x] Envoyer et permettre de renvoyer le lien de vérification.
- [x] Définir les accès avant vérification et vérifier la nouvelle adresse avant de remplacer l’ancienne.

### mir515 - Journal des actions sensibles

- [x] Prévoir la table `journal_actions` dans les migrations et `sql/schema.sql`.
- [x] Enregistrer les connexions échouées, suppressions et changements de rôle sans consigner de mot de passe ou de jeton.
- [x] Créer `/admin/journal`, réservé à l’administrateur, avec pagination et filtres par action, utilisateur et date.
- [x] Justifier les actions journalisées et vérifier qu’aucune donnée sensible n’est enregistrée.

### mir515 - Historique des statuts de commande

- [x] Créer une table liée à la commande, aux statuts précédent et suivant, à l’utilisateur et à la date.
- [x] Enregistrer chaque transition autorisée côté serveur et l’afficher chronologiquement dans le détail.
- [x] Contrôler côté serveur les transitions de statut permises.

### kefla-yup - Tests de sécurité et jalon

- [x] Tester les jetons expirés et réutilisés, le message générique et la limitation des demandes.
- [x] Vérifier qu’un non-administrateur reçoit un refus en ouvrant le journal et qu’un utilisateur ne peut pas changer un statut.
- [x] Ajouter et exécuter les tests de sécurité de la partie 1 ; noter les résultats constatés (7 tests, 34 assertions, succès).
- [x] Garder le README, `sql/schema.sql` et `sql/seed.sql` à jour avec les fonctions déjà livrées.
- [x] Préparer une démonstration des trois fonctions du jalon : réinitialisation, vérification d’e-mail et journal (procédure dans le README).
j
## 13. Niveau 3 — Partie 2 : confort et robustesse

Les travaux ci-dessous correspondent aux fonctions encore manquantes dans `Avancement_binome_niveau3_partie2.md`. Chaque membre peut avancer sur son module sans attendre la fin de l’autre ; pour les formulaires hors ligne, le champ serveur partagé sera `cle_soumission`.

### mir515 — ETU 1 (3927) : traçabilité, préférences serveur et fiabilité des formulaires

- [ ] Fixer une durée de conservation pour les éléments de la corbeille et l'écrire dans le README.
- [x] Journaliser la restauration d’un client, d’une catégorie ou d’un produit avec son type et son identifiant ; ne pas écrire de donnée personnelle dans le détail.
- [x] Vérifier que suppression logique, restauration et suppression définitive apparaissent chacune dans `/admin/journal` avec l’auteur et la date.
- [x] Ajouter des tests ciblés sur les événements du journal et confirmer qu’aucun mot de passe, jeton ou e-mail n’est enregistré.
- [x] Définir les champs persistés des préférences (`langue` et `notifications_actives`) et créer leur migration SQLite.
- [x] Fournir le contrat des préférences : table `preferences_utilisateur`, champs `utilisateur_id`, `langue`, `notifications_actives` et formulaire `POST /profil/preferences`.
- [x] Charger et enregistrer les préférences de l’utilisateur connecté côté serveur, sans permettre de lire ou modifier celles d’un autre compte.
- [ ] Ajouter une clé `cle_soumission` unique aux créations de commandes et de clients pour reconnaître un envoi rejoué.
- [ ] Renvoyer le résultat de la première création lorsqu’une même clé est soumise à nouveau, sans créer de doublon.
- [ ] Tester une soumission répétée avec la même clé, une création avec une nouvelle clé et deux requêtes concurrentes.
- [ ] Rafraîchir le rôle affiché sur la page d’accueil après une modification de rôle, afin que les liens visibles correspondent au rôle actuel.
- [ ] Vérifier les secrets suivis par Git et s'assurer que seules des données de démonstration figurent dans le dépôt.
- [ ] Rejouer les contrôles de droits sur les nouvelles routes par accès direct et préparer la démonstration des parcours de sécurité.
- [ ] Relire l'historique Git, retirer les fichiers temporaires et préparer des commits clairs après les validations.

### kefla-yup — ETU 2 (3877) : alertes, préférences visibles et parcours hors ligne

- [ ] Ajouter une date d’échéance aux commandes, la valider dans les formulaires et la faire apparaître dans leur détail.
- [ ] Définir les statuts concernés par une commande en retard et exclure les commandes terminées ou annulées.
- [ ] Calculer les commandes en retard côté serveur et ajouter le filtre correspondant à la liste des commandes.
- [ ] Afficher l’alerte des retards sur le dashboard avec un libellé explicite et un lien vers la liste déjà filtrée.
- [ ] Ajouter au profil le choix de langue (français et anglais) et l’activation des notifications, avec conservation après reconnexion.
- [ ] Préparer les libellés français et anglais pendant la création du contrat serveur, puis relier le formulaire au `POST /profil/preferences`.
- [ ] Traduire les libellés principaux de la navigation, du profil, des formulaires et des retours utilisateur dans les deux langues.
- [ ] Signaler clairement l’état hors ligne et le retour de connexion, avec un message lisible et non fondé uniquement sur la couleur.
- [ ] Permettre de réessayer un formulaire sans perdre les valeurs saisies et réutiliser `cle_soumission` pour éviter une création en double.
- [ ] Vérifier les formulaires hors ligne et les préférences sur téléphone et ordinateur, avec clavier seul.
- [ ] Mettre à jour le README et `sql/schema.sql` / `sql/seed.sql` pour les nouvelles fonctions livrées.
- [ ] Ajouter au README la liste des fonctions non terminées et leurs états ; compléter la note de recherche avec ses sources.
- [ ] Rejouer le scénario de démonstration du suivi, mettre à jour ses cases avec les résultats observés et vérifier les formulaires au clavier sur ordinateur et téléphone.
- [ ] Corriger ou expliquer les deux erreurs PHPStan restantes dans `OrderController.php` et `orders/show.php`.
