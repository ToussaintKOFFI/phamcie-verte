-- Les catégories alimentent les filtres publics et sont choisies dans l'administration.
ALTER TABLE evenements ADD COLUMN categorie VARCHAR(40) NULL AFTER lieu;
