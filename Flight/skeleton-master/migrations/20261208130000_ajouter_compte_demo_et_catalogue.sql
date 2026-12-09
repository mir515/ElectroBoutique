-- Données de démonstration ElectroBoutique pour la présentation locale du projet.
-- Identifiant : admin ; mot de passe : admin (mot de passe stocké sous forme hachée).

INSERT OR IGNORE INTO utilisateurs (
    role_id,
    prenom,
    nom,
    adresse_email,
    mot_de_passe_hash,
    actif
)
SELECT
    roles.id,
    'Admin',
    'ElectroBoutique',
    'admin@electroboutique.local',
    '$2y$12$VoZ.SfO/M4M4O1xcaoSqSedT1K0JIlpRlzDPTMyKX3Ke1DqPWjEFu',
    1
FROM roles
WHERE roles.libelle = 'Administrateur' COLLATE NOCASE
  AND NOT EXISTS (
      SELECT 1 FROM utilisateurs WHERE adresse_email = 'admin@electroboutique.local'
  );

INSERT OR IGNORE INTO categories (nom, description) VALUES
    ('Éclairage', 'Solutions d’éclairage pour les espaces intérieurs.'),
    ('Installation électrique', 'Composants et accessoires pour les installations électriques.');

INSERT OR IGNORE INTO produits (
    categorie_id,
    reference,
    nom,
    description,
    marque,
    unite,
    prix,
    quantite_en_stock,
    seuil_alerte_stock
)
SELECT id, 'LED-09W', 'Ampoule LED 9 W', 'Ampoule à faible consommation pour un éclairage quotidien.', 'Lumina', 'pièce', 8500, 40, 5
FROM categories WHERE nom = 'Éclairage' COLLATE NOCASE;

INSERT OR IGNORE INTO produits (
    categorie_id,
    reference,
    nom,
    description,
    marque,
    unite,
    prix,
    quantite_en_stock,
    seuil_alerte_stock
)
SELECT id, 'LED-12W', 'Ampoule LED 12 W', 'Ampoule LED pour les pièces qui demandent davantage de luminosité.', 'Lumina', 'pièce', 12000, 24, 5
FROM categories WHERE nom = 'Éclairage' COLLATE NOCASE;

INSERT OR IGNORE INTO produits (
    categorie_id,
    reference,
    nom,
    description,
    marque,
    unite,
    prix,
    quantite_en_stock,
    seuil_alerte_stock
)
SELECT id, 'DIS-16A', 'Disjoncteur modulaire 16 A', 'Disjoncteur monopolaire pour la protection des circuits électriques.', 'Voltia', 'pièce', 22000, 18, 4
FROM categories WHERE nom = 'Installation électrique' COLLATE NOCASE;

INSERT OR IGNORE INTO produits (
    categorie_id,
    reference,
    nom,
    description,
    marque,
    unite,
    prix,
    quantite_en_stock,
    seuil_alerte_stock
)
SELECT id, 'PRISE-2PT', 'Prise murale 2P+T', 'Prise avec terre pour une installation intérieure standard.', 'Voltia', 'pièce', 14500, 32, 6
FROM categories WHERE nom = 'Installation électrique' COLLATE NOCASE;
