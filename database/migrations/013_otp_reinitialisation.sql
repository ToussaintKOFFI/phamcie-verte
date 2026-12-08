-- Migration 013 - codes OTP à usage unique pour la réinitialisation client.
-- À appliquer une seule fois après 012_systeme_emails.sql.

SET @otp_tentatives_existe = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'jetons_reinitialisation'
    AND COLUMN_NAME = 'tentatives'
);
SET @otp_ajouter_colonne = IF(
  @otp_tentatives_existe = 0,
  'ALTER TABLE jetons_reinitialisation ADD COLUMN tentatives TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER utilise_le',
  'SELECT 1'
);
PREPARE otp_statement FROM @otp_ajouter_colonne;
EXECUTE otp_statement;
DEALLOCATE PREPARE otp_statement;

-- Les anciens modèles personnalisés contiennent un lien à jeton hexadécimal.
-- Ils doivent afficher le nouveau code et son formulaire de saisie.
UPDATE email_templates
SET sujet = 'Réinitialisation de votre mot de passe',
    contenu_texte = CONCAT(
      'Bonjour {{prenom}},', CHAR(10), CHAR(10),
      'Une demande de réinitialisation du mot de passe de votre compte a été reçue.', CHAR(10), CHAR(10),
      'Votre code de vérification à 6 chiffres : {{code_otp}}', CHAR(10), CHAR(10),
      'Ce code expire dans 10 minutes et ne peut être utilisé qu’une seule fois. Saisissez-le avec votre adresse courriel sur cette page : {{lien_reinitialisation}}',
      CHAR(10), CHAR(10),
      'Si vous n’êtes pas à l’origine de cette demande, ignorez ce message.'
    ),
    updated_at = CURRENT_TIMESTAMP
WHERE template_key = 'reinitialisation_mot_de_passe';
