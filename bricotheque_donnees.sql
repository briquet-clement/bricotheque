USE bricotheque;

INSERT INTO categories (nom) VALUES
('Perçage'),
('Sciage'),
('Ponçage'),
('Jardin'),
('Peinture'),
('Mesure'),
('Nettoyage'),
('Échelles et escabeaux');

INSERT INTO membres (pseudo, email, mot_de_passe, date_inscription, est_benevole, est_admin) VALUES
('claire.l', 'claire.lemaire@bricotheque.fr', '$2y$10$Ra29ZxmBvc0DfbzBBZugMe1Ja9q9X5pbH/iCUqcblFSzvSOkJPgku', '2025-09-01 10:00:00', 1, 1),
('marco_76', 'marco76@exemple.fr', '$2y$10$dNiDD0rdGy8YT.FHq82ueeU2b1llgB8iRGTrAxJfmBTyeT/kDjLeW', '2025-10-04 11:20:00', 0, 0),
('lucie.r', 'lucie.roussel@exemple.fr', '$2y$10$dNiDD0rdGy8YT.FHq82ueeU2b1llgB8iRGTrAxJfmBTyeT/kDjLeW', '2026-01-17 17:45:00', 0, 0),
('thomas_b', 'thomas.bernard@exemple.fr', '$2y$10$dNiDD0rdGy8YT.FHq82ueeU2b1llgB8iRGTrAxJfmBTyeT/kDjLeW', '2026-03-08 10:30:00', 0, 0),
('paul.m', 'paul.martin@exemple.fr', '$2y$10$Ra29ZxmBvc0DfbzBBZugMe1Ja9q9X5pbH/iCUqcblFSzvSOkJPgku', '2025-09-01 10:30:00', 1, 0);

INSERT INTO outils (nom, description, categorie_id, photo, date_ajout) VALUES
('Perceuse-visseuse Bosch 18 V', 'Sans fil, 2 batteries et chargeur, mallette avec jeu de forets bois et métal.', 1, 'perceuse-bosch.jpg', '2025-09-10 10:00:00'),
('Perforateur SDS+', 'Pour percer le béton et la brique. Livré avec 3 forets SDS (6, 8 et 10 mm).', 1, 'perforateur.jpg', '2025-09-10 10:05:00'),
('Scie sauteuse pendulaire', 'Coupes droites et courbes dans le bois, le PVC et le métal fin. 5 lames fournies.', 2, 'scie-sauteuse.jpg', '2026-11-21 10:00:00'),
('Scie circulaire 190 mm', 'Pour débiter planches et panneaux. Guide parallèle inclus.', 2, 'scie-circulaire.jpg', '2025-11-02 10:00:00'),
('Ponceuse orbitale', 'Finition du bois avant peinture ou vernis. Abrasifs grains 80 à 240 fournis.', 3, 'ponceuse-orbitale.jpg', '2026-11-25 17:30:00'),
('Ponceuse à bande', 'Pour les gros décapages : parquet, portes, poutres.', 3, 'ponceuse-bande.jpg', '2025-12-06 10:00:00'),
('Taille-haie électrique', 'Lame 55 cm, câble de 10 m. Gants et lunettes obligatoires.', 4, 'taille-haie.jpg', '2026-11-18 17:00:00'),
('Débroussailleuse', 'Thermique, fil nylon et lame. Le plein d''essence est à faire par l''emprunteur.', 4, 'debroussailleuse.jpg', '2026-04-11 10:00:00'),
('Tondeuse électrique', 'Coupe 38 cm, bac de 40 L.', 4, 'tondeuse.jpg', '2025-09-10 10:10:00'),
('Pistolet à peinture', 'Pour murs, clôtures et meubles. Buses pour peinture et lasure.', 5, 'pistolet-peinture.jpg', '2026-02-14 10:00:00'),
('Décolleuse à papier peint', 'Vapeur, réservoir 4 L, grande et petite plaque.', 5, 'decolleuse.jpg', '2025-10-18 10:00:00'),
('Télémètre laser 40 m', 'Mesure des distances, surfaces et volumes. Piles fournies.', 6, 'telemetre.jpg', '2026-11-28 10:15:00'),
('Niveau laser croix', 'Lignes horizontale et verticale, auto-nivelant. Avec trépied.', 6, 'niveau-laser.jpg', '2026-05-23 10:00:00'),
('Nettoyeur haute pression', 'Pour terrasses, murets et salons de jardin. Lance et brosse rotative.', 7, 'nettoyeur-hp.jpg', '2026-06-06 10:00:00'),
('Aspirateur eau et poussière', 'Cuve 20 L, pour les chantiers et l''eau. Avec sacs et filtre.', 7, 'aspirateur-chantier.jpg', '2026-03-21 10:00:00'),
('Escabeau 5 marches', 'Aluminium, hauteur de travail 3,10 m. Plateau porte-outils.', 8, 'escabeau.jpg', '2025-09-10 10:20:00'),
('Échelle télescopique 3,8 m', 'Se replie en 90 cm, rentre dans un coffre de voiture.', 8, 'echelle-telescopique.jpg', '2026-11-28 10:30:00');

