-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 04 mai 2026 à 18:39
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `giplait_milk_factory`
--

-- --------------------------------------------------------

--
-- Structure de la table `admin`
--

CREATE TABLE `admin` (
  `admID` int(11) NOT NULL,
  `userID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `admin`
--

INSERT INTO `admin` (`admID`, `userID`) VALUES
(1, 2);

-- --------------------------------------------------------

--
-- Structure de la table `breeder`
--

CREATE TABLE `breeder` (
  `brdID` int(11) NOT NULL,
  `userID` int(11) DEFAULT NULL,
  `milkQuantity` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `breeder`
--

INSERT INTO `breeder` (`brdID`, `userID`, `milkQuantity`) VALUES
(1, 4, NULL),
(2, 5, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `change_request`
--

CREATE TABLE `change_request` (
  `id` int(11) NOT NULL,
  `collID` int(11) DEFAULT NULL,
  `brdID` int(11) DEFAULT NULL,
  `request_details` text DEFAULT NULL,
  `request_type` varchar(50) DEFAULT 'other',
  `status` enum('pending','accepted','refused') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `change_request`
--

INSERT INTO `change_request` (`id`, `collID`, `brdID`, `request_details`, `request_type`, `status`, `created_at`) VALUES
(1, 1, NULL, 'i want to change my vehicle name because i change my vehicle type', 'vehicle', 'accepted', '2026-05-02 15:51:02'),
(2, NULL, 1, 'change the collector because i change the area', 'collector', 'refused', '2026-05-02 22:36:38'),
(3, 1, NULL, 'khjtrdw freewqertyu', 'salary', 'refused', '2026-05-02 22:48:22'),
(4, NULL, 1, 'l,l\\,fsd mfkla\\mlomjz m kmikk', 'other', 'accepted', '2026-05-02 22:52:33'),
(5, 1, NULL, 'zidoni20000DA NI MSH9YTEHA', 'other', 'pending', '2026-05-03 09:11:33');

-- --------------------------------------------------------

--
-- Structure de la table `collector`
--

CREATE TABLE `collector` (
  `collID` int(11) NOT NULL,
  `userID` int(11) DEFAULT NULL,
  `fix_salaire` double DEFAULT NULL,
  `litreprimofMG` double DEFAULT NULL,
  `vehicleType` varchar(50) DEFAULT NULL,
  `carryingCapacity` double DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `collector`
--

INSERT INTO `collector` (`collID`, `userID`, `fix_salaire`, `litreprimofMG`, `vehicleType`, `carryingCapacity`, `area`) VALUES
(1, 3, NULL, NULL, 'toyota', 6000, 'tizi');

-- --------------------------------------------------------

--
-- Structure de la table `milk`
--

CREATE TABLE `milk` (
  `milkID` int(11) NOT NULL,
  `quantity` double DEFAULT NULL,
  `brdID` int(11) DEFAULT NULL,
  `collID` int(11) DEFAULT NULL,
  `arvDate` date DEFAULT NULL,
  `matiere_grasse` float DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `milk`
--

INSERT INTO `milk` (`milkID`, `quantity`, `brdID`, `collID`, `arvDate`, `matiere_grasse`) VALUES
(4, 1330, 1, 1, '2026-04-22', 2.5),
(5, 1200, 2, 1, '2026-03-22', 2.5),
(6, 3000, 1, 1, '2026-02-22', 2.5),
(7, 4000, 2, 1, '2026-04-22', 2.5),
(8, 5000, 1, 1, '2026-04-22', 2.5);

-- --------------------------------------------------------

--
-- Structure de la table `payment`
--

CREATE TABLE `payment` (
  `payID` int(11) NOT NULL,
  `brdID` int(11) DEFAULT NULL,
  `collID` int(11) DEFAULT NULL,
  `admID` int(11) DEFAULT NULL,
  `amount` double DEFAULT NULL,
  `date` date DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `payment`
--

INSERT INTO `payment` (`payID`, `brdID`, `collID`, `admID`, `amount`, `date`, `type`) VALUES
(1, 2, NULL, 1, 20000, '2026-04-30', 'bank'),
(2, NULL, 1, 1, 0, '2026-04-30', 'bank'),
(3, NULL, 1, 1, 30000, '2026-04-30', 'cash'),
(4, 2, NULL, 1, 200000, '2026-04-22', 'cash'),
(5, NULL, 1, 1, 568150, '2026-04-22', 'cash'),
(6, 1, NULL, 1, 300000, '2026-04-22', 'cash');

-- --------------------------------------------------------

--
-- Structure de la table `stock`
--

CREATE TABLE `stock` (
  `stkID` int(11) NOT NULL,
  `milkID` int(11) DEFAULT NULL,
  `quantity` float NOT NULL,
  `arvdate` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `stock`
--

INSERT INTO `stock` (`stkID`, `milkID`, `quantity`, `arvdate`) VALUES
(3, 5, 1200, '2026-03-22'),
(4, 6, 3000, '2026-02-22'),
(6, 8, 5000, '2026-04-22');

-- --------------------------------------------------------

--
-- Structure de la table `user`
--

CREATE TABLE `user` (
  `userID` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `tel` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','collector','breeder') NOT NULL,
  `status` enum('pending','approved','banned') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `user`
--

INSERT INTO `user` (`userID`, `name`, `email`, `tel`, `password`, `role`, `status`) VALUES
(1, 'admin TEST', 'admin@milk.com', '0658794532', '12345678', 'admin', 'approved'),
(2, 'asmaa mahnane', 'asmaa@gmail.com', '0659305578', '$2y$10$4qiSxVJTYQl3jVtMMhSVWu6RJUzHHuf4mYOlrvCBnjJQ61Z8tUxP.', 'admin', 'approved'),
(3, 'Amina kerfouf', 'amina@gmail.com', '0779365422', '$2y$10$uBzBKXT73IodB8dyf28iE.1MXpSRKZRrheVatrj64KUXeJEIokvk2', 'collector', 'approved'),
(4, 'houda kheloufi', 'houda@gmail.com', '0551236578', '$2y$10$oxmmFjA.yStEd5R7rUobYuw/GrmstFYag6cRuiJyyBh9GKifye3Cq', 'breeder', 'banned'),
(5, 'Aroua Merazi', 'arwamrz@gmail.com', '0772995082', '$2y$10$bxtDMC.Dli3.EZFRHTzu0.Wx1AKWNFHWibKwZzPaPLNPP4KAu/Bhu', 'breeder', 'approved');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admID`),
  ADD KEY `userID` (`userID`);

