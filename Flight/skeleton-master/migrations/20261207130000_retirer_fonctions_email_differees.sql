-- Les parcours de vérification et de réinitialisation par e-mail sont reportés.
DROP INDEX IF EXISTS idx_utilisateurs_jeton_verification;
DROP INDEX IF EXISTS idx_utilisateurs_jeton_reinitialisation;
ALTER TABLE utilisateurs DROP COLUMN jeton_verification_hash;
ALTER TABLE utilisateurs DROP COLUMN jeton_verification_expire_le;
ALTER TABLE utilisateurs DROP COLUMN jeton_reinitialisation_hash;
ALTER TABLE utilisateurs DROP COLUMN jeton_reinitialisation_expire_le;
ALTER TABLE utilisateurs DROP COLUMN email_verifie;
