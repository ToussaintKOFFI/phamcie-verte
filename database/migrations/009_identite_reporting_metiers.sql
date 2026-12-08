-- Migration 009 - Sécurité de compte et compléments de finalisation

ALTER TABLE utilisateurs
  ADD COLUMN email_verification_token_hash CHAR(64) NULL AFTER email_verifie_le,
  ADD COLUMN email_verification_expire_le DATETIME NULL AFTER email_verification_token_hash,
  ADD COLUMN mfa_secret VARCHAR(255) NULL AFTER email_verification_expire_le,
  ADD COLUMN mfa_actif TINYINT(1) NOT NULL DEFAULT 0 AFTER mfa_secret;

CREATE TABLE IF NOT EXISTS historique_statuts_abonnements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  abonnement_id BIGINT UNSIGNED NOT NULL,
  ancien_statut VARCHAR(30) NULL,
  nouveau_statut VARCHAR(30) NOT NULL,
  modifie_par BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hsa_abonnement FOREIGN KEY (abonnement_id) REFERENCES abonnements(id) ON DELETE CASCADE,
  CONSTRAINT fk_hsa_user FOREIGN KEY (modifie_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_hsa_abonnement_date (abonnement_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exports_reporting (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  type_rapport VARCHAR(100) NOT NULL,
  periode_debut DATE NULL,
  periode_fin DATE NULL,
  format_export ENUM('csv','xlsx','pdf') NOT NULL,
  chemin_fichier VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_exports_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_exports_user_date (utilisateur_id, created_at)
) ENGINE=InnoDB;
