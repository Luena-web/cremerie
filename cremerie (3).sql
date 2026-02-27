-- phpMyAdmin SQL Dump
-- version 4.8.5
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le :  mar. 12 août 2025 à 19:11
-- Version du serveur :  5.7.26
-- Version de PHP :  7.2.18

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données :  `cremerie`
--

DELIMITER $$
--
-- Procédures
--
DROP PROCEDURE IF EXISTS `EnregistrerEntreeStock`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `EnregistrerEntreeStock` (IN `p_id_produit` INT, IN `p_id_saveur` INT, IN `p_quantite` INT, IN `p_id_utilisateur` INT, IN `p_commentaire` TEXT)  BEGIN
    DECLARE v_quantite_avant INT;
    DECLARE v_quantite_apres INT;
    DECLARE v_id_approvisionnement INT;
    
    -- Créer un nouvel approvisionnement
    INSERT INTO Approvisionnements (id_utilisateur, commentaire)
    VALUES (p_id_utilisateur, p_commentaire);
    
    SET v_id_approvisionnement = LAST_INSERT_ID();
    
    -- Ajouter le détail de l'approvisionnement
    INSERT INTO DetailsApprovisionnement (id_approvisionnement, id_produit, id_saveur, quantite)
    VALUES (v_id_approvisionnement, p_id_produit, p_id_saveur, p_quantite);
    
    -- Récupérer la quantité actuelle
    SELECT quantite INTO v_quantite_avant FROM Stock 
    WHERE (id_produit = p_id_produit OR (p_id_produit IS NULL AND id_produit IS NULL))
    AND (id_saveur = p_id_saveur OR (p_id_saveur IS NULL AND id_saveur IS NULL))
    LIMIT 1;
    
    -- Si l'article n'existe pas encore dans le stock, l'ajouter
    IF v_quantite_avant IS NULL THEN
        INSERT INTO Stock (id_produit, id_saveur, quantite, quantite_entree_jour, date_derniere_entree, id_utilisateur)
        VALUES (p_id_produit, p_id_saveur, p_quantite, p_quantite, CURRENT_DATE, p_id_utilisateur);
        
        SET v_quantite_avant = 0;
        SET v_quantite_apres = p_quantite;
    ELSE
        -- Sinon, mettre à jour le stock existant
        SET v_quantite_apres = v_quantite_avant + p_quantite;
        
        UPDATE Stock
        SET quantite = v_quantite_apres,
            quantite_entree_jour = quantite_entree_jour + p_quantite,
            date_derniere_entree = CURRENT_DATE,
            derniere_maj = CURRENT_TIMESTAMP,
            id_utilisateur = p_id_utilisateur
        WHERE (id_produit = p_id_produit OR (p_id_produit IS NULL AND id_produit IS NULL))
        AND (id_saveur = p_id_saveur OR (p_id_saveur IS NULL AND id_saveur IS NULL));
    END IF;
    
    -- Enregistrer le mouvement de stock
    INSERT INTO MouvementsStock (
        id_produit, id_saveur, type_mouvement, quantite, 
        quantite_avant, quantite_apres, id_utilisateur, 
        id_approvisionnement, commentaire
    )
    VALUES (
        p_id_produit, p_id_saveur, 'entrée', p_quantite,
        v_quantite_avant, v_quantite_apres, p_id_utilisateur,
        v_id_approvisionnement, p_commentaire
    );
    
END$$

DROP PROCEDURE IF EXISTS `EnregistrerSortieStock`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `EnregistrerSortieStock` (IN `p_id_produit` INT, IN `p_id_saveur` INT, IN `p_quantite` INT, IN `p_id_utilisateur` INT, IN `p_id_commande` INT, IN `p_id_vente_serveuse` INT, IN `p_commentaire` TEXT)  BEGIN
    DECLARE v_quantite_avant INT;
    DECLARE v_quantite_apres INT;
    
    -- Récupérer la quantité actuelle
    SELECT quantite INTO v_quantite_avant FROM Stock 
    WHERE (id_produit = p_id_produit OR (p_id_produit IS NULL AND id_produit IS NULL))
    AND (id_saveur = p_id_saveur OR (p_id_saveur IS NULL AND id_saveur IS NULL))
    LIMIT 1;
    
    -- Vérifier si le stock est suffisant
    IF v_quantite_avant >= p_quantite THEN
        -- Mettre à jour le stock
        SET v_quantite_apres = v_quantite_avant - p_quantite;
        
        UPDATE Stock
        SET quantite = v_quantite_apres,
            quantite_sortie_jour = quantite_sortie_jour + p_quantite,
            derniere_maj = CURRENT_TIMESTAMP,
            id_utilisateur = p_id_utilisateur
        WHERE (id_produit = p_id_produit OR (p_id_produit IS NULL AND id_produit IS NULL))
        AND (id_saveur = p_id_saveur OR (p_id_saveur IS NULL AND id_saveur IS NULL));
        
        -- Enregistrer le mouvement de stock
        INSERT INTO MouvementsStock (
            id_produit, id_saveur, type_mouvement, quantite, 
            quantite_avant, quantite_apres, id_utilisateur, 
            id_commande, id_vente_serveuse, commentaire
        )
        VALUES (
            p_id_produit, p_id_saveur, 'sortie', p_quantite,
            v_quantite_avant, v_quantite_apres, p_id_utilisateur,
            p_id_commande, p_id_vente_serveuse, p_commentaire
        );
    ELSE
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stock insuffisant pour cette opération';
    END IF;
END$$

DROP PROCEDURE IF EXISTS `InitialiserStockJournalier`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `InitialiserStockJournalier` ()  BEGIN
    -- Mettre à jour les quantités de début de journée pour tous les articles du stock
    UPDATE Stock
    SET quantite_debut_jour = quantite,
        quantite_entree_jour = 0,
        quantite_sortie_jour = 0,
        date_derniere_entree = CURRENT_DATE;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `accompagnements`
