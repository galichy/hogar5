-- =============================================================================
-- 001_init_schema.sql
-- Núcleo multi-tenant: tenants, usuarios, clientes, viviendas, artículos,
-- tickets/OCR, garantías, bóveda, mantenimiento, triaje, notificaciones.
-- MySQL 8.0+ / MariaDB 10.6+ · InnoDB · utf8mb4
--
-- Convenciones:
--   * Importes en céntimos (BIGINT), moneda CHAR(3).
--   * Toda tabla de datos de cliente lleva tenant_id NOT NULL.
--   * Las tablas padre exponen UNIQUE (tenant_id, id) y las hijas usan FK
--     compuestas (tenant_id, x_id) -> imposible cruzar datos entre tenants.
--   * Borrado lógico con deleted_at; purga física por cron (RGPD).
--   * Sin procedimientos/triggers: el runner divide sentencias por ';'.
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS schema_migrations (
  version       VARCHAR(190) NOT NULL PRIMARY KEY,
  checksum      CHAR(64)     NOT NULL,
  applied_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  execution_ms  INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- TENANTS (correduría central, delegaciones, colaboradores)
-- -----------------------------------------------------------------------------
CREATE TABLE tenants (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  uuid                   CHAR(36)     NOT NULL,
  parent_id              BIGINT UNSIGNED NULL,
  type                   ENUM('brokerage','branch','collaborator') NOT NULL DEFAULT 'branch',
  slug                   VARCHAR(60)  NOT NULL,             -- subdominio: {slug}.app.dominio.com
  legal_name             VARCHAR(190) NOT NULL,
  display_name           VARCHAR(120) NOT NULL,
  tax_id                 VARCHAR(20)  NULL,                 -- CIF/NIF para facturación
  dgsfp_code             VARCHAR(30)  NULL,                 -- clave de mediador DGSFP
  billing_email          VARCHAR(190) NULL,
  billing_address        VARCHAR(255) NULL,
  -- Marca blanca
  brand_logo_file_id     BIGINT UNSIGNED NULL,
  brand_icon_file_id     BIGINT UNSIGNED NULL,
  brand_primary_hex      CHAR(7)      NOT NULL DEFAULT '#0D47A1',
  brand_accent_hex       CHAR(7)      NOT NULL DEFAULT '#FFB300',
  brand_email_from_name  VARCHAR(120) NULL,
  brand_welcome_text     VARCHAR(500) NULL,
  contact_phone          VARCHAR(30)  NULL,
  contact_whatsapp       VARCHAR(30)  NULL,                 -- E.164 sin '+': 34600111222
  contact_email          VARCHAR(190) NULL,
  contact_hours          VARCHAR(120) NULL,
  -- Reglas de negocio
  default_warranty_months   SMALLINT UNSIGNED NOT NULL DEFAULT 36,
  underinsurance_warn_pct   TINYINT UNSIGNED  NOT NULL DEFAULT 90,
  underinsurance_crit_pct   TINYINT UNSIGNED  NOT NULL DEFAULT 100,
  storage_quota_mb       INT UNSIGNED NOT NULL DEFAULT 10240,
  storage_used_bytes     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  -- Estado / legal
  status                 ENUM('active','suspended','closed') NOT NULL DEFAULT 'active',
  dpa_accepted_at        DATETIME NULL,                     -- contrato encargo tratamiento art.28
  dpa_version            VARCHAR(20) NULL,
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tenants_uuid (uuid),
  UNIQUE KEY uq_tenants_slug (slug),
  KEY ix_tenants_parent (parent_id),
  KEY ix_tenants_status (status),
  CONSTRAINT fk_tenants_parent FOREIGN KEY (parent_id) REFERENCES tenants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_domains (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  domain        VARCHAR(190) NOT NULL,                      -- app.correduria-x.es
  verify_token  CHAR(32)     NOT NULL,                      -- registro TXT
  verified_at   DATETIME NULL,
  is_primary    TINYINT(1) NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_domain (domain),
  KEY ix_domains_tenant (tenant_id),
  CONSTRAINT fk_domains_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- USUARIOS (superadmin: tenant_id NULL)
-- -----------------------------------------------------------------------------
CREATE TABLE users (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  uuid              CHAR(36)     NOT NULL,
  tenant_id         BIGINT UNSIGNED NULL,
  role              ENUM('superadmin','tenant_admin','tenant_agent','client') NOT NULL,
  email             VARCHAR(190) NOT NULL,
  email_verified_at DATETIME NULL,
  password_hash     VARCHAR(255) NULL,                      -- NULL = solo magic link
  totp_secret_enc   VARBINARY(255) NULL,                    -- cifrado con APP_KEY
  first_name        VARCHAR(80)  NOT NULL,
  last_name         VARCHAR(120) NULL,
  phone             VARCHAR(30)  NULL,
  whatsapp          VARCHAR(30)  NULL,
  avatar_file_id    BIGINT UNSIGNED NULL,
  locale            VARCHAR(5)   NOT NULL DEFAULT 'es',
  permissions_json  JSON NULL,                              -- permisos finos de agentes
  status            ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
  last_login_at     DATETIME NULL,
  last_activity_at  DATETIME NULL,                          -- base del modo active_usage
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at        DATETIME NULL,
  UNIQUE KEY uq_users_uuid (uuid),
  UNIQUE KEY uq_users_tenant_email (tenant_id, email),
  UNIQUE KEY uq_users_tenant_id (tenant_id, id),
  KEY ix_users_role (tenant_id, role, status),
  KEY ix_users_activity (tenant_id, last_activity_at),
  CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Perfil de asegurado: 1:1 con users(role=client)
CREATE TABLE client_profiles (
  id                          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                   BIGINT UNSIGNED NOT NULL,
  user_id                     BIGINT UNSIGNED NOT NULL,
  agent_user_id               BIGINT UNSIGNED NULL,         -- mediador/colaborador asignado
  invite_code_id              BIGINT UNSIGNED NULL,         -- código por el que se dio de alta
  external_ref                VARCHAR(60) NULL,             -- id del cliente en ERP de la correduría
  -- Póliza de hogar (la rellena el mediador o el cliente)
  policy_insurer              VARCHAR(120) NULL,
  policy_number               VARCHAR(60)  NULL,
  policy_renewal_date         DATE NULL,
  contents_insured_cents      BIGINT UNSIGNED NULL,         -- capital de contenido contratado
  valuables_limit_cents       BIGINT UNSIGNED NULL,         -- límite joyas/objetos de valor
  building_insured_cents      BIGINT UNSIGNED NULL,
  currency                    CHAR(3) NOT NULL DEFAULT 'EUR',
  share_inventory_with_broker TINYINT(1) NOT NULL DEFAULT 0, -- consentimiento detalle
  marketing_opt_in            TINYINT(1) NOT NULL DEFAULT 0,
  onboarding_step             TINYINT UNSIGNED NOT NULL DEFAULT 0,
  notes_internal              TEXT NULL,                    -- solo visible para mediador
  -- caché agregada (recalculada al cambiar artículos)
  inventory_total_cents       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  inventory_items_count       INT UNSIGNED NOT NULL DEFAULT 0,
  created_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at                  DATETIME NULL,
  UNIQUE KEY uq_cp_user (user_id),
  UNIQUE KEY uq_cp_tenant_id (tenant_id, id),
  KEY ix_cp_agent (tenant_id, agent_user_id),
  KEY ix_cp_policy (tenant_id, policy_number),
  CONSTRAINT fk_cp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT,
  CONSTRAINT fk_cp_user   FOREIGN KEY (tenant_id, user_id) REFERENCES users(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_cp_agent  FOREIGN KEY (tenant_id, agent_user_id) REFERENCES users(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- CAPTACIÓN / AUTENTICACIÓN
-- -----------------------------------------------------------------------------
CREATE TABLE invite_codes (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  agent_user_id  BIGINT UNSIGNED NULL,
  code           VARCHAR(40) NOT NULL,                       -- /alta/{code}
  label          VARCHAR(120) NULL,                          -- "Cartel oficina", "Firma email Juan"
  max_uses       INT UNSIGNED NULL,
  uses_count     INT UNSIGNED NOT NULL DEFAULT 0,
  visits_count   INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at     DATETIME NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_invite_code (code),
  KEY ix_invite_tenant (tenant_id, is_active),
  CONSTRAINT fk_invite_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_invite_agent  FOREIGN KEY (tenant_id, agent_user_id) REFERENCES users(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Magic links, invitaciones personales, reset de contraseña, verificación email
CREATE TABLE auth_tokens (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NULL,
  user_id       BIGINT UNSIGNED NULL,
  email         VARCHAR(190) NULL,                           -- invitaciones a usuarios aún no creados
  purpose       ENUM('magic_login','invite','password_reset','email_verify') NOT NULL,
  token_hash    CHAR(64) NOT NULL,                           -- sha256 del token (nunca en claro)
  payload_json  JSON NULL,                                   -- datos precargados de la invitación
  expires_at    DATETIME NOT NULL,
  used_at       DATETIME NULL,
  created_ip    VARBINARY(16) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_token_hash (token_hash),
  KEY ix_tokens_user (user_id, purpose),
  KEY ix_tokens_expiry (expires_at),
  CONSTRAINT fk_tokens_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_tokens_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE consents (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  user_id      BIGINT UNSIGNED NOT NULL,
  type         ENUM('terms','privacy','share_with_broker','marketing') NOT NULL,
  version      VARCHAR(20) NOT NULL,
  granted      TINYINT(1) NOT NULL,
  ip           VARBINARY(16) NULL,
  user_agent   VARCHAR(255) NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_consents_user (tenant_id, user_id, type),
  CONSTRAINT fk_consents_user FOREIGN KEY (tenant_id, user_id) REFERENCES users(tenant_id, id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- FICHEROS PRIVADOS (registro único; binarios en /storage fuera de public)
-- -----------------------------------------------------------------------------
CREATE TABLE files (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  uuid            CHAR(36) NOT NULL,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  owner_user_id   BIGINT UNSIGNED NULL,
  kind            ENUM('receipt','item_photo','policy','vault','report','brand','avatar','damage_photo') NOT NULL,
  disk            VARCHAR(20)  NOT NULL DEFAULT 'local',      -- local | s3
  path            VARCHAR(255) NOT NULL,                      -- tickets/12/2026/11/uuid.webp
  original_name   VARCHAR(255) NULL,
  mime            VARCHAR(100) NOT NULL,
  size_bytes      BIGINT UNSIGNED NOT NULL,
  sha256          CHAR(64) NOT NULL,
  is_encrypted    TINYINT(1) NOT NULL DEFAULT 0,
  width           SMALLINT UNSIGNED NULL,
  height          SMALLINT UNSIGNED NULL,
  thumb_path      VARCHAR(255) NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at      DATETIME NULL,
  UNIQUE KEY uq_files_uuid (uuid),
  UNIQUE KEY uq_files_tenant_id (tenant_id, id),
  KEY ix_files_owner (tenant_id, owner_user_id, kind),
  KEY ix_files_deleted (deleted_at),
  CONSTRAINT fk_files_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT,
  CONSTRAINT fk_files_owner  FOREIGN KEY (tenant_id, owner_user_id) REFERENCES users(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE tenants
  ADD CONSTRAINT fk_tenants_logo FOREIGN KEY (brand_logo_file_id) REFERENCES files(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_tenants_icon FOREIGN KEY (brand_icon_file_id) REFERENCES files(id) ON DELETE SET NULL;

-- -----------------------------------------------------------------------------
-- VIVIENDAS Y ESTANCIAS
-- -----------------------------------------------------------------------------
CREATE TABLE homes (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  client_id      BIGINT UNSIGNED NOT NULL,
  name           VARCHAR(80) NOT NULL,                        -- "Casa", "Apartamento playa"
  type           ENUM('primary','secondary','rental','other') NOT NULL DEFAULT 'primary',
  address_line   VARCHAR(190) NULL,
  postal_code    VARCHAR(10)  NULL,
  city           VARCHAR(80)  NULL,
  policy_number  VARCHAR(60)  NULL,                           -- si la 2ª vivienda tiene póliza propia
  contents_insured_cents BIGINT UNSIGNED NULL,
  sort_order     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at     DATETIME NULL,
  UNIQUE KEY uq_homes_tenant_id (tenant_id, id),
  KEY ix_homes_client (tenant_id, client_id),
  CONSTRAINT fk_homes_client FOREIGN KEY (tenant_id, client_id) REFERENCES client_profiles(tenant_id, id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rooms (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  home_id     BIGINT UNSIGNED NOT NULL,
  name        VARCHAR(80) NOT NULL,                           -- Salón, Cocina, Dormitorio 1…
  icon        VARCHAR(40) NULL,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at  DATETIME NULL,
  UNIQUE KEY uq_rooms_tenant_id (tenant_id, id),
  KEY ix_rooms_home (tenant_id, home_id),
  CONSTRAINT fk_rooms_home FOREIGN KEY (tenant_id, home_id) REFERENCES homes(tenant_id, id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categorías: tenant_id NULL = catálogo global
CREATE TABLE item_categories (
  id                      INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id               BIGINT UNSIGNED NULL,
  code                    VARCHAR(40) NOT NULL,              -- electro_grande, tecnologia, joyas…
  name                    VARCHAR(80) NOT NULL,
  default_warranty_months SMALLINT UNSIGNED NULL,            -- NULL = usar el del tenant
  is_valuable             TINYINT(1) NOT NULL DEFAULT 0,     -- cuenta para límite objetos de valor
  cross_sell_hint         VARCHAR(190) NULL,                 -- "Ofrecer póliza bici eléctrica"
  UNIQUE KEY uq_cat_code (tenant_id, code),
  CONSTRAINT fk_cat_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- TICKETS / FACTURAS + OCR
-- -----------------------------------------------------------------------------
CREATE TABLE receipts (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  client_id        BIGINT UNSIGNED NOT NULL,
  file_id          BIGINT UNSIGNED NOT NULL,
  status           ENUM('uploaded','processing','needs_review','confirmed','failed') NOT NULL DEFAULT 'uploaded',
  merchant_name    VARCHAR(190) NULL,
  merchant_tax_id  VARCHAR(20)  NULL,
  purchase_date    DATE NULL,
  total_cents      BIGINT NULL,
  currency         CHAR(3) NOT NULL DEFAULT 'EUR',
  ocr_provider     VARCHAR(40) NULL,
  ocr_confidence   DECIMAL(4,3) NULL,
  ocr_json         JSON NULL,                                -- respuesta normalizada
  ocr_error        VARCHAR(500) NULL,
  ocr_attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  user_corrected   TINYINT(1) NOT NULL DEFAULT 0,            -- métrica de precisión
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at       DATETIME NULL,
  UNIQUE KEY uq_receipts_tenant_id (tenant_id, id),
  KEY ix_receipts_client (tenant_id, client_id, status),
  KEY ix_receipts_status (status, created_at),
  CONSTRAINT fk_receipts_client FOREIGN KEY (tenant_id, client_id) REFERENCES client_profiles(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_receipts_file   FOREIGN KEY (tenant_id, file_id)   REFERENCES files(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- ARTÍCULOS (inventario + garantía)
-- -----------------------------------------------------------------------------
CREATE TABLE items (
  id                             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  uuid                           CHAR(36) NOT NULL,
  tenant_id                      BIGINT UNSIGNED NOT NULL,
  client_id                      BIGINT UNSIGNED NOT NULL,
  home_id                        BIGINT UNSIGNED NULL,
  room_id                        BIGINT UNSIGNED NULL,
  category_id                    INT UNSIGNED NULL,
  receipt_id                     BIGINT UNSIGNED NULL,
  name                           VARCHAR(190) NOT NULL,
  brand                          VARCHAR(80)  NULL,
  model                          VARCHAR(120) NULL,
  serial_number                  VARCHAR(120) NULL,
  ean                            VARCHAR(14)  NULL,
  quantity                       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  purchase_date                  DATE NULL,
  purchase_price_cents           BIGINT UNSIGNED NULL,
  value_cents                    BIGINT UNSIGNED NOT NULL DEFAULT 0,  -- valor declarado (inventario)
  currency                       CHAR(3) NOT NULL DEFAULT 'EUR',
  merchant_name                  VARCHAR(190) NULL,
  condition_at_purchase          ENUM('new','second_hand','gift','unknown') NOT NULL DEFAULT 'new',
  -- Garantía (calculada por la app al guardar)
  warranty_months                SMALLINT UNSIGNED NULL,
  warranty_expires_on            DATE NULL,
  extended_warranty_expires_on   DATE NULL,
  extended_warranty_provider     VARCHAR(120) NULL,
  effective_warranty_until       DATE AS (COALESCE(extended_warranty_expires_on, warranty_expires_on)) STORED,
  manufacturer_support_phone     VARCHAR(30)  NULL,
  manufacturer_support_url       VARCHAR(255) NULL,
  manual_file_id                 BIGINT UNSIGNED NULL,
  status                         ENUM('active','broken','repaired','disposed','stolen') NOT NULL DEFAULT 'active',
  notes                          TEXT NULL,
  created_at                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at                     DATETIME NULL,
  UNIQUE KEY uq_items_uuid (uuid),
  UNIQUE KEY uq_items_tenant_id (tenant_id, id),
  KEY ix_items_client (tenant_id, client_id, deleted_at),
  KEY ix_items_home_room (tenant_id, home_id, room_id),
  KEY ix_items_warranty (effective_warranty_until, deleted_at),
  KEY ix_items_category (tenant_id, category_id),
  CONSTRAINT fk_items_client   FOREIGN KEY (tenant_id, client_id)  REFERENCES client_profiles(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_items_home     FOREIGN KEY (tenant_id, home_id)    REFERENCES homes(tenant_id, id)    ON DELETE RESTRICT,
  CONSTRAINT fk_items_room     FOREIGN KEY (tenant_id, room_id)    REFERENCES rooms(tenant_id, id)    ON DELETE RESTRICT,
  CONSTRAINT fk_items_receipt  FOREIGN KEY (tenant_id, receipt_id) REFERENCES receipts(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_items_manual   FOREIGN KEY (tenant_id, manual_file_id) REFERENCES files(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES item_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE item_photos (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  item_id     BIGINT UNSIGNED NOT NULL,
  file_id     BIGINT UNSIGNED NOT NULL,
  is_cover    TINYINT(1) NOT NULL DEFAULT 0,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_photos_item (tenant_id, item_id),
  CONSTRAINT fk_photos_item FOREIGN KEY (tenant_id, item_id) REFERENCES items(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_photos_file FOREIGN KEY (tenant_id, file_id) REFERENCES files(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- BÓVEDA Y MANTENIMIENTO
-- -----------------------------------------------------------------------------
CREATE TABLE vault_documents (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  client_id    BIGINT UNSIGNED NOT NULL,
  home_id      BIGINT UNSIGNED NULL,
  item_id      BIGINT UNSIGNED NULL,
  file_id      BIGINT UNSIGNED NOT NULL,
  category     ENUM('policy','receipt_payment','manual','warranty','certificate','deed','other') NOT NULL,
  title        VARCHAR(190) NOT NULL,
  expires_on   DATE NULL,                                    -- vencimiento póliza, certificado…
  remind_days_before SMALLINT UNSIGNED NULL DEFAULT 30,
  uploaded_by_user_id BIGINT UNSIGNED NULL,                  -- el mediador también puede subir la póliza
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at   DATETIME NULL,
  KEY ix_vault_client (tenant_id, client_id, category),
  KEY ix_vault_expiry (expires_on),
  CONSTRAINT fk_vault_client FOREIGN KEY (tenant_id, client_id) REFERENCES client_profiles(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_vault_home   FOREIGN KEY (tenant_id, home_id)   REFERENCES homes(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_vault_item   FOREIGN KEY (tenant_id, item_id)   REFERENCES items(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_vault_file   FOREIGN KEY (tenant_id, file_id)   REFERENCES files(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_tasks (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  client_id        BIGINT UNSIGNED NOT NULL,
  home_id          BIGINT UNSIGNED NULL,
  item_id          BIGINT UNSIGNED NULL,
  title            VARCHAR(160) NOT NULL,                    -- "Revisión caldera"
  description      VARCHAR(500) NULL,
  recurrence_months SMALLINT UNSIGNED NULL,                  -- NULL = puntual
  next_due_on      DATE NOT NULL,
  last_done_on     DATE NULL,
  remind_days_before SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY ix_maint_due (is_active, next_due_on),
  KEY ix_maint_client (tenant_id, client_id),
  CONSTRAINT fk_maint_client FOREIGN KEY (tenant_id, client_id) REFERENCES client_profiles(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_maint_home   FOREIGN KEY (tenant_id, home_id)   REFERENCES homes(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_maint_item   FOREIGN KEY (tenant_id, item_id)   REFERENCES items(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- TRIAJE "SE HA ESTROPEADO" / SOLICITUDES AL MEDIADOR
-- -----------------------------------------------------------------------------
CREATE TABLE triage_requests (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  uuid               CHAR(36) NOT NULL,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  client_id          BIGINT UNSIGNED NOT NULL,
  item_id            BIGINT UNSIGNED NULL,
  assigned_user_id   BIGINT UNSIGNED NULL,
  cause              ENUM('normal_failure','accidental','electrical','water','fire','theft','other') NOT NULL,
  warranty_state     ENUM('in_manufacturer','in_extended','expired','unknown') NOT NULL,
  outcome            ENUM('redirect_sat','sent_to_broker','consultation') NOT NULL,
  channel            ENUM('app','whatsapp','email') NOT NULL DEFAULT 'app',
  description        TEXT NULL,
  damage_photo_file_ids JSON NULL,
  status             ENUM('new','in_progress','claim_opened','closed','rejected') NOT NULL DEFAULT 'new',
  insurer_claim_ref  VARCHAR(60) NULL,                       -- nº de siniestro en compañía
  broker_notes       TEXT NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  closed_at          DATETIME NULL,
  UNIQUE KEY uq_triage_uuid (uuid),
  KEY ix_triage_tenant_status (tenant_id, status, created_at),
  KEY ix_triage_client (tenant_id, client_id),
  CONSTRAINT fk_triage_client FOREIGN KEY (tenant_id, client_id) REFERENCES client_profiles(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_triage_item   FOREIGN KEY (tenant_id, item_id)   REFERENCES items(tenant_id, id) ON DELETE RESTRICT,
  CONSTRAINT fk_triage_agent  FOREIGN KEY (tenant_id, assigned_user_id) REFERENCES users(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- ALERTAS DE INFRASEGURO (oportunidad comercial)
-- -----------------------------------------------------------------------------
CREATE TABLE underinsurance_alerts (
  id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id               BIGINT UNSIGNED NOT NULL,
  client_id               BIGINT UNSIGNED NOT NULL,
  kind                    ENUM('contents_total','valuables_limit','category') NOT NULL DEFAULT 'contents_total',
  level                   ENUM('warning','critical') NOT NULL,
  insured_cents           BIGINT UNSIGNED NOT NULL,
  inventoried_cents       BIGINT UNSIGNED NOT NULL,
  ratio_pct               DECIMAL(6,2) NOT NULL,
  category_id             INT UNSIGNED NULL,
  status                  ENUM('open','contacted','converted','dismissed','resolved') NOT NULL DEFAULT 'open',
  handled_by_user_id      BIGINT UNSIGNED NULL,
  handled_at              DATETIME NULL,
  converted_premium_cents BIGINT UNSIGNED NULL,              -- prima nueva generada (ROI)
  -- 1 alerta abierta por cliente+tipo+nivel (columna generada; NULL si no está abierta)
  open_key                VARCHAR(80) AS (IF(status IN ('open','contacted'), CONCAT(client_id,'-',kind,'-',level), NULL)) STORED,
  created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ui_open (tenant_id, open_key),
  KEY ix_ui_tenant_status (tenant_id, status, level),
  CONSTRAINT fk_ui_client FOREIGN KEY (tenant_id, client_id) REFERENCES client_profiles(tenant_id, id) ON DELETE CASCADE,
  CONSTRAINT fk_ui_handler FOREIGN KEY (tenant_id, handled_by_user_id) REFERENCES users(tenant_id, id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- NOTIFICACIONES (email / push / whatsapp) — también evita duplicados de alertas
-- -----------------------------------------------------------------------------
CREATE TABLE notifications (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  user_id       BIGINT UNSIGNED NOT NULL,
  type          VARCHAR(40) NOT NULL,                        -- warranty_30d, warranty_0d, maintenance, vault_expiry, triage_update, underinsurance
  channel       ENUM('email','push','whatsapp','in_app') NOT NULL,
  item_id       BIGINT UNSIGNED NULL,
  ref_type      VARCHAR(40) NULL,
  ref_id        BIGINT UNSIGNED NULL,
  dedupe_key    VARCHAR(120) NOT NULL,                       -- p.ej. warranty_30d:item:123:email
  title         VARCHAR(190) NOT NULL,
  body          TEXT NULL,
  status        ENUM('pending','sent','failed','read') NOT NULL DEFAULT 'pending',
  scheduled_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at       DATETIME NULL,
  read_at       DATETIME NULL,
  error         VARCHAR(500) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_notif_dedupe (tenant_id, dedupe_key),
  KEY ix_notif_user (tenant_id, user_id, status),
  KEY ix_notif_pending (status, scheduled_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (tenant_id, user_id) REFERENCES users(tenant_id, id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE push_subscriptions (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  endpoint    VARCHAR(500) NOT NULL,
  p256dh      VARCHAR(255) NOT NULL,
  auth        VARCHAR(255) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_push_endpoint (endpoint(255)),
  CONSTRAINT fk_push_user FOREIGN KEY (tenant_id, user_id) REFERENCES users(tenant_id, id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- INFRAESTRUCTURA: cola de trabajos, rate limit, auditoría
-- -----------------------------------------------------------------------------
CREATE TABLE jobs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NULL,
  queue         VARCHAR(40) NOT NULL DEFAULT 'default',
  job_class     VARCHAR(190) NOT NULL,
  payload_json  JSON NOT NULL,
  attempts      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  max_attempts  TINYINT UNSIGNED NOT NULL DEFAULT 3,
  available_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reserved_at   DATETIME NULL,
  reserved_by   VARCHAR(60) NULL,
  finished_at   DATETIME NULL,
  failed_at     DATETIME NULL,
  last_error    TEXT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_jobs_pick (queue, finished_at, failed_at, reserved_at, available_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
  bucket       VARCHAR(190) NOT NULL PRIMARY KEY,            -- login:ip:1.2.3.4
  hits         INT UNSIGNED NOT NULL DEFAULT 0,
  reset_at     DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_log (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NULL,
  actor_user_id BIGINT UNSIGNED NULL,
  impersonating TINYINT(1) NOT NULL DEFAULT 0,
  action        VARCHAR(80) NOT NULL,                        -- file.download, client.view, tenant.suspend…
  entity_type   VARCHAR(40) NULL,
  entity_id     BIGINT UNSIGNED NULL,
  meta_json     JSON NULL,
  ip            VARBINARY(16) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_audit_tenant (tenant_id, created_at),
  KEY ix_audit_entity (entity_type, entity_id),
  KEY ix_audit_actor (actor_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
