-- Le statut de vérification et son jeton sont regroupés dans l’entité d’adresse
-- vérifiée. Les colonnes utilisateur restent réservées aux données du compte.
CREATE TABLE IF NOT EXISTS verifications_email (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL UNIQUE,
    adresse_email   TEXT NOT NULL COLLATE NOCASE,
    verifie_le      TEXT,
    jeton_hash      TEXT UNIQUE,
    expire_le       TEXT,
    date_creation   TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reinitialisations_mot_de_passe (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL UNIQUE,
    jeton_hash      TEXT NOT NULL UNIQUE,
    expire_le       TEXT NOT NULL,
    date_creation   TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

INSERT OR IGNORE INTO verifications_email (utilisateur_id, adresse_email, verifie_le, jeton_hash, expire_le)
SELECT id, adresse_email,
       CASE WHEN email_verifie = 1 THEN COALESCE(date_creation, datetime('now')) ELSE NULL END,
       jeton_verification_hash,
       jeton_verification_expire_le
FROM utilisateurs;

INSERT OR IGNORE INTO reinitialisations_mot_de_passe (utilisateur_id, jeton_hash, expire_le)
SELECT id, jeton_reinitialisation_hash, jeton_reinitialisation_expire_le
FROM utilisateurs
WHERE jeton_reinitialisation_hash IS NOT NULL AND jeton_reinitialisation_expire_le IS NOT NULL;

DROP INDEX IF EXISTS idx_utilisateurs_jeton_verification;
DROP INDEX IF EXISTS idx_utilisateurs_jeton_reinitialisation;
ALTER TABLE utilisateurs DROP COLUMN email_verifie;
ALTER TABLE utilisateurs DROP COLUMN jeton_verification_hash;
ALTER TABLE utilisateurs DROP COLUMN jeton_verification_expire_le;
ALTER TABLE utilisateurs DROP COLUMN jeton_reinitialisation_hash;
ALTER TABLE utilisateurs DROP COLUMN jeton_reinitialisation_expire_le;
