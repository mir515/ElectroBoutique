CREATE TABLE IF NOT EXISTS limites_reinitialisation (
    cle_hash        CHAR(64) NOT NULL PRIMARY KEY,
    nombre          INT UNSIGNED NOT NULL DEFAULT 0,
    fenetre_debut   BIGINT UNSIGNED NOT NULL,
    dernier_envoi   BIGINT UNSIGNED NOT NULL,
    bloque_jusqua   BIGINT UNSIGNED NULL,
    INDEX idx_limites_reinitialisation_fenetre (fenetre_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
