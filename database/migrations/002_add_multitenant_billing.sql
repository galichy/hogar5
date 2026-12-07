-- =============================================================================
-- 002_add_multitenant_billing.sql
-- Planes, suscripciones de tenant, ciclo de vida de clientes (auditoría de
-- altas/bajas), cierres mensuales de facturación y consumo de APIs (OCR/IA).
--
-- Se aplica YA en Fase 1: así los eventos de alta se registran desde el día 1
-- y cuando se active la facturación B2B existe histórico auditable.
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE plans (
  id                          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code                        VARCHAR(40)  NOT NULL,
  name                        VARCHAR(120) NOT NULL,
  billing_basis               ENUM('registered','active_usage') NOT NULL DEFAULT 'registered',
  price_per_client_cents      INT UNSIGNED NOT NULL,          -- p.ej. 50 = 0,50 €/cliente/mes
  tiers_json                  JSON NULL,                      -- [{"from":1,"to":500,"cents":60},{"from":501,"to":null,"cents":45}]
  min_monthly_cents           INT UNSIGNED NOT NULL DEFAULT 0,
  included_ocr_per_client     SMALLINT UNSIGNED NOT NULL DEFAULT 20,
  ocr_overage_cents_per_call  SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  included_storage_mb_per_client SMALLINT UNSIGNED NOT NULL DEFAULT 200,
  features_json               JSON NULL,                      -- {"custom_domain":true,"whatsapp_api":false,"csv_import":true}
  currency                    CHAR(3) NOT NULL DEFAULT 'EUR',
  is_active                   TINYINT(1) NOT NULL DEFAULT 1,
  created_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_plans_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historial de plan por tenant (un tenant puede cambiar de plan a mitad de año)
CREATE TABLE tenant_subscriptions (
  id                          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                   BIGINT UNSIGNED NOT NULL,
  plan_id                     INT UNSIGNED NOT NULL,
  billed_tenant_id            BIGINT UNSIGNED NULL,           -- delegación facturada a la central (NULL = a sí misma)
  custom_price_per_client_cents INT UNSIGNED NULL,            -- precio negociado (sustituye al del plan)
  starts_on                   DATE NOT NULL,
  ends_on                     DATE NULL,                      -- NULL = vigente
  notes                       VARCHAR(255) NULL,
  created_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_subs_tenant (tenant_id, starts_on),
  CONSTRAINT fk_subs_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT,
  CONSTRAINT fk_subs_plan   FOREIGN KEY (plan_id)   REFERENCES plans(id)   ON DELETE RESTRICT,
  CONSTRAINT fk_subs_billed FOREIGN KEY (billed_tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- CICLO DE VIDA DEL CLIENTE — tabla APPEND-ONLY (fuente de verdad de facturación)
-- Recomendado en producción: el usuario MySQL de la app solo con INSERT/SELECT
-- sobre esta tabla:
--   REVOKE UPDATE, DELETE ON <db>.client_lifecycle_events FROM '<app_user>'@'%';
-- Nota: sin FK a client_profiles a propósito -> la purga RGPD del cliente no
-- puede borrar la evidencia de facturación (solo se guarda el id, sin datos personales).
-- -----------------------------------------------------------------------------
CREATE TABLE client_lifecycle_events (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  client_id          BIGINT UNSIGNED NOT NULL,
  event              ENUM('registered','activated','deactivated','reactivated','deleted',
                          'transferred_in','transferred_out') NOT NULL,
  source             ENUM('self_signup','broker_manual','csv_import','api','system','superadmin') NOT NULL,
  invite_code_id     BIGINT UNSIGNED NULL,
  actor_user_id      BIGINT UNSIGNED NULL,
  related_tenant_id  BIGINT UNSIGNED NULL,                    -- origen/destino de un traspaso
  occurred_at        DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  meta_json          JSON NULL,
  KEY ix_lce_tenant_time (tenant_id, occurred_at),
  KEY ix_lce_client_time (client_id, occurred_at),
  CONSTRAINT fk_lce_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Actividad mensual (para billing_basis = active_usage). 1 fila por cliente y mes:
-- INSERT IGNORE en el primer request autenticado del mes.
CREATE TABLE client_monthly_activity (
  tenant_id     BIGINT UNSIGNED NOT NULL,
  client_id     BIGINT UNSIGNED NOT NULL,
  period        CHAR(7) NOT NULL,                            -- 'YYYY-MM'
  first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tenant_id, period, client_id),
  CONSTRAINT fk_cma_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- CIERRES MENSUALES
-- Algoritmo (CloseBillingPeriodJob, día 1 03:00, periodo P = mes anterior):
--   para cada cliente con eventos en el tenant hasta fin de P:
--     estado_inicio = último evento < inicio(P)
--     facturable si:
--       (a) existe 'activated'/'reactivated'/'transferred_in' antes de fin(P), y
--       (b) estado_inicio NO es 'deactivated'/'deleted'/'transferred_out'
--           o bien se reactivó/entró durante P, y
--       (c) si basis = active_usage: existe fila en client_monthly_activity(P).
--     traspasos: el mes del traspaso factura el tenant que lo tenía el día 1.
--   precio: custom_price > tramos (tiers_json) > price_per_client; aplicar mínimo.
--   OCR: llamadas del periodo - (incluidas * facturables) -> exceso.
-- Un periodo 'locked' es inmutable; correcciones = línea de ajuste en el siguiente.
-- -----------------------------------------------------------------------------
CREATE TABLE billing_periods (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  billed_tenant_id         BIGINT UNSIGNED NOT NULL,
  period                   CHAR(7) NOT NULL,                  -- 'YYYY-MM'
  plan_id                  INT UNSIGNED NOT NULL,
  billing_basis            ENUM('registered','active_usage') NOT NULL,
  clients_at_start         INT UNSIGNED NOT NULL DEFAULT 0,
  new_clients              INT UNSIGNED NOT NULL DEFAULT 0,
  churned_clients          INT UNSIGNED NOT NULL DEFAULT 0,
  clients_at_end           INT UNSIGNED NOT NULL DEFAULT 0,
  billable_clients         INT UNSIGNED NOT NULL DEFAULT 0,
  unit_price_cents         INT UNSIGNED NOT NULL DEFAULT 0,   -- precio medio resultante
  clients_amount_cents     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  ocr_calls                INT UNSIGNED NOT NULL DEFAULT 0,
  ocr_included             INT UNSIGNED NOT NULL DEFAULT 0,
  ocr_overage_cents        BIGINT UNSIGNED NOT NULL DEFAULT 0,
  minimum_adjust_cents     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  adjustments_cents        BIGINT NOT NULL DEFAULT 0,         -- +/- correcciones de periodos previos
  subtotal_cents           BIGINT NOT NULL DEFAULT 0,         -- sin impuestos
  currency                 CHAR(3) NOT NULL DEFAULT 'EUR',
  status                   ENUM('draft','locked','invoiced','paid','void') NOT NULL DEFAULT 'draft',
  invoice_ref              VARCHAR(40) NULL,
  generated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  locked_at                DATETIME NULL,
  locked_by_user_id        BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_bp_tenant_period (tenant_id, period),
  KEY ix_bp_billed (billed_tenant_id, period),
  KEY ix_bp_status (status, period),
  CONSTRAINT fk_bp_tenant FOREIGN KEY (tenant_id)        REFERENCES tenants(id) ON DELETE RESTRICT,
  CONSTRAINT fk_bp_billed FOREIGN KEY (billed_tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT,
  CONSTRAINT fk_bp_plan   FOREIGN KEY (plan_id)          REFERENCES plans(id)   ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Detalle por cliente (justificante de la liquidación; sin datos personales)
CREATE TABLE billing_period_lines (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  billing_period_id  BIGINT UNSIGNED NOT NULL,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  client_id          BIGINT UNSIGNED NOT NULL,
  reason             ENUM('carried','new','reactivated','transferred_in','churned_in_period') NOT NULL,
  first_billable_at  DATETIME NULL,
  amount_cents       INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_bpl (billing_period_id, client_id),
  KEY ix_bpl_tenant (tenant_id, client_id),
  CONSTRAINT fk_bpl_period FOREIGN KEY (billing_period_id) REFERENCES billing_periods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- CONSUMO DE APIS EXTERNAS (OCR / IA / WhatsApp / email transaccional)
-- -----------------------------------------------------------------------------
CREATE TABLE api_usage_log (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  user_id         BIGINT UNSIGNED NULL,
  provider        VARCHAR(40) NOT NULL,                      -- openai, google_docai, tesseract, whatsapp_cloud
  operation       VARCHAR(40) NOT NULL,                      -- ocr_receipt, template_message…
  model           VARCHAR(80) NULL,
  input_tokens    INT UNSIGNED NULL,
  output_tokens   INT UNSIGNED NULL,
  units           INT UNSIGNED NOT NULL DEFAULT 1,           -- páginas, mensajes…
  cost_micros     BIGINT UNSIGNED NOT NULL DEFAULT 0,        -- coste real en millonésimas de €
  success         TINYINT(1) NOT NULL,
  latency_ms      INT UNSIGNED NULL,
  ref_type        VARCHAR(40) NULL,
  ref_id          BIGINT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_api_tenant_time (tenant_id, created_at),
  KEY ix_api_provider_time (provider, created_at),
  CONSTRAINT fk_api_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vista: clientes activos ahora mismo por tenant (panel en tiempo real)
CREATE OR REPLACE VIEW v_tenant_active_clients AS
SELECT cp.tenant_id,
       COUNT(*)                                                         AS active_clients,
       SUM(cp.created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))      AS new_this_month,
       SUM(cp.inventory_total_cents)                                    AS inventory_total_cents
FROM client_profiles cp
JOIN users u ON u.id = cp.user_id
WHERE cp.deleted_at IS NULL AND u.status = 'active'
GROUP BY cp.tenant_id;
