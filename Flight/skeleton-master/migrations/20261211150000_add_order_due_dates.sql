ALTER TABLE commandes ADD COLUMN date_echeance TEXT;

CREATE INDEX IF NOT EXISTS idx_commandes_echeance_statut
    ON commandes(date_echeance, statut_id);
