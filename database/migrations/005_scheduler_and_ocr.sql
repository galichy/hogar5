-- =============================================================================
-- 005_scheduler_and_ocr.sql
-- Planificador del cron (última ejecución de cada tarea) y datos de OCR.
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE scheduled_runs (
  task          VARCHAR(60) NOT NULL PRIMARY KEY,
  last_run_at   DATETIME NOT NULL,
  last_status   ENUM('ok','error') NOT NULL DEFAULT 'ok',
  last_message  VARCHAR(500) NULL,
  duration_ms   INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE receipts
  ADD COLUMN ocr_model VARCHAR(80) NULL AFTER ocr_provider,
  ADD COLUMN processing_started_at DATETIME NULL AFTER ocr_attempts;

-- Un ticket puede generar varios artículos: el total del inventario es valor × cantidad
ALTER TABLE items
  ADD KEY ix_items_receipt (tenant_id, receipt_id);
