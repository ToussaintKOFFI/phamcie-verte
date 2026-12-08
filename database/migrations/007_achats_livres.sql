ALTER TABLE commandes
  ADD COLUMN cle_idempotence CHAR(64) NULL,
  ADD UNIQUE KEY uq_commandes_cle_idempotence (cle_idempotence);

ALTER TABLE paiements
  ADD UNIQUE KEY uq_paiements_prestataire_reference_externe (prestataire, reference_externe);

ALTER TABLE droits_acces_livres
  ADD UNIQUE KEY uq_droits_livres_commande (commande_id, livre_id);

CREATE TABLE evenements_webhooks_paiement (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prestataire VARCHAR(80) NOT NULL,
  reference_evenement VARCHAR(190) NOT NULL,
  paiement_id BIGINT UNSIGNED NOT NULL,
  empreinte_charge CHAR(64) NOT NULL,
  statut ENUM('traite','rejete') NOT NULL DEFAULT 'traite',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_webhook_prestataire_evenement (prestataire, reference_evenement),
  CONSTRAINT fk_webhook_paiement FOREIGN KEY (paiement_id) REFERENCES paiements(id) ON DELETE CASCADE
) ENGINE=InnoDB;
