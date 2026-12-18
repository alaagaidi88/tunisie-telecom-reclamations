-- ============================================================
--  Base de données : Plateforme de gestion des réclamations
--  et des interventions techniques - Tunisie Telecom
-- ============================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS tt_reclamations
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE tt_reclamations;

-- ------------------------------------------------------------
-- Table : users (Clients, Administrateurs, Techniciens)
-- ------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    role ENUM('client','admin','technicien') NOT NULL DEFAULT 'client',
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table : techniciens (informations complémentaires)
-- ------------------------------------------------------------
CREATE TABLE techniciens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    matricule VARCHAR(20) NOT NULL UNIQUE,
    specialite ENUM('Internet','Fibre optique','Réseau','Téléphonie','Polyvalent') NOT NULL DEFAULT 'Polyvalent',
    gouvernorat_zone VARCHAR(50) NOT NULL,
    disponibilite ENUM('disponible','occupé','indisponible') NOT NULL DEFAULT 'disponible',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table : reclamations
-- ------------------------------------------------------------
CREATE TABLE reclamations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(20) NOT NULL UNIQUE,
    client_id INT NOT NULL,
    type_panne ENUM('Internet','Fibre optique','Réseau','Téléphonie') NOT NULL,
    objet VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    gouvernorat VARCHAR(50) NOT NULL,
    numero_ligne VARCHAR(30) NOT NULL,
    urgence ENUM('Faible','Moyenne','Élevée','Critique') NOT NULL DEFAULT 'Moyenne',
    priorite ENUM('Faible','Moyenne','Élevée','Critique') NOT NULL DEFAULT 'Moyenne',
    photo VARCHAR(255) NULL,
    statut ENUM('Nouvelle','En attente','Affectée','En cours','Résolue','Fermée','Rejetée') NOT NULL DEFAULT 'Nouvelle',
    technicien_id INT NULL,
    satisfaction TINYINT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME NULL,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (technicien_id) REFERENCES techniciens(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table : interventions
-- ------------------------------------------------------------
CREATE TABLE interventions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reclamation_id INT NOT NULL,
    technicien_id INT NOT NULL,
    statut_acceptation ENUM('en_attente','acceptée','refusée') NOT NULL DEFAULT 'en_attente',
    motif_refus VARCHAR(255) NULL,
    commentaire TEXT NULL,
    photo_avant VARCHAR(255) NULL,
    photo_apres VARCHAR(255) NULL,
    rapport TEXT NULL,
    date_affectation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_acceptation DATETIME NULL,
    date_cloture DATETIME NULL,
    FOREIGN KEY (reclamation_id) REFERENCES reclamations(id) ON DELETE CASCADE,
    FOREIGN KEY (technicien_id) REFERENCES techniciens(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table : historique_statuts (traçabilité complète)
-- ------------------------------------------------------------
CREATE TABLE historique_statuts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reclamation_id INT NOT NULL,
    ancien_statut VARCHAR(30) NULL,
    nouveau_statut VARCHAR(30) NOT NULL,
    modifie_par INT NOT NULL,
    commentaire VARCHAR(255) NULL,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reclamation_id) REFERENCES reclamations(id) ON DELETE CASCADE,
    FOREIGN KEY (modifie_par) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table : notifications
-- ------------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reclamation_id INT NULL,
    message VARCHAR(255) NOT NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reclamation_id) REFERENCES reclamations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
