-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 08 déc. 2026 à 11:13
-- Version du serveur : 10.11.19-MariaDB
-- Version de PHP : 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

--
-- Base de données : `bricotheque`
--
CREATE DATABASE IF NOT EXISTS `bricotheque` DEFAULT CHARACTER SET utf8mb4;
USE `bricotheque`;

-- --------------------------------------------------------

--
-- Structure de la table `ateliers`
--

CREATE TABLE `ateliers` (
  `id` int(11) NOT NULL,
  `titre` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `date_atelier` datetime NOT NULL,
  `duree` int(11) NOT NULL,
  `nb_places` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `ateliers`
--

INSERT INTO `ateliers` (`id`, `titre`, `description`, `date_atelier`, `duree`, `nb_places`) VALUES
(1, 'Réparer son vélo', 'Crevaison, freins, dérailleur : on apprend les réparations de base sur son propre vélo. Venez avec votre vélo.', '2026-12-19 10:00:00', 120, 8),
(2, 'Débuter en menuiserie', 'Mesurer, scier droit, assembler : on fabrique ensemble un petit tabouret. Aucun niveau demandé.', '2027-01-09 10:00:00', 120, 6),
(3, 'Affûter ses outils', 'Ciseaux à bois, rabots, sécateurs : les bons gestes pour garder des outils tranchants.', '2027-01-16 10:00:00', 90, 2),
(4, 'Poser une étagère', 'Choisir ses chevilles, percer au bon endroit et mettre à niveau.', '2026-11-21 10:00:00', 90, 6);

-- --------------------------------------------------------

--
-- Structure de la table `avis`
--

CREATE TABLE `avis` (
  `id` int(11) NOT NULL,
  `emprunt_id` int(11) NOT NULL,
  `note` tinyint(4) NOT NULL,
  `commentaire` text NOT NULL,
  `date_avis` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `avis`
--

INSERT INTO `avis` (`id`, `emprunt_id`, `note`, `commentaire`, `date_avis`) VALUES
(1, 9, 5, 'Batteries bien chargées, parfait pour monter ma cuisine.', '2026-10-25 19:00:00'),
(2, 10, 4, 'Efficace. Il manquait un foret de 6 dans la mallette.', '2026-11-15 12:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `nom` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id`, `nom`) VALUES
(8, 'Échelles et escabeaux'),
(4, 'Jardin'),
(6, 'Mesure'),
(7, 'Nettoyage'),
(5, 'Peinture'),
(1, 'Perçage'),
(3, 'Ponçage'),
(2, 'Sciage');

-- --------------------------------------------------------

--
-- Structure de la table `cotisations`
--

CREATE TABLE `cotisations` (
  `id` int(11) NOT NULL,
  `membre_id` int(11) DEFAULT NULL,
  `annee` smallint(6) NOT NULL,
  `montant` decimal(5,2) NOT NULL,
  `date_paiement` date NOT NULL,
  `moyen` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cotisations`
--

INSERT INTO `cotisations` (`id`, `membre_id`, `annee`, `montant`, `date_paiement`, `moyen`) VALUES
(1, 1, 2025, 15.00, '2025-09-03', 'especes'),
(2, 5, 2025, 15.00, '2025-09-03', 'cheque'),
(3, 2, 2025, 15.00, '2025-10-04', 'especes'),
(4, 1, 2026, 15.00, '2026-01-07', 'especes'),
(5, 5, 2026, 15.00, '2026-01-07', 'cheque'),
(6, 2, 2026, 15.00, '2026-01-10', 'cheque'),
(7, 3, 2026, 15.00, '2026-01-17', 'especes'),
(8, 6, 2026, 15.00, '2026-12-08', 'especes');

-- --------------------------------------------------------

--
-- Structure de la table `emprunts`
--

CREATE TABLE `emprunts` (
  `id` int(11) NOT NULL,
  `membre_id` int(11) DEFAULT NULL,
  `exemplaire_id` int(11) NOT NULL,
  `date_demande` datetime DEFAULT current_timestamp(),
  `date_debut` date NOT NULL,
  `date_retour_prevue` date NOT NULL,
  `date_retour_reelle` date DEFAULT NULL,
  `statut` varchar(20) NOT NULL DEFAULT 'en_attente',
  `etat_retour` varchar(12) DEFAULT NULL,
  `commentaire_retour` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `emprunts`
--

INSERT INTO `emprunts` (`id`, `membre_id`, `exemplaire_id`, `date_demande`, `date_debut`, `date_retour_prevue`, `date_retour_reelle`, `statut`, `etat_retour`, `commentaire_retour`) VALUES
(1, 2, 10, '2026-11-12 18:00:00', '2026-11-14', '2026-11-25', NULL, 'en_cours', NULL, NULL),
(2, 3, 16, '2026-11-16 17:30:00', '2026-11-18', '2026-11-28', NULL, 'en_cours', NULL, NULL),
(3, 4, 4, '2026-11-25 19:10:00', '2026-11-28', '2026-12-12', NULL, 'en_cours', NULL, NULL),
(4, 3, 9, '2026-11-26 09:45:00', '2026-11-28', '2026-12-09', NULL, 'en_cours', NULL, NULL),
(5, 2, 1, '2026-11-23 20:00:00', '2026-12-09', '2026-12-19', '2026-12-08', 'rendu', NULL, NULL),
(6, 4, 11, '2026-11-29 11:00:00', '2026-12-12', '2026-12-23', NULL, 'en_attente', NULL, NULL),
(7, 1, 4, '2026-11-30 09:00:00', '2026-12-16', '2026-12-23', NULL, 'en_attente', NULL, NULL),
(8, 2, 7, '2026-09-30 18:02:00', '2026-10-03', '2026-10-10', '2026-10-10', 'rendu', 'identique', NULL),
(9, 3, 2, '2026-10-10 10:40:00', '2026-10-14', '2026-10-24', '2026-10-24', 'rendu', 'identique', NULL),
(10, 4, 1, '2026-10-31 21:15:00', '2026-11-04', '2026-11-11', '2026-11-14', 'rendu', 'incomplet', 'Il manquait le foret de 6 mm dans la mallette.'),
(11, 2, 12, '2026-04-01 09:00:00', '2026-04-04', '2026-04-11', '2026-04-11', 'rendu', 'identique', NULL),
(12, 2, 5, '2026-09-12 08:30:00', '2026-09-16', '2026-09-19', NULL, 'annule', NULL, NULL),
(13, 1, 18, '2026-12-08 09:55:42', '2026-12-09', '2026-12-16', '2026-12-08', 'rendu', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `exemplaires`
--

CREATE TABLE `exemplaires` (
  `id` int(11) NOT NULL,
  `numero_inventaire` varchar(20) NOT NULL,
  `outil_id` int(11) NOT NULL,
  `etat` varchar(10) NOT NULL,
  `retire` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `exemplaires`
--

INSERT INTO `exemplaires` (`id`, `numero_inventaire`, `outil_id`, `etat`, `retire`) VALUES
(1, 'PER-01', 1, 'bon', 0),
(2, 'PER-02', 1, 'neuf', 0),
(3, 'PER-03', 1, 'use', 0),
(4, 'PER-04', 2, 'use', 0),
(5, 'SCI-01', 3, 'neuf', 0),
(6, 'SCI-02', 4, 'bon', 0),
(7, 'PON-01', 5, 'bon', 0),
(8, 'PON-02', 5, 'bon', 0),
(9, 'PON-03', 6, 'use', 0),
(10, 'JAR-01', 7, 'bon', 0),
(11, 'JAR-02', 8, 'bon', 0),
(12, 'JAR-03', 9, 'use', 1),
(13, 'PEI-01', 10, 'bon', 0),
(14, 'PEI-02', 11, 'use', 0),
(15, 'MES-01', 12, 'neuf', 0),
(16, 'MES-02', 13, 'bon', 0),
(17, 'NET-01', 14, 'bon', 0),
(18, 'NET-02', 15, 'bon', 0),
(19, 'ECH-01', 16, 'bon', 0),
(20, 'ECH-02', 16, 'neuf', 0),
(21, 'ECH-03', 17, 'neuf', 0);

-- --------------------------------------------------------

--
-- Structure de la table `inscriptions_ateliers`
--

CREATE TABLE `inscriptions_ateliers` (
  `id` int(11) NOT NULL,
  `atelier_id` int(11) NOT NULL,
  `membre_id` int(11) NOT NULL,
  `date_inscription` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `inscriptions_ateliers`
--

INSERT INTO `inscriptions_ateliers` (`id`, `atelier_id`, `membre_id`, `date_inscription`) VALUES
(1, 1, 2, '2026-12-01 18:30:00'),
(2, 1, 3, '2026-12-02 09:15:00'),
(3, 2, 4, '2026-12-03 20:00:00'),
(4, 3, 2, '2026-12-04 12:00:00'),
(5, 3, 3, '2026-12-05 17:45:00'),
(6, 4, 2, '2026-11-10 19:00:00'),
(7, 4, 4, '2026-11-12 08:20:00');

-- --------------------------------------------------------

--
-- Structure de la table `membres`
--

CREATE TABLE `membres` (
  `id` int(11) NOT NULL,
  `pseudo` varchar(30) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `date_inscription` datetime DEFAULT current_timestamp(),
  `est_benevole` tinyint(1) NOT NULL DEFAULT 0,
  `est_admin` tinyint(1) NOT NULL DEFAULT 0,
  `tentatives` int(11) NOT NULL DEFAULT 0,
  `bloque_jusqua` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `membres`
--

INSERT INTO `membres` (`id`, `pseudo`, `email`, `mot_de_passe`, `date_inscription`, `est_benevole`, `est_admin`, `tentatives`, `bloque_jusqua`) VALUES
(1, 'claire.l', 'claire.lemaire@bricotheque.fr', '$2y$10$Ra29ZxmBvc0DfbzBBZugMe1Ja9q9X5pbH/iCUqcblFSzvSOkJPgku', '2025-09-01 10:00:00', 1, 1, 0, NULL),
(2, 'marco_76', 'marco76@exemple.fr', '$2y$10$dNiDD0rdGy8YT.FHq82ueeU2b1llgB8iRGTrAxJfmBTyeT/kDjLeW', '2025-10-04 11:20:00', 0, 0, 0, NULL),
(3, 'lucie.r', 'lucie.roussel@exemple.fr', '$2y$10$dNiDD0rdGy8YT.FHq82ueeU2b1llgB8iRGTrAxJfmBTyeT/kDjLeW', '2026-01-17 17:45:00', 0, 0, 0, NULL),
(4, 'thomas_b', 'thomas.bernard@exemple.fr', '$2y$10$dNiDD0rdGy8YT.FHq82ueeU2b1llgB8iRGTrAxJfmBTyeT/kDjLeW', '2026-03-08 10:30:00', 0, 0, 0, NULL),
(5, 'paul.m', 'paul.martin@exemple.fr', '$2y$10$Ra29ZxmBvc0DfbzBBZugMe1Ja9q9X5pbH/iCUqcblFSzvSOkJPgku', '2025-09-01 10:30:00', 1, 0, 0, NULL),
(6, 'clement', 'clement@exemple.fr', '$2y$12$MHODvwWXnrKmjJwf5U0I2.FjW1hw9Tj8wI6XIz69PUR0KvAyn8iKO', '2026-12-08 09:54:59', 1, 0, 0, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `outils`
--

CREATE TABLE `outils` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `categorie_id` int(11) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `date_ajout` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `outils`
--

INSERT INTO `outils` (`id`, `nom`, `description`, `categorie_id`, `photo`, `date_ajout`) VALUES
(1, 'Perceuse-visseuse Bosch 18 V', 'Sans fil, 2 batteries et chargeur, mallette avec jeu de forets bois et métal.', 1, 'perceuse-bosch.jpg', '2025-09-10 10:00:00'),
(2, 'Perforateur SDS+', 'Pour percer le béton et la brique. Livré avec 3 forets SDS (6, 8 et 10 mm).', 1, 'perforateur.jpg', '2025-09-10 10:05:00'),
(3, 'Scie sauteuse pendulaire', 'Coupes droites et courbes dans le bois, le PVC et le métal fin. 5 lames fournies.', 2, 'scie-sauteuse.jpg', '2026-11-21 10:00:00'),
(4, 'Scie circulaire 190 mm', 'Pour débiter planches et panneaux. Guide parallèle inclus.', 2, 'scie-circulaire.jpg', '2025-11-02 10:00:00'),
(5, 'Ponceuse orbitale', 'Finition du bois avant peinture ou vernis. Abrasifs grains 80 à 240 fournis.', 3, 'ponceuse-orbitale.jpg', '2026-11-25 17:30:00'),
(6, 'Ponceuse à bande', 'Pour les gros décapages : parquet, portes, poutres.', 3, 'ponceuse-bande.jpg', '2025-12-06 10:00:00'),
(7, 'Taille-haie électrique', 'Lame 55 cm, câble de 10 m. Gants et lunettes obligatoires.', 4, 'taille-haie.jpg', '2026-11-18 17:00:00'),
(8, 'Débroussailleuse', 'Thermique, fil nylon et lame. Le plein d\'essence est à faire par l\'emprunteur.', 4, 'debroussailleuse.jpg', '2026-04-11 10:00:00'),
(9, 'Tondeuse électrique', 'Coupe 38 cm, bac de 40 L.', 4, 'tondeuse.jpg', '2025-09-10 10:10:00'),
(10, 'Pistolet à peinture', 'Pour murs, clôtures et meubles. Buses pour peinture et lasure.', 5, 'pistolet-peinture.jpg', '2026-02-14 10:00:00'),
(11, 'Décolleuse à papier peint', 'Vapeur, réservoir 4 L, grande et petite plaque.', 5, 'decolleuse.jpg', '2025-10-18 10:00:00'),
(12, 'Télémètre laser 40 m', 'Mesure des distances, surfaces et volumes. Piles fournies.', 6, 'telemetre.jpg', '2026-11-28 10:15:00'),
(13, 'Niveau laser croix', 'Lignes horizontale et verticale, auto-nivelant. Avec trépied.', 6, 'niveau-laser.jpg', '2026-05-23 10:00:00'),
(14, 'Nettoyeur haute pression', 'Pour terrasses, murets et salons de jardin. Lance et brosse rotative.', 7, 'nettoyeur-hp.jpg', '2026-06-06 10:00:00'),
(15, 'Aspirateur eau et poussière', 'Cuve 20 L, pour les chantiers et l\'eau. Avec sacs et filtre.', 7, 'aspirateur-chantier.jpg', '2026-03-21 10:00:00'),
(16, 'Escabeau 5 marches', 'Aluminium, hauteur de travail 3,10 m. Plateau porte-outils.', 8, 'escabeau.jpg', '2025-09-10 10:20:00'),
(17, 'Échelle télescopique 3,8 m', 'Se replie en 90 cm, rentre dans un coffre de voiture.', 8, 'echelle-telescopique.jpg', '2026-11-28 10:30:00');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `ateliers`
--
ALTER TABLE `ateliers`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `avis`
--
ALTER TABLE `avis`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `emprunt_id` (`emprunt_id`);

--
-- Index pour la table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`);

--
-- Index pour la table `cotisations`
--
ALTER TABLE `cotisations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `membre_id` (`membre_id`,`annee`);

--
-- Index pour la table `emprunts`
--
ALTER TABLE `emprunts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `membre_id` (`membre_id`),
  ADD KEY `exemplaire_id` (`exemplaire_id`);

--
-- Index pour la table `exemplaires`
--
ALTER TABLE `exemplaires`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_inventaire` (`numero_inventaire`),
  ADD KEY `outil_id` (`outil_id`);

--
-- Index pour la table `inscriptions_ateliers`
--
ALTER TABLE `inscriptions_ateliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `atelier_id` (`atelier_id`,`membre_id`),
  ADD KEY `membre_id` (`membre_id`);

--
-- Index pour la table `membres`
--
ALTER TABLE `membres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pseudo` (`pseudo`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `outils`
--
ALTER TABLE `outils`
  ADD PRIMARY KEY (`id`),
  ADD KEY `categorie_id` (`categorie_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `ateliers`
--
ALTER TABLE `ateliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `avis`
--
ALTER TABLE `avis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `cotisations`
--
ALTER TABLE `cotisations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `emprunts`
--
ALTER TABLE `emprunts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pour la table `exemplaires`
--
ALTER TABLE `exemplaires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT pour la table `inscriptions_ateliers`
--
ALTER TABLE `inscriptions_ateliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `membres`
--
ALTER TABLE `membres`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `outils`
--
ALTER TABLE `outils`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `avis`
--
ALTER TABLE `avis`
  ADD CONSTRAINT `avis_ibfk_1` FOREIGN KEY (`emprunt_id`) REFERENCES `emprunts` (`id`);

--
-- Contraintes pour la table `cotisations`
--
ALTER TABLE `cotisations`
  ADD CONSTRAINT `cotisations_ibfk_1` FOREIGN KEY (`membre_id`) REFERENCES `membres` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `emprunts`
--
ALTER TABLE `emprunts`
  ADD CONSTRAINT `emprunts_ibfk_1` FOREIGN KEY (`membre_id`) REFERENCES `membres` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `emprunts_ibfk_2` FOREIGN KEY (`exemplaire_id`) REFERENCES `exemplaires` (`id`);

--
-- Contraintes pour la table `exemplaires`
--
ALTER TABLE `exemplaires`
  ADD CONSTRAINT `exemplaires_ibfk_1` FOREIGN KEY (`outil_id`) REFERENCES `outils` (`id`);

--
-- Contraintes pour la table `inscriptions_ateliers`
--
ALTER TABLE `inscriptions_ateliers`
  ADD CONSTRAINT `inscriptions_ateliers_ibfk_1` FOREIGN KEY (`atelier_id`) REFERENCES `ateliers` (`id`),
  ADD CONSTRAINT `inscriptions_ateliers_ibfk_2` FOREIGN KEY (`membre_id`) REFERENCES `membres` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `outils`
--
ALTER TABLE `outils`
  ADD CONSTRAINT `outils_ibfk_1` FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`);
COMMIT;
