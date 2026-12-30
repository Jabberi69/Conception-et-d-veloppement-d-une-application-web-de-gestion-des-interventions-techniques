-- ============================================================
-- MIGRATION : Matricule + OTP
-- Exécuter dans phpMyAdmin sur la base tunisair_handling
-- ============================================================

-- 1. Ajouter colonne matricule à utilisateurs
ALTER TABLE utilisateurs 
ADD COLUMN matricule VARCHAR(6) UNIQUE AFTER id;

-- 2. Attribuer des matricules aux comptes existants
UPDATE utilisateurs SET matricule = '100001' WHERE id = 1; -- admin
UPDATE utilisateurs SET matricule = '100002' WHERE id = 2; -- Ali Ben Salem
UPDATE utilisateurs SET matricule = '100003' WHERE id = 3; -- Sami Trabelsi
UPDATE utilisateurs SET matricule = '100004' WHERE id = 4; -- Mehdi Karray
UPDATE utilisateurs SET matricule = '100005' WHERE id = 5; -- Ahmed Jabberi

-- 3. Rendre matricule NOT NULL après remplissage
ALTER TABLE utilisateurs 
MODIFY COLUMN matricule VARCHAR(6) NOT NULL;

-- 4. Créer table OTP
CREATE TABLE IF NOT EXISTS otp_codes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    code        VARCHAR(6) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
