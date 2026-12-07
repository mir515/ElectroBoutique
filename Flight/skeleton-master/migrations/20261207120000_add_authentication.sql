-- Champs et données nécessaires à l’authentification ElectroBoutique.
ALTER TABLE utilisateurs ADD COLUMN email_verifie INTEGER NOT NULL DEFAULT 0 CHECK (email_verifie IN (0, 1));
ALTER TABLE utilisateurs ADD COLUMN jeton_verification_hash TEXT;
ALTER TABLE utilisateurs ADD COLUMN jeton_verification_expire_le TEXT;
ALTER TABLE utilisateurs ADD COLUMN jeton_reinitialisation_hash TEXT;
ALTER TABLE utilisateurs ADD COLUMN jeton_reinitialisation_expire_le TEXT;

CREATE UNIQUE INDEX IF NOT EXISTS idx_utilisateurs_jeton_verification
    ON utilisateurs(jeton_verification_hash);
CREATE UNIQUE INDEX IF NOT EXISTS idx_utilisateurs_jeton_reinitialisation
    ON utilisateurs(jeton_reinitialisation_hash);

CREATE TABLE IF NOT EXISTS tentatives_connexion (
    cle TEXT PRIMARY KEY,
    nombre INTEGER NOT NULL DEFAULT 0,
    fenetre_debut INTEGER NOT NULL,
    bloque_jusqua INTEGER
);
