-- SNVLT V12 : jeton de session unique par utilisateur
ALTER TABLE "user" ADD COLUMN IF NOT EXISTS current_session_token VARCHAR(64) DEFAULT NULL;
