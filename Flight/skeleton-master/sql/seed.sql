PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO roles (libelle) VALUES
    ('Utilisateur'),
    ('Gestionnaire'),
    ('Administrateur');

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
