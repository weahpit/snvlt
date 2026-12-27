-- Migration manuelle PostgreSQL : verification en deux etapes (2FA)
-- A executer uniquement si la migration Doctrine n'est pas utilisee.
ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_enabled BOOLEAN DEFAULT NULL;
ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_secret VARCHAR(255) DEFAULT NULL;
ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_backup_codes JSON DEFAULT NULL;
ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_confirmed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL;
ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_last_step INT DEFAULT NULL;
