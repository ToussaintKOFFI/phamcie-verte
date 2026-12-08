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
