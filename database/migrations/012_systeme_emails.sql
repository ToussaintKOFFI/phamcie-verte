-- Migration 012 - File d'envoi, modèles et préférences d'e-mails.
-- Compatible avec une exécution répétée; à appliquer après 011_audit_site.sql.

CREATE TABLE IF NOT EXISTS email_queue (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  campagne_id BIGINT UNSIGNED NULL,
  destinataire VARCHAR(254) NOT NULL,
  categorie VARCHAR(60) NOT NULL DEFAULT 'transactionnel',
  template_key VARCHAR(80) NOT NULL,
  sujet_personnalise VARCHAR(255) NULL,
  donnees JSON NOT NULL,
  cle_idempotence CHAR(64) NOT NULL,
  statut ENUM('pending','processing','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
  tentatives TINYINT UNSIGNED NOT NULL DEFAULT 0,
  tentatives_max TINYINT UNSIGNED NOT NULL DEFAULT 3,
  disponible_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verrouille_le DATETIME NULL,
  jeton_verrou CHAR(32) NULL,
  message_id_smtp VARCHAR(255) NULL,
  envoye_le DATETIME NULL,
  derniere_erreur VARCHAR(120) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_queue_idempotence (cle_idempotence),
  INDEX idx_email_queue_traitement (statut, disponible_le, id),
  INDEX idx_email_queue_categorie (categorie, statut),
  INDEX idx_email_queue_destinataire (destinataire, created_at),
  INDEX idx_email_queue_user (utilisateur_id, created_at),
  INDEX idx_email_queue_campagne_statut (campagne_id, statut),
  CONSTRAINT fk_email_queue_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  CONSTRAINT fk_email_queue_campagne FOREIGN KEY (campagne_id) REFERENCES campagnes_marketing(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  queue_id BIGINT UNSIGNED NULL,
  destinataire VARCHAR(254) NOT NULL,
  sujet VARCHAR(255) NOT NULL,
  categorie VARCHAR(60) NOT NULL,
  template_key VARCHAR(80) NOT NULL,
  tentative TINYINT UNSIGNED NOT NULL DEFAULT 1,
  statut ENUM('queued','smtp_accepted','failed','cancelled') NOT NULL,
  code_erreur VARCHAR(120) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_logs_date_statut (created_at, statut),
  INDEX idx_email_logs_destinataire (destinataire, created_at),
  INDEX idx_email_logs_categorie (categorie, created_at),
  CONSTRAINT fk_email_log_queue FOREIGN KEY (queue_id) REFERENCES email_queue(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_templates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  template_key VARCHAR(80) NOT NULL,
  sujet VARCHAR(255) NOT NULL,
  contenu_texte MEDIUMTEXT NOT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  modifie_par BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_template_key (template_key),
  CONSTRAINT fk_email_template_user FOREIGN KEY (modifie_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_automations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_key VARCHAR(80) NOT NULL,
  libelle VARCHAR(160) NOT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  delai_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_automation_event (event_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_preferences (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  email VARCHAR(254) NOT NULL,
  categorie VARCHAR(60) NOT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 0,
  source VARCHAR(100) NOT NULL DEFAULT 'espace_client',
  version_consentement VARCHAR(40) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_preference_email_categorie (email, categorie),
  INDEX idx_email_preference_user (utilisateur_id, categorie),
  CONSTRAINT fk_email_preference_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_consentements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  email VARCHAR(254) NOT NULL,
  categorie VARCHAR(60) NOT NULL,
  accepte TINYINT(1) NOT NULL,
  source VARCHAR(100) NOT NULL,
  version_document VARCHAR(40) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_consentement_email_date (email, categorie, created_at),
  CONSTRAINT fk_email_consent_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_unsubscribe_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id BIGINT UNSIGNED NULL,
  email VARCHAR(254) NOT NULL,
  categorie VARCHAR(60) NOT NULL,
  jeton_hash CHAR(64) NOT NULL,
  expire_le DATETIME NOT NULL,
  utilise_le DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_unsubscribe_hash (jeton_hash),
  INDEX idx_email_unsubscribe_email (email, categorie),
  CONSTRAINT fk_email_unsubscribe_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO email_automations (event_key, libelle, actif, delai_minutes) VALUES
  ('bienvenue', 'Bienvenue après inscription', 1, 0),
  ('verification_compte', 'Vérification de l’adresse e-mail', 1, 0),
  ('verification_confirmee', 'Confirmation de vérification', 1, 0),
  ('profil_modifie', 'Confirmation de modification du profil', 1, 0),
  ('mot_de_passe_modifie', 'Confirmation de modification du mot de passe', 1, 0),
  ('reinitialisation_mot_de_passe', 'Réinitialisation du mot de passe', 1, 0),
  ('contact_accuse_reception', 'Accusé de réception du contact', 1, 0),
  ('contact_notification_admin', 'Nouvelle demande à l’administration', 1, 0),
  ('contact_reponse', 'Réponse à une demande de contact', 1, 0),
  ('inscription_formation', 'Confirmation d’inscription gratuite', 1, 0),
  ('nouveau_produit', 'Nouveau produit publié', 1, 0),
  ('nouvelle_formation', 'Nouvelle formation publiée', 1, 0),
  ('paiement_confirme', 'Confirmation de paiement vérifié', 1, 0),
  ('commande_en_preparation', 'Commande en préparation', 1, 0),
  ('commande_annulee', 'Commande annulée', 1, 0),
  ('rappel_formation', 'Rappels de formation', 1, 0),
  ('relance_panier', 'Relances de panier abandonné', 1, 0),
  ('campagne_information', 'Campagnes e-mail avec consentement', 1, 0)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

ALTER TABLE campagnes_marketing
  MODIFY statut ENUM('brouillon','programme','en_file','envoyee','annulee') NOT NULL DEFAULT 'brouillon';

INSERT INTO permissions (nom, description, module) VALUES
  ('emails.gerer', 'Consulter et gérer les e-mails automatiques', 'communication')
ON DUPLICATE KEY UPDATE description = VALUES(description), module = VALUES(module);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT role.id, permission.id
FROM roles role
CROSS JOIN permissions permission
WHERE role.nom = 'super_administrateur'
  AND permission.nom = 'emails.gerer';
