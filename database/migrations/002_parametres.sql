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
