CREATE DATABASE IF NOT EXISTS gestion_stock_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_stock_db;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    quantite INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    categorie_id INT,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'GESTIONNAIRE') DEFAULT 'GESTIONNAIRE'
);

INSERT INTO categories (libelle) VALUES ('Informatique'), ('Périphériques'), ('Bureautique');

-- Mot de passe des deux comptes : password
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Alami', 'Sara', 'admin@estock.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN'),
('Bennani', 'Youssef', 'stock@estock.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'GESTIONNAIRE');

-- Produits de démonstration (facultatif)
INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id) VALUES
('Laptop HP 15', 5200.00, 12, 5, 1),
('Souris sans fil', 89.90, 3, 5, 2),
('Clavier mécanique', 450.00, 5, 5, 2),
('Ramette papier A4', 45.00, 40, 10, 3),
('Disque SSD 512 Go', 620.00, 2, 4, 1);
