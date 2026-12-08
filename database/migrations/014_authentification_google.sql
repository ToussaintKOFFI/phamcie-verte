-- Migration 014 - Authentification Google et méthodes de connexion des clients.
-- À appliquer après les migrations 012 et 013.

ALTER TABLE utilisateurs
  ADD COLUMN methode_inscription ENUM('formulaire','google') NOT NULL DEFAULT 'formulaire'
    AFTER email_verifie_le,
  ADD COLUMN mot_de_passe_configure TINYINT(1) NOT NULL DEFAULT 1
    AFTER methode_inscription;

CREATE TABLE IF NOT EXISTS oauth_accounts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(32) NOT NULL,
  provider_user_id VARCHAR(255) NOT NULL,
  provider_email VARCHAR(254) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_oauth_provider_subject (provider, provider_user_id),
  UNIQUE KEY uq_oauth_user_provider (user_id, provider),
  INDEX idx_oauth_provider_email (provider, provider_email),
  CONSTRAINT fk_oauth_account_user FOREIGN KEY (user_id)
    REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO email_automations (event_key, libelle, actif, delai_minutes) VALUES
  ('google_compte_lie', 'Confirmation de liaison du compte Google', 1, 0),
  ('google_compte_delie', 'Confirmation de dissociation du compte Google', 1, 0)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);
