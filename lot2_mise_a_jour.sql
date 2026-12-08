-- Mise à jour d'une base déjà installée pour le lot 2 (L1, L3 et L4).
-- Inutile si la base est recréée avec bricotheque.sql puis bricotheque_donnees.sql.
USE bricotheque;

-- L3 : l'état des lieux au retour
ALTER TABLE emprunts
  ADD COLUMN IF NOT EXISTS etat_retour VARCHAR(12),
  ADD COLUMN IF NOT EXISTS commentaire_retour TEXT;

-- L1 : les cotisations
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

-- Données de test
UPDATE emprunts SET etat_retour = 'identique' WHERE id IN (8, 9, 11);
UPDATE emprunts SET etat_retour = 'incomplet', commentaire_retour = 'Il manquait le foret de 6 mm dans la mallette.' WHERE id = 10;

INSERT IGNORE INTO cotisations (membre_id, annee, montant, date_paiement, moyen) VALUES
(1, 2025, 15.00, '2025-09-03', 'especes'),
(5, 2025, 15.00, '2025-09-03', 'cheque'),
(2, 2025, 15.00, '2025-10-04', 'especes'),
(1, 2026, 15.00, '2026-01-07', 'especes'),
(5, 2026, 15.00, '2026-01-07', 'cheque'),
(2, 2026, 15.00, '2026-01-10', 'cheque'),
(3, 2026, 15.00, '2026-01-17', 'especes');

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

-- Lot 2 (L4) : les ateliers (durée en minutes). « Affûter ses outils » est complet, « Poser une étagère » est passé.
INSERT IGNORE INTO ateliers (titre, description, date_atelier, duree, nb_places) VALUES
('Réparer son vélo', 'Crevaison, freins, dérailleur : on apprend les réparations de base sur son propre vélo. Venez avec votre vélo.', '2026-12-19 10:00:00', 120, 8),
('Débuter en menuiserie', 'Mesurer, scier droit, assembler : on fabrique ensemble un petit tabouret. Aucun niveau demandé.', '2027-01-09 10:00:00', 120, 6),
('Affûter ses outils', 'Ciseaux à bois, rabots, sécateurs : les bons gestes pour garder des outils tranchants.', '2027-01-16 10:00:00', 90, 2),
('Poser une étagère', 'Choisir ses chevilles, percer au bon endroit et mettre à niveau.', '2026-11-21 10:00:00', 90, 6);

INSERT IGNORE INTO inscriptions_ateliers (atelier_id, membre_id, date_inscription) VALUES
(1, 2, '2026-12-01 18:30:00'),
(1, 3, '2026-12-02 09:15:00'),
(2, 4, '2026-12-03 20:00:00'),
(3, 2, '2026-12-04 12:00:00'),
(3, 3, '2026-12-05 17:45:00'),
(4, 2, '2026-11-10 19:00:00'),
(4, 4, '2026-11-12 08:20:00');
