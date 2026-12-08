CREATE DATABASE IF NOT EXISTS bricotheque CHARACTER SET utf8mb4;
USE bricotheque;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS membres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pseudo VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
  est_benevole BOOLEAN NOT NULL DEFAULT 0,
  est_admin BOOLEAN NOT NULL DEFAULT 0,
  tentatives INT NOT NULL DEFAULT 0,
  bloque_jusqua DATETIME
);

CREATE TABLE IF NOT EXISTS outils (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  categorie_id INT NOT NULL,
  photo VARCHAR(255),
  date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS exemplaires (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_inventaire VARCHAR(20) NOT NULL UNIQUE,
  outil_id INT NOT NULL,
  etat VARCHAR(10) NOT NULL,
  retire BOOLEAN NOT NULL DEFAULT 0,
  FOREIGN KEY (outil_id) REFERENCES outils(id)
);

CREATE TABLE IF NOT EXISTS emprunts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  membre_id INT,
  exemplaire_id INT NOT NULL,
  date_demande DATETIME DEFAULT CURRENT_TIMESTAMP,
  date_debut DATE NOT NULL,
  date_retour_prevue DATE NOT NULL,
  date_retour_reelle DATE,
  statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
  etat_retour VARCHAR(12),
  commentaire_retour TEXT,
  FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE SET NULL,
  FOREIGN KEY (exemplaire_id) REFERENCES exemplaires(id)
);

CREATE TABLE IF NOT EXISTS avis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  emprunt_id INT NOT NULL UNIQUE,
  note TINYINT NOT NULL,
  commentaire TEXT NOT NULL,
  date_avis DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (emprunt_id) REFERENCES emprunts(id)
);

-- Lot 2 (L1) : les cotisations, payées au local pour une année civile
CREATE TABLE IF NOT EXISTS cotisations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  membre_id INT,
  annee SMALLINT NOT NULL,
  montant DECIMAL(5,2) NOT NULL,
  date_paiement DATE NOT NULL,
  moyen VARCHAR(10) NOT NULL,
  UNIQUE (membre_id, annee),
  FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE SET NULL
);

-- Lot 2 (L4) : les ateliers du samedi et les inscriptions des membres
CREATE TABLE IF NOT EXISTS ateliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  date_atelier DATETIME NOT NULL,
  duree INT NOT NULL,
  nb_places INT NOT NULL
);

CREATE TABLE IF NOT EXISTS inscriptions_ateliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  atelier_id INT NOT NULL,
  membre_id INT NOT NULL,
  date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (atelier_id, membre_id),
  FOREIGN KEY (atelier_id) REFERENCES ateliers(id),
  FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
);
