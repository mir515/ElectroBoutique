CREATE TABLE IF NOT EXISTS preferences_utilisateur (
    utilisateur_id INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications_actives INTEGER NOT NULL DEFAULT 0 CHECK (notifications_actives IN (0, 1)),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