INSERT INTO exemplaires (numero_inventaire, outil_id, etat, retire) VALUES
('PER-01', 1, 'bon', 0),
('PER-02', 1, 'neuf', 0),
('PER-03', 1, 'use', 0),
('PER-04', 2, 'use', 0),
('SCI-01', 3, 'neuf', 0),
('SCI-02', 4, 'bon', 0),
('PON-01', 5, 'bon', 0),
('PON-02', 5, 'bon', 0),
('PON-03', 6, 'use', 0),
('JAR-01', 7, 'bon', 0),
('JAR-02', 8, 'bon', 0),
('JAR-03', 9, 'use', 1),
('PEI-01', 10, 'bon', 0),
('PEI-02', 11, 'use', 0),
('MES-01', 12, 'neuf', 0),
('MES-02', 13, 'bon', 0),
('NET-01', 14, 'bon', 0),
('NET-02', 15, 'bon', 0),
('ECH-01', 16, 'bon', 0),
('ECH-02', 16, 'neuf', 0),
('ECH-03', 17, 'neuf', 0);

INSERT INTO emprunts (membre_id, exemplaire_id, date_demande, date_debut, date_retour_prevue, date_retour_reelle, statut) VALUES
(2, 10, '2026-11-12 18:00:00', '2026-11-14', '2026-11-25', NULL, 'en_cours'),
(3, 16, '2026-11-16 17:30:00', '2026-11-18', '2026-11-28', NULL, 'en_cours'),
(4, 4, '2026-11-25 19:10:00', '2026-11-28', '2026-12-12', NULL, 'en_cours'),
(3, 9, '2026-11-26 09:45:00', '2026-11-28', '2026-12-09', NULL, 'en_cours'),
(2, 1, '2026-11-23 20:00:00', '2026-12-09', '2026-12-19', NULL, 'en_attente'),
(4, 11, '2026-11-29 11:00:00', '2026-12-12', '2026-12-23', NULL, 'en_attente'),
(1, 4, '2026-11-30 09:00:00', '2026-12-16', '2026-12-23', NULL, 'en_attente'),
(2, 7, '2026-09-30 18:02:00', '2026-10-03', '2026-10-10', '2026-10-10', 'rendu'),
(3, 2, '2026-10-10 10:40:00', '2026-10-14', '2026-10-24', '2026-10-24', 'rendu'),
(4, 1, '2026-10-31 21:15:00', '2026-11-04', '2026-11-11', '2026-11-14', 'rendu'),
(2, 12, '2026-04-01 09:00:00', '2026-04-04', '2026-04-11', '2026-04-11', 'rendu'),
(2, 5, '2026-09-12 08:30:00', '2026-09-16', '2026-09-19', NULL, 'annule');

INSERT INTO avis (emprunt_id, note, commentaire, date_avis) VALUES
(9, 5, 'Batteries bien chargées, parfait pour monter ma cuisine.', '2026-10-25 19:00:00'),
(10, 4, 'Efficace. Il manquait un foret de 6 dans la mallette.', '2026-11-15 12:00:00');

-- Lot 2 (L3) : l'état des lieux des emprunts rendus
UPDATE emprunts SET etat_retour = 'identique' WHERE id IN (8, 9, 11);
UPDATE emprunts SET etat_retour = 'incomplet', commentaire_retour = 'Il manquait le foret de 6 mm dans la mallette.' WHERE id = 10;

-- Lot 2 (L1) : les cotisations. thomas_b n'a pas encore payé 2026 : il ne peut pas réserver.
INSERT INTO cotisations (membre_id, annee, montant, date_paiement, moyen) VALUES
(1, 2025, 15.00, '2025-09-03', 'especes'),
(5, 2025, 15.00, '2025-09-03', 'cheque'),
(2, 2025, 15.00, '2025-10-04', 'especes'),
(1, 2026, 15.00, '2026-01-07', 'especes'),
(5, 2026, 15.00, '2026-01-07', 'cheque'),
(2, 2026, 15.00, '2026-01-10', 'cheque'),
(3, 2026, 15.00, '2026-01-17', 'especes');

-- Lot 2 (L4) : les ateliers (durée en minutes). « Affûter ses outils » est complet, « Poser une étagère » est passé.
INSERT INTO ateliers (titre, description, date_atelier, duree, nb_places) VALUES
('Réparer son vélo', 'Crevaison, freins, dérailleur : on apprend les réparations de base sur son propre vélo. Venez avec votre vélo.', '2026-12-19 10:00:00', 120, 8),
('Débuter en menuiserie', 'Mesurer, scier droit, assembler : on fabrique ensemble un petit tabouret. Aucun niveau demandé.', '2027-01-09 10:00:00', 120, 6),
('Affûter ses outils', 'Ciseaux à bois, rabots, sécateurs : les bons gestes pour garder des outils tranchants.', '2027-01-16 10:00:00', 90, 2),
('Poser une étagère', 'Choisir ses chevilles, percer au bon endroit et mettre à niveau.', '2026-11-21 10:00:00', 90, 6);

INSERT INTO inscriptions_ateliers (atelier_id, membre_id, date_inscription) VALUES
(1, 2, '2026-12-01 18:30:00'),
(1, 3, '2026-12-02 09:15:00'),
(2, 4, '2026-12-03 20:00:00'),
(3, 2, '2026-12-04 12:00:00'),
(3, 3, '2026-12-05 17:45:00'),
(4, 2, '2026-11-10 19:00:00'),
(4, 4, '2026-11-12 08:20:00');
