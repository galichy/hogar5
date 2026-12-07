-- =============================================================================
-- 004_i18n_and_2fa.sql
-- Multi-idioma (es, ca, va, eu, gl, en, fr) y protección anti-reutilización TOTP.
-- =============================================================================

SET NAMES utf8mb4;

-- Idiomas por tenant: el mediador decide cuáles ofrece y cuál es el de por defecto
ALTER TABLE tenants
  ADD COLUMN default_locale VARCHAR(5) NOT NULL DEFAULT 'es' AFTER brand_welcome_text,
  ADD COLUMN enabled_locales VARCHAR(40) NOT NULL DEFAULT 'es,ca,va,eu,gl,en,fr' AFTER default_locale,
  ADD COLUMN brand_welcome_text_i18n JSON NULL AFTER enabled_locales;   -- {"es":"…","ca":"…"}

-- locale NULL = automático (navegador); con valor = elección explícita del usuario
ALTER TABLE users
  MODIFY COLUMN locale VARCHAR(5) NULL DEFAULT NULL,
  ADD COLUMN totp_last_step BIGINT UNSIGNED NULL AFTER totp_secret_enc;

UPDATE users SET locale = NULL WHERE locale = 'es';

-- Categorías propias de un tenant traducibles (las globales se traducen en lang/*.php)
ALTER TABLE item_categories
  ADD COLUMN name_i18n JSON NULL AFTER name;
