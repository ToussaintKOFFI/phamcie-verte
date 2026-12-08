-- Script complet d'installation de La Pharmacie Verte (MySQL 8.0+).
-- Contient le schéma initial puis les migrations 002 à 006 dans l'ordre.
-- À exécuter une seule fois sur une base neuve; ne pas relancer sur une base déjà installée.


-- ============================================================
-- BASE DE DONNEES : pharmacie_verte
-- SGBD : MySQL 8.0+
-- Encodage : utf8mb4 | Moteur : InnoDB
-- Script initial pour La Pharmacie Verte
-- ============================================================

CREATE DATABASE IF NOT EXISTS pharmacie_verte
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pharmacie_verte;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. UTILISATEURS ET SECURITE
CREATE TABLE utilisateurs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  telephone VARCHAR(30) NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  photo VARCHAR(255) NULL,
  statut ENUM('actif','suspendu','bloque') NOT NULL DEFAULT 'actif',
  email_verifie_le DATETIME NULL,
  derniere_connexion DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL UNIQUE,
  description TEXT NULL,
  module VARCHAR(100) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE utilisateur_roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_utilisateur_role (utilisateur_id, role_id),
  CONSTRAINT fk_ur_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_role_permission (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE adresses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  nom_destinataire VARCHAR(150) NOT NULL,
  telephone VARCHAR(30) NOT NULL,
  pays VARCHAR(100) NOT NULL DEFAULT 'Côte d''Ivoire',
  ville VARCHAR(100) NOT NULL,
  commune VARCHAR(100) NULL,
  quartier VARCHAR(150) NULL,
  adresse_complete TEXT NOT NULL,
  code_postal VARCHAR(20) NULL,
  adresse_par_defaut BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_adresses_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_adresses_utilisateur (utilisateur_id)
) ENGINE=InnoDB;

CREATE TABLE sessions_utilisateurs (
  id VARCHAR(128) PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  adresse_ip VARCHAR(45) NULL,
  navigateur TEXT NULL,
  derniere_activite DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expire_le DATETIME NOT NULL,
  CONSTRAINT fk_sessions_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_sessions_utilisateur (utilisateur_id),
  INDEX idx_sessions_expiration (expire_le)
) ENGINE=InnoDB;

CREATE TABLE jetons_reinitialisation (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  jeton_hash VARCHAR(255) NOT NULL,
  expire_le DATETIME NOT NULL,
  utilise_le DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_jetons_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_jetons_expiration (expire_le)
) ENGINE=InnoDB;

CREATE TABLE tentatives_connexion (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  adresse_ip VARCHAR(45) NOT NULL,
  statut ENUM('reussie','echouee') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentatives_email_date (email, created_at),
  INDEX idx_tentatives_ip_date (adresse_ip, created_at)
) ENGINE=InnoDB;

CREATE TABLE journaux_activites (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  action VARCHAR(150) NOT NULL,
  module VARCHAR(100) NOT NULL,
  description TEXT NULL,
  adresse_ip VARCHAR(45) NULL,
  navigateur TEXT NULL,
  donnees_avant JSON NULL,
  donnees_apres JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_journaux_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_journaux_module_date (module, created_at),
  INDEX idx_journaux_utilisateur (utilisateur_id)
) ENGINE=InnoDB;

-- 2. CATALOGUE ET BOUTIQUE
CREATE TABLE categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id BIGINT UNSIGNED NULL,
  nom VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  statut BOOLEAN NOT NULL DEFAULT TRUE,
  ordre_affichage INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX idx_categories_parent (parent_id)
) ENGINE=InnoDB;

CREATE TABLE produits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categorie_id BIGINT UNSIGNED NOT NULL,
  reference VARCHAR(100) NOT NULL UNIQUE,
  nom VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  description LONGTEXT NOT NULL,
  composition TEXT NULL,
  origine VARCHAR(150) NULL,
  conditionnement VARCHAR(100) NULL,
  prix_achat DECIMAL(12,2) NOT NULL DEFAULT 0,
  prix_vente DECIMAL(12,2) NOT NULL,
  prix_promotionnel DECIMAL(12,2) NULL,
  poids DECIMAL(10,2) NULL,
  unite VARCHAR(30) NOT NULL DEFAULT 'unite',
  stock_minimum INT UNSIGNED NOT NULL DEFAULT 0,
  usages_autorises TEXT NULL,
  precautions TEXT NULL,
  contre_indications TEXT NULL,
  conservation TEXT NULL,
  informations_reglementaires TEXT NULL,
  type_produit ENUM('physique','numerique') NOT NULL DEFAULT 'physique',
  statut ENUM('brouillon','publie','archive') NOT NULL DEFAULT 'brouillon',
  notification_programmee_le DATETIME NULL,
  est_mis_en_avant BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_produits_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id),
  INDEX idx_produits_categorie_statut (categorie_id, statut),
  INDEX idx_produits_nom (nom)
) ENGINE=InnoDB;

CREATE TABLE produit_images (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produit_id BIGINT UNSIGNED NOT NULL,
  chemin_image VARCHAR(255) NOT NULL,
  texte_alternatif VARCHAR(200) NULL,
  est_principale BOOLEAN NOT NULL DEFAULT FALSE,
  ordre INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_produit_images_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
  INDEX idx_produit_images_produit (produit_id)
) ENGINE=InnoDB;

CREATE TABLE produit_videos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produit_id BIGINT UNSIGNED NOT NULL,
  chemin_video VARCHAR(255) NOT NULL,
  titre VARCHAR(150) NULL,
  CONSTRAINT fk_produit_videos_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. PANIER, COMMANDES ET AVIS
CREATE TABLE paniers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  identifiant_invite VARCHAR(150) NULL,
  statut ENUM('actif','converti','expire') NOT NULL DEFAULT 'actif',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_paniers_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_paniers_utilisateur_statut (utilisateur_id, statut),
  INDEX idx_paniers_invite (identifiant_invite)
) ENGINE=InnoDB;

