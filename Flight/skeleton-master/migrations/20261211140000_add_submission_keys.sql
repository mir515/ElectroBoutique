ALTER TABLE clients ADD COLUMN cle_soumission TEXT;
ALTER TABLE commandes ADD COLUMN cle_soumission TEXT;

CREATE UNIQUE INDEX IF NOT EXISTS idx_clients_cle_soumission
    ON clients(cle_soumission) WHERE cle_soumission IS NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS idx_commandes_cle_soumission
    ON commandes(cle_soumission) WHERE cle_soumission IS NOT NULL;
