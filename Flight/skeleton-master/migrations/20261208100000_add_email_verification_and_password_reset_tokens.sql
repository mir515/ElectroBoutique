-- Comptes créés avant cette migration : adresses réputées déjà validées.
-- Les nouvelles inscriptions définissent explicitement email_verifie à 0.
ALTER TABLE utilisateurs
    ADD COLUMN email_verifie INTEGER NOT NULL DEFAULT 1 CHECK (email_verifie IN (0, 1));

ALTER TABLE utilisateurs ADD COLUMN jeton_verification_hash TEXT;
ALTER TABLE utilisateurs ADD COLUMN jeton_verification_expire_le TEXT;
ALTER TABLE utilisateurs ADD COLUMN jeton_reinitialisation_hash TEXT;
ALTER TABLE utilisateurs ADD COLUMN jeton_reinitialisation_expire_le TEXT;

CREATE UNIQUE INDEX IF NOT EXISTS idx_utilisateurs_jeton_verification
    ON utilisateurs (jeton_verification_hash);

CREATE UNIQUE INDEX IF NOT EXISTS idx_utilisateurs_jeton_reinitialisation
    ON utilisateurs (jeton_reinitialisation_hash);
