-- Base de données pour l'application Zitouna Banque
CREATE DATABASE IF NOT EXISTS zitouna_bank;
USE zitouna_bank;

-- Table des succursales bancaires
CREATE TABLE IF NOT EXISTS succursales (
    code_bancaire VARCHAR(20) PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    lieu VARCHAR(200) NOT NULL,
    stock_monnaie DECIMAL(15,2) DEFAULT 0.00,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des employés
CREATE TABLE IF NOT EXISTS employes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    cin VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    code_succursale VARCHAR(20),
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (code_succursale) REFERENCES succursales(code_bancaire) ON DELETE SET NULL
);

-- Table des clients/comptes bancaires
CREATE TABLE IF NOT EXISTS comptes_bancaires (
    numero_compte VARCHAR(12) PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    age INT NOT NULL,
    cin VARCHAR(20) UNIQUE NOT NULL,
    solde DECIMAL(15,2) DEFAULT 0.00,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    type_client ENUM('normal', 'vip') DEFAULT 'normal',
    employe_createur INT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employe_createur) REFERENCES employes(id) ON DELETE SET NULL
);

-- Table des transactions
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_transaction ENUM('depot', 'retrait', 'transfert') NOT NULL,
    compte_source VARCHAR(12),
    compte_destination VARCHAR(12),
    montant DECIMAL(15,2) NOT NULL,
    description TEXT,
    employe_executeur INT,
    date_transaction TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (compte_source) REFERENCES comptes_bancaires(numero_compte) ON DELETE CASCADE,
    FOREIGN KEY (compte_destination) REFERENCES comptes_bancaires(numero_compte) ON DELETE CASCADE,
    FOREIGN KEY (employe_executeur) REFERENCES employes(id) ON DELETE SET NULL
);

-- Table des demandes de prêts
CREATE TABLE IF NOT EXISTS demandes_prets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_compte VARCHAR(12) NOT NULL,
    type_pret ENUM('voiture', 'maison', 'commerciale', 'autre') NOT NULL,
    montant_demande DECIMAL(15,2) NOT NULL,
    duree_mois INT NOT NULL,
    description TEXT,
    statut ENUM('en_attente', 'approuve', 'rejete') DEFAULT 'en_attente',
    employe_traiteur INT,
    date_demande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_traitement TIMESTAMP NULL,
    FOREIGN KEY (numero_compte) REFERENCES comptes_bancaires(numero_compte) ON DELETE CASCADE,
    FOREIGN KEY (employe_traiteur) REFERENCES employes(id) ON DELETE SET NULL
);

-- Table des tickets (pour l'impression)
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_ticket ENUM('depot', 'retrait', 'transfert', 'historique', 'statistiques', 'pret') NOT NULL,
    numero_compte VARCHAR(12),
    contenu TEXT NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (numero_compte) REFERENCES comptes_bancaires(numero_compte) ON DELETE CASCADE
);

-- Insertion des données de test
INSERT INTO succursales (code_bancaire, nom, lieu, stock_monnaie) VALUES
('ZB001', 'Succursale Centre-Ville', 'Avenue Habib Bourguiba, Tunis', 500000.00),
('ZB002', 'Succursale Manouba', 'Rue de la République, Manouba', 300000.00),
('ZB003', 'Succursale Sfax', 'Avenue Hedi Chaker, Sfax', 400000.00);

-- Insertion d'un admin par défaut
INSERT INTO employes (nom, prenom, cin, email, mot_de_passe, code_succursale) VALUES
('Admin', 'System', '00000000', 'admin@zitouna.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ZB001');
-- Mot de passe: Admin (hashé avec bcrypt)

