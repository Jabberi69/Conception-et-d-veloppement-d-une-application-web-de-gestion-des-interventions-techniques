-- ============================================================
-- BASE DE DONNÉES : Tunisair Handling - Consolidated Setup
-- Contains: Base Schema + Matricule Migration + OTP Table + Bureau Column
-- ============================================================

CREATE DATABASE IF NOT EXISTS tunisair_handling CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tunisair_handling;

-- ============================================================
-- TABLE : sites
-- ============================================================
CREATE TABLE IF NOT EXISTS sites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    type ENUM('siege', 'aeroport', 'departement') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO sites (nom, type) VALUES
('Siège Principal', 'siege'),
('Aéroport Tunis Carthage', 'aeroport'),
('Aéroport Sfax Thyna', 'aeroport'),
('Aéroport Monastir Habib Bourguiba', 'aeroport'),
('Aéroport Djerba Zarzis', 'aeroport'),
('Aéroport Tozeur Nefta', 'aeroport'),
('Aéroport Tabarka', 'aeroport'),
('Département Informatique', 'departement'),
('Département RH', 'departement'),
('Département Comptabilité', 'departement'),
('Département Technique', 'departement'),
('Département Commercial', 'departement')
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- TABLE : categories
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO categories (nom) VALUES
('Informatique'),
('Réseau'),
('Téléphonique'),
('Système d exploitation'),
('Antivirus'),
('Mécanique'),
('Électrique'),
('Hydraulique')
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- TABLE : sources
-- ============================================================
CREATE TABLE IF NOT EXISTS sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO sources (nom) VALUES
('Téléphone'),
('Email'),
('Direct'),
('Formulaire web'),
('Autre')
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- TABLE : equipements
-- ============================================================
CREATE TABLE IF NOT EXISTS equipements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    type VARCHAR(100),
    site_id INT,
    actif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE SET NULL
);

