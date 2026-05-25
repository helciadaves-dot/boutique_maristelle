-- Base de données : boutique_maristelle
CREATE DATABASE IF NOT EXISTS boutique_maristelle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE boutique_maristelle;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL,
    quantite_stock INT DEFAULT 0,
    categorie VARCHAR(100) DEFAULT 'Autre',
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20),
    email VARCHAR(150),
    adresse TEXT,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS ventes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    article_id INT NOT NULL,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    date_vente DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (article_id) REFERENCES articles(id)
);

-- Données de test girly
INSERT INTO articles (nom, description, prix, quantite_stock, categorie) VALUES
('Gloss Rose Nacré', 'Brillant à lèvres effet miroir, longue tenue', 2500.00, 30, 'Gloss & Rouge à lèvres'),
('Rouge à Lèvres Bordeaux', 'Couleur intense mat, format luxe', 3500.00, 25, 'Gloss & Rouge à lèvres'),
('Sac à main Beige', 'Sac en simili cuir, bandoulière ajustable', 15000.00, 10, 'Sac à main'),
('Boucles d oreilles Dorées', 'Créoles dorées, hypoallergéniques', 4000.00, 40, 'Boucles d\'oreilles'),
('Kit Gloss 3 couleurs', 'Set de 3 gloss tendance', 6500.00, 20, 'Gloss & Rouge à lèvres');

INSERT INTO clients (nom, prenom, telephone, email, adresse) VALUES
('Adjovi', 'Rosine', '97000001', 'rosine@mail.com', 'Cotonou, Akpakpa'),
('Hounton', 'Gildas', '96000002', 'gildas@mail.com', 'Cotonou, Cadjehoun');