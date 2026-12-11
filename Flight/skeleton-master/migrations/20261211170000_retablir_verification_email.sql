CREATE TABLE IF NOT EXISTS verifications_email (
    utilisateur_id INTEGER PRIMARY KEY,
    adresse_email TEXT NOT NULL COLLATE NOCASE,
    nouvelle_adresse_email TEXT COLLATE NOCASE,
    verifie_le TEXT,
    jeton_hash TEXT UNIQUE,
    expire_le TEXT,
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

INSERT OR IGNORE INTO verifications_email (utilisateur_id, adresse_email, verifie_le)
SELECT id, adresse_email, datetime('now') FROM utilisateurs;

CREATE UNIQUE INDEX IF NOT EXISTS idx_verifications_email_adresse_en_attente
    ON verifications_email(nouvelle_adresse_email COLLATE NOCASE)
    WHERE nouvelle_adresse_email IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_verifications_email_expiration ON verifications_email(expire_le);
