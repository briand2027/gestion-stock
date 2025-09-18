-- Ajouter le champ contact_person à la table suppliers
ALTER TABLE suppliers ADD COLUMN contact_person VARCHAR(100) DEFAULT NULL AFTER name;
