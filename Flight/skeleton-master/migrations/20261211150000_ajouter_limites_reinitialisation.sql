CREATE TABLE IF NOT EXISTS limites_reinitialisation (
    cle_hash        TEXT PRIMARY KEY,
    nombre          INTEGER NOT NULL DEFAULT 0,
    fenetre_debut   INTEGER NOT NULL,
    dernier_envoi   INTEGER NOT NULL,
    bloque_jusqua   INTEGER
);

CREATE INDEX IF NOT EXISTS idx_limites_reinitialisation_fenetre
    ON limites_reinitialisation(fenetre_debut);
