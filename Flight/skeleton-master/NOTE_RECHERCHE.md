# Note de recherche — choix de conception ElectroBoutique

## Contrôle d’accès

Les règles d’accès sont appliquées côté serveur sur chaque requête. Une page masquée dans le menu n’est pas une protection : la route vérifie elle aussi le rôle et, pour les commandes, le propriétaire de l’enregistrement. Ce choix suit les recommandations OWASP : refuser par défaut et valider les permissions à chaque requête.

Source : [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)

## Conservation de l’historique de commande

Les lignes de commande mémorisent le nom, la référence, la quantité et le prix au moment de la vente. Le lien vers un produit peut ensuite devenir nul sans effacer la ligne historique. SQLite propose notamment `ON DELETE SET NULL` et `ON DELETE RESTRICT` pour exprimer explicitement ces comportements. Pour les clients, la suppression reste bloquée lorsqu’une commande les référence.

Source : [SQLite — Foreign Key Support](https://sqlite.org/foreignkeys.html)

## Accessibilité du parcours

Les filtres et formulaires gardent des libellés textuels, les états utilisent un message lisible et les actions restent accessibles au clavier. Le focus visible doit rester perceptible sur les contrôles interactifs ; les critères WCAG distinguent la visibilité du focus et son contraste avec les couleurs adjacentes. Les vérifications automatisées de contraste ne remplacent pas un essai au clavier et sur écran réel.

Sources : [W3C — Focus Visible](https://www.w3.org/WAI/WCAG21/Understanding/focus-visible.html), [W3C — Non-text Contrast](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast)

## Décisions appliquées et limites

Le personnel (Gestionnaire et Administrateur) peut gérer le catalogue et les commandes. Un compte Utilisateur voit le catalogue et uniquement les commandes qu’il a créées. Les mots de passe sont stockés sous forme hachée. La réinitialisation par e-mail est différée dans le périmètre actuel. Le rapport de suivi distingue les contrôles déjà présents dans le code des essais manuels qui restent à effectuer.