--
-- Index pour la table `breeder`
--
ALTER TABLE `breeder`
  ADD PRIMARY KEY (`brdID`),
  ADD KEY `userID` (`userID`);

--
-- Index pour la table `change_request`
--
ALTER TABLE `change_request`
  ADD PRIMARY KEY (`id`),
  ADD KEY `collID` (`collID`),
  ADD KEY `breederID` (`brdID`);

--
-- Index pour la table `collector`
--
ALTER TABLE `collector`
  ADD PRIMARY KEY (`collID`),
  ADD KEY `userID` (`userID`);

--
-- Index pour la table `milk`
--
ALTER TABLE `milk`
  ADD PRIMARY KEY (`milkID`),
  ADD KEY `brdID` (`brdID`),
  ADD KEY `collID` (`collID`);

--
-- Index pour la table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payID`),
  ADD KEY `brdID` (`brdID`),
  ADD KEY `collID` (`collID`),
  ADD KEY `admID` (`admID`);

--
-- Index pour la table `stock`
--
ALTER TABLE `stock`
  ADD PRIMARY KEY (`stkID`),
  ADD KEY `milkID` (`milkID`);

--
-- Index pour la table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`userID`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `admin`
--
ALTER TABLE `admin`
  MODIFY `admID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `breeder`
--
ALTER TABLE `breeder`
  MODIFY `brdID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `change_request`
--
ALTER TABLE `change_request`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `collector`
--
ALTER TABLE `collector`
  MODIFY `collID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `milk`
--
ALTER TABLE `milk`
  MODIFY `milkID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `payment`
--
ALTER TABLE `payment`
  MODIFY `payID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `stock`
--
ALTER TABLE `stock`
  MODIFY `stkID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `user`
--
ALTER TABLE `user`
  MODIFY `userID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`);

--
-- Contraintes pour la table `breeder`
--
ALTER TABLE `breeder`
  ADD CONSTRAINT `breeder_ibfk_1` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`);

--
-- Contraintes pour la table `change_request`
--
ALTER TABLE `change_request`
  ADD CONSTRAINT `change_request_ibfk_1` FOREIGN KEY (`collID`) REFERENCES `collector` (`collID`),
  ADD CONSTRAINT `change_request_ibfk_2` FOREIGN KEY (`brdID`) REFERENCES `breeder` (`brdID`);

--
-- Contraintes pour la table `collector`
--
ALTER TABLE `collector`
  ADD CONSTRAINT `collector_ibfk_1` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`);

--
-- Contraintes pour la table `milk`
--
ALTER TABLE `milk`
  ADD CONSTRAINT `milk_ibfk_1` FOREIGN KEY (`brdID`) REFERENCES `breeder` (`brdID`),
  ADD CONSTRAINT `milk_ibfk_2` FOREIGN KEY (`collID`) REFERENCES `collector` (`collID`);

--
-- Contraintes pour la table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`brdID`) REFERENCES `breeder` (`brdID`),
  ADD CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`collID`) REFERENCES `collector` (`collID`),
  ADD CONSTRAINT `payment_ibfk_3` FOREIGN KEY (`admID`) REFERENCES `admin` (`admID`);

--
-- Contraintes pour la table `stock`
--
ALTER TABLE `stock`
  ADD CONSTRAINT `stock_ibfk_1` FOREIGN KEY (`milkID`) REFERENCES `milk` (`milkID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
