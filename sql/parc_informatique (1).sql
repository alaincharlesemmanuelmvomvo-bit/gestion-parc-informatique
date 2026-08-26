-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 26 août 2026 à 15:09
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `parc_informatique`
--

-- --------------------------------------------------------

--
-- Structure de la table `affectations`
--

CREATE TABLE `affectations` (
  `id_affectation` int(11) NOT NULL,
  `id_materiel` int(11) NOT NULL,
  `id_poste` int(11) NOT NULL,
  `date_affectation` date NOT NULL,
  `date_retrait` date DEFAULT NULL,
  `statut` varchar(50) NOT NULL DEFAULT 'Affecté',
  `id_domaine` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `details_livraison`
--

CREATE TABLE `details_livraison` (
  `id_detail_livraison` int(11) NOT NULL,
  `id_livraison` int(11) NOT NULL,
  `id_materiel` int(11) DEFAULT NULL,
  `quantite` int(11) NOT NULL DEFAULT 1,
  `prix_unitaire` decimal(12,2) NOT NULL DEFAULT 0.00
) ;

-- --------------------------------------------------------

--
-- Structure de la table `details_sortie`
--

CREATE TABLE `details_sortie` (
  `id_detail_sortie` int(11) NOT NULL,
  `id_sortie` int(11) NOT NULL,
  `id_materiel` int(11) NOT NULL,
  `quantite` int(11) NOT NULL DEFAULT 1
) ;

-- --------------------------------------------------------

--
-- Structure de la table `domaines`
--

CREATE TABLE `domaines` (
  `id_domaine` int(11) NOT NULL,
  `id_entreprise` int(11) NOT NULL,
  `nom_domaine` varchar(150) NOT NULL,
  `statut` varchar(30) NOT NULL DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `entreprises`
--

CREATE TABLE `entreprises` (
  `id_entreprise` int(11) NOT NULL,
  `nom_entreprise` varchar(150) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `statut` varchar(30) NOT NULL DEFAULT 'actif',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `fournisseurs`
--

CREATE TABLE `fournisseurs` (
  `id_fournisseur` int(11) NOT NULL,
  `nom_fournisseur` varchar(150) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `societe` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `fournisseurs`
--

INSERT INTO `fournisseurs` (`id_fournisseur`, `nom_fournisseur`, `telephone`, `email`, `societe`) VALUES
(1, 'jean', '69900000', 'jean@mail.yahoo', 'baise');

-- --------------------------------------------------------

--
-- Structure de la table `interventions`
--

CREATE TABLE `interventions` (
  `id_intervention` int(11) NOT NULL,
  `id_materiel` int(11) NOT NULL,
  `type_intervention` varchar(100) NOT NULL,
  `date_signalement` date NOT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `cout` decimal(12,2) DEFAULT 0.00,
  `statut` varchar(50) NOT NULL DEFAULT 'Terminé'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `livraisons`
--

CREATE TABLE `livraisons` (
  `id_livraison` int(11) NOT NULL,
  `id_fournisseur` int(11) NOT NULL,
  `numero_livraison` varchar(100) NOT NULL,
  `date_livraison` date NOT NULL,
  `statut` varchar(50) NOT NULL DEFAULT 'En cours'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `materiels`
--

CREATE TABLE `materiels` (
  `id_materiel` int(11) NOT NULL,
  `code_inventaire` varchar(100) NOT NULL,
  `id_type_materiel` int(11) NOT NULL,
  `marque` varchar(100) DEFAULT NULL,
  `modele` varchar(100) DEFAULT NULL,
  `numero_serie` varchar(150) DEFAULT NULL,
  `date_acquisition` date DEFAULT NULL,
  `prix_acquisition` decimal(12,2) DEFAULT NULL,
  `statut` varchar(50) NOT NULL DEFAULT 'En service'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `materiels`
--

INSERT INTO `materiels` (`id_materiel`, `code_inventaire`, `id_type_materiel`, `marque`, `modele`, `numero_serie`, `date_acquisition`, `prix_acquisition`, `statut`) VALUES
(2, 'app-200', 12, 'Logitech', '200', '200', '2026-08-22', 45000.00, 'En service');

-- --------------------------------------------------------

--
-- Structure de la table `postes`
--

CREATE TABLE `postes` (
  `id_poste` int(11) NOT NULL,
  `numero_poste` varchar(50) NOT NULL,
  `id_domaine` int(11) NOT NULL,
  `statut` varchar(30) NOT NULL DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `sorties`
--

CREATE TABLE `sorties` (
  `id_sortie` int(11) NOT NULL,
  `date_sortie` date NOT NULL,
  `motif` varchar(150) NOT NULL,
  `statut` varchar(50) NOT NULL DEFAULT 'Validée'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `types_materiels`
--

CREATE TABLE `types_materiels` (
  `id_type_materiel` int(11) NOT NULL,
  `nom_type` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `types_materiels`
--

INSERT INTO `types_materiels` (`id_type_materiel`, `nom_type`) VALUES
(13, 'Casque audio'),
(4, 'Clavier'),
(15, 'Disque dur externe'),
(6, 'Imprimante'),
(3, 'Moniteur'),
(9, 'Onduleur'),
(2, 'Ordinateur portable'),
(12, 'Point d\'accès Wi-Fi'),
(10, 'Routeur'),
(7, 'Scanner'),
(16, 'Serveur'),
(5, 'Souris'),
(11, 'Switch réseau'),
(1, 'Unité centrale'),
(8, 'Vidéoprojecteur'),
(14, 'Webcam');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id_utilisateur` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id_utilisateur`, `nom`, `prenom`, `email`, `mot_de_passe`) VALUES
(1, 'Charles', 'Charles', 'emmanuelcharlesmvomvo@gmail.com', '$2y$10$Rla9aQ7jyCMvMKyKOzMcaODBr0kokpLXGRw0MA2bUTiqqdngxE6Ru');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `affectations`
--
ALTER TABLE `affectations`
  ADD PRIMARY KEY (`id_affectation`),
  ADD KEY `fk_affectations_materiels` (`id_materiel`),
  ADD KEY `fk_affectations_postes` (`id_poste`),
  ADD KEY `fk_affectations_domaines` (`id_domaine`);

--
-- Index pour la table `details_livraison`
--
ALTER TABLE `details_livraison`
  ADD PRIMARY KEY (`id_detail_livraison`),
  ADD KEY `fk_details_livraison_livraisons` (`id_livraison`),
  ADD KEY `fk_details_livraison_materiels` (`id_materiel`);

--
-- Index pour la table `details_sortie`
--
ALTER TABLE `details_sortie`
  ADD PRIMARY KEY (`id_detail_sortie`),
  ADD KEY `fk_details_sortie_sorties` (`id_sortie`),
  ADD KEY `fk_details_sortie_materiels` (`id_materiel`);

--
-- Index pour la table `domaines`
--
ALTER TABLE `domaines`
  ADD PRIMARY KEY (`id_domaine`),
  ADD KEY `fk_domaines_entreprises` (`id_entreprise`);

--
-- Index pour la table `entreprises`
--
ALTER TABLE `entreprises`
  ADD PRIMARY KEY (`id_entreprise`);

--
-- Index pour la table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  ADD PRIMARY KEY (`id_fournisseur`);

--
-- Index pour la table `interventions`
--
ALTER TABLE `interventions`
  ADD PRIMARY KEY (`id_intervention`),
  ADD KEY `fk_interventions_materiels` (`id_materiel`);

--
-- Index pour la table `livraisons`
--
ALTER TABLE `livraisons`
  ADD PRIMARY KEY (`id_livraison`),
  ADD UNIQUE KEY `numero_livraison` (`numero_livraison`),
  ADD KEY `fk_livraisons_fournisseurs` (`id_fournisseur`);

--
-- Index pour la table `materiels`
--
ALTER TABLE `materiels`
  ADD PRIMARY KEY (`id_materiel`),
  ADD UNIQUE KEY `code_inventaire` (`code_inventaire`),
  ADD UNIQUE KEY `numero_serie` (`numero_serie`),
  ADD KEY `fk_materiels_types` (`id_type_materiel`);

--
-- Index pour la table `postes`
--
ALTER TABLE `postes`
  ADD PRIMARY KEY (`id_poste`),
  ADD UNIQUE KEY `uq_poste_domaine` (`id_domaine`,`numero_poste`);

--
-- Index pour la table `sorties`
--
ALTER TABLE `sorties`
  ADD PRIMARY KEY (`id_sortie`);

--
-- Index pour la table `types_materiels`
--
ALTER TABLE `types_materiels`
  ADD PRIMARY KEY (`id_type_materiel`),
  ADD UNIQUE KEY `nom_type` (`nom_type`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id_utilisateur`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `affectations`
--
ALTER TABLE `affectations`
  MODIFY `id_affectation` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `details_livraison`
--
ALTER TABLE `details_livraison`
  MODIFY `id_detail_livraison` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `details_sortie`
--
ALTER TABLE `details_sortie`
  MODIFY `id_detail_sortie` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `domaines`
--
ALTER TABLE `domaines`
  MODIFY `id_domaine` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `entreprises`
--
ALTER TABLE `entreprises`
  MODIFY `id_entreprise` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  MODIFY `id_fournisseur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `interventions`
--
ALTER TABLE `interventions`
  MODIFY `id_intervention` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `livraisons`
--
ALTER TABLE `livraisons`
  MODIFY `id_livraison` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `materiels`
--
ALTER TABLE `materiels`
  MODIFY `id_materiel` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `postes`
--
ALTER TABLE `postes`
  MODIFY `id_poste` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `sorties`
--
ALTER TABLE `sorties`
  MODIFY `id_sortie` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `types_materiels`
--
ALTER TABLE `types_materiels`
  MODIFY `id_type_materiel` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `affectations`
--
ALTER TABLE `affectations`
  ADD CONSTRAINT `fk_affectations_domaines` FOREIGN KEY (`id_domaine`) REFERENCES `domaines` (`id_domaine`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_affectations_materiels` FOREIGN KEY (`id_materiel`) REFERENCES `materiels` (`id_materiel`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_affectations_postes` FOREIGN KEY (`id_poste`) REFERENCES `postes` (`id_poste`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `details_livraison`
--
ALTER TABLE `details_livraison`
  ADD CONSTRAINT `fk_details_livraison_livraisons` FOREIGN KEY (`id_livraison`) REFERENCES `livraisons` (`id_livraison`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_details_livraison_materiels` FOREIGN KEY (`id_materiel`) REFERENCES `materiels` (`id_materiel`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `details_sortie`
--
ALTER TABLE `details_sortie`
  ADD CONSTRAINT `fk_details_sortie_materiels` FOREIGN KEY (`id_materiel`) REFERENCES `materiels` (`id_materiel`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_details_sortie_sorties` FOREIGN KEY (`id_sortie`) REFERENCES `sorties` (`id_sortie`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `domaines`
--
ALTER TABLE `domaines`
  ADD CONSTRAINT `fk_domaines_entreprises` FOREIGN KEY (`id_entreprise`) REFERENCES `entreprises` (`id_entreprise`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `interventions`
--
ALTER TABLE `interventions`
  ADD CONSTRAINT `fk_interventions_materiels` FOREIGN KEY (`id_materiel`) REFERENCES `materiels` (`id_materiel`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `livraisons`
--
ALTER TABLE `livraisons`
  ADD CONSTRAINT `fk_livraisons_fournisseurs` FOREIGN KEY (`id_fournisseur`) REFERENCES `fournisseurs` (`id_fournisseur`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `materiels`
--
ALTER TABLE `materiels`
  ADD CONSTRAINT `fk_materiels_types` FOREIGN KEY (`id_type_materiel`) REFERENCES `types_materiels` (`id_type_materiel`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `postes`
--
ALTER TABLE `postes`
  ADD CONSTRAINT `fk_postes_domaines` FOREIGN KEY (`id_domaine`) REFERENCES `domaines` (`id_domaine`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
