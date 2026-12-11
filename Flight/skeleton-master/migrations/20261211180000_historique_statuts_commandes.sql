CREATE TABLE IF NOT EXISTS historique_statuts_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    ancien_statut_id INTEGER,
    nouveau_statut_id INTEGER NOT NULL,
    utilisateur_id INTEGER,
    date_changement TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (ancien_statut_id) REFERENCES statuts_commande(id) ON DELETE SET NULL,
    FOREIGN KEY (nouveau_statut_id) REFERENCES statuts_commande(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

INSERT INTO historique_statuts_commande (commande_id,ancien_statut_id,nouveau_statut_id,utilisateur_id,date_changement)
SELECT c.id,NULL,c.statut_id,c.utilisateur_id,c.date_creation FROM commandes c
WHERE NOT EXISTS (SELECT 1 FROM historique_statuts_commande h WHERE h.commande_id=c.id);

CREATE INDEX IF NOT EXISTS idx_historique_statuts_commande_date
    ON historique_statuts_commande(commande_id,date_changement,id);
