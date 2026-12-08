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
