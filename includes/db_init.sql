-- =====================================================
-- e-Campus : Base de données complète
-- Exécuter dans phpMyAdmin ou console MySQL
-- =====================================================

CREATE DATABASE IF NOT EXISTS ecampus
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ecampus;

-- =====================================================
-- Utilisateurs (admin, enseignants, étudiants, parents)
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL,
    prenom VARCHAR(80) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('directeur','enseignant','etudiant','surveillant') NOT NULL DEFAULT 'etudiant',
    telephone VARCHAR(30) DEFAULT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- Années académiques (2024-2025, 2025-2026, ...)
-- =====================================================
CREATE TABLE IF NOT EXISTS annees_academiques (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(20) NOT NULL UNIQUE,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- =====================================================
-- Classes (Licence 1 Info, Master 2 Réseaux, ...)
-- =====================================================
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    niveau VARCHAR(50) DEFAULT NULL,
    annee_id INT NOT NULL,
    effectif_max INT DEFAULT 60,
    FOREIGN KEY (annee_id) REFERENCES annees_academiques(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- Matières (Algorithmique, Base de données, ...)
-- =====================================================
CREATE TABLE IF NOT EXISTS matieres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(150) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    credits INT DEFAULT 3,
    description TEXT DEFAULT NULL
) ENGINE=InnoDB;

-- =====================================================
-- Enseignements : matière x classe x enseignant x année
-- =====================================================
CREATE TABLE IF NOT EXISTS enseignements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matiere_id INT NOT NULL,
    classe_id INT NOT NULL,
    enseignant_id INT NOT NULL,
    annee_id INT NOT NULL,
    volume_horaire INT NOT NULL DEFAULT 30,
    heures_effectuees INT NOT NULL DEFAULT 0,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE,
    FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (annee_id) REFERENCES annees_academiques(id) ON DELETE CASCADE,
    UNIQUE KEY uq_enseignement (matiere_id, classe_id, annee_id)
) ENGINE=InnoDB;

-- =====================================================
-- Inscription étudiants dans classes
-- =====================================================
CREATE TABLE IF NOT EXISTS etudiants_classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    classe_id INT NOT NULL,
    annee_id INT NOT NULL,
    FOREIGN KEY (etudiant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (annee_id) REFERENCES annees_academiques(id) ON DELETE CASCADE,
    UNIQUE KEY uq_inscription (etudiant_id, annee_id)
) ENGINE=InnoDB;

-- =====================================================
-- Emplois du temps hebdomadaires
-- =====================================================
CREATE TABLE IF NOT EXISTS emplois_temps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enseignement_id INT NOT NULL,
    jour_semaine ENUM('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi') NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    salle VARCHAR(50) DEFAULT NULL,
    FOREIGN KEY (enseignement_id) REFERENCES enseignements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- Ressources pédagogiques (PDF, liens, ...)
-- =====================================================
CREATE TABLE IF NOT EXISTS ressources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enseignement_id INT NOT NULL,
    titre VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    fichier VARCHAR(255) DEFAULT NULL,
    lien VARCHAR(500) DEFAULT NULL,
    date_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enseignement_id) REFERENCES enseignements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- Séances de cours (cahier de texte)
-- =====================================================
CREATE TABLE IF NOT EXISTS seances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enseignement_id INT NOT NULL,
    date_seance DATE NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    salle VARCHAR(50) DEFAULT NULL,
    statut ENUM('planifiee','ouverte','cloturee') NOT NULL DEFAULT 'planifiee',
    contenu TEXT DEFAULT NULL,
    activites_prochaines TEXT DEFAULT NULL,
    ouvert_le DATETIME DEFAULT NULL,
    cloture_le DATETIME DEFAULT NULL,
    FOREIGN KEY (enseignement_id) REFERENCES enseignements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- Présences / absences par séance
-- =====================================================
CREATE TABLE IF NOT EXISTS presences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seance_id INT NOT NULL,
    etudiant_id INT NOT NULL,
    present TINYINT(1) NOT NULL DEFAULT 0,
    justifie TINYINT(1) NOT NULL DEFAULT 0,
    motif VARCHAR(255) DEFAULT NULL,
    enregistre_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seance_id) REFERENCES seances(id) ON DELETE CASCADE,
    FOREIGN KEY (etudiant_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_presence (seance_id, etudiant_id)
) ENGINE=InnoDB;