CREATE TABLE panier_articles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  panier_id BIGINT UNSIGNED NOT NULL,
  produit_id BIGINT UNSIGNED NOT NULL,
  quantite INT UNSIGNED NOT NULL DEFAULT 1,
  prix_unitaire DECIMAL(12,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_panier_produit (panier_id, produit_id),
  CONSTRAINT fk_pa_panier FOREIGN KEY (panier_id) REFERENCES paniers(id) ON DELETE CASCADE,
  CONSTRAINT fk_pa_produit FOREIGN KEY (produit_id) REFERENCES produits(id)
) ENGINE=InnoDB;

CREATE TABLE commandes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  adresse_id BIGINT UNSIGNED NULL,
  numero_commande VARCHAR(50) NOT NULL UNIQUE,
  nom_client VARCHAR(150) NOT NULL,
  email_client VARCHAR(150) NOT NULL,
  telephone_client VARCHAR(30) NOT NULL,
  adresse_facturation TEXT NULL,
  adresse_livraison TEXT NULL,
  sous_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  montant_reduction DECIMAL(12,2) NOT NULL DEFAULT 0,
  frais_livraison DECIMAL(12,2) NOT NULL DEFAULT 0,
  montant_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  devise CHAR(3) NOT NULL DEFAULT 'XOF',
  statut ENUM('en_attente','payee','en_preparation','expediee','livree','annulee','remboursee') NOT NULL DEFAULT 'en_attente',
  statut_paiement ENUM('en_attente','partiel','paye','echoue','rembourse') NOT NULL DEFAULT 'en_attente',
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_commandes_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  CONSTRAINT fk_commandes_adresse FOREIGN KEY (adresse_id) REFERENCES adresses(id) ON DELETE SET NULL,
  INDEX idx_commandes_utilisateur_date (utilisateur_id, created_at),
  INDEX idx_commandes_statuts (statut, statut_paiement)
) ENGINE=InnoDB;

CREATE TABLE commande_articles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commande_id BIGINT UNSIGNED NOT NULL,
  produit_id BIGINT UNSIGNED NULL,
  nom_produit VARCHAR(200) NOT NULL,
  reference_produit VARCHAR(100) NULL,
  quantite INT UNSIGNED NOT NULL,
  prix_unitaire DECIMAL(12,2) NOT NULL,
  remise DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_ligne DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_ca_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
  CONSTRAINT fk_ca_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL,
  INDEX idx_ca_commande (commande_id)
) ENGINE=InnoDB;

CREATE TABLE historique_commandes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commande_id BIGINT UNSIGNED NOT NULL,
  ancien_statut VARCHAR(50) NULL,
  nouveau_statut VARCHAR(50) NOT NULL,
  commentaire TEXT NULL,
  modifie_par BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hc_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
  CONSTRAINT fk_hc_utilisateur FOREIGN KEY (modifie_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE avis_produits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  produit_id BIGINT UNSIGNED NOT NULL,
  commande_id BIGINT UNSIGNED NULL,
  note TINYINT UNSIGNED NOT NULL,
  commentaire TEXT NULL,
  statut ENUM('en_attente','publie','rejete') NOT NULL DEFAULT 'en_attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_avis_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_avis_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
  CONSTRAINT fk_avis_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE SET NULL,
  CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5),
  INDEX idx_avis_produit_statut (produit_id, statut)
) ENGINE=InnoDB;

-- 4. PAIEMENTS ET FACTURES
CREATE TABLE paiements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commande_id BIGINT UNSIGNED NOT NULL,
  reference_paiement VARCHAR(150) NOT NULL UNIQUE,
  reference_externe VARCHAR(150) NULL,
  prestataire VARCHAR(80) NOT NULL,
  methode VARCHAR(80) NOT NULL,
  montant DECIMAL(12,2) NOT NULL,
  devise CHAR(3) NOT NULL DEFAULT 'XOF',
  statut ENUM('en_attente','confirme','echoue','rembourse','annule') NOT NULL DEFAULT 'en_attente',
  date_paiement DATETIME NULL,
  reponse_prestataire JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_paiements_commande FOREIGN KEY (commande_id) REFERENCES commandes(id),
  INDEX idx_paiements_commande (commande_id),
  INDEX idx_paiements_statut_date (statut, created_at)
) ENGINE=InnoDB;

CREATE TABLE factures (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commande_id BIGINT UNSIGNED NOT NULL,
  numero_facture VARCHAR(100) NOT NULL UNIQUE,
  montant_ht DECIMAL(12,2) NOT NULL DEFAULT 0,
  montant_taxes DECIMAL(12,2) NOT NULL DEFAULT 0,
  montant_ttc DECIMAL(12,2) NOT NULL,
  chemin_pdf VARCHAR(255) NULL,
  date_facturation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('emise','annulee') NOT NULL DEFAULT 'emise',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_factures_commande FOREIGN KEY (commande_id) REFERENCES commandes(id),
  UNIQUE KEY uq_facture_commande (commande_id)
) ENGINE=InnoDB;

CREATE TABLE remboursements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  paiement_id BIGINT UNSIGNED NOT NULL,
  commande_id BIGINT UNSIGNED NOT NULL,
  reference_remboursement VARCHAR(150) NOT NULL UNIQUE,
  montant DECIMAL(12,2) NOT NULL,
  motif TEXT NOT NULL,
  statut ENUM('en_attente','confirme','refuse') NOT NULL DEFAULT 'en_attente',
  traite_par BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_remb_paiement FOREIGN KEY (paiement_id) REFERENCES paiements(id),
  CONSTRAINT fk_remb_commande FOREIGN KEY (commande_id) REFERENCES commandes(id),
  CONSTRAINT fk_remb_user FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE avoirs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  facture_id BIGINT UNSIGNED NOT NULL,
  numero_avoir VARCHAR(100) NOT NULL UNIQUE,
  montant DECIMAL(12,2) NOT NULL,
  motif TEXT NOT NULL,
  statut ENUM('emis','annule') NOT NULL DEFAULT 'emis',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_avoirs_facture FOREIGN KEY (facture_id) REFERENCES factures(id)
) ENGINE=InnoDB;

