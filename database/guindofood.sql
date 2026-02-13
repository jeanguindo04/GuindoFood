-- Création de la base de données
CREATE DATABASE IF NOT EXISTS guindofood;
USE guindofood;

-- Table des catégories de plats
CREATE TABLE IF NOT EXISTS categories (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nom VARCHAR(50) NOT NULL,
  description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des plats
CREATE TABLE IF NOT EXISTS plats (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nom VARCHAR(100) NOT NULL,
  description TEXT,
  prix DECIMAL(10,2) NOT NULL,
  image_url VARCHAR(255),
  categorie_id INT NOT NULL,
  est_populaire TINYINT(1) DEFAULT 0,
  ingredients TEXT,
  est_disponible TINYINT(1) DEFAULT 1,
  temps_preparation INT,
  date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des utilisateurs
CREATE TABLE utilisateurs (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  telephone VARCHAR(20),
  adresse TEXT,
  role ENUM('client', 'admin') DEFAULT 'client',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des commandes
CREATE TABLE commandes (
  id INT PRIMARY KEY AUTO_INCREMENT,
  utilisateur_id INT,
  nom_client VARCHAR(100),
  email_client VARCHAR(100),
  telephone_client VARCHAR(20),
  statut ENUM('en_attente', 'confirmee', 'en_preparation', 'en_livraison', 'livree', 'annulee') DEFAULT 'en_attente',
  montant_total DECIMAL(10,2) NOT NULL,
  adresse_livraison TEXT,
  instructions_speciales TEXT,
  mode_paiement ENUM('carte', 'livraison') DEFAULT 'livraison',
  date_commande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  date_livraison TIMESTAMP NULL,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des détails de commande
CREATE TABLE details_commande (
  id INT PRIMARY KEY AUTO_INCREMENT,
  commande_id INT,
  plat_id INT,
  quantite INT NOT NULL,
  prix_unitaire DECIMAL(10,2) NOT NULL,
  sous_total DECIMAL(10,2) NOT NULL,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
  FOREIGN KEY (plat_id) REFERENCES plats(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des avis
CREATE TABLE avis (
  id INT PRIMARY KEY AUTO_INCREMENT,
  utilisateur_id INT,
  plat_id INT,
  note INT CHECK (note BETWEEN 1 AND 5),
  commentaire TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  FOREIGN KEY (plat_id) REFERENCES plats(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des favoris
CREATE TABLE IF NOT EXISTS favoris (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  plat_id INT NOT NULL,
  date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  FOREIGN KEY (plat_id) REFERENCES plats(id) ON DELETE CASCADE,
  UNIQUE KEY unique_favori (utilisateur_id, plat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertion des catégories
INSERT INTO categories (nom, description) VALUES
('Entrées', 'Petits plats pour commencer votre repas'),
('Plats Principaux', 'Nos spécialités principales'),
('Accompagnements', 'Pour accompagner vos plats'),
('Desserts', 'Pour terminer en douceur'),
('Boissons', 'Boissons traditionnelles et rafraîchissantes');

-- Insertion des plats
INSERT INTO plats (nom, description, prix, image_url, categorie_id, est_populaire, ingredients) VALUES
-- Entrées
('Pastels', 'Délicieux beignets farcis à la viande hachée et aux épices', 6.50, 'assets/images/pastels.svg', 1, 1, 'Pâte à beignet, viande hachée, oignons, épices'),
('Accras de Poisson', 'Beignets de poisson croustillants servis avec une sauce pimentée', 7.50, 'assets/images/accras.svg', 1, 1, 'Poisson frais, farine, oignons, piments'),
('Salade Yassa', 'Salade fraîche à base d''oignons marinés et de poulet grillé', 8.00, 'assets/images/salade-yassa.svg', 1, 0, 'Oignons, poulet, citron, moutarde'),

-- Plats Principaux
('Thiéboudienne', 'Le plat national sénégalais : riz au poisson et légumes', 16.90, 'assets/images/thieboudienne.svg', 2, 1, 'Riz, poisson, légumes, sauce tomate'),
('Mafé', 'Ragoût de viande à la sauce arachide, servi avec du riz', 15.95, 'assets/images/mafe.svg', 2, 1, 'Viande de bœuf, sauce arachide, légumes, riz'),
('Poulet Yassa', 'Poulet mariné aux oignons et citron, accompagné de riz', 14.90, 'assets/images/poulet-yassa.svg', 2, 1, 'Poulet, oignons, citron, riz'),
('Attieke Poisson', 'Couscous de manioc servi avec du poisson grillé et légumes', 17.50, 'assets/images/attieke.svg', 2, 1, 'Manioc, poisson, légumes, sauce'),
('Ndolé', 'Ragoût de feuilles amères avec viande et crevettes', 18.90, 'assets/images/ndole.svg', 2, 1, 'Feuilles de ndolé, viande, crevettes, arachides'),
('Alloco', 'Plantains mûrs frits servis avec une sauce épicée', 12.50, 'assets/images/téléchargement (9).jpg', 2, 1, 'Plantains, huile, épices, sauce pimentée'),

-- Accompagnements
('Riz Blanc', 'Riz parfumé cuit à la perfection', 3.50, 'assets/images/riz.svg', 3, 0, 'Riz basmati'),
('Attiéké', 'Couscous traditionnel de manioc', 4.00, 'assets/images/attieke-simple.svg', 3, 0, 'Manioc fermenté'),
('Légumes Sautés', 'Assortiment de légumes africains sautés', 5.50, 'assets/images/legumes.svg', 3, 0, 'Légumes de saison, épices'),

-- Desserts
('Dégué', 'Dessert à base de yaourt et de boulettes de mil', 6.90, 'assets/images/degue.svg', 4, 1, 'Mil, yaourt, sucre'),
('Thiakry', 'Couscous sucré au lait caillé et raisins secs', 5.90, 'assets/images/thiakry.svg', 4, 0, 'Couscous, lait caillé, raisins secs'),
('Beignets de Bananes', 'Bananes frites enrobées de pâte sucrée', 5.50, 'assets/images/beignets-bananes.svg', 4, 1, 'Bananes, pâte à beignet, sucre'),

-- Boissons
('Bissap', 'Boisson rafraîchissante à base d''hibiscus', 3.90, 'assets/images/bissap.svg', 5, 1, 'Fleurs d''hibiscus, sucre, menthe'),
('Gingembre', 'Jus de gingembre fait maison', 3.90, 'assets/images/gingembre.svg', 5, 1, 'Gingembre frais, citron, sucre'),
('Bouye', 'Jus de fruit de baobab', 4.50, 'assets/images/bouye.svg', 5, 0, 'Fruit de baobab, sucre');

-- Création d'un utilisateur administrateur
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Admin', 'System', 'admin@guindofood.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Ajout de quelques plats favoris de démonstration
INSERT INTO favoris (utilisateur_id, plat_id) VALUES
(1, 1),
(1, 2),
(1, 3);

-- Ajout de quelques commandes de démonstration
INSERT INTO commandes (utilisateur_id, statut, montant_total, adresse_livraison, nom_client, email_client, telephone_client, mode_paiement) VALUES
(1, 'livree', 45.90, '123 Rue de la Livraison, 75001 Paris', 'John Doe', 'john@example.com', '0123456789', 'livraison'),
(1, 'en_preparation', 32.50, '456 Avenue de la Commande, 75002 Paris', 'John Doe', 'john@example.com', '0123456789', 'carte'),
(1, 'en_attente', 28.75, '789 Boulevard du Test, 75003 Paris', 'John Doe', 'john@example.com', '0123456789', 'livraison');

-- Ajout des détails des commandes
INSERT INTO details_commande (commande_id, plat_id, quantite, prix_unitaire, sous_total) VALUES
(1, 1, 2, 15.95, 31.90),
(1, 2, 1, 14.00, 14.00),
(2, 3, 2, 16.25, 32.50),
(3, 4, 1, 28.75, 28.75);

-- Table des réservations
CREATE TABLE IF NOT EXISTS reservations (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  telephone VARCHAR(20) NOT NULL,
  date_reservation DATE NOT NULL,
  heure_reservation TIME NOT NULL,
  nombre_personnes INT NOT NULL,
  message TEXT,
  statut ENUM('en_attente', 'confirmee', 'annulee') DEFAULT 'en_attente',
  date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertion de quelques réservations de démonstration
INSERT INTO reservations (nom, email, telephone, date_reservation, heure_reservation, nombre_personnes, message, statut) VALUES
('Jean Dupont', 'jean@example.com', '0612345678', '2025-05-20', '19:30:00', 4, 'Table près de la fenêtre si possible', 'confirmee'),
('Marie Martin', 'marie@example.com', '0698765432', '2025-05-21', '20:00:00', 2, 'Anniversaire de mariage', 'en_attente');