-- =====================================================
-- Babillard : publications ciblées
-- =====================================================
CREATE TABLE IF NOT EXISTS babillard_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    contenu TEXT NOT NULL,
    fichier VARCHAR(255) DEFAULT NULL,
    auteur_id INT NOT NULL,
    cible_type ENUM('tous','classe','matiere','role') NOT NULL DEFAULT 'tous',
    cible_id INT DEFAULT NULL,
    cible_role ENUM('directeur','enseignant','etudiant','surveillant') DEFAULT NULL,
    date_publication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (auteur_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- SEED : données de démarrage
-- =====================================================

-- Compte directeur par défaut (mot de passe : admin123)
INSERT INTO users (nom, prenom, email, password, role) VALUES
('Directeur', 'Système', 'directeur@ecampus.local', '$2y$10$vlEqk1TjfW2FVs5xzcvnFOxxRVIFH1YVQzTdWyeK5c2Qp7C8sRZmO', 'directeur'),
('Kouassi', 'Jean', 'jean.kouassi@ecampus.local', '$2y$10$vlEqk1TjfW2FVs5xzcvnFOxxRVIFH1YVQzTdWyeK5c2Qp7C8sRZmO', 'enseignant'),
('Diallo', 'Awa', 'awa.diallo@ecampus.local', '$2y$10$vlEqk1TjfW2FVs5xzcvnFOxxRVIFH1YVQzTdWyeK5c2Qp7C8sRZmO', 'enseignant'),
('Traoré', 'Ibrahim', 'ibrahim.traore@ecampus.local', '$2y$10$vlEqk1TjfW2FVs5xzcvnFOxxRVIFH1YVQzTdWyeK5c2Qp7C8sRZmO', 'etudiant'),
('Bamba', 'Marie', 'marie.bamba@ecampus.local', '$2y$10$vlEqk1TjfW2FVs5xzcvnFOxxRVIFH1YVQzTdWyeK5c2Qp7C8sRZmO', 'etudiant'),
('Ouattara', 'Ali', 'ali.ouattara@ecampus.local', '$2y$10$vlEqk1TjfW2FVs5xzcvnFOxxRVIFH1YVQzTdWyeK5c2Qp7C8sRZmO', 'etudiant'),
('Koné', 'Fatou', 'fatou.kone@ecampus.local', '$2y$10$vlEqk1TjfW2FVs5xzcvnFOxxRVIFH1YVQzTdWyeK5c2Qp7C8sRZmO', 'surveillant');

-- Année académique active
INSERT INTO annees_academiques (libelle, date_debut, date_fin, actif) VALUES
('2025-2026', '2025-10-01', '2026-07-31', 1),
('2024-2025', '2024-10-01', '2025-07-31', 0);

-- Classes
INSERT INTO classes (nom, niveau, annee_id, effectif_max) VALUES
('Licence 1 Informatique', 'L1', 1, 60),
('Licence 2 Informatique', 'L2', 1, 50),
('Licence 3 Informatique', 'L3', 1, 40);

-- Matières
INSERT INTO matieres (libelle, code, credits, description) VALUES
('Algorithmique et Programmation', 'INFO101', 6, 'Bases de l''algorithmique et introduction à la programmation C.'),
('Base de Données', 'INFO201', 5, 'Conception et manipulation de bases de données relationnelles.'),
('Programmation Web', 'INFO202', 4, 'HTML, CSS, JavaScript, PHP.'),
('Réseaux et Sécurité', 'INFO301', 5, 'Fondements des réseaux et sécurité informatique.'),
('Génie Logiciel', 'INFO302', 4, 'Cycle de vie logiciel, UML, gestion de projet.');

-- Enseignements (matière × classe × enseignant × année)
INSERT INTO enseignements (matiere_id, classe_id, enseignant_id, annee_id, volume_horaire) VALUES
(1, 1, 2, 1, 40),
(3, 2, 3, 1, 30),
(2, 2, 2, 1, 35),
(4, 3, 3, 1, 30),
(5, 3, 2, 1, 25);

-- Inscription étudiants
INSERT INTO etudiants_classes (etudiant_id, classe_id, annee_id) VALUES
(4, 1, 1),
(5, 2, 1),
(6, 2, 1);

-- Emplois du temps
INSERT INTO emplois_temps (enseignement_id, jour_semaine, heure_debut, heure_fin, salle) VALUES
(1, 'Lundi', '08:00:00', '10:00:00', 'A101'),
(1, 'Mercredi', '10:00:00', '12:00:00', 'A101'),
(2, 'Mardi', '14:00:00', '16:00:00', 'B202'),
(3, 'Jeudi', '08:00:00', '10:00:00', 'B202'),
(4, 'Vendredi', '10:00:00', '12:00:00', 'C303');

-- Séances de démonstration
INSERT INTO seances (enseignement_id, date_seance, heure_debut, heure_fin, salle, statut, contenu) VALUES
(1, '2026-07-06', '08:00:00', '10:00:00', 'A101', 'cloturee', 'Introduction aux structures de contrôle : if, while, for. Exercices d''application.'),
(1, '2026-07-08', '10:00:00', '12:00:00', 'A101', 'ouverte', 'TP sur les tableaux en langage C.'),
(2, '2026-07-07', '14:00:00', '16:00:00', 'B202', 'planifiee', NULL);

-- Publication babillard de bienvenue
INSERT INTO babillard_posts (titre, contenu, auteur_id, cible_type) VALUES
('Bienvenue sur e-Campus', 'Bonjour à tous, la plateforme e-Campus est désormais opérationnelle. Vous pouvez consulter vos cours, ressources et absences depuis votre espace.', 1, 'tous'),
('Rentrée académique 2025-2026', 'La rentrée est officiellement lancée. Bonne année à toutes et à tous !', 1, 'tous');
