-- ============================================================
-- AJEVAM - Base de données de la plateforme de cotisations
-- ============================================================



-- ------------------------------------------------------------
-- Utilisateurs (membres + administrateurs)
-- ------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    telephone VARCHAR(20),
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('membre','admin') NOT NULL DEFAULT 'membre',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Types de cotisation et leurs bornes (modifiables par l'admin)
-- ------------------------------------------------------------
CREATE TABLE cotisations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_cotisation ENUM('mensuelle','annuelle') NOT NULL UNIQUE,
    montant_min DECIMAL(10,2) NOT NULL,
    montant_max DECIMAL(10,2) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Paiements
-- ------------------------------------------------------------
CREATE TABLE paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    membre_id INT NOT NULL,
    cotisation_id INT NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    mode_paiement ENUM('especes','virement','en_ligne') NOT NULL,
    reference VARCHAR(60) UNIQUE NOT NULL,
    statut ENUM('en_attente','confirme','refuse') NOT NULL DEFAULT 'en_attente',
    date_paiement DATETIME NOT NULL,
    date_confirmation DATETIME DEFAULT NULL,
    traite_par INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (membre_id) REFERENCES users(id),
    FOREIGN KEY (cotisation_id) REFERENCES cotisations(id),
    FOREIGN KEY (traite_par) REFERENCES users(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Données de départ
-- ------------------------------------------------------------

-- Bornes de cotisation par défaut (utilisées par membre/cotisation.php
-- et modifiables depuis admin/cotisations.php)
INSERT INTO cotisations (type_cotisation, montant_min, montant_max, description) VALUES
('mensuelle', 100.00, 1000.00, 'Cotisation mensuelle des membres AJEVAM'),
('annuelle', 300.00, 1000.00, 'Cotisation annuelle des membres AJEVAM');

-- Compte administrateur par défaut
-- Email : admin@ajevam.org / Mot de passe : admin123
-- !! À CHANGER IMMÉDIATEMENT APRÈS INSTALLATION !!
INSERT INTO users (nom, prenom, email, telephone, mot_de_passe, role) VALUES
('Admin', 'AJEVAM', 'admin@ajevam.org', '', '$2b$10$qo5R3cxvc8wlcgEw3NjF5uLQKNskbZb80vmyZfsxtMgb9Q56A7uwa', 'admin');
-- Le hash ci-dessus correspond à "admin123" (vérifié avec password_hash / password_verify)