INSERT INTO equipements (nom, type, site_id) VALUES
('PC Bureau 204', 'Informatique', 8),
('Imprimante RDC', 'Informatique', 1),
('Serveur principal', 'Informatique', 8),
('Téléphone standard #12', 'Téléphonique', 1),
('Bus passagers #3', 'Mécanique', 2),
('Bus passagers #5', 'Mécanique', 2),
('GPU Générateur #7', 'Électrique', 2),
('Plateforme de levage #2', 'Mécanique', 2),
('ASU Unité démarrage #1', 'Mécanique', 2),
('Chariot bagages #12', 'Mécanique', 2),
('Escalier passagers #2', 'Mécanique', 2),
('Tracteur avion #1', 'Mécanique', 2),
('Tapis bagages #4', 'Mécanique', 2),
('Véhicule sanitaire #1', 'Mécanique', 2)
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- TABLE : types_panne
-- ============================================================
CREATE TABLE IF NOT EXISTS types_panne (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    categorie_id INT,
    actif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

INSERT INTO types_panne (nom, categorie_id) VALUES
('Panne moteur / mécanique', 6),
('Panne électrique', 7),
('Panne hydraulique', 8),
('Pneu crevé / problème roues', 6),
('Panne système de freinage', 6),
('Défaillance système de levage', 8),
('Problème carburant / batterie', 6),
('Dommage structurel / carrosserie', 6),
('Panne réseau / connexion', 2),
('Virus / Malware', 5),
('Écran défaillant', 1),
('Clavier / souris défaillant', 1),
('Problème système exploitation', 3),
('Téléphone hors service', 4),
('Problème messagerie', 2)
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- TABLE : utilisateurs
-- ============================================================
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(6) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin', 'technicien', 'utilisateur') NOT NULL DEFAULT 'utilisateur',
    telephone VARCHAR(20),
    service VARCHAR(100),
    actif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Note: The default password for all default users is 'password'
-- Hash generated using password_hash('password', PASSWORD_DEFAULT)
INSERT INTO utilisateurs (id, matricule, nom, prenom, email, mot_de_passe, role, telephone, service) VALUES
(1, '100001', 'Admin', 'Système', 'admin@tunisairhandling.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+216 71 000 000', 'DSI'),
(2, '100002', 'Ben Salem', 'Ali', 'ali.bensalem@tunisairhandling.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technicien', '+216 71 000 001', 'Technique'),
(3, '100003', 'Trabelsi', 'Sami', 'sami.trabelsi@tunisairhandling.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technicien', '+216 71 000 002', 'Technique'),
(4, '100004', 'Karray', 'Mehdi', 'mehdi.karray@tunisairhandling.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technicien', '+216 71 000 003', 'Technique'),
(5, '100005', 'Jabberi', 'Ahmed', 'ahmed@tunisairhandling.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'utilisateur', '+216 28 018 801', 'Informatique')
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- TABLE : interventions
-- ============================================================
CREATE TABLE IF NOT EXISTS interventions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(20) UNIQUE,
    technicien_id INT,
    utilisateur_id INT,
    equipement_id INT,
    type_panne_id INT,
    categorie_id INT,
    source_id INT,
    site_id INT,
    type ENUM('incident', 'demande') DEFAULT 'incident',
    priorite ENUM('haute', 'normal', 'faible') DEFAULT 'normal',
    statut ENUM('en_attente', 'en_cours', 'escaladee', 'terminee') DEFAULT 'en_attente',
    bureau VARCHAR(50) DEFAULT NULL, -- Added to match form submissions
    description TEXT,
    actions_effectuees TEXT,
    commentaire_resolution TEXT,
    date_debut DATETIME,
    date_fin DATETIME,
    duree_minutes INT DEFAULT 0,
    escalade_validee TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (technicien_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    FOREIGN KEY (equipement_id) REFERENCES equipements(id) ON DELETE SET NULL,
    FOREIGN KEY (type_panne_id) REFERENCES types_panne(id) ON DELETE SET NULL,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE SET NULL,
    FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE SET NULL
);

-- ============================================================
-- TABLE : historique_statuts
-- ============================================================
CREATE TABLE IF NOT EXISTS historique_statuts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    intervention_id INT NOT NULL,
    ancien_statut VARCHAR(50),
    nouveau_statut VARCHAR(50) NOT NULL,
    utilisateur_id INT,
    commentaire TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (intervention_id) REFERENCES interventions(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- ============================================================
-- TABLE : taches
-- ============================================================
CREATE TABLE IF NOT EXISTS taches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    priorite ENUM('haute', 'normal', 'faible') DEFAULT 'normal',
    terminee TINYINT(1) DEFAULT 0,
    utilisateur_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

INSERT INTO taches (titre, priorite, terminee, utilisateur_id) VALUES
('Vérifier les interventions urgentes du jour', 'haute', 0, 1),
('Affecter technicien au Bus passagers #3', 'haute', 0, 1),
('Suivre réparation GPU #7', 'normal', 0, 1),
('Clôturer intervention Chariots #12', 'normal', 1, 1),
('Rapport mensuel généré', 'faible', 1, 1)
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- TABLE : otp_codes (2FA)
-- ============================================================
CREATE TABLE IF NOT EXISTS otp_codes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    code        VARCHAR(6) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- ============================================================
-- DONNÉES DE TEST : interventions
-- ============================================================
INSERT INTO interventions (reference, technicien_id, equipement_id, type_panne_id, categorie_id, source_id, site_id, type, priorite, statut, description, date_debut) VALUES
('INT-2025-001', 2, 5, 1, 6, 1, 2, 'incident', 'haute', 'en_cours', 'Le moteur du bus présente des ratés au démarrage et une fumée noire à l échappement.', '2025-06-08 09:30:00'),
('INT-2025-002', 3, 7, 2, 7, 2, 2, 'incident', 'normal', 'en_attente', 'Le générateur ne démarre plus depuis ce matin.', '2025-06-07 14:00:00'),
('INT-2025-003', 4, 10, 4, 6, 1, 2, 'incident', 'normal', 'terminee', 'Pneu avant gauche crevé lors du traitement bagages.', '2025-06-05 08:00:00'),
('INT-2025-004', 2, 11, 3, 8, 3, 2, 'incident', 'haute', 'escaladee', 'Panne du système hydraulique de l escalier passagers.', '2025-06-04 10:00:00'),
('INT-2025-005', 3, 12, 5, 6, 1, 2, 'incident', 'faible', 'en_attente', 'Problème de frein détecté lors de la vérification périodique.', '2025-06-03 16:00:00')
ON DUPLICATE KEY UPDATE reference=reference;

UPDATE interventions SET date_fin = '2025-06-06 11:00:00', duree_minutes = 1620, actions_effectuees = 'Remplacement du pneu avant gauche. Test effectué.', commentaire_resolution = 'Pneu remplacé, véhicule opérationnel.' WHERE reference = 'INT-2025-003';
