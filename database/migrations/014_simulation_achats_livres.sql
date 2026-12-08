CREATE TABLE paniers_livres (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  identifiant_invite VARCHAR(96) NULL,
  cle_proprietaire CHAR(64) NULL,
  statut ENUM('actif','converti') NOT NULL DEFAULT 'actif',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_paniers_livres_proprietaire (cle_proprietaire),
  CONSTRAINT fk_paniers_livres_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE panier_livres_articles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  panier_id BIGINT UNSIGNED NOT NULL,
  livre_id BIGINT UNSIGNED NOT NULL,
  quantite INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_panier_livre_article (panier_id, livre_id),
  CONSTRAINT fk_pla_panier FOREIGN KEY (panier_id) REFERENCES paniers_livres(id) ON DELETE CASCADE,
  CONSTRAINT fk_pla_livre FOREIGN KEY (livre_id) REFERENCES livres(id)
) ENGINE=InnoDB;

ALTER TABLE commandes
  MODIFY statut ENUM('en_attente','confirmee','payee','en_preparation','expediee','livree','annulee','remboursee') NOT NULL DEFAULT 'en_attente',
  MODIFY statut_paiement ENUM('en_attente','partiel','paye','echoue','rembourse','simule') NOT NULL DEFAULT 'en_attente',
  ADD COLUMN ville_livraison VARCHAR(120) NULL AFTER adresse_livraison,
  ADD COLUMN commune_livraison VARCHAR(120) NULL AFTER ville_livraison,
  ADD COLUMN quartier_livraison VARCHAR(120) NULL AFTER commune_livraison,
  ADD COLUMN mode_livraison VARCHAR(40) NULL AFTER quartier_livraison;

ALTER TABLE commande_articles
  ADD COLUMN format_livre ENUM('physique','numerique') NULL AFTER reference_produit;

CREATE TABLE simulations_paiement (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commande_id BIGINT UNSIGNED NOT NULL,
  reference_transaction VARCHAR(120) NOT NULL UNIQUE,
  methode VARCHAR(40) NOT NULL,
  montant DECIMAL(12,2) NOT NULL,
  devise CHAR(3) NOT NULL DEFAULT 'XOF',
  mode ENUM('simulation') NOT NULL DEFAULT 'simulation',
  statut ENUM('simulated_success','simulated_failed','simulated_cancelled') NOT NULL,
  cle_idempotence CHAR(64) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_simulations_paiement_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
  INDEX idx_simulations_paiement_commande (commande_id, created_at),
  INDEX idx_simulations_paiement_statut (statut, created_at)
) ENGINE=InnoDB;

CREATE TABLE acces_invite_livres (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commande_id BIGINT UNSIGNED NOT NULL,
  jeton_hash CHAR(64) NOT NULL UNIQUE,
  expire_le DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_acces_invite_livres_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
  INDEX idx_acces_invite_livres_expiration (expire_le)
) ENGINE=InnoDB;
