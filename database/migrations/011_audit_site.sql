-- Migration 011 - Journal d’audit et accès réservé aux administrateurs généraux.

INSERT INTO permissions (nom, description, module) VALUES
  ('audit.consulter', 'Consulter le journal d’audit', 'administration')
ON DUPLICATE KEY UPDATE description = VALUES(description), module = VALUES(module);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT role.id, permission.id
FROM roles role
CROSS JOIN permissions permission
WHERE role.nom = 'super_administrateur'
  AND permission.nom = 'audit.consulter';
