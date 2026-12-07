-- =============================================================================
-- 003_seed_default_tenant.sql
-- Datos mínimos de arranque: tenant de Fase 1, catálogo global de categorías y
-- plan por defecto. El SuperAdmin se crea por CLI (nunca contraseñas en SQL):
--   php bin/console.php create-superadmin tu@email.com
-- Personaliza nombre/slug/colores desde el panel tras el primer despliegue.
-- =============================================================================

SET NAMES utf8mb4;

INSERT INTO tenants (uuid, type, slug, legal_name, display_name, brand_primary_hex, brand_accent_hex, status)
VALUES (UUID(), 'branch', 'principal', 'Mi Delegación (configurar)', 'Mi Delegación', '#0D47A1', '#FFB300', 'active');

INSERT INTO invite_codes (tenant_id, code, label)
SELECT id, 'BIENVENIDA', 'Código general de la delegación' FROM tenants WHERE slug = 'principal';

INSERT INTO item_categories (tenant_id, code, name, default_warranty_months, is_valuable, cross_sell_hint) VALUES
 (NULL, 'electro_grande', 'Electrodomésticos grandes', NULL, 0, NULL),
 (NULL, 'electro_pequeno','Pequeño electrodoméstico',  NULL, 0, NULL),
 (NULL, 'tecnologia',     'Tecnología e informática',  NULL, 0, 'Valorar cobertura de equipos electrónicos / daños accidentales'),
 (NULL, 'telefonia',      'Móviles y tablets',         NULL, 0, 'Valorar seguro de móvil'),
 (NULL, 'imagen_sonido',  'Imagen y sonido',           NULL, 0, NULL),
 (NULL, 'mobiliario',     'Mobiliario',                NULL, 0, NULL),
 (NULL, 'climatizacion',  'Climatización y calefacción', NULL, 0, NULL),
 (NULL, 'joyas',          'Joyas y relojes',           NULL, 1, 'Ofrecer cobertura específica de joyas / objetos de valor'),
 (NULL, 'arte',           'Arte y colecciones',        NULL, 1, 'Ofrecer cobertura de objetos de valor'),
 (NULL, 'bicicletas',     'Bicicletas y patinetes',    NULL, 0, 'Ofrecer seguro de bicicleta / VMP'),
 (NULL, 'deporte',        'Deporte y ocio',            NULL, 0, NULL),
 (NULL, 'herramientas',   'Herramientas y bricolaje',  NULL, 0, NULL),
 (NULL, 'ropa',           'Ropa y complementos',       NULL, 0, NULL),
 (NULL, 'segunda_mano',   'Artículos de segunda mano', 12,   0, NULL),
 (NULL, 'otros',          'Otros',                     NULL, 0, NULL);

INSERT INTO plans (code, name, billing_basis, price_per_client_cents, min_monthly_cents, included_ocr_per_client, features_json)
VALUES ('interno', 'Delegación propia (Fase 1)', 'registered', 0, 0, 30, JSON_OBJECT('custom_domain', false, 'csv_import', true)),
       ('standard', 'Correduría estándar', 'registered', 60, 2500, 20, JSON_OBJECT('custom_domain', true, 'csv_import', true));

INSERT INTO tenant_subscriptions (tenant_id, plan_id, starts_on)
SELECT t.id, p.id, CURRENT_DATE FROM tenants t JOIN plans p ON p.code = 'interno' WHERE t.slug = 'principal';
