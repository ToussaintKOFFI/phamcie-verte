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