-- 5. FOURNISSEURS, LOTS ET STOCK
CREATE TABLE fournisseurs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(180) NOT NULL,
  contact VARCHAR(150) NULL,
  telephone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NULL,
  adresse TEXT NULL,
  statut BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE lots_produits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produit_id BIGINT UNSIGNED NOT NULL,
  fournisseur_id BIGINT UNSIGNED NULL,
  numero_lot VARCHAR(100) NOT NULL,
  quantite_initiale INT UNSIGNED NOT NULL,
  quantite_restante INT UNSIGNED NOT NULL,
  cout_unitaire DECIMAL(12,2) NOT NULL DEFAULT 0,
  date_entree DATE NOT NULL,
  date_fabrication DATE NULL,
  date_peremption DATE NULL,
  statut ENUM('disponible','epuise','expire','bloque') NOT NULL DEFAULT 'disponible',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_lots_produit FOREIGN KEY (produit_id) REFERENCES produits(id),
  CONSTRAINT fk_lots_fournisseur FOREIGN KEY (fournisseur_id) REFERENCES fournisseurs(id) ON DELETE SET NULL,
  UNIQUE KEY uq_lot_produit (produit_id, numero_lot),
  INDEX idx_lots_peremption (date_peremption, statut)
) ENGINE=InnoDB;

CREATE TABLE mouvements_stock (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produit_id BIGINT UNSIGNED NOT NULL,
  lot_id BIGINT UNSIGNED NULL,
  utilisateur_id BIGINT UNSIGNED NULL,
  type_mouvement ENUM('entree','sortie','vente','retour','ajustement','reservation','liberation_reservation') NOT NULL,
  quantite INT UNSIGNED NOT NULL,
  reference VARCHAR(150) NULL,
  motif TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ms_produit FOREIGN KEY (produit_id) REFERENCES produits(id),
  CONSTRAINT fk_ms_lot FOREIGN KEY (lot_id) REFERENCES lots_produits(id) ON DELETE SET NULL,
  CONSTRAINT fk_ms_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_ms_produit_date (produit_id, created_at),
  INDEX idx_ms_reference (reference)
) ENGINE=InnoDB;

