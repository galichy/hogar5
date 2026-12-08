-- =============================================================================
-- 008_vouchers_and_premium.sql
-- Bonos regalo de un solo uso (el mediador regala Hogar5 Premium a SUS
-- clientes) y periodos de Premium por cliente.
--
--  * vouchers: un código por cliente (XXXX-XXXX). Al canjearlo queda ligado al
--    cliente y la fecha: es la prueba de la "cartera aportada" por cada mediador.
--  * client_entitlements: cada periodo Premium (bono, renovación, pago…).
--    Append-only: renovar = nueva fila; nunca se edita la historia.
--  * client_lifecycle_events.source admite 'voucher'.
-- =============================================================================

CREATE TABLE vouchers (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  code               CHAR(9) NOT NULL,                          -- XXXX-XXXX, único global
  batch_label        VARCHAR(120) NULL,                         -- "Clientes hogar diciembre"
  recipient_name     VARCHAR(160) NULL,                         -- referencia interna del mediador
  sponsor_name       VARCHAR(120) NOT NULL,                     -- lo que ve el cliente: "Bentolila Seguros"
  grants_months      SMALLINT UNSIGNED NOT NULL DEFAULT 12,
  agent_user_id      BIGINT UNSIGNED NULL,                      -- el cliente queda asignado a este mediador
  issued_by_user_id  BIGINT UNSIGNED NULL,
  redeem_before      DATE NULL,
  status             ENUM('active','redeemed','revoked') NOT NULL DEFAULT 'active',
  client_id          BIGINT UNSIGNED NULL,
  redeemed_at        DATETIME NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_voucher_code (code),
  UNIQUE KEY uq_voucher_tenant_id (tenant_id, id),
  KEY ix_voucher_tenant_status (tenant_id, status, created_at),
  KEY ix_voucher_client (tenant_id, client_id),
  CONSTRAINT fk_voucher_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_voucher_agent  FOREIGN KEY (tenant_id, agent_user_id) REFERENCES users(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_voucher_issuer FOREIGN KEY (tenant_id, issued_by_user_id) REFERENCES users(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_voucher_client FOREIGN KEY (tenant_id, client_id) REFERENCES client_profiles(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE client_entitlements (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  client_id           BIGINT UNSIGNED NOT NULL,
  plan                ENUM('premium') NOT NULL DEFAULT 'premium',
  source              ENUM('voucher','renewal','stripe','trial','broker_plan') NOT NULL,
  voucher_id          BIGINT UNSIGNED NULL,
  sponsor_name        VARCHAR(120) NULL,                        -- NULL = lo paga el propio cliente
  starts_on           DATE NOT NULL,
  ends_on             DATE NOT NULL,                            -- último día incluido
  granted_by_user_id  BIGINT UNSIGNED NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_ent_client (tenant_id, client_id, ends_on),
  KEY ix_ent_ends (tenant_id, ends_on),
  CONSTRAINT fk_ent_client  FOREIGN KEY (tenant_id, client_id) REFERENCES client_profiles(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_ent_voucher FOREIGN KEY (tenant_id, voucher_id) REFERENCES vouchers(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_ent_granter FOREIGN KEY (tenant_id, granted_by_user_id) REFERENCES users(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE client_lifecycle_events
  MODIFY source ENUM('self_signup','broker_manual','csv_import','api','system','superadmin','voucher') NOT NULL;
