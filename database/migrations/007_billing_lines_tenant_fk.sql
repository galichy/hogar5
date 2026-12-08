-- =============================================================================
-- 007_billing_lines_tenant_fk.sql
-- Las líneas de una liquidación deben pertenecer al mismo tenant que la
-- liquidación: FK compuesta (tenant_id, billing_period_id), como el resto del
-- esquema. Lo detectó el test de aislamiento (TenantIsolationTest).
-- =============================================================================

ALTER TABLE billing_periods
  ADD UNIQUE KEY uq_bp_tenant_id (tenant_id, id);

ALTER TABLE billing_period_lines
  DROP FOREIGN KEY fk_bpl_period;

ALTER TABLE billing_period_lines
  ADD CONSTRAINT fk_bpl_period FOREIGN KEY (tenant_id, billing_period_id)
      REFERENCES billing_periods(tenant_id, id) ON DELETE CASCADE;
