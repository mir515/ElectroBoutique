-- Schéma SQLite complet d'ElectroBoutique.
-- Charger ensuite sql/seed.sql pour créer les rôles, comptes et données de démonstration.
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL COLLATE NOCASE UNIQUE
);

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    role_id INTEGER NOT NULL,
    prenom TEXT NOT NULL,
    nom TEXT NOT NULL,
    adresse_email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    mot_de_passe_hash TEXT NOT NULL,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS preferences_utilisateur (
    utilisateur_id INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications_actives INTEGER NOT NULL DEFAULT 0 CHECK (notifications_actives IN (0, 1)),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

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

CREATE UNIQUE INDEX IF NOT EXISTS idx_verifications_email_adresse_en_attente
    ON verifications_email(nouvelle_adresse_email COLLATE NOCASE)
    WHERE nouvelle_adresse_email IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_verifications_email_expiration ON verifications_email(expire_le);

CREATE TABLE IF NOT EXISTS tentatives_connexion (
    cle TEXT PRIMARY KEY,
    nombre INTEGER NOT NULL DEFAULT 0,
    fenetre_debut INTEGER NOT NULL,
    bloque_jusqua INTEGER
);

CREATE TABLE IF NOT EXISTS reinitialisations_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL UNIQUE,
    jeton_hash TEXT NOT NULL UNIQUE,
    expire_le TEXT NOT NULL,
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS limites_reinitialisation (
    cle_hash TEXT PRIMARY KEY,
    nombre INTEGER NOT NULL DEFAULT 0,
    fenetre_debut INTEGER NOT NULL,
    dernier_envoi INTEGER NOT NULL,
    bloque_jusqua INTEGER
);

CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    prenom TEXT NOT NULL,
    nom TEXT NOT NULL,
    adresse_email TEXT COLLATE NOCASE UNIQUE,
    telephone TEXT,
    adresse TEXT,
    ville TEXT,
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT,
    cle_soumission TEXT
);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
    description TEXT,
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT
);

CREATE TABLE IF NOT EXISTS produits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER,
    reference TEXT NOT NULL COLLATE NOCASE UNIQUE,
    nom TEXT NOT NULL,
    description TEXT,
    marque TEXT,
    unite TEXT NOT NULL DEFAULT 'pièce',
    prix INTEGER NOT NULL CHECK (prix >= 0),
    quantite_en_stock INTEGER NOT NULL DEFAULT 0 CHECK (quantite_en_stock >= 0),
    seuil_alerte_stock INTEGER NOT NULL DEFAULT 0 CHECK (seuil_alerte_stock >= 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS statuts_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL COLLATE NOCASE UNIQUE
);

CREATE TABLE IF NOT EXISTS commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero TEXT NOT NULL COLLATE NOCASE UNIQUE,
    client_id INTEGER NOT NULL,
    utilisateur_id INTEGER,
    statut_id INTEGER NOT NULL,
    date_commande TEXT NOT NULL DEFAULT (datetime('now')),
    notes TEXT,
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    cle_soumission TEXT,
    date_echeance TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    FOREIGN KEY (statut_id) REFERENCES statuts_commande(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS lignes_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    produit_id INTEGER,
    reference_produit TEXT NOT NULL,
    nom_produit TEXT NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS historique_statuts_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    ancien_statut_id INTEGER,
    nouveau_statut_id INTEGER NOT NULL,
    utilisateur_id INTEGER,
    date_changement TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (ancien_statut_id) REFERENCES statuts_commande(id) ON DELETE SET NULL,
    FOREIGN KEY (nouveau_statut_id) REFERENCES statuts_commande(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    action TEXT NOT NULL,
    type_entite TEXT NOT NULL,
    entite_id INTEGER,
    details TEXT,
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_utilisateurs_role ON utilisateurs(role_id);
CREATE INDEX IF NOT EXISTS idx_clients_nom ON clients(nom, prenom);
CREATE UNIQUE INDEX IF NOT EXISTS idx_clients_cle_soumission ON clients(cle_soumission) WHERE cle_soumission IS NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS idx_commandes_cle_soumission ON commandes(cle_soumission) WHERE cle_soumission IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_commandes_echeance_statut ON commandes(date_echeance, statut_id);
CREATE INDEX IF NOT EXISTS idx_clients_deleted_at ON clients(deleted_at);
CREATE INDEX IF NOT EXISTS idx_categories_deleted_at ON categories(deleted_at);
CREATE INDEX IF NOT EXISTS idx_produits_deleted_at ON produits(deleted_at);
CREATE INDEX IF NOT EXISTS idx_produits_categorie ON produits(categorie_id);
CREATE INDEX IF NOT EXISTS idx_produits_actifs_nom ON produits(actif, nom);
CREATE INDEX IF NOT EXISTS idx_commandes_client_date ON commandes(client_id, date_commande DESC);
CREATE INDEX IF NOT EXISTS idx_commandes_statut_date ON commandes(statut_id, date_commande DESC);
CREATE INDEX IF NOT EXISTS idx_lignes_commande_commande ON lignes_commande(commande_id);
CREATE INDEX IF NOT EXISTS idx_historique_statuts_commande_date ON historique_statuts_commande(commande_id, date_changement, id);
CREATE INDEX IF NOT EXISTS idx_journal_entite_date ON journal_actions(type_entite, entite_id, date_creation DESC);
CREATE INDEX IF NOT EXISTS idx_limites_reinitialisation_fenetre ON limites_reinitialisation(fenetre_debut);
