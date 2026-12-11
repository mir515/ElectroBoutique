CREATE TABLE IF NOT EXISTS historique_statuts_commande (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    commande_id BIGINT UNSIGNED NOT NULL,
    ancien_statut_id BIGINT UNSIGNED NULL,
    nouveau_statut_id BIGINT UNSIGNED NOT NULL,
    utilisateur_id BIGINT UNSIGNED NULL,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_statuts_commande_date (commande_id,date_changement,id),
    CONSTRAINT fk_historique_statuts_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    CONSTRAINT fk_historique_statuts_ancien FOREIGN KEY (ancien_statut_id) REFERENCES statuts_commande(id) ON DELETE SET NULL,
    CONSTRAINT fk_historique_statuts_nouveau FOREIGN KEY (nouveau_statut_id) REFERENCES statuts_commande(id) ON DELETE RESTRICT,
    CONSTRAINT fk_historique_statuts_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

INSERT INTO historique_statuts_commande (commande_id,ancien_statut_id,nouveau_statut_id,utilisateur_id,date_changement)
SELECT c.id,NULL,c.statut_id,c.utilisateur_id,c.date_creation FROM commandes c
WHERE NOT EXISTS (SELECT 1 FROM historique_statuts_commande h WHERE h.commande_id=c.id);