CREATE TABLE inventaires (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(100) NOT NULL UNIQUE,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  date_inventaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('brouillon','valide','annule') NOT NULL DEFAULT 'brouillon',
  observations TEXT NULL,
  CONSTRAINT fk_inventaires_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

CREATE TABLE inventaire_lignes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inventaire_id BIGINT UNSIGNED NOT NULL,
  produit_id BIGINT UNSIGNED NOT NULL,
  lot_id BIGINT UNSIGNED NULL,
  quantite_theorique INT NOT NULL,
  quantite_physique INT NOT NULL,
  ecart INT NOT NULL,
  CONSTRAINT fk_il_inventaire FOREIGN KEY (inventaire_id) REFERENCES inventaires(id) ON DELETE CASCADE,
  CONSTRAINT fk_il_produit FOREIGN KEY (produit_id) REFERENCES produits(id),
  CONSTRAINT fk_il_lot FOREIGN KEY (lot_id) REFERENCES lots_produits(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. LIVRAISONS
CREATE TABLE zones_livraison (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  pays VARCHAR(100) NOT NULL,
  ville VARCHAR(100) NULL,
  commune VARCHAR(100) NULL,
  frais_fixes DECIMAL(12,2) NOT NULL DEFAULT 0,
  frais_par_kg DECIMAL(12,2) NOT NULL DEFAULT 0,
  statut BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE livraisons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commande_id BIGINT UNSIGNED NOT NULL,
  zone_id BIGINT UNSIGNED NULL,
  adresse_livraison TEXT NOT NULL,
  transporteur VARCHAR(150) NULL,
  numero_suivi VARCHAR(150) NULL,
  statut ENUM('en_attente','preparee','expediee','en_cours','livree','retournee') NOT NULL DEFAULT 'en_attente',
  date_expedition DATETIME NULL,
  date_livraison DATETIME NULL,
  frais DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_livraisons_commande FOREIGN KEY (commande_id) REFERENCES commandes(id),
  CONSTRAINT fk_livraisons_zone FOREIGN KEY (zone_id) REFERENCES zones_livraison(id) ON DELETE SET NULL,
  UNIQUE KEY uq_livraison_commande (commande_id)
) ENGINE=InnoDB;

CREATE TABLE historique_livraisons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  livraison_id BIGINT UNSIGNED NOT NULL,
  statut VARCHAR(50) NOT NULL,
  commentaire TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hl_livraison FOREIGN KEY (livraison_id) REFERENCES livraisons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. ACADEMIE / LMS
CREATE TABLE formations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  description LONGTEXT NOT NULL,
  objectifs TEXT NULL,
  programme LONGTEXT NULL,
  image VARCHAR(255) NULL,
  type_formation ENUM('en_ligne','presentiel','hybride') NOT NULL,
  niveau VARCHAR(80) NULL,
  duree_heures INT UNSIGNED NOT NULL DEFAULT 0,
  prix DECIMAL(12,2) NOT NULL DEFAULT 0,
  statut ENUM('brouillon','publie','archive') NOT NULL DEFAULT 'brouillon',
  notification_programmee_le DATETIME NULL,
  formateur_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_formations_formateur FOREIGN KEY (formateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sessions_formation (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  formation_id BIGINT UNSIGNED NOT NULL,
  nom VARCHAR(150) NOT NULL,
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NOT NULL,
  lieu VARCHAR(255) NULL,
  capacite INT UNSIGNED NULL,
  prix DECIMAL(12,2) NOT NULL DEFAULT 0,
  lien_visioconference VARCHAR(255) NULL,
  statut ENUM('planifiee','ouverte','complete','terminee','annulee') NOT NULL DEFAULT 'planifiee',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sessions_formation FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE,
  INDEX idx_sessions_dates (date_debut, date_fin)
) ENGINE=InnoDB;

CREATE TABLE formation_modules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  formation_id BIGINT UNSIGNED NOT NULL,
  titre VARCHAR(200) NOT NULL,
  description TEXT NULL,
  ordre INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_fm_formation FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lecons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id BIGINT UNSIGNED NOT NULL,
  titre VARCHAR(200) NOT NULL,
  description TEXT NULL,
  type_contenu ENUM('video','texte','audio','pdf','document') NOT NULL,
  contenu LONGTEXT NULL,
  chemin_fichier VARCHAR(255) NULL,
  duree_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  ordre INT NOT NULL DEFAULT 0,
  est_gratuite BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_lecons_module FOREIGN KEY (module_id) REFERENCES formation_modules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE inscriptions_formations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  formation_id BIGINT UNSIGNED NOT NULL,
  session_id BIGINT UNSIGNED NULL,
  commande_id BIGINT UNSIGNED NULL,
  montant_paye DECIMAL(12,2) NOT NULL DEFAULT 0,
  statut ENUM('en_attente','confirmee','terminee','annulee') NOT NULL DEFAULT 'en_attente',
  date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_validation DATETIME NULL,
  CONSTRAINT fk_if_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
  CONSTRAINT fk_if_formation FOREIGN KEY (formation_id) REFERENCES formations(id),
  CONSTRAINT fk_if_session FOREIGN KEY (session_id) REFERENCES sessions_formation(id) ON DELETE SET NULL,
  CONSTRAINT fk_if_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE SET NULL,
  UNIQUE KEY uq_inscription_session (utilisateur_id, formation_id, session_id)
) ENGINE=InnoDB;

CREATE TABLE progression_lecons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inscription_id BIGINT UNSIGNED NOT NULL,
  lecon_id BIGINT UNSIGNED NOT NULL,
  statut ENUM('non_commencee','en_cours','terminee') NOT NULL DEFAULT 'non_commencee',
  progression DECIMAL(5,2) NOT NULL DEFAULT 0,
  date_debut DATETIME NULL,
  date_fin DATETIME NULL,
  CONSTRAINT fk_pl_inscription FOREIGN KEY (inscription_id) REFERENCES inscriptions_formations(id) ON DELETE CASCADE,
  CONSTRAINT fk_pl_lecon FOREIGN KEY (lecon_id) REFERENCES lecons(id) ON DELETE CASCADE,
  UNIQUE KEY uq_progression_inscription_lecon (inscription_id, lecon_id)
) ENGINE=InnoDB;

CREATE TABLE evaluations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id BIGINT UNSIGNED NOT NULL,
  titre VARCHAR(200) NOT NULL,
  description TEXT NULL,
  note_maximale DECIMAL(5,2) NOT NULL,
  note_minimale DECIMAL(5,2) NOT NULL,
  duree_minutes INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_evaluations_module FOREIGN KEY (module_id) REFERENCES formation_modules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE questions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  evaluation_id BIGINT UNSIGNED NOT NULL,
  question TEXT NOT NULL,
  type_question ENUM('choix_unique','choix_multiple','texte') NOT NULL,
  points DECIMAL(5,2) NOT NULL DEFAULT 1,
  ordre INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_questions_evaluation FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reponses_possibles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_id BIGINT UNSIGNED NOT NULL,
  libelle TEXT NOT NULL,
  est_correcte BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_rp_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tentatives_evaluations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  evaluation_id BIGINT UNSIGNED NOT NULL,
  inscription_id BIGINT UNSIGNED NOT NULL,
  note_obtenue DECIMAL(5,2) NULL,
  statut ENUM('en_cours','reussie','echouee') NOT NULL DEFAULT 'en_cours',
  date_debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_fin DATETIME NULL,
  CONSTRAINT fk_te_evaluation FOREIGN KEY (evaluation_id) REFERENCES evaluations(id),
  CONSTRAINT fk_te_inscription FOREIGN KEY (inscription_id) REFERENCES inscriptions_formations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reponses_apprenants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tentative_id BIGINT UNSIGNED NOT NULL,
  question_id BIGINT UNSIGNED NOT NULL,
  reponse_texte TEXT NULL,
  reponse_possible_id BIGINT UNSIGNED NULL,
  est_correcte BOOLEAN NULL,
  points_obtenus DECIMAL(5,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_ra_tentative FOREIGN KEY (tentative_id) REFERENCES tentatives_evaluations(id) ON DELETE CASCADE,
  CONSTRAINT fk_ra_question FOREIGN KEY (question_id) REFERENCES questions(id),
  CONSTRAINT fk_ra_reponse FOREIGN KEY (reponse_possible_id) REFERENCES reponses_possibles(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE presences (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inscription_id BIGINT UNSIGNED NOT NULL,
  session_id BIGINT UNSIGNED NOT NULL,
  date_seance DATE NOT NULL,
  statut ENUM('present','absent','excuse') NOT NULL,
  commentaire TEXT NULL,
  CONSTRAINT fk_presences_inscription FOREIGN KEY (inscription_id) REFERENCES inscriptions_formations(id) ON DELETE CASCADE,
  CONSTRAINT fk_presences_session FOREIGN KEY (session_id) REFERENCES sessions_formation(id) ON DELETE CASCADE,
  UNIQUE KEY uq_presence (inscription_id, session_id, date_seance)
) ENGINE=InnoDB;

CREATE TABLE attestations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inscription_id BIGINT UNSIGNED NOT NULL,
  numero_attestation VARCHAR(100) NOT NULL UNIQUE,
  chemin_pdf VARCHAR(255) NOT NULL,
  qr_code VARCHAR(255) NULL,
  date_delivrance DATE NOT NULL,
  statut ENUM('valide','revoquee') NOT NULL DEFAULT 'valide',
  CONSTRAINT fk_attestations_inscription FOREIGN KEY (inscription_id) REFERENCES inscriptions_formations(id),
  UNIQUE KEY uq_attestation_inscription (inscription_id)
) ENGINE=InnoDB;

-- 8. BIBLIOTHEQUE NUMERIQUE
CREATE TABLE livres (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  auteur VARCHAR(150) NOT NULL,
  description LONGTEXT NULL,
  couverture VARCHAR(255) NULL,
  type_livre ENUM('physique','numerique','mixte') NOT NULL,
  prix DECIMAL(12,2) NOT NULL DEFAULT 0,
  fichier_numerique VARCHAR(255) NULL,
  extrait_gratuit VARCHAR(255) NULL,
  nombre_pages INT UNSIGNED NULL,
  statut ENUM('brouillon','publie','archive') NOT NULL DEFAULT 'brouillon',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE collections_livres (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(180) NOT NULL,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  statut BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE collection_livres (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  collection_id BIGINT UNSIGNED NOT NULL,
  livre_id BIGINT UNSIGNED NOT NULL,
  ordre INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_collection_livre (collection_id, livre_id),
  CONSTRAINT fk_cl_collection FOREIGN KEY (collection_id) REFERENCES collections_livres(id) ON DELETE CASCADE,
  CONSTRAINT fk_cl_livre FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE droits_acces_livres (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  livre_id BIGINT UNSIGNED NOT NULL,
  commande_id BIGINT UNSIGNED NULL,
  date_debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_fin DATETIME NULL,
  statut ENUM('actif','expire','revoque') NOT NULL DEFAULT 'actif',
  CONSTRAINT fk_dal_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_dal_livre FOREIGN KEY (livre_id) REFERENCES livres(id),
  CONSTRAINT fk_dal_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE SET NULL,
  INDEX idx_dal_user_statut (utilisateur_id, statut)
) ENGINE=InnoDB;

-- 9. ENCYCLOPEDIE DES PLANTES
CREATE TABLE plantes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_courant VARCHAR(180) NOT NULL,
  nom_scientifique VARCHAR(200) NOT NULL,
  nom_local VARCHAR(180) NULL,
  famille VARCHAR(150) NULL,
  origine TEXT NULL,
  description LONGTEXT NOT NULL,
  parties_utilisees TEXT NULL,
  usages_traditionnels LONGTEXT NULL,
  niveau_preuve_scientifique TEXT NULL,
  precautions LONGTEXT NULL,
  interactions LONGTEXT NULL,
  contre_indications LONGTEXT NULL,
  references_scientifiques LONGTEXT NULL,
  statut ENUM('brouillon','a_valider','publie','archive') NOT NULL DEFAULT 'brouillon',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_plantes_nom (nom_courant),
  INDEX idx_plantes_scientifique (nom_scientifique)
) ENGINE=InnoDB;

CREATE TABLE plante_images (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plante_id BIGINT UNSIGNED NOT NULL,
  chemin_image VARCHAR(255) NOT NULL,
  description VARCHAR(200) NULL,
  CONSTRAINT fk_pi_plante FOREIGN KEY (plante_id) REFERENCES plantes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE plante_produits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plante_id BIGINT UNSIGNED NOT NULL,
  produit_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_plante_produit (plante_id, produit_id),
  CONSTRAINT fk_pp_plante FOREIGN KEY (plante_id) REFERENCES plantes(id) ON DELETE CASCADE,
  CONSTRAINT fk_pp_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. CMS, BLOG ET EVENEMENTS
CREATE TABLE pages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  contenu LONGTEXT NOT NULL,
  image_couverture VARCHAR(255) NULL,
  meta_titre VARCHAR(200) NULL,
  meta_description TEXT NULL,
  statut ENUM('brouillon','publie','archive') NOT NULL DEFAULT 'brouillon',
  auteur_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_pages_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE articles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  auteur_id BIGINT UNSIGNED NULL,
  titre VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  resume TEXT NULL,
  contenu LONGTEXT NOT NULL,
  image VARCHAR(255) NULL,
  statut ENUM('brouillon','publie','archive') NOT NULL DEFAULT 'brouillon',
  date_publication DATETIME NULL,
  meta_titre VARCHAR(200) NULL,
  meta_description TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_articles_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_articles_publication (statut, date_publication)
) ENGINE=InnoDB;

CREATE TABLE categories_articles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  description TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE article_categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  article_id BIGINT UNSIGNED NOT NULL,
  categorie_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_article_categorie (article_id, categorie_id),
  CONSTRAINT fk_ac_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  CONSTRAINT fk_ac_categorie FOREIGN KEY (categorie_id) REFERENCES categories_articles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE evenements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  description LONGTEXT NOT NULL,
  image VARCHAR(255) NULL,
  lieu VARCHAR(200) NULL,
  categorie VARCHAR(40) NULL,
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NULL,
  prix DECIMAL(12,2) NOT NULL DEFAULT 0,
  capacite INT UNSIGNED NULL,
  statut ENUM('brouillon','publie','termine','annule') NOT NULL DEFAULT 'brouillon',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE temoignages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  nom_affiche VARCHAR(150) NOT NULL,
  contenu TEXT NOT NULL,
  note TINYINT UNSIGNED NULL,
  statut ENUM('en_attente','publie','rejete') NOT NULL DEFAULT 'en_attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_temoignages_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  CONSTRAINT chk_temoignage_note CHECK (note IS NULL OR note BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE bannieres (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  sous_titre VARCHAR(255) NULL,
  image VARCHAR(255) NOT NULL,
  texte_bouton VARCHAR(100) NULL,
  lien_bouton VARCHAR(255) NULL,
  position VARCHAR(100) NOT NULL DEFAULT 'accueil',
  ordre INT NOT NULL DEFAULT 0,
  date_debut DATETIME NULL,
  date_fin DATETIME NULL,
  statut BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

-- 11. ABONNEMENTS ET FIDELITE
CREATE TABLE formules_abonnement (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  description TEXT NULL,
  prix DECIMAL(12,2) NOT NULL,
  duree_jours INT UNSIGNED NOT NULL,
  avantages JSON NULL,
  statut BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE abonnements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  formule_id BIGINT UNSIGNED NOT NULL,
  paiement_id BIGINT UNSIGNED NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  statut ENUM('en_attente','actif','expire','annule') NOT NULL DEFAULT 'en_attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ab_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
  CONSTRAINT fk_ab_formule FOREIGN KEY (formule_id) REFERENCES formules_abonnement(id),
  CONSTRAINT fk_ab_paiement FOREIGN KEY (paiement_id) REFERENCES paiements(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE comptes_fidelite (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL UNIQUE,
  solde_points INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cf_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mouvements_fidelite (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  compte_fidelite_id BIGINT UNSIGNED NOT NULL,
  commande_id BIGINT UNSIGNED NULL,
  type_mouvement ENUM('gain','utilisation','expiration','correction') NOT NULL,
  points INT NOT NULL,
  description TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mf_compte FOREIGN KEY (compte_fidelite_id) REFERENCES comptes_fidelite(id),
  CONSTRAINT fk_mf_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(100) NOT NULL UNIQUE,
  type_reduction ENUM('pourcentage','montant_fixe') NOT NULL,
  valeur DECIMAL(12,2) NOT NULL,
  montant_minimum DECIMAL(12,2) NOT NULL DEFAULT 0,
  utilisation_max INT UNSIGNED NULL,
  utilisation_actuelle INT UNSIGNED NOT NULL DEFAULT 0,
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NOT NULL,
  statut BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE coupon_utilisations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  coupon_id BIGINT UNSIGNED NOT NULL,
  utilisateur_id BIGINT UNSIGNED NULL,
  commande_id BIGINT UNSIGNED NOT NULL,
  montant_reduction DECIMAL(12,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cu_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id),
  CONSTRAINT fk_cu_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  CONSTRAINT fk_cu_commande FOREIGN KEY (commande_id) REFERENCES commandes(id),
  UNIQUE KEY uq_coupon_commande (coupon_id, commande_id)
) ENGINE=InnoDB;

-- 12. CRM, NOTIFICATIONS ET ASSISTANCE
CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  titre VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  type VARCHAR(50) NOT NULL DEFAULT 'information',
  canal ENUM('interne','email','sms','whatsapp') NOT NULL DEFAULT 'interne',
  est_lue BOOLEAN NOT NULL DEFAULT FALSE,
  date_lecture DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_notifications_user_lue (utilisateur_id, est_lue)
) ENGINE=InnoDB;

CREATE TABLE newsletter (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  nom VARCHAR(150) NULL,
  statut ENUM('actif','desinscrit') NOT NULL DEFAULT 'actif',
  date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_desinscription DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE reclamations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  commande_id BIGINT UNSIGNED NULL,
  sujet VARCHAR(200) NOT NULL,
  description LONGTEXT NOT NULL,
  statut ENUM('ouverte','en_cours','resolue','fermee') NOT NULL DEFAULT 'ouverte',
  traite_par BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_reclamations_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
  CONSTRAINT fk_reclamations_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE SET NULL,
  CONSTRAINT fk_reclamations_agent FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE messages_reclamations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reclamation_id BIGINT UNSIGNED NOT NULL,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  fichier_joint VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mr_reclamation FOREIGN KEY (reclamation_id) REFERENCES reclamations(id) ON DELETE CASCADE,
  CONSTRAINT fk_mr_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

CREATE TABLE consentements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  type_consentement VARCHAR(100) NOT NULL,
  valeur BOOLEAN NOT NULL,
  version_document VARCHAR(50) NOT NULL,
  date_consentement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_consentements_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_consentements_user_type (utilisateur_id, type_consentement)
) ENGINE=InnoDB;

-- 13. DONNEES INITIALES
INSERT INTO roles (nom, description) VALUES
('super_administrateur', 'Acces complet a la plateforme'),
('direction', 'Pilotage et consultation globale'),
('commercial', 'Gestion commerciale et clients'),
('gestionnaire_stock', 'Gestion des produits et des stocks'),
('comptable', 'Gestion des paiements et de la facturation'),
('responsable_formation', 'Gestion de l academie'),
('formateur', 'Gestion des cours et apprenants'),
('communication', 'Gestion du contenu et de la communication'),
('service_client', 'Gestion des reclamations'),
('livreur', 'Suivi des livraisons'),
('client', 'Acces a l espace client');

INSERT INTO permissions (nom, description, module) VALUES
('tableau_bord.consulter', 'Consulter le tableau de bord', 'administration'),
('audit.consulter', 'Consulter le journal d’audit', 'administration'),
('utilisateurs.consulter', 'Consulter les utilisateurs', 'utilisateurs'),
('utilisateurs.gerer', 'Creer et modifier les utilisateurs', 'utilisateurs'),
('roles.gerer', 'Gerer les roles et permissions', 'securite'),
('produits.consulter', 'Consulter les produits', 'boutique'),
('produits.gerer', 'Creer et modifier les produits', 'boutique'),
('commandes.consulter', 'Consulter les commandes', 'commandes'),
('commandes.gerer', 'Gerer les commandes', 'commandes'),
('paiements.consulter', 'Consulter les paiements', 'paiements'),
('stocks.gerer', 'Gerer les stocks', 'stocks'),
('formations.gerer', 'Gerer les formations', 'academie'),
('contenu.gerer', 'Gerer les contenus du site', 'cms'),
('rapports.consulter', 'Consulter les rapports', 'rapports');

-- Attribuer toutes les permissions au super administrateur.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r CROSS JOIN permissions p
WHERE r.nom = 'super_administrateur';

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- FIN DU SCRIPT
-- IMPORTANT :
-- 1. Creer le premier compte administrateur depuis une commande
--    d'installation PHP en utilisant password_hash().
-- 2. Ne jamais enregistrer un mot de passe en clair.
-- 3. Adapter les taxes, mentions legales et moyens de paiement
--    aux regles applicables avant la mise en production.
-- ============================================================

--
-- Migration 002 - Paramètres
-- Source : database\migrations\002_parametres.sql
--
CREATE TABLE IF NOT EXISTS parametres (
  cle VARCHAR(120) NOT NULL,
  valeur TEXT NOT NULL,
  groupe VARCHAR(60) NOT NULL DEFAULT 'site',
  modifie_par BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cle),
  KEY idx_parametres_groupe (groupe),
  CONSTRAINT fk_parametres_utilisateur FOREIGN KEY (modifie_par)
    REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Migration 003 - Contenus pharmacie
-- Source : database\migrations\003_contenus_pharmacie.sql
--
CREATE TABLE pharmacie_elements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('histoire', 'valeur', 'engagement', 'equipe', 'partenaire') NOT NULL,
  titre VARCHAR(200) NOT NULL,
  sous_titre VARCHAR(200) NULL,
  contenu TEXT NOT NULL,
  date_evenement DATE NULL,
  image VARCHAR(255) NULL,
  lien_url VARCHAR(500) NULL,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  statut ENUM('brouillon', 'publie', 'archive') NOT NULL DEFAULT 'brouillon',
  auteur_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_pharmacie_elements_public (type, statut, ordre_affichage),
  CONSTRAINT fk_pharmacie_elements_auteur FOREIGN KEY (auteur_id)
    REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Migration 004 - Santé naturelle
-- Source : database\migrations\004_sante_naturelle.sql
--
-- Module 4 : enrichit l'encyclopedie existante sans inserer de contenu medical.
-- A appliquer une seule fois apres pharmacie_verte.sql.

ALTER TABLE plantes
  ADD COLUMN slug VARCHAR(220) NULL AFTER nom_scientifique,
  ADD COLUMN a_la_une TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0;

UPDATE plantes
SET slug = CONCAT('plante-', id)
WHERE slug IS NULL OR slug = '';

ALTER TABLE plantes
  MODIFY COLUMN slug VARCHAR(220) NOT NULL,
  ADD UNIQUE KEY uq_plantes_slug (slug);

ALTER TABLE plante_images
  ADD COLUMN texte_alternatif VARCHAR(200) NULL AFTER description,
  ADD COLUMN est_principale TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN ordre SMALLINT UNSIGNED NOT NULL DEFAULT 0;

CREATE TABLE categories_plantes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  description TEXT NULL,
  statut TINYINT(1) NOT NULL DEFAULT 0,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plante_categories (
  plante_id BIGINT UNSIGNED NOT NULL,
  categorie_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (plante_id, categorie_id),
  CONSTRAINT fk_plante_categories_plante
    FOREIGN KEY (plante_id) REFERENCES plantes(id) ON DELETE CASCADE,
  CONSTRAINT fk_plante_categories_categorie
    FOREIGN KEY (categorie_id) REFERENCES categories_plantes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sources_documentaires (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(500) NOT NULL,
  auteur VARCHAR(500) NULL,
  publication VARCHAR(300) NULL,
  annee SMALLINT UNSIGNED NULL,
  doi VARCHAR(255) NULL,
  url VARCHAR(1000) NULL,
  type_source VARCHAR(100) NULL,
  note TEXT NULL,
  est_verifiee TINYINT(1) NOT NULL DEFAULT 0,
  verifiee_par BIGINT UNSIGNED NULL,
  verifiee_le DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sources_documentaires_verificateur
    FOREIGN KEY (verifiee_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_sources_documentaires_verifiee (est_verifiee, annee)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE informations_plantes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plante_id BIGINT UNSIGNED NOT NULL,
  propriete VARCHAR(220) NOT NULL,
  resume TEXT NOT NULL,
  niveau_preuve VARCHAR(150) NOT NULL,
  statut_verification ENUM('a_verifier','verifiee') NOT NULL DEFAULT 'a_verifier',
  verifiee_par BIGINT UNSIGNED NULL,
  verifiee_le DATETIME NULL,
  ordre SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_informations_plantes_plante
    FOREIGN KEY (plante_id) REFERENCES plantes(id) ON DELETE CASCADE,
  CONSTRAINT fk_informations_plantes_verificateur
    FOREIGN KEY (verifiee_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_informations_plantes_recherche (propriete),
  INDEX idx_informations_plantes_statut (plante_id, statut_verification)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plante_sources (
  plante_id BIGINT UNSIGNED NOT NULL,
  source_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (plante_id, source_id),
  CONSTRAINT fk_plante_sources_plante
    FOREIGN KEY (plante_id) REFERENCES plantes(id) ON DELETE CASCADE,
  CONSTRAINT fk_plante_sources_source
    FOREIGN KEY (source_id) REFERENCES sources_documentaires(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE information_sources (
  information_id BIGINT UNSIGNED NOT NULL,
  source_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (information_id, source_id),
  CONSTRAINT fk_information_sources_information
    FOREIGN KEY (information_id) REFERENCES informations_plantes(id) ON DELETE CASCADE,
  CONSTRAINT fk_information_sources_source
    FOREIGN KEY (source_id) REFERENCES sources_documentaires(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories_sante (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  description TEXT NULL,
  statut TINYINT(1) NOT NULL DEFAULT 0,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE articles_sante (
  article_id BIGINT UNSIGNED PRIMARY KEY,
  statut_revision ENUM('brouillon','a_valider','valide') NOT NULL DEFAULT 'brouillon',
  verifie_par BIGINT UNSIGNED NULL,
  verifie_le DATETIME NULL,
  CONSTRAINT fk_articles_sante_article
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  CONSTRAINT fk_articles_sante_verificateur
    FOREIGN KEY (verifie_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_articles_sante_revision (statut_revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE article_sante_categories (
  article_id BIGINT UNSIGNED NOT NULL,
  categorie_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (article_id, categorie_id),
  CONSTRAINT fk_article_sante_categories_article
    FOREIGN KEY (article_id) REFERENCES articles_sante(article_id) ON DELETE CASCADE,
  CONSTRAINT fk_article_sante_categories_categorie
    FOREIGN KEY (categorie_id) REFERENCES categories_sante(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE articles_sources (
  article_id BIGINT UNSIGNED NOT NULL,
  source_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (article_id, source_id),
  CONSTRAINT fk_articles_sources_article
    FOREIGN KEY (article_id) REFERENCES articles_sante(article_id) ON DELETE CASCADE,
  CONSTRAINT fk_articles_sources_source
    FOREIGN KEY (source_id) REFERENCES sources_documentaires(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE articles_plantes (
  article_id BIGINT UNSIGNED NOT NULL,
  plante_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (article_id, plante_id),
  CONSTRAINT fk_articles_plantes_article
    FOREIGN KEY (article_id) REFERENCES articles_sante(article_id) ON DELETE CASCADE,
  CONSTRAINT fk_articles_plantes_plante
    FOREIGN KEY (plante_id) REFERENCES plantes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (nom, description, module) VALUES
  ('sante_naturelle.gerer', 'Gerer les contenus et references de sante naturelle', 'sante_naturelle'),
  ('sante_naturelle.verifier', 'Verifier les informations botaniques et les sources', 'sante_naturelle'),
  ('sante_naturelle.publier', 'Valider et publier les contenus de sante naturelle', 'sante_naturelle')
ON DUPLICATE KEY UPDATE description = VALUES(description), module = VALUES(module);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT role.id, permission.id
FROM roles role
CROSS JOIN permissions permission
WHERE role.nom = 'super_administrateur'
  AND permission.nom IN (
    'sante_naturelle.gerer',
    'sante_naturelle.verifier',
    'sante_naturelle.publier'
  );

--
-- Migration 005 - Contact et assistance
-- Source : database\migrations\005_contact_assistance.sql
--
-- Module 8 : demandes privees, historique, FAQ et permissions.
-- Les coordonnees publiques reutilisent la table parametres existante.

CREATE TABLE categories_demandes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  nom VARCHAR(120) NOT NULL,
  ordre SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  statut TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories_demandes (slug, nom, ordre, statut) VALUES
  ('information-generale', 'Information générale', 1, 1),
  ('question-produit', 'Question sur un produit', 2, 1),
  ('commande', 'Commande', 3, 1),
  ('livraison', 'Livraison', 4, 1),
  ('formation', 'Formation', 5, 1),
  ('partenariat', 'Partenariat', 6, 1),
  ('autre', 'Autre', 7, 1);

CREATE TABLE demandes_contact (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(32) NOT NULL UNIQUE,
  utilisateur_id BIGINT UNSIGNED NULL,
  categorie_id BIGINT UNSIGNED NOT NULL,
  nom VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL,
  telephone VARCHAR(30) NULL,
  sujet VARCHAR(200) NOT NULL,
  statut ENUM('nouveau','en_cours','en_attente','resolu','ferme') NOT NULL DEFAULT 'nouveau',
  priorite ENUM('basse','normale','haute','urgente') NOT NULL DEFAULT 'normale',
  responsable_id BIGINT UNSIGNED NULL,
  consentement TINYINT(1) NOT NULL,
  version_consentement VARCHAR(40) NOT NULL,
  consentement_le DATETIME NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_demandes_contact_user FOREIGN KEY (utilisateur_id)
    REFERENCES utilisateurs(id) ON DELETE SET NULL,
  CONSTRAINT fk_demandes_contact_categorie FOREIGN KEY (categorie_id)
    REFERENCES categories_demandes(id),
  CONSTRAINT fk_demandes_contact_responsable FOREIGN KEY (responsable_id)
    REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_demandes_contact_statut_date (statut, created_at),
  INDEX idx_demandes_contact_ip_date (ip_hash, created_at),
  INDEX idx_demandes_contact_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages_contact (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  demande_id BIGINT UNSIGNED NOT NULL,
  auteur_id BIGINT UNSIGNED NULL,
  auteur_type ENUM('demandeur','agent') NOT NULL,
  auteur_nom VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_messages_contact_demande FOREIGN KEY (demande_id)
    REFERENCES demandes_contact(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_contact_auteur FOREIGN KEY (auteur_id)
    REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_messages_contact_demande_date (demande_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historique_demandes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  demande_id BIGINT UNSIGNED NOT NULL,
  utilisateur_id BIGINT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  ancienne_valeur VARCHAR(255) NULL,
  nouvelle_valeur VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_historique_demandes_demande FOREIGN KEY (demande_id)
    REFERENCES demandes_contact(id) ON DELETE CASCADE,
  CONSTRAINT fk_historique_demandes_user FOREIGN KEY (utilisateur_id)
    REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_historique_demandes_date (demande_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories_faq (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL UNIQUE,
  ordre SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  statut TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE faq (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categorie_id BIGINT UNSIGNED NOT NULL,
  question VARCHAR(500) NOT NULL,
  reponse TEXT NOT NULL,
  statut ENUM('brouillon','publie') NOT NULL DEFAULT 'brouillon',
  ordre SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  modifie_par BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_faq_categorie FOREIGN KEY (categorie_id)
    REFERENCES categories_faq(id),
  CONSTRAINT fk_faq_editeur FOREIGN KEY (modifie_par)
    REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_faq_publication (statut, categorie_id, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (nom, description, module) VALUES
  ('contact.demandes.consulter', 'Consulter les demandes privees de contact', 'contact_assistance'),
  ('contact.demandes.gerer', 'Traiter, affecter et repondre aux demandes', 'contact_assistance'),
  ('contact.faq.gerer', 'Gerer et publier les questions frequentes', 'contact_assistance'),
  ('contact.coordonnees.gerer', 'Modifier les coordonnees publiques officielles', 'contact_assistance')
ON DUPLICATE KEY UPDATE description = VALUES(description), module = VALUES(module);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT role.id, permission.id
FROM roles role
CROSS JOIN permissions permission
WHERE role.nom = 'super_administrateur'
  AND permission.nom IN (
    'contact.demandes.consulter',
    'contact.demandes.gerer',
    'contact.faq.gerer',
    'contact.coordonnees.gerer'
  );

--
-- Migration 006 - Administration générale
-- Source : database\migrations\006_administration_generale.sql
--
-- Module 10 : bibliothèque de médias et accès de consultation du tableau de bord.
CREATE TABLE IF NOT EXISTS medias (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_original VARCHAR(255) NOT NULL,
  chemin VARCHAR(255) NOT NULL UNIQUE,
  type_mime VARCHAR(100) NOT NULL,
  taille_octets BIGINT UNSIGNED NOT NULL,
  largeur INT UNSIGNED NOT NULL,
  hauteur INT UNSIGNED NOT NULL,
  televerse_par BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_medias_utilisateur FOREIGN KEY (televerse_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_medias_date (created_at),
  INDEX idx_medias_nom (nom_original)
) ENGINE=InnoDB;

-- La direction dispose uniquement du tableau de bord; les autres accès restent
-- accordés explicitement par un administrateur habilité.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT role.id, permission.id
FROM roles role
INNER JOIN permissions permission ON permission.nom = 'tableau_bord.consulter'
WHERE role.nom = 'direction';
