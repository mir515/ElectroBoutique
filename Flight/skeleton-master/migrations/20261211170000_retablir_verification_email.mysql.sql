CREATE TABLE IF NOT EXISTS verifications_email (
    utilisateur_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    adresse_email VARCHAR(254) NOT NULL,
    nouvelle_adresse_email VARCHAR(254) NULL,
    verifie_le DATETIME NULL,
    jeton_hash CHAR(64) NULL UNIQUE,
    expire_le DATETIME NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_verifications_email_en_attente (nouvelle_adresse_email),
    KEY idx_verifications_email_expiration (expire_le),
    CONSTRAINT fk_verifications_email_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

INSERT IGNORE INTO verifications_email (utilisateur_id, adresse_email, verifie_le)
SELECT id, adresse_email, UTC_TIMESTAMP() FROM utilisateurs;
