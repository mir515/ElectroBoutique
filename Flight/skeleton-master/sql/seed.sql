PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO roles (libelle) VALUES
    ('Utilisateur'),
    ('Gestionnaire'),
    ('Administrateur');

-- Compte de démonstration local : admin / admin (hachage bcrypt).
INSERT OR IGNORE INTO utilisateurs (role_id, prenom, nom, adresse_email, mot_de_passe_hash, actif)
SELECT id, 'Admin', 'ElectroBoutique', 'admin@electroboutique.local',
       '$2y$12$VoZ.SfO/M4M4O1xcaoSqSedT1K0JIlpRlzDPTMyKX3Ke1DqPWjEFu', 1
FROM roles WHERE libelle = 'Administrateur' COLLATE NOCASE;

-- Compte gestionnaire de démonstration local : gestionnaire / Gestionnaire123! (hachage bcrypt).
INSERT OR IGNORE INTO utilisateurs (role_id, prenom, nom, adresse_email, mot_de_passe_hash, actif)
SELECT id, 'Gestionnaire', 'Démo', 'gestionnaire@electroboutique.local',
       '$2y$10$yDSiaJrpx.jCN0YVYBB96u9QRQ3h.O8IRobG5ZUrkpITEZAQlFlnC', 1
FROM roles WHERE libelle = 'Gestionnaire' COLLATE NOCASE;

INSERT OR IGNORE INTO verifications_email (utilisateur_id, adresse_email, verifie_le)
SELECT id, adresse_email, datetime('now') FROM utilisateurs;

INSERT OR IGNORE INTO statuts_commande (libelle) VALUES
    ('En attente'),
    ('Confirmée'),
    ('Expédiée'),
    ('Terminée'),
    ('Annulée');

INSERT OR IGNORE INTO clients (prenom, nom, adresse_email, telephone, adresse, ville) VALUES
    ('Mina', 'Rakoto', 'mina.rakoto@example.test', '0200000001', '12 rue des Érables', 'Antananarivo'),
    ('Hery', 'Andria', 'hery.andria@example.test', '0200000002', '8 avenue du Marché', 'Toamasina');

INSERT OR IGNORE INTO categories (nom, description) VALUES
    ('Câblage', 'Câbles et accessoires de raccordement'),
    ('Éclairage', 'Lampes et équipements d’éclairage'),
    ('Protection électrique', 'Disjoncteurs et dispositifs de protection');

INSERT OR IGNORE INTO produits
    (categorie_id, reference, nom, description, marque, unite, prix, quantite_en_stock, seuil_alerte_stock)
SELECT id, 'CAB-001', 'Câble électrique 2,5 mm²', 'Câble vendu au mètre', 'Electro', 'mètre', 3500, 120, 20
FROM categories WHERE nom = 'Câblage';

INSERT OR IGNORE INTO produits
    (categorie_id, reference, nom, description, marque, unite, prix, quantite_en_stock, seuil_alerte_stock)
SELECT id, 'LED-001', 'Ampoule LED 9 W', 'Ampoule LED blanc chaud', 'Lumière+', 'pièce', 8500, 18, 10
FROM categories WHERE nom = 'Éclairage';

INSERT OR IGNORE INTO produits
    (categorie_id, reference, nom, description, marque, unite, prix, quantite_en_stock, seuil_alerte_stock)
SELECT id, 'PRO-001', 'Disjoncteur 16 A', 'Disjoncteur modulaire monophasé', 'SûrElec', 'pièce', 24000, 0, 5
FROM categories WHERE nom = 'Protection électrique';

-- Catalogue complémentaire repris de la migration de démonstration.
INSERT OR IGNORE INTO categories (nom, description) VALUES
    ('Installation électrique', 'Composants et accessoires pour les installations électriques.');

INSERT OR IGNORE INTO produits
    (categorie_id, reference, nom, description, marque, unite, prix, quantite_en_stock, seuil_alerte_stock)
SELECT id, 'LED-09W', 'Ampoule LED 9 W', 'Ampoule à faible consommation pour un éclairage quotidien.', 'Lumina', 'pièce', 8500, 40, 5
FROM categories WHERE nom = 'Éclairage';

INSERT OR IGNORE INTO produits
    (categorie_id, reference, nom, description, marque, unite, prix, quantite_en_stock, seuil_alerte_stock)
SELECT id, 'LED-12W', 'Ampoule LED 12 W', 'Ampoule LED pour les pièces qui demandent davantage de luminosité.', 'Lumina', 'pièce', 12000, 24, 5
FROM categories WHERE nom = 'Éclairage';

INSERT OR IGNORE INTO produits
    (categorie_id, reference, nom, description, marque, unite, prix, quantite_en_stock, seuil_alerte_stock)
SELECT id, 'DIS-16A', 'Disjoncteur modulaire 16 A', 'Disjoncteur monopolaire pour la protection des circuits électriques.', 'Voltia', 'pièce', 22000, 18, 4
FROM categories WHERE nom = 'Installation électrique';

INSERT OR IGNORE INTO produits
    (categorie_id, reference, nom, description, marque, unite, prix, quantite_en_stock, seuil_alerte_stock)
SELECT id, 'PRISE-2PT', 'Prise murale 2P+T', 'Prise avec terre pour une installation intérieure standard.', 'Voltia', 'pièce', 14500, 32, 6
FROM categories WHERE nom = 'Installation électrique';
