-- Migration 008 - Fondations transactionnelles et finalisation fonctionnelle
-- À appliquer sur une base existante après les migrations 002 à 007.

CREATE TABLE IF NOT EXISTS reservations_stock (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  panier_id BIGINT UNSIGNED NULL,
  commande_id BIGINT UNSIGNED NULL,
  produit_id BIGINT UNSIGNED NOT NULL,
  lot_id BIGINT UNSIGNED NULL,
  quantite INT UNSIGNED NOT NULL,
  statut ENUM('active','confirme','liberee','expiree') NOT NULL DEFAULT 'active',
  expire_le DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservation_panier FOREIGN KEY (panier_id) REFERENCES paniers(id) ON DELETE CASCADE,
  CONSTRAINT fk_reservation_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
  CONSTRAINT fk_reservation_produit FOREIGN KEY (produit_id) REFERENCES produits(id),
  CONSTRAINT fk_reservation_lot FOREIGN KEY (lot_id) REFERENCES lots_produits(id) ON DELETE SET NULL,
  INDEX idx_reservation_statut_expiration (statut, expire_le),
  INDEX idx_reservation_produit (produit_id, statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inscriptions_evenements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  evenement_id BIGINT UNSIGNED NOT NULL,
  utilisateur_id BIGINT UNSIGNED NULL,
  commande_id BIGINT UNSIGNED NULL,
  nom VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL,
  telephone VARCHAR(30) NULL,
  statut ENUM('en_attente','confirme','annule','present','absent') NOT NULL DEFAULT 'en_attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ie_evenement FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE,
  CONSTRAINT fk_ie_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  CONSTRAINT fk_ie_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE SET NULL,
  UNIQUE KEY uq_evenement_email (evenement_id, email),
  INDEX idx_ie_statut (evenement_id, statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS temoignage_associations (
  temoignage_id BIGINT UNSIGNED NOT NULL,
  type_cible ENUM('produit','formation','evenement') NOT NULL,
  cible_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (temoignage_id, type_cible, cible_id),
  CONSTRAINT fk_ta_temoignage FOREIGN KEY (temoignage_id) REFERENCES temoignages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS campagnes_marketing (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(200) NOT NULL,
  canal ENUM('email','sms','whatsapp','interne') NOT NULL DEFAULT 'email',
  contenu TEXT NOT NULL,
  segment JSON NULL,
  statut ENUM('brouillon','programme','envoyee','annulee') NOT NULL DEFAULT 'brouillon',
  date_programmee DATETIME NULL,
  envoyee_le DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS preferences_communication (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  email VARCHAR(150) NULL,
  canal ENUM('email','sms','whatsapp','newsletter') NOT NULL,
  accepte BOOLEAN NOT NULL DEFAULT FALSE,
  source VARCHAR(100) NOT NULL DEFAULT 'plateforme',
  version_document VARCHAR(40) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_preferences_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_preferences_email_canal (email, canal),
  INDEX idx_preferences_utilisateur_canal (utilisateur_id, canal)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parrainages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parrain_id BIGINT UNSIGNED NOT NULL,
  filleul_id BIGINT UNSIGNED NULL,
  code VARCHAR(100) NOT NULL UNIQUE,
  statut ENUM('invite','inscrit','recompense') NOT NULL DEFAULT 'invite',
  recompense_attribuee BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_parrainage_parrain FOREIGN KEY (parrain_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_parrainage_filleul FOREIGN KEY (filleul_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS paniers_abandonnes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  panier_id BIGINT UNSIGNED NOT NULL,
  utilisateur_id BIGINT UNSIGNED NULL,
  identifiant_invite VARCHAR(150) NULL,
  relance_1_envoyee_le DATETIME NULL,
  relance_2_envoyee_le DATETIME NULL,
  statut ENUM('a_reprendre','repris','expire') NOT NULL DEFAULT 'a_reprendre',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_panier_abandonne FOREIGN KEY (panier_id) REFERENCES paniers(id) ON DELETE CASCADE,
  INDEX idx_panier_abandonne_statut (statut, updated_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS livraisons_internationales (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  livraison_id BIGINT UNSIGNED NOT NULL,
  pays_destination VARCHAR(100) NOT NULL,
  poids_kg DECIMAL(10,3) NOT NULL DEFAULT 0,
  montant_douane DECIMAL(12,2) NOT NULL DEFAULT 0,
  documents_necessaires TEXT NULL,
  autorisation_tiers BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_livraison_internationale FOREIGN KEY (livraison_id) REFERENCES livraisons(id) ON DELETE CASCADE
) ENGINE=InnoDB;
