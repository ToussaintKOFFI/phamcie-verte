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
