-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS BusCampus;
USE BusCampus;

-- جدول المستخدمين
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(20) UNIQUE NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    telephone VARCHAR(20),
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('etudiant', 'moderateur', 'admin', 'comptable') DEFAULT 'etudiant',
    residence ENUM('resident', 'non_resident') DEFAULT 'non_resident',
    justificatif VARCHAR(255),
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول خطوط النقل
CREATE TABLE IF NOT EXISTS lignes_bus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_ligne VARCHAR(100) NOT NULL,
    itineraire TEXT,
    horaires VARCHAR(200),
    places_total INT DEFAULT 50,
    places_disponibles INT DEFAULT 50,
    date_limite DATE,
    statut ENUM('active', 'inactive') DEFAULT 'active'
);

-- جدول طلبات التسجيل
CREATE TABLE IF NOT EXISTS demandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    ligne_id INT NOT NULL,
    date_demande DATE,
    statut ENUM('en_attente', 'acceptee', 'refusee', 'liste_attente') DEFAULT 'en_attente',
    justificatif VARCHAR(255),
    date_traitement DATE,
    moderateur_id INT,
    FOREIGN KEY (etudiant_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (ligne_id) REFERENCES lignes_bus(id),
    FOREIGN KEY (moderateur_id) REFERENCES utilisateurs(id)
);

-- جدول المدفوعات
CREATE TABLE IF NOT EXISTS paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    montant DECIMAL(10,2) DEFAULT 500,
    date_paiement DATE,
    statut ENUM('paye', 'en_attente', 'echoue') DEFAULT 'en_attente',
    mode_paiement VARCHAR(50),
    reference_paiement VARCHAR(100),
    FOREIGN KEY (etudiant_id) REFERENCES utilisateurs(id)
);

-- جدول الإعلانات
CREATE TABLE IF NOT EXISTS annonces (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    contenu TEXT NOT NULL,
    categorie VARCHAR(50),
    date_publication TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    moderateur_id INT NOT NULL,
    FOREIGN KEY (moderateur_id) REFERENCES utilisateurs(id)
);

-- جدول الشكاوى
CREATE TABLE IF NOT EXISTS reclamations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    sujet VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('en_attente', 'traitee') DEFAULT 'en_attente',
    reponse TEXT,
    FOREIGN KEY (etudiant_id) REFERENCES utilisateurs(id)
);

-- إدخال بيانات تجريبية
INSERT INTO utilisateurs (matricule, nom, prenom, email, mot_de_passe, role, residence) VALUES
('20231238', 'Djatou', 'Imene', 'imene@univ.dz', '$2y$10$YourHashedPassword', 'etudiant', 'non_resident'),
('20231235', 'Djatou', 'Kawther', 'kawther@univ.dz', '$2y$10$YourHashedPassword', 'etudiant', 'resident'),
('771111001', 'Admin', 'Système', 'admin@bus-campus.dz', '$2y$10$YourHashedPassword', 'moderateur', 'resident');
('20231218', 'Djatou', 'ismail', 'ismail@univ.dz', '$2y$10$YourHashedPassword', 'etudiant', 'non_resident'),

-- إدخال خطوط نقل تجريبية
INSERT INTO lignes_bus (nom_ligne, itineraire, horaires, places_disponibles, date_limite) VALUES
('Ligne A - Campus Centre', 'Université → Centre-ville → Université', '08:00, 12:00, 16:00', 45, '2025-06-30'),
('Ligne B - Cité Universitaire', 'Université → Cité Universitaire → Université', '07:30, 13:00, 17:30', 30, '2025-06-30'),
('Transport Nocturne', 'Université → Campus → Université', '21:00, 22:00, 23:00', 50, '2025-06-25');