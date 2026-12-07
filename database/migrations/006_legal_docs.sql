-- =============================================================================
-- 006_legal_docs.sql
-- Textos legales propios de cada correduría (condiciones y privacidad), por idioma.
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE tenant_legal_docs (
  tenant_id           BIGINT UNSIGNED NOT NULL,
  doc                 ENUM('terms','privacy') NOT NULL,
  locale              VARCHAR(5) NOT NULL,
  body                MEDIUMTEXT NOT NULL,
  version             VARCHAR(20) NOT NULL,
  updated_by_user_id  BIGINT UNSIGNED NULL,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (tenant_id, doc, locale),
  CONSTRAINT fk_legal_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