--

DROP TABLE IF EXISTS `accompagnements`;
CREATE TABLE IF NOT EXISTS `accompagnements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `type` varchar(50) NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `description` text,
  `image_url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `accompagnements`
--

INSERT INTO `accompagnements` (`id`, `nom`, `type`, `prix`, `description`, `image_url`) VALUES
(1, 'Cake', '', '500.00', 'adsfdgfbhhmj,m', NULL),
(2, 'Ahayoé', 'r3etgrh', '500.00', ';kolhyujt54', 'uploads/accompagnements/accompagnement_68928cee9b6e2.png'),
(3, 'Eau', 'Boisson', '100.00', 'defrg', 'uploads/accompagnements/accompagnement_689b8b5100aaf.jpg');

-- --------------------------------------------------------

--
-- Structure de la table `approvisionnements`
--

DROP TABLE IF EXISTS `approvisionnements`;
CREATE TABLE IF NOT EXISTS `approvisionnements` (
  `id_approvisionnement` int(11) NOT NULL AUTO_INCREMENT,
  `date_approvisionnement` datetime DEFAULT CURRENT_TIMESTAMP,
  `id_utilisateur` int(11) DEFAULT NULL,
  `commentaire` text,
  PRIMARY KEY (`id_approvisionnement`),
  KEY `fk_appro_user` (`id_utilisateur`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `caissesjournalieres`
--

DROP TABLE IF EXISTS `caissesjournalieres`;
CREATE TABLE IF NOT EXISTS `caissesjournalieres` (
  `id_caisse` int(11) NOT NULL AUTO_INCREMENT,
  `id_caissiere` int(11) DEFAULT NULL,
  `date_jour` date NOT NULL,
  `heure_ouverture` time NOT NULL,
  `heure_fermeture` time DEFAULT NULL,
  `montant_initial` decimal(10,2) NOT NULL,
  `montant_final` decimal(10,2) DEFAULT NULL,
  `commentaire` text,
  PRIMARY KEY (`id_caisse`),
  KEY `id_caissiere` (`id_caissiere`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id_categorie` int(11) NOT NULL AUTO_INCREMENT,
  `nom_categorie` varchar(50) NOT NULL,
  `description` text,
  `image_url` varchar(255) DEFAULT NULL,
  `actif` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id_categorie`)
) ENGINE=MyISAM AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id_categorie`, `nom_categorie`, `description`, `image_url`, `actif`) VALUES
(1, 'sur cornet', 'qqwsdfrgnh', NULL, 1),
(2, 'Glace', 'fraise', NULL, 1),
(3, 'Ahayoe', 'Fais à base de', NULL, 1),
(4, 'Chips', 'lmkjhugy', NULL, 1),
(5, 'Azi', 'dcfsvdgbfgnhm', NULL, 1),
(6, 'kk', 'mjh', NULL, 1),
(7, 'Eau', 'Awoqo', NULL, 1),
(8, 'Crèmes glacées', 'Nos délicieuses crèmes glacées artisanales', NULL, 1),
(9, 'Sorbets', 'Sorbets rafraîchissants aux fruits', NULL, 1),
(10, 'Coupes spéciales', 'Nos créations signatures', NULL, 1),
(11, 'Toppings', 'Accompagnements et garnitures', NULL, 1),
(12, 'Boissons', 'Boissons fraîches et chaudes', NULL, 1),
(13, 'Pots', NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

DROP TABLE IF EXISTS `clients`;
CREATE TABLE IF NOT EXISTS `clients` (
  `id_client` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `mot_de_passe` varchar(100) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text,
  `date_inscription` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_client`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `clients`
--

INSERT INTO `clients` (`id_client`, `nom`, `prenom`, `email`, `mot_de_passe`, `telephone`, `adresse`, `date_inscription`) VALUES
(1, 'MIAWOTOE', 'Akou lumière', 'client@gmail.com', '$2y$10$Xy57eItOvYWqYrI8UeWO7OUqjl6QNR7G8Weqf25/Ct.rGG3tBo/pe', '96930563', '96930563\r\ntotsi', '2025-04-05 13:27:26'),
(2, 'Titivi', 'Akou lumière', 'miawotoekelia@gmail.com', '$2y$10$1zXM9aa5in5vRVEyt8ve/um8PsHNGxhsVRkm3ZmSPKkeQyR5Zz2Si', '96930563', 'totsi', '2025-04-15 22:08:02'),
(3, 'MIAWOTOE', 'Akou lumière', 'kkkk@gmail.com', '$2y$10$cfX9KEK1lWVFOPMCN6./Y.LVImaH9sabbdtJDy9oPpB5d6.sdEvVe', 'admin', 'totsi', '2025-06-03 14:57:03'),
(4, 'MIAWOTOE', 'Akou lumière', 'miawotoekeli@gmail.com', '$2y$10$ynOmKlgLE4755h50nyuLQ.1JvZOjtPqnQ4iTPhU88ogRqd05GlgGG', 'admin', '96930563\r\ntotsi', '2025-06-03 14:59:01');

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

DROP TABLE IF EXISTS `commandes`;
CREATE TABLE IF NOT EXISTS `commandes` (
  `id_commande` int(11) NOT NULL AUTO_INCREMENT,
  `id_client` int(11) DEFAULT NULL,
  `date_commande` datetime DEFAULT CURRENT_TIMESTAMP,
  `statut` varchar(20) DEFAULT 'en_attente',
  `mode_paiement` enum('en ligne','espèces','mobile money','virement') NOT NULL,
  `statut_paiement` enum('en attente','payé','remboursé') DEFAULT 'en attente',
  `montant_total` decimal(10,2) NOT NULL,
  `adresse_livraison` text,
  `notes` text,
  `id_validateur` int(11) DEFAULT NULL,
  `nom_client` varchar(100) DEFAULT NULL,
  `telephone_client` varchar(20) DEFAULT NULL,
  `email_client` varchar(100) DEFAULT NULL,
  `adresse_client` varchar(255) NOT NULL,
  `id_promotion` int(11) DEFAULT NULL,
  `reduction_appliquee` decimal(10,2) DEFAULT '0.00',
  `frais_livraison` decimal(10,2) DEFAULT '0.00',
  `tva` decimal(10,2) DEFAULT '0.00',
  `montant_ht` decimal(10,2) DEFAULT '0.00',
  `code_suivi` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_commande`),
  KEY `id_validateur` (`id_validateur`),
  KEY `idx_commandes_date` (`date_commande`),
  KEY `idx_commandes_statut` (`statut`(1)),
  KEY `fk_commande_client` (`id_client`),
  KEY `idx_commandes_date_statut` (`date_commande`,`statut`),
  KEY `fk_commande_promotion` (`id_promotion`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `commandes`
--

INSERT INTO `commandes` (`id_commande`, `id_client`, `date_commande`, `statut`, `mode_paiement`, `statut_paiement`, `montant_total`, `adresse_livraison`, `notes`, `id_validateur`, `nom_client`, `telephone_client`, `email_client`, `adresse_client`, `id_promotion`, `reduction_appliquee`, `frais_livraison`, `tva`, `montant_ht`, `code_suivi`) VALUES
(1, NULL, '2025-05-23 13:28:34', 'attente', 'espèces', 'en attente', '6000.00', NULL, 'derftgyh', NULL, 'Akou lumière MIAWOTOE', '+22896930563', 'kkkk@gmail.com', 'dfghj', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(2, NULL, '2025-05-23 13:31:25', 'attente', 'espèces', 'en attente', '6000.00', NULL, 'derftgyh', NULL, 'Akou lumière MIAWOTOE', '+22896930563', 'kkkk@gmail.com', 'dfghj', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(3, NULL, '2025-05-23 13:33:37', 'attente', 'espèces', 'en attente', '6000.00', NULL, 'derftgyh', NULL, 'Akou lumière MIAWOTOE', '+22896930563', 'kkkk@gmail.com', 'dfghj', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(4, NULL, '2025-05-23 13:49:10', 'attente', 'espèces', 'en attente', '6000.00', NULL, 'Arrivez faîtes un appel simple', NULL, 'FORUS Light', '96444090', 'miawotoekeli@gmail.com', 'Djidjolé', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(5, NULL, '2025-05-23 14:30:29', 'attente', 'mobile money', 'en attente', '6000.00', NULL, 'zxcdvfbgn', NULL, 'Akou lumière MIAWOTOE', '+22896930563', 'kkkk@gmail.com', '96930563\r\ntotsi', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(6, NULL, '2025-05-23 14:31:22', 'attente', 'en ligne', 'en attente', '6000.00', NULL, 'derftgyh', NULL, 'Akou lumière MIAWOTOE', '+22896930563', 'kkkk@gmail.com', 'Djidjolé', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(7, NULL, '2025-05-23 14:42:28', 'attente', 'en ligne', 'en attente', '6000.00', NULL, 'derftgyh', NULL, 'Akou lumière MIAWOTOE', '+22896930563', 'kkkk@gmail.com', 'Djidjolé', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(8, NULL, '2025-05-23 15:15:33', 'attente', 'virement', 'en attente', '11500.00', NULL, 'derftgyh', NULL, 'Ama kissi', '+22896930563', 'miawotoekeli@gmail.com', 'totsi', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(9, NULL, '2025-05-23 15:21:28', 'attente', 'mobile money', 'en attente', '1000.00', NULL, 'jhgfd', NULL, 'Gloire', '70394722', 'admin@gmail.com', 'Attikoumé', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(10, NULL, '2025-05-28 20:36:00', 'attente', 'espèces', 'en attente', '21000.00', NULL, 'ddfcgvhbjn', NULL, 'Akou lumière MIAWOTOE', '+22896930563', 'kkkk@gmail.com', 'Djidjolé', NULL, '0.00', '0.00', '0.00', '0.00', NULL),
(11, NULL, '2025-06-20 10:52:33', 'attente', 'espèces', 'en attente', '25000.00', NULL, 'pok9ju8h76gtrf5ed4', NULL, 'xzcxfghjmkZXZcfgb', '96364411', 'kljunhybgtfrcdte3s@gmail.com', 'iuhny6grtf4der', NULL, '0.00', '0.00', '0.00', '0.00', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `detailsapprovisionnement`
--

DROP TABLE IF EXISTS `detailsapprovisionnement`;
CREATE TABLE IF NOT EXISTS `detailsapprovisionnement` (
  `id_detail_appro` int(11) NOT NULL AUTO_INCREMENT,
  `id_approvisionnement` int(11) DEFAULT NULL,
  `id_produit` int(11) DEFAULT NULL,
  `id_saveur` int(11) DEFAULT NULL,
  `quantite` int(11) NOT NULL,
  `date_peremption` date DEFAULT NULL,
  `cout_unitaire` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_detail_appro`),
  KEY `id_approvisionnement` (`id_approvisionnement`),
  KEY `id_produit` (`id_produit`),
  KEY `id_saveur` (`id_saveur`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `detailscreme`
--

DROP TABLE IF EXISTS `detailscreme`;
CREATE TABLE IF NOT EXISTS `detailscreme` (
  `id_detail_creme` int(11) NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) DEFAULT NULL,
  `id_saveur` int(11) DEFAULT NULL,
  `quantite` int(11) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `sous_total` decimal(10,2) NOT NULL,
  `id_contenant` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_detail_creme`),
  KEY `id_commande` (`id_commande`),
  KEY `id_saveur` (`id_saveur`),
  KEY `id_contenant` (`id_contenant`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `detailsventeserveuse`
--

DROP TABLE IF EXISTS `detailsventeserveuse`;
CREATE TABLE IF NOT EXISTS `detailsventeserveuse` (
  `id_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_vente_serveuse` int(11) DEFAULT NULL,
  `id_produit` int(11) DEFAULT NULL,
  `id_saveur` int(11) DEFAULT NULL,
  `quantite` int(11) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `sous_total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `id_vente_serveuse` (`id_vente_serveuse`),
  KEY `id_produit` (`id_produit`),
  KEY `id_saveur` (`id_saveur`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `details_commandes`
--

DROP TABLE IF EXISTS `details_commandes`;
CREATE TABLE IF NOT EXISTS `details_commandes` (
  `id_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `id_produit` int(11) NOT NULL,
  `nom_produit` varchar(150) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `quantite` int(11) NOT NULL,
  `sous_total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `id_commande` (`id_commande`),
  KEY `id_produit` (`id_produit`)
) ENGINE=MyISAM AUTO_INCREMENT=23 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `details_commandes`
--

INSERT INTO `details_commandes` (`id_detail`, `id_commande`, `id_produit`, `nom_produit`, `prix_unitaire`, `quantite`, `sous_total`) VALUES
(1, 3, 3, 'Vanilla', '500.00', 2, '1000.00'),
(2, 3, 2, 'khyyygv', '5000.00', 1, '5000.00'),
(3, 4, 3, 'Vanilla', '500.00', 2, '1000.00'),
(4, 4, 2, 'khyyygv', '5000.00', 1, '5000.00'),
(5, 5, 3, 'Vanilla', '500.00', 2, '1000.00'),
(6, 5, 2, 'khyyygv', '5000.00', 1, '5000.00'),
(7, 6, 3, 'Vanilla', '500.00', 2, '1000.00'),
(8, 6, 2, 'khyyygv', '5000.00', 1, '5000.00'),
(9, 7, 3, 'Vanilla', '500.00', 2, '1000.00'),
(10, 7, 2, 'khyyygv', '5000.00', 1, '5000.00'),
(11, 8, 3, 'Vanilla', '500.00', 3, '1500.00'),
(12, 8, 2, 'khyyygv', '5000.00', 2, '10000.00'),
(13, 9, 5, 'Prima', '500.00', 1, '500.00'),
(14, 9, 3, 'Vanilla', '500.00', 1, '500.00'),
(15, 10, 1, 'khyyygv', '5000.00', 3, '15000.00'),
(16, 10, 3, 'Vanilla', '500.00', 1, '500.00'),
(17, 10, 5, 'Prima', '500.00', 1, '500.00'),
(18, 10, 2, 'khyyygv', '5000.00', 1, '5000.00'),
(19, 11, 2, 'khyyygv', '5000.00', 4, '20000.00'),
(20, 11, 5, 'Prima', '500.00', 2, '1000.00'),
(21, 11, 3, 'Vanilla', '500.00', 1, '500.00'),
(22, 11, 1, 'Vanille Bourbon', '3500.00', 1, '3500.00');

-- --------------------------------------------------------

--
-- Structure de la table `logs`
--

DROP TABLE IF EXISTS `logs`;
CREATE TABLE IF NOT EXISTS `logs` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) DEFAULT NULL,
  `date_action` datetime DEFAULT CURRENT_TIMESTAMP,
  `type_action` varchar(50) NOT NULL,
  `description` text,
  `ip_address` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id_log`),
  KEY `id_utilisateur` (`id_utilisateur`)
) ENGINE=MyISAM AUTO_INCREMENT=34 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `logs`
--

INSERT INTO `logs` (`id_log`, `id_utilisateur`, `date_action`, `type_action`, `description`, `ip_address`) VALUES
(1, NULL, '2025-04-05 13:50:41', 'creation_compte', 'Création d\'un nouveau compte admin pour Akou lumière admin', '::1'),
(2, 1, '2025-04-05 13:51:53', 'connexion', 'Connexion au système', '::1'),
(3, 1, '2025-04-05 13:53:53', 'connexion', 'Connexion au système', '::1'),
(4, 1, '2025-04-05 14:01:04', 'connexion', 'Connexion au système', '::1'),
(5, 1, '2025-04-05 14:03:34', 'connexion', 'Connexion au système', '::1'),
(6, 1, '2025-04-05 14:03:49', 'connexion', 'Connexion au système', '::1'),
(7, 1, '2025-04-05 14:04:43', 'connexion', 'Connexion au système', '::1'),
(8, 1, '2025-04-05 14:16:39', 'connexion', 'Connexion au système', '::1'),
(9, 1, '2025-04-05 14:20:37', 'connexion', 'Connexion au système', '::1'),
(10, 1, '2025-04-05 18:35:27', 'connexion', 'Connexion au système', '::1'),
(11, 1, '2025-04-05 19:37:50', 'connexion', 'Connexion au système', '::1'),
(12, 1, '2025-04-05 23:00:18', 'connexion', 'Connexion au système', '::1'),
(13, 1, '2025-04-05 23:01:40', 'connexion', 'Connexion au système', '::1'),
(14, 1, '2025-04-05 23:24:25', 'connexion', 'Connexion au système', '::1'),
(15, 1, '2025-04-05 23:27:47', 'connexion', 'Connexion au système', '::1'),
(16, 1, '2025-04-05 23:39:59', 'connexion', 'Connexion au système', '::1'),
(17, 1, '2025-04-05 23:41:24', 'connexion', 'Connexion au système', '::1'),
(18, 1, '2025-04-07 19:22:50', 'connexion', 'Connexion au système', '::1'),
(19, 1, '2025-04-07 19:22:50', 'connexion', 'Connexion au système', '::1'),
(20, 1, '2025-04-07 20:33:30', 'connexion', 'Connexion au système', '::1'),
(21, 1, '2025-04-07 20:36:09', 'connexion', 'Connexion au système', '::1'),
(22, 1, '2025-04-07 20:36:39', 'connexion', 'Connexion au système', '::1'),
(23, NULL, '2025-04-09 23:30:59', 'ajout_produit', 'Ajout du produit #1: khyyygv', '::1'),
(24, NULL, '2025-04-09 23:32:56', 'ajout_produit', 'Ajout du produit #2: khyyygv', '::1'),
(25, 1, '2025-04-15 18:08:14', 'connexion', 'Connexion au système', '::1'),
(26, 1, '2025-04-24 14:18:45', 'connexion', 'Connexion au système', '::1'),
(27, NULL, '2025-04-24 14:28:51', 'ajout_produit', 'Ajout du produit #3: Vanilla', '::1'),
(28, 1, '2025-04-24 18:37:26', 'creation_compte', 'Création d\'un nouveau compte caissiere pour Akoua elenne', '::1'),
(29, NULL, '2025-04-24 18:47:36', 'ajout_produit', 'Ajout du produit #4: Prima', '::1'),
(30, NULL, '2025-04-24 18:50:10', 'modification_produit', 'Modification du produit #: Prima', '::1'),
(31, NULL, '2025-04-24 18:50:59', 'ajout_produit', 'Ajout du produit #5: Prima', '::1'),
(32, NULL, '2025-04-28 13:44:12', 'modification_produit', 'Modification du produit #: .ømkinuhjbvgbfc', '::1'),
(33, NULL, '2025-06-20 10:44:32', 'modification_produit', 'Modification du produit #: Ahayoé', '::1');

-- --------------------------------------------------------

--
-- Structure de la table `mouvementsstock`
--

DROP TABLE IF EXISTS `mouvementsstock`;
CREATE TABLE IF NOT EXISTS `mouvementsstock` (
  `id_mouvement` int(11) NOT NULL AUTO_INCREMENT,
  `id_produit` int(11) DEFAULT NULL,
  `id_saveur` int(11) DEFAULT NULL,
  `date_mouvement` datetime DEFAULT CURRENT_TIMESTAMP,
  `type_mouvement` enum('entrée','sortie','ajustement','perte') NOT NULL,
  `quantite` int(11) NOT NULL,
  `quantite_avant` int(11) NOT NULL,
  `quantite_apres` int(11) NOT NULL,
  `id_utilisateur` int(11) DEFAULT NULL,
  `id_commande` int(11) DEFAULT NULL,
  `id_vente_serveuse` int(11) DEFAULT NULL,
  `id_approvisionnement` int(11) DEFAULT NULL,
  `commentaire` text,
  PRIMARY KEY (`id_mouvement`),
  KEY `id_produit` (`id_produit`),
  KEY `id_saveur` (`id_saveur`),
  KEY `id_utilisateur` (`id_utilisateur`),
  KEY `id_commande` (`id_commande`),
  KEY `id_vente_serveuse` (`id_vente_serveuse`),
  KEY `id_approvisionnement` (`id_approvisionnement`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `parametres`
--

DROP TABLE IF EXISTS `parametres`;
CREATE TABLE IF NOT EXISTS `parametres` (
  `id_parametre` int(11) NOT NULL AUTO_INCREMENT,
  `nom_parametre` varchar(50) NOT NULL,
  `valeur` text NOT NULL,
  `description` text,
  PRIMARY KEY (`id_parametre`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `parametres_systeme`
--

DROP TABLE IF EXISTS `parametres_systeme`;
CREATE TABLE IF NOT EXISTS `parametres_systeme` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cle` varchar(50) NOT NULL,
  `valeur` text NOT NULL,
  `description` text,
  `modifiable` tinyint(1) DEFAULT '1',
  `date_modification` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cle` (`cle`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `parametres_systeme`
--

INSERT INTO `parametres_systeme` (`id`, `cle`, `valeur`, `description`, `modifiable`, `date_modification`) VALUES
(1, 'SEUIL_ALERTE_STOCK', '10', 'Seuil d\'alerte pour le stock bas', 1, '2025-07-23 14:59:04'),
(2, 'DELAI_EXPIRATION_COMMANDE', '30', 'Délai en minutes avant expiration d\'une commande non payée', 1, '2025-07-23 14:59:04'),
(3, 'TVA', '18', 'Taux de TVA en pourcentage', 1, '2025-07-23 14:59:04'),
(4, 'FRAIS_LIVRAISON', '1000', 'Frais de livraison standard', 1, '2025-07-23 14:59:04');

-- --------------------------------------------------------

--
-- Structure de la table `pots`
--

DROP TABLE IF EXISTS `pots`;
CREATE TABLE IF NOT EXISTS `pots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `description` text,
  `image_url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Structure de la table `produits`
--

DROP TABLE IF EXISTS `produits`;
CREATE TABLE IF NOT EXISTS `produits` (
  `id_produit` int(11) NOT NULL AUTO_INCREMENT,
  `id_categorie` int(11) DEFAULT NULL,
  `nom` varchar(100) NOT NULL,
  `categorie` varchar(50) DEFAULT NULL,
  `description` text,
  `prix` decimal(10,2) NOT NULL,
  `limite_saveurs` int(11) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `disponible` tinyint(1) DEFAULT '1',
  `date_modification` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `stock` int(11) NOT NULL,
  `stock_min` int(11) NOT NULL,
  PRIMARY KEY (`id_produit`),
  KEY `id_categorie` (`id_categorie`),
  KEY `idx_produits_nom` (`nom`),
  KEY `idx_produits_categorie` (`categorie`),
  KEY `idx_produits_recherche` (`nom`,`categorie`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `produits`
--

INSERT INTO `produits` (`id_produit`, `id_categorie`, `nom`, `categorie`, `description`, `prix`, `limite_saveurs`, `image_url`, `disponible`, `date_modification`, `stock`, `stock_min`) VALUES
(1, 3, 'khyyygv', 'Ahayoe', 'vb nm,.', '5000.00', 0, 'uploads/products/1744241459.jpg', 1, '2025-07-23 15:17:19', 0, 0),
(2, 3, 'khyyygv', 'Ahayoe', 'vb nm,.', '5000.00', 0, 'uploads/products/1744241576.jpg', 1, '2025-07-23 15:17:19', 0, 0),
(3, 2, 'Vanilla', 'Glace', 'lmqjklihuygtf', '500.00', 0, 'uploads/products/1745504931.jpg', 1, '2025-07-23 15:17:19', 0, 0),
(4, 7, 'Prima', 'Eau', '.lmknhjbgtfcrfdsz', '500.00', 0, 'uploads/products/1745520456.jpg', 0, '2025-07-23 15:17:19', 0, 0),
(5, 7, 'Prima', 'Eau', '', '500.00', 0, 'uploads/products/1745520659.jpg', 1, '2025-07-23 15:17:19', 0, 0),
(6, 1, 'Vanille Bourbon', NULL, 'Crème glacée à la vanille de Madagascar', '3500.00', 0, NULL, 1, '2025-07-23 15:17:19', 0, 0),
(7, 1, 'Chocolat Noir', NULL, 'Crème glacée au chocolat noir 70%', '3500.00', 0, NULL, 1, '2025-07-23 15:17:19', 0, 0),
(8, 2, 'Fraise', NULL, 'Sorbet aux fraises fraîches', '3000.00', 0, NULL, 1, '2025-07-23 15:17:19', 0, 0),
(9, 2, 'Mangue', NULL, 'Sorbet à la mangue', '3000.00', 0, NULL, 1, '2025-07-23 15:17:19', 0, 0),
(10, 3, 'Coupe Movemento', NULL, 'Notre création signature avec 3 boules au choix', '5000.00', 0, NULL, 1, '2025-07-23 15:17:19', 0, 0),
(11, 4, 'Sauce Chocolat', NULL, 'Sauce au chocolat maison', '500.00', 0, NULL, 1, '2025-07-23 15:17:19', 0, 0),
(12, 4, 'Chantilly', NULL, 'Crème chantilly maison', '500.00', 0, NULL, 1, '2025-07-23 15:17:19', 0, 0),
(13, 5, 'Café Glacé', NULL, 'Café premium servi sur glace', '2500.00', 0, NULL, 1, '2025-07-23 15:17:19', 0, 0),
(14, 13, 'La gourmande', NULL, 'Suffisant pour 10 personnes', '5000.00', 5, 'uploads/pots/6889470dabd35_s13.jpg', 1, '2025-07-29 22:11:25', 0, 0),
(15, 13, 'Le solo', NULL, 'Suffisant à une seule personne', '700.00', 2, 'uploads/pots/688a1a87b77c6_se5jpg.jpg', 1, '2025-07-30 13:13:43', 0, 0);

-- --------------------------------------------------------

--
-- Structure de la table `promotions`
--

DROP TABLE IF EXISTS `promotions`;
CREATE TABLE IF NOT EXISTS `promotions` (
  `id_promotion` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `type` enum('pourcentage','montant_fixe') NOT NULL,
  `valeur` decimal(10,2) NOT NULL,
  `date_debut` datetime NOT NULL,
  `date_fin` datetime NOT NULL,
  `minimum_achat` decimal(10,2) DEFAULT '0.00',
  `maximum_reduction` decimal(10,2) DEFAULT NULL,
  `nombre_utilisations_max` int(11) DEFAULT NULL,
  `nombre_utilisations_actuel` int(11) DEFAULT '0',
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_promotion`),
  UNIQUE KEY `code` (`code`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `saveurs`
--

DROP TABLE IF EXISTS `saveurs`;
CREATE TABLE IF NOT EXISTS `saveurs` (
  `id_saveur` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `description` text,
  `image_url` varchar(255) DEFAULT NULL,
  `prix_base` decimal(10,2) NOT NULL,
  `date_jour` date NOT NULL,
  `type` varchar(10) NOT NULL,
  `popular` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id_saveur`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `saveurs`
--

INSERT INTO `saveurs` (`id_saveur`, `nom`, `description`, `image_url`, `prix_base`, `date_jour`, `type`, `popular`) VALUES
(1, 'Américain', ';,lkoijhuyg6r5de4w3q2', 'uploads/saveurs/saveur_68928a4a7df51.jpeg', '700.00', '2025-07-29', 'cream', 0),
(2, 'Vanille', 'Fait avec du lait naturel', 'uploads/saveurs/688a19ef6074e_se10.jpg', '1000.00', '2025-07-30', 'cream', 0);

-- --------------------------------------------------------

--
-- Structure de la table `saveursjournalieres`
--

DROP TABLE IF EXISTS `saveursjournalieres`;
CREATE TABLE IF NOT EXISTS `saveursjournalieres` (
  `id_saveur_jour` int(11) NOT NULL AUTO_INCREMENT,
  `id_saveur` int(11) DEFAULT NULL,
  `date_jour` date NOT NULL,
  `quantite_disponible` int(11) NOT NULL,
  `special_jour` tinyint(1) DEFAULT '0',
  `prix_jour` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_saveur_jour`),
  KEY `id_saveur` (`id_saveur`),
  KEY `idx_saveurs_jour` (`date_jour`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `saveurs_journalieres`
--

DROP TABLE IF EXISTS `saveurs_journalieres`;
CREATE TABLE IF NOT EXISTS `saveurs_journalieres` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text,
  `prix` decimal(10,2) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Structure de la table `stock`
--

DROP TABLE IF EXISTS `stock`;
CREATE TABLE IF NOT EXISTS `stock` (
  `id_stock` int(11) NOT NULL AUTO_INCREMENT,
  `id_produit` int(11) DEFAULT NULL,
  `id_saveur` int(11) DEFAULT NULL,
  `quantite` int(11) NOT NULL,
  `seuil_alerte` int(11) DEFAULT '10',
  `date_mise_a_jour` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_derniere_entree` date DEFAULT NULL,
  `quantite_entree_jour` int(11) DEFAULT '0',
  `quantite_sortie_jour` int(11) DEFAULT '0',
  `quantite_debut_jour` int(11) DEFAULT '0',
  `id_utilisateur` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_stock`),
  KEY `id_utilisateur` (`id_utilisateur`),
  KEY `idx_stock_alerte` (`quantite`,`seuil_alerte`),
  KEY `fk_stock_product` (`id_produit`),
  KEY `fk_stock_flavor` (`id_saveur`),
  KEY `idx_stock_quantite` (`quantite`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `stock`
--

INSERT INTO `stock` (`id_stock`, `id_produit`, `id_saveur`, `quantite`, `seuil_alerte`, `date_mise_a_jour`, `date_derniere_entree`, `quantite_entree_jour`, `quantite_sortie_jour`, `quantite_debut_jour`, `id_utilisateur`) VALUES
(1, 1, NULL, 0, 10, '2025-04-09 23:30:59', NULL, 0, 0, 0, NULL),
(2, 2, NULL, 0, 10, '2025-04-09 23:32:56', NULL, 0, 0, 0, NULL),
(3, 3, NULL, 0, 10, '2025-04-24 14:28:51', NULL, 0, 0, 0, NULL),
(4, 5, NULL, 0, 10, '2025-04-24 18:50:59', NULL, 0, 0, 0, NULL);

--
-- Déclencheurs `stock`
--
DROP TRIGGER IF EXISTS `before_stock_update`;
DELIMITER $$
CREATE TRIGGER `before_stock_update` BEFORE UPDATE ON `stock` FOR EACH ROW BEGIN
    IF NEW.quantite <= NEW.seuil_alerte THEN
        INSERT INTO notifications (type, message, niveau_urgence)
        VALUES (
            'stock_bas',
            CONCAT('Stock bas pour le produit ID:', NEW.id_produit),
            'haute'
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `role` enum('admin','caissiere','serveuse') NOT NULL,
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  `derniere_connexion` datetime DEFAULT NULL,
  `actif` tinyint(1) DEFAULT '1',
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `derniere_activite` timestamp NULL DEFAULT NULL,
  `tentatives_connexion` int(11) DEFAULT '0',
  `compte_bloque` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id_utilisateur`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id_utilisateur`, `nom`, `prenom`, `email`, `mot_de_passe`, `telephone`, `role`, `date_creation`, `derniere_connexion`, `actif`, `reset_token`, `reset_token_expiry`, `derniere_activite`, `tentatives_connexion`, `compte_bloque`) VALUES
(1, 'admin', 'Akou lumière', 'miawotoekeli@gmail.com', '$2y$10$HvfxeuBkYAuYz.SUFvgd5enuHmvd8F4kw5qyMNeeRYbZGGNJznA7q', '96930563', 'admin', '2025-04-05 13:50:40', '2025-04-24 14:18:45', 1, NULL, NULL, NULL, 0, 0),
(2, 'elenne', 'Akoua', 'elenne@gmail.com', '$2y$10$clbMWv1JGAGiPZdeiPvbB.MPyKVrh9o9kdWQpA9i4jifk.Qgq43bK', '96930563', 'caissiere', '2025-04-24 18:37:26', NULL, 1, NULL, NULL, NULL, 0, 0),
(3, 'admin', 'koffi', 'admin@gmail.com', '123', '96930563', 'admin', '2025-07-29 14:55:20', '2025-07-29 06:00:00', 1, NULL, NULL, NULL, 0, 0),
(4, 'Admin', 'Super', 'admin@movemento.com', '$2y$10$XTnqdDjSi794TTPKMYr1eOhyYFl916Q6qW1xG3GQN9F1ABqhPghQ.', '0123456789', 'admin', '2025-07-29 15:08:07', NULL, 1, NULL, NULL, NULL, 0, 0);

-- --------------------------------------------------------

--
-- Structure de la table `ventesserveuses`
--

DROP TABLE IF EXISTS `ventesserveuses`;
CREATE TABLE IF NOT EXISTS `ventesserveuses` (
  `id_vente_serveuse` int(11) NOT NULL AUTO_INCREMENT,
  `id_serveuse` int(11) DEFAULT NULL,
  `date_vente` date NOT NULL,
  `montant_total` decimal(10,2) NOT NULL,
  `notes` text,
  PRIMARY KEY (`id_vente_serveuse`),
  KEY `id_serveuse` (`id_serveuse`),
  KEY `idx_ventes_serveuses_date` (`date_vente`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vueapprovisionnements`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `vueapprovisionnements`;
CREATE TABLE IF NOT EXISTS `vueapprovisionnements` (
`id_approvisionnement` int(11)
,`date_approvisionnement` datetime
,`enregistre_par` varchar(101)
,`total_produits` decimal(32,0)
,`total_saveurs` decimal(32,0)
,`commentaire` text
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vuemouvementsrecents`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `vuemouvementsrecents`;
CREATE TABLE IF NOT EXISTS `vuemouvementsrecents` (
`date_mouvement` datetime
,`produit` varchar(100)
,`saveur` varchar(50)
,`type_mouvement` enum('entrée','sortie','ajustement','perte')
,`quantite` int(11)
,`quantite_avant` int(11)
,`quantite_apres` int(11)
,`utilisateur` varchar(101)
,`commentaire` text
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vuesaveurspopulaires`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `vuesaveurspopulaires`;
CREATE TABLE IF NOT EXISTS `vuesaveurspopulaires` (
`saveur` varchar(50)
,`quantite_commandee` decimal(32,0)
,`quantite_vendue_serveuses` decimal(32,0)
,`total_ventes` decimal(33,0)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vuestockactuel`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `vuestockactuel`;
CREATE TABLE IF NOT EXISTS `vuestockactuel` (
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vuestockalerte`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `vuestockalerte`;
CREATE TABLE IF NOT EXISTS `vuestockalerte` (
`produit` varchar(100)
,`saveur` varchar(50)
,`quantite` int(11)
,`seuil_alerte` int(11)
,`quantite_manquante` bigint(12)
);

-- --------------------------------------------------------

--
-- Structure de la vue `vueapprovisionnements`
--
DROP TABLE IF EXISTS `vueapprovisionnements`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vueapprovisionnements`  AS  select `a`.`id_approvisionnement` AS `id_approvisionnement`,`a`.`date_approvisionnement` AS `date_approvisionnement`,concat(`u`.`prenom`,' ',`u`.`nom`) AS `enregistre_par`,sum((case when (`d`.`id_produit` is not null) then `d`.`quantite` else 0 end)) AS `total_produits`,sum((case when (`d`.`id_saveur` is not null) then `d`.`quantite` else 0 end)) AS `total_saveurs`,`a`.`commentaire` AS `commentaire` from ((`approvisionnements` `a` join `utilisateurs` `u` on((`a`.`id_utilisateur` = `u`.`id_utilisateur`))) left join `detailsapprovisionnement` `d` on((`a`.`id_approvisionnement` = `d`.`id_approvisionnement`))) group by `a`.`id_approvisionnement`,`a`.`date_approvisionnement`,`u`.`prenom`,`u`.`nom`,`a`.`commentaire` order by `a`.`date_approvisionnement` desc ;

-- --------------------------------------------------------

--
-- Structure de la vue `vuemouvementsrecents`
--
DROP TABLE IF EXISTS `vuemouvementsrecents`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vuemouvementsrecents`  AS  select `m`.`date_mouvement` AS `date_mouvement`,coalesce(`p`.`nom`,'') AS `produit`,coalesce(`s`.`nom`,'') AS `saveur`,`m`.`type_mouvement` AS `type_mouvement`,`m`.`quantite` AS `quantite`,`m`.`quantite_avant` AS `quantite_avant`,`m`.`quantite_apres` AS `quantite_apres`,concat(`u`.`prenom`,' ',`u`.`nom`) AS `utilisateur`,`m`.`commentaire` AS `commentaire` from (((`mouvementsstock` `m` left join `produits` `p` on((`m`.`id_produit` = `p`.`id_produit`))) left join `saveurs` `s` on((`m`.`id_saveur` = `s`.`id_saveur`))) left join `utilisateurs` `u` on((`m`.`id_utilisateur` = `u`.`id_utilisateur`))) order by `m`.`date_mouvement` desc ;

-- --------------------------------------------------------

--
-- Structure de la vue `vuesaveurspopulaires`
--
DROP TABLE IF EXISTS `vuesaveurspopulaires`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vuesaveurspopulaires`  AS  select `s`.`nom` AS `saveur`,sum((case when (`dc`.`id_saveur` is not null) then `dc`.`quantite` else 0 end)) AS `quantite_commandee`,sum((case when (`dvs`.`id_saveur` is not null) then `dvs`.`quantite` else 0 end)) AS `quantite_vendue_serveuses`,(sum((case when (`dc`.`id_saveur` is not null) then `dc`.`quantite` else 0 end)) + sum((case when (`dvs`.`id_saveur` is not null) then `dvs`.`quantite` else 0 end))) AS `total_ventes` from (((`saveurs` `s` left join `detailscreme` `dc` on((`s`.`id_saveur` = `dc`.`id_saveur`))) left join `commandes` `c` on(((`dc`.`id_commande` = `c`.`id_commande`) and (`c`.`statut` <> 'annulée')))) left join `detailsventeserveuse` `dvs` on((`s`.`id_saveur` = `dvs`.`id_saveur`))) group by `s`.`id_saveur`,`s`.`nom` order by `total_ventes` desc ;

-- --------------------------------------------------------

--
-- Structure de la vue `vuestockactuel`
--
DROP TABLE IF EXISTS `vuestockactuel`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vuestockactuel`  AS  select coalesce(`p`.`nom`,'') AS `produit`,coalesce(`s`.`nom`,'') AS `saveur`,`st`.`quantite` AS `quantite`,`st`.`seuil_alerte` AS `seuil_alerte`,(case when (`st`.`quantite` <= `st`.`seuil_alerte`) then 'ALERTE' else 'OK' end) AS `statut`,`st`.`quantite_debut_jour` AS `quantite_debut_jour`,`st`.`quantite_entree_jour` AS `quantite_entree_jour`,`st`.`quantite_sortie_jour` AS `quantite_sortie_jour`,`st`.`date_derniere_entree` AS `date_derniere_entree`,`st`.`derniere_maj` AS `derniere_maj`,concat(`u`.`prenom`,' ',`u`.`nom`) AS `dernier_utilisateur` from (((`stock` `st` left join `produits` `p` on((`st`.`id_produit` = `p`.`id_produit`))) left join `saveurs` `s` on((`st`.`id_saveur` = `s`.`id_saveur`))) left join `utilisateurs` `u` on((`st`.`id_utilisateur` = `u`.`id_utilisateur`))) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vuestockalerte`
--
DROP TABLE IF EXISTS `vuestockalerte`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vuestockalerte`  AS  select coalesce(`p`.`nom`,'') AS `produit`,coalesce(`s`.`nom`,'') AS `saveur`,`st`.`quantite` AS `quantite`,`st`.`seuil_alerte` AS `seuil_alerte`,(`st`.`seuil_alerte` - `st`.`quantite`) AS `quantite_manquante` from ((`stock` `st` left join `produits` `p` on((`st`.`id_produit` = `p`.`id_produit`))) left join `saveurs` `s` on((`st`.`id_saveur` = `s`.`id_saveur`))) where (`st`.`quantite` <= `st`.`seuil_alerte`) order by `st`.`quantite` ;

DELIMITER $$
--
-- Évènements
--
DROP EVENT `evt_initialiser_stock_quotidien`$$
CREATE DEFINER=`root`@`localhost` EVENT `evt_initialiser_stock_quotidien` ON SCHEDULE EVERY 1 DAY STARTS '2025-04-06 00:00:00' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
    CALL InitialiserStockJournalier();
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
