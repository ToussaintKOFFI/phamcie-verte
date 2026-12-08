-- Migration 015 - Dates d’envoi des annonces marketing à la publication.

SET @produit_programmation_existe = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'produits'
    AND COLUMN_NAME = 'notification_programmee_le'
);
SET @produit_programmation_sql = IF(
  @produit_programmation_existe = 0,
  'ALTER TABLE produits ADD COLUMN notification_programmee_le DATETIME NULL AFTER statut',
  'SELECT 1'
);
PREPARE produit_programmation_statement FROM @produit_programmation_sql;
EXECUTE produit_programmation_statement;
DEALLOCATE PREPARE produit_programmation_statement;

SET @formation_programmation_existe = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'formations'
    AND COLUMN_NAME = 'notification_programmee_le'
);
SET @formation_programmation_sql = IF(
  @formation_programmation_existe = 0,
  'ALTER TABLE formations ADD COLUMN notification_programmee_le DATETIME NULL AFTER statut',
  'SELECT 1'
);
PREPARE formation_programmation_statement FROM @formation_programmation_sql;
EXECUTE formation_programmation_statement;
DEALLOCATE PREPARE formation_programmation_statement;

UPDATE email_automations
SET actif = 1, delai_minutes = 0
WHERE event_key IN (
  'bienvenue',
  'verification_compte',
  'verification_confirmee',
  'profil_modifie',
  'mot_de_passe_modifie',
  'reinitialisation_mot_de_passe',
  'contact_accuse_reception',
  'contact_notification_admin',
  'contact_reponse',
  'inscription_formation',
  'paiement_confirme',
  'paiement_simule_confirme',
  'commande_en_preparation',
  'commande_annulee',
  'google_compte_lie',
  'google_compte_delie'
);
