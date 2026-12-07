# Gestor Inteligente de Garantías, Tickets e Inventario del Hogar
### Diseño técnico — SaaS B2B2C multi-tenant para corredurías de seguros

> Stack: PHP 8.2+ (MVC modular, sin framework pesado) · MySQL 8 / MariaDB 10.6+ · HTML5 + Tailwind CSS + JS vanilla (Alpine.js opcional) · PWA · GitHub + GitHub Actions.

Archivos de este paquete:

| Archivo | Contenido |
|---|---|
| `docs/ARQUITECTURA.md` | Este documento |
| `database/migrations/001_init_schema.sql` | Núcleo multi-tenant, usuarios, viviendas, artículos, tickets, garantías, bóveda, triaje |
| `database/migrations/002_add_multitenant_billing.sql` | Planes, ciclo de vida de clientes, cierres de facturación, consumo de API |
| `database/migrations/003_seed_default_tenant.sql` | Tenant de la Fase 1 (tu delegación) |
| `app/Core/Migrator.php` + `bin/migrate.php` | Runner de migraciones (CLI) |
| `public/deploy-hook.php` | Endpoint protegido por token para hosting sin SSH |
| `.env.example`, `.gitignore`, `composer.json` | Configuración del repo |
| `.github/workflows/deploy.yml` | CI/CD: SSH (VPS) o SFTP (hosting compartido) |

---

## 1. Arquitectura del sistema

### 1.1 Principios

1. **Monolito modular.** Un solo despliegue PHP; cada dominio (Artículos, Garantías, Bóveda, Triaje, Mediador, Admin, Facturación) es un módulo con controladores, servicios, repositorios y vistas propios. Es lo que mejor encaja con un hosting compartido o un VPS pequeño, y deja la puerta abierta a extraer módulos más adelante.
2. **Multi-tenant con base de datos compartida y `tenant_id` en cada fila.** Es la opción más barata de operar y la que permite contar clientes de forma fiable. El aislamiento se aplica en tres capas:
   - **Base de datos:** claves foráneas compuestas `(tenant_id, id)` entre tablas de cliente. Así es imposible que un artículo del tenant A apunte a una vivienda del tenant B, aunque haya un fallo en el código.
   - **Repositorio:** todas las consultas pasan por `TenantScopedRepository`, que añade `tenant_id = :tenant` sin excepción. No se permite SQL "suelto" en los controladores.
   - **Ficheros:** las rutas físicas van bajo `storage/{tipo}/{tenant_id}/{yyyy}/{mm}/{uuid}`, fuera de la raíz web, y solo se sirven a través de un controlador que comprueba propietario y tenant.
3. **Proveedores intercambiables** (OCR, email, WhatsApp, almacenamiento) detrás de interfaces, que se eligen por `.env`.
4. **Sin estado en el servidor web**, salvo la sesión PHP. Los trabajos pesados (OCR, generación de PDF, emails) van a una cola en tabla (`jobs`) que procesa el cron cada minuto. En hosting compartido no hay Redis ni Supervisor, y así no hacen falta.

### 1.2 Diagrama lógico

```
 Móvil (PWA asegurado)      Navegador (mediador / SuperAdmin)
          │                              │
          └──────────── HTTPS ───────────┘
                         │
              public/index.php  (front controller)
                         │
   ┌──── Middleware: TenantResolver → Session → Auth → Role → CSRF → RateLimit
   │
   ├── Módulos (Controllers → Services → Repositories)
   │      Auth · Onboarding · Items · Receipts/OCR · Warranty · Inventory
   │      Reports(PDF) · Triage · Vault · Maintenance · Broker · Admin · Billing
   │
   ├── Infraestructura: DB (PDO) · Storage (local/S3) · Mailer · OcrProvider
   │                    WhatsAppProvider · PdfRenderer (Dompdf) · QR
   │
   └── MySQL/MariaDB            storage/ (privado)          cron: bin/cron.php
                                                          (cola de jobs, alertas,
                                                           cierre de facturación)
```

### 1.3 Estructura de carpetas

```
gestor-garantias-hogar/
├── .github/workflows/deploy.yml
├── app/
│   ├── bootstrap.php              # carga .env, autoload, errores, zona horaria, contenedor
│   ├── Core/                      # framework mínimo propio (~1.500 líneas)
│   │   ├── App.php  Router.php  Request.php  Response.php  View.php
│   │   ├── Database.php           # PDO singleton, transacciones
│   │   ├── Migrator.php
│   │   ├── TenantContext.php      # tenant activo (inmutable durante la petición)
│   │   ├── TenantResolver.php     # subdominio / slug / dominio propio / sesión
│   │   ├── TenantScopedRepository.php
│   │   ├── Auth.php  Csrf.php  RateLimiter.php  Validator.php
│   │   ├── Storage/ StorageInterface.php LocalStorage.php S3Storage.php
│   │   └── Queue/   JobQueue.php  JobInterface.php
│   ├── Middleware/                # ResolveTenant, RequireAuth, RequireRole, VerifyCsrf, SecurityHeaders
│   ├── Modules/
│   │   ├── Auth/                  # login, magic link, recuperación de contraseña, 2FA (admins)
│   │   ├── Onboarding/            # /alta/{codigo}, invitaciones, QR
│   │   ├── Items/                 # artículos + inventario por estancias
│   │   ├── Receipts/              # subida de tickets, OCR, revisión
│   │   ├── Warranty/              # cálculo de garantía, alertas
│   │   ├── Reports/               # dossier pericial en PDF
│   │   ├── Triage/                # "Se ha estropeado"
│   │   ├── Vault/                 # bóveda documental + mantenimiento
│   │   ├── Broker/                # panel del mediador (Admin de tenant)
│   │   ├── Admin/                 # SuperAdmin: tenants, planes, métricas
│   │   └── Billing/               # ciclo de vida de clientes, cierres mensuales
│   │       └── (cada módulo) Controllers/ Services/ Repositories/ Views/ routes.php
│   ├── Integrations/
│   │   ├── Ocr/ OcrProviderInterface.php OpenAiVisionProvider.php
│   │   │        GoogleDocumentAiProvider.php TesseractProvider.php ManualProvider.php
│   │   ├── Mail/ MailerInterface.php SmtpMailer.php (PHPMailer)
│   │   └── WhatsApp/ WhatsAppInterface.php CloudApiProvider.php ClickToChatLink.php
│   └── Jobs/                      # ProcessOcrJob, SendWarrantyAlertsJob, CloseBillingPeriodJob,
│                                  # CheckUnderinsuranceJob, MaintenanceRemindersJob, PurgeDeletedJob
├── bin/
│   ├── migrate.php                # php bin/migrate.php [--status|--dry-run]
│   ├── cron.php                   # * * * * * php bin/cron.php  (scheduler interno)
│   └── console.php                # create-superadmin, create-tenant, billing:close 2026-11
├── config/                        # app.php, ocr.php, mail.php: leen getenv()
├── database/
│   ├── migrations/001_init_schema.sql …
│   └── seeds/ (solo en desarrollo)
├── public/                        # ÚNICA carpeta expuesta (DocumentRoot / public_html)
│   ├── index.php  .htaccess  deploy-hook.php
│   ├── manifest.php               # manifest.webmanifest dinámico según el tenant
│   ├── sw.js                      # service worker (shell offline + cola de subidas)
│   ├── assets/ (css compilado, js, iconos)
│   └── brand/ → servido por BrandAssetController (logos de tenants, públicos)
├── resources/
│   ├── views/ layouts/ (client.php, broker.php, admin.php) partials/ pdf/
│   └── css/app.css (fuente Tailwind)
├── storage/                       # PRIVADO; nunca dentro de public
│   ├── tickets/{tenant}/…   polizas/{tenant}/…   vault/{tenant}/…
│   ├── items/{tenant}/…     reports/{tenant}/…   brand/{tenant}/…
│   ├── cache/  tmp/  logs/
│   └── (.gitkeep en cada subcarpeta)
├── tests/ (PHPUnit: Unit/, Feature/TenantIsolationTest.php)
├── .env.example  .gitignore  composer.json  phpunit.xml  tailwind.config.js
```

**Hosting compartido (Hostinger y similares):** el repositorio se despliega en `~/apps/garantias/` y `public_html` se convierte en un enlace simbólico a `~/apps/garantias/public` (o se configura el dominio o subdominio para que apunte a esa carpeta desde hPanel). Si el proveedor no lo permite, se copia solo `public/` en `public_html` y `index.php` hace `require __DIR__.'/../apps/garantias/app/bootstrap.php'`. En ningún caso `storage/`, `.env` ni `vendor/` quedan accesibles por URL.

### 1.4 Dependencias (composer)

| Paquete | Uso |
|---|---|
| `vlucas/phpdotenv` | `.env` |
| `phpmailer/phpmailer` | SMTP |
| `dompdf/dompdf` | dossier pericial en PDF (HTML → PDF, sin binarios externos) |
| `endroid/qr-code` | QR de captación |
| `ramsey/uuid` | UUID de ficheros y enlaces públicos |
| `intervention/image` (GD) | rotar y comprimir fotos de tickets, generar miniaturas |
| `phpunit/phpunit` (dev) | tests |

Todas funcionan en hosting compartido: no necesitan extensiones exóticas ni binarios externos. Tesseract es opcional y solo para VPS.

### 1.5 Seguridad y RGPD

- **Ficheros privados**: `GET /f/{uuid}` → `FileController` comprueba `files.tenant_id = contexto`, que el `owner_user_id` sea el usuario o que el usuario sea mediador de ese tenant con el permiso `view_client_files`. Responde con `X-Sendfile` / `X-Accel-Redirect` si está disponible; si no, con `readfile()` en streaming.
- **Enlaces temporales** (PDF que se envía al perito): URL firmada con HMAC `/f/{uuid}?exp=…&sig=…` (`APP_KEY`), caducidad de 72 h y registro en `audit_log`.
- **Cifrado en reposo** opcional para pólizas (`STORAGE_ENCRYPT=true`, `sodium_crypto_secretstream`). Las claves salen de `.env`, nunca de la base de datos.
- Contraseñas con `password_hash()` (Argon2id). Magic link para clientes, con caducidad de 15 minutos y un solo uso. TOTP obligatorio para mediadores y SuperAdmin.
- Sesiones `HttpOnly`, `Secure`, `SameSite=Lax`; `session_regenerate_id()` al iniciar sesión; CSRF en todo POST; cabeceras CSP, HSTS y `X-Content-Type-Options`.
- Límite de peticiones en login, alta y OCR (tabla `rate_limits`, o APCu si está disponible).
- Subidas: se valida el tipo real con `finfo` (jpg, png, webp, heic, pdf), con un máximo de 15 MB. Se reescriben las imágenes con GD, lo que elimina EXIF y GPS.
- **RGPD**: registro de consentimientos versionado (`consents`), exportación de datos del usuario (ZIP), borrado lógico con purga física a los 30 días (`PurgeDeletedJob`), registro de auditoría de accesos del mediador a los datos del cliente. **El mediador es responsable del tratamiento y el SaaS es encargado**: hace falta un contrato de encargo (art. 28 RGPD) por tenant, aceptado en el alta del tenant y guardado en `tenants.dpa_accepted_at`.
- **Consentimiento explícito** para que el cliente comparta su inventario con su mediador (`client_profiles.share_inventory_with_broker`). Sin él, el mediador solo ve los agregados (valor total y número de artículos). Es clave para la confianza y para la alerta de infraseguro.

---

## 2. Modelo de datos

El SQL completo está en `database/migrations/`. Resumen:

### 2.1 Mapa de entidades

```
tenants (jerarquía: central → delegaciones → colaboradores, parent_id)
  ├── tenant_domains            dominios propios / subdominios
  ├── invite_codes              /alta/{codigo}, QR, por mediador
  ├── users (role: superadmin | tenant_admin | tenant_agent | client)
  │     └── client_profiles     póliza, capital de contenido, mediador asignado, consentimientos
  │           ├── homes                     vivienda habitual / segunda residencia
  │           │     └── rooms               estancias
  │           ├── items                     artículos (inventario + garantía)
  │           │     ├── item_photos
  │           │     └── receipts            tickets/facturas (+ OCR)
  │           ├── vault_documents           póliza, recibos, manuales, boletines
  │           ├── maintenance_tasks         caldera, filtros A/A…
  │           ├── triage_requests           "Se ha estropeado" → mediador
  │           └── notifications             alertas de garantía, mantenimiento…
  ├── underinsurance_alerts     inventario > capital de contenido
  ├── files                     registro único de ficheros privados
  └── (002) plans · tenant_subscriptions · client_lifecycle_events (append-only)
            billing_periods · billing_period_lines · api_usage_log
```

### 2.2 Decisiones clave

- **`files` como tabla central.** Tickets, fotos, pólizas y PDF apuntan a `files.id`. Una sola ruta de permisos, cuotas de almacenamiento por tenant y purga RGPD.
- **Importes en céntimos (`BIGINT`)** y moneda `CHAR(3)`. Nunca `FLOAT`.
- **`items.warranty_expires_on` se guarda** (calculado por la aplicación al guardar: `purchase_date + warranty_months`). Así la consulta de alertas usa un índice sin cálculos. Si el artículo tiene garantía comercial ampliada, prevalece `extended_warranty_expires_on`.
- **Facturación por eventos.** Cada alta, activación, baja, reactivación o traspaso de cliente escribe una fila inmutable en `client_lifecycle_events`. El cierre mensual reconstruye el estado a partir de los eventos, no del estado actual. Así una baja de hoy no cambia la factura de octubre y cualquier cifra se puede auditar.
- **Definición de "cliente facturable"**, configurable por plan (`plans.billing_basis`):
  - `registered`: cliente con alta efectiva (email verificado) antes del final del periodo y sin baja antes del inicio del periodo. Es la opción por defecto y la más fácil de explicar a la correduría.
  - `active_usage`: además, con al menos un inicio de sesión o una acción en el mes (`users.last_activity_at` + eventos `activity`).
- **Traspaso de cliente** entre delegaciones (por ejemplo, de colaborador a central): evento `transferred_out` en el origen y `transferred_in` en el destino. El mes del traspaso se factura al tenant que tenía el cliente el día 1.

### 2.3 Consultas críticas (indexadas)

```sql
-- Alertas de garantía a 30 días (cron diario)
-- effective_warranty_until = columna generada COALESCE(ampliada, legal), indexada
SELECT i.id, i.tenant_id, i.client_id, i.name, i.effective_warranty_until
FROM items i
WHERE i.effective_warranty_until BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL 30 DAY
  AND i.deleted_at IS NULL AND i.status = 'active';
-- el INSERT en notifications usa dedupe_key 'warranty_30d:item:{id}:email' (UNIQUE)
-- → si el cron no corre un día, se recupera al siguiente sin enviar duplicados.

-- Valor inventariado frente a capital asegurado (infraseguro)
SELECT cp.id, cp.contents_insured_cents,
       SUM(i.value_cents) AS inventariado
FROM client_profiles cp
JOIN items i ON i.client_id = cp.id AND i.tenant_id = cp.tenant_id AND i.deleted_at IS NULL
WHERE cp.tenant_id = :tenant AND cp.contents_insured_cents > 0
GROUP BY cp.id
HAVING inventariado > cp.contents_insured_cents * (1 - :margen);   -- margen: 0,10 = avisar al 90 %
```

---

## 3. Onboarding y marca blanca

### 3.1 Resolución del tenant (orden de prioridad)

```
1. Dominio propio      app.correduria-x.es          → tenant_domains.domain
2. Subdominio          delegacion-ceuta.app.tudominio.com → tenants.slug
3. Ruta de alta        /alta/{codigo}               → invite_codes.code → tenant_id (+ mediador)
4. Sesión autenticada  users.tenant_id              (si no hay 1–3: dominio raíz)
5. Por defecto         DEFAULT_TENANT_SLUG del .env (Fase 1)
```

Regla de seguridad: si el usuario autenticado pertenece a un tenant distinto del resuelto por el host, **se cierra la sesión** (o se redirige al dominio de su tenant). Un cliente nunca "navega" entre tenants. El SuperAdmin trabaja en `admin.tudominio.com`, sin tenant, y puede **suplantar** a un tenant en modo lectura, con registro en auditoría.

```php
// app/Core/TenantResolver.php (resumen)
final class TenantResolver
{
    public function __construct(private PDO $db, private CacheInterface $cache) {}

    public function resolve(Request $r): ?Tenant
    {
        $host = strtolower($r->host());
        $base = strtolower(getenv('APP_BASE_DOMAIN'));           // app.tudominio.com

        $tenant = $this->cache->remember("tenant:host:$host", 300, function () use ($host, $base) {
            if ($row = $this->find('SELECT t.* FROM tenant_domains d JOIN tenants t ON t.id=d.tenant_id
                                     WHERE d.domain=? AND d.verified_at IS NOT NULL', [$host])) return $row;
            if (str_ends_with($host, ".$base")) {
                $slug = substr($host, 0, -strlen(".$base"));
                return $this->find('SELECT * FROM tenants WHERE slug=?', [$slug]);
            }
            return null;
        });

        if (!$tenant && preg_match('#^/alta/([A-Za-z0-9-]{4,40})#', $r->path(), $m)) {
            $tenant = $this->find('SELECT t.* FROM invite_codes c JOIN tenants t ON t.id=c.tenant_id
                                   WHERE c.code=? AND c.is_active=1', [$m[1]]);
        }
        $tenant ??= $r->session('tenant_id') ? $this->findById($r->session('tenant_id')) : null;
        $tenant ??= $this->find('SELECT * FROM tenants WHERE slug=?', [getenv('DEFAULT_TENANT_SLUG')]);

        if ($tenant && $tenant['status'] !== 'active') throw new TenantSuspendedException();
        return $tenant ? Tenant::fromRow($tenant) : null;
    }
}
```

### 3.2 Aplicación del branding

- El layout inyecta **variables CSS** desde `tenants.brand_*`. Tailwind se compila una sola vez con colores que apuntan a variables (`primary: 'rgb(var(--c-primary) / <alpha-value>)'`), así que no hay que recompilar por tenant:

```php
<style>:root{
  --c-primary: <?= $brand->primaryRgb ?>;     /* "13 71 161" */
  --c-accent:  <?= $brand->accentRgb ?>;
}</style>
<img src="/brand/<?= $tenant->slug ?>/logo.svg" alt="<?= e($tenant->displayName) ?>">
```

- **Manifest de la PWA dinámico** (`/manifest.webmanifest` → `manifest.php`): `name`, `short_name`, `theme_color` e iconos del tenant. Al instalarla, el asegurado ve en su móvil la app con el logo de su correduría.
- **Contacto del mediador:** se usa el del agente asignado (`client_profiles.agent_user_id`) si existe; si no, el del tenant. El botón de WhatsApp genera `https://wa.me/{telefono}?text={mensaje urlencoded}`.
- **Emails** con plantilla común y logo, colores, firma y remitente (`brand_email_from_name`) del tenant. El `From` técnico sigue siendo el dominio verificado del SaaS (SPF/DKIM), con `Reply-To` al mediador.
- Los logos se suben a `storage/brand/{tenant}/` y se sirven públicamente mediante `BrandAssetController`, con caché de un año y versión en la URL (`?v=updated_at`).

### 3.3 Flujo de alta "30 segundos"

```
[QR en oficina / enlace en WhatsApp / firma de email]
        │  https://app.tudominio.com/alta/CEUTA-JUAN
        ▼
1. Pantalla de bienvenida con marca del mediador (logo, foto, "Regalo de tu correduría X")
2. Formulario: nombre · email · móvil · ☐ acepto condiciones y privacidad
              ☐ (opcional) comparto mi inventario con mi mediador
3. Envío de magic link al email (sin contraseña) → clic → sesión iniciada
   → evento lifecycle 'registered' (pendiente) → 'activated' al verificar email
4. Asistente de 3 pasos (se puede saltar):
   a) "¿Cómo se llama tu casa?" → vivienda habitual creada + estancias por defecto
   b) "Haz foto a tu primer ticket" → cámara
   c) "Instala la app" → aviso de instalación de la PWA (A2HS / instrucciones para iOS)
```

Variantes:
- **Alta manual por el mediador:** introduce nombre, email, nº de póliza y capital de contenido, y el sistema envía la invitación (`invite_tokens`, un solo uso y 7 días). Los datos de la póliza llegan ya rellenados.
- **Importación CSV** (Fase 2): columnas `nombre;email;movil;poliza;capital_contenido;agente_email`. Hay previsualización, deduplicación por email dentro del tenant y envío por lotes desde la cola.
- `invite_codes` lleva `agent_user_id`, así que el cliente queda asignado automáticamente al colaborador cuyo QR escaneó. Sirve para el seguimiento comercial y las comisiones internas.

### 3.4 Multi-idioma

Idiomas: **castellano (es), catalán (ca), valenciano (va, variante de ca), euskera (eu), gallego (gl), inglés (en) y francés (fr)**.

- Textos en `lang/{codigo}.php`, como un array de clave → texto con `:marcadores` y plurales `singular|plural`. `lang/es.php` es la referencia, y un test del CI impide que a algún idioma le falte o le sobre una clave, o que tenga marcadores distintos. `va.php` solo contiene las diferencias con `ca.php`. Si falta un texto, se busca en este orden: idioma → padre (va→ca) → es → clave.
- Idioma de cada petición, por prioridad: `?lang=` explícito (se guarda en la sesión, en una cookie de 1 año y en `users.locale`) → sesión → perfil del usuario → cookie → `Accept-Language` del navegador → `tenants.default_locale`.
- Cada tenant decide qué idiomas ofrece (`tenants.enabled_locales`) y su texto de bienvenida por idioma (`brand_welcome_text_i18n`).
- Los emails salen en el idioma del destinatario, no en el de quien hace la acción. El manifest de la PWA y `<html lang>` también usan el idioma activo.
- Las estancias y la vivienda por defecto se crean en el idioma del cliente, porque son datos suyos y él puede renombrarlas. Las categorías globales se traducen con las claves `category.{code}`. Las propias del tenant usan `item_categories.name_i18n`.
- Los importes se formatean con `ext-intl` (`NumberFormatter`), con alternativa manual si el hosting no tiene esa extensión.
- **Pendiente:** antes de producción, una persona nativa debe revisar el euskera (`lang/eu.php`) y, en menor medida, el gallego y el valenciano.

---

## 4. Diseño UI/UX

### 4.1 Asegurado (mobile-first, PWA)

Navegación inferior fija con 5 elementos: **Inicio · Inventario · [＋ Ticket] · Bóveda · Ayuda**. El botón central es grande y siempre visible.

```
┌──────────────────────────────┐   INICIO
│ [logo correduría]        🔔3 │
│ Hola, Ana                    │
│ ┌──────────────────────────┐ │
│ │ Tu hogar está valorado en│ │
│ │      18.430 €            │ │
│ │ 47 artículos · 2 viviendas│ │
│ └──────────────────────────┘ │
│ ⚠ Garantías que vencen pronto│
│  ▸ Lavadora Bosch  · 23 días │
│  ▸ iPhone 15       · 41 días │
│ 🔧 Mantenimiento             │
│  ▸ Revisión caldera · 12 ene │
│ ┌──────────────────────────┐ │
│ │ 🛠  ¿Se te ha estropeado  │ │
│ │     algo?                 │ │
│ └──────────────────────────┘ │
│ Tu mediador: Juan P. [💬][📞]│
├──────────────────────────────┤
│ 🏠   📦   (＋)   🔒   💬      │
└──────────────────────────────┘
```

```
 NUEVO TICKET                     REVISIÓN OCR (lo extraído se puede editar)
┌──────────────────────────┐    ┌──────────────────────────────┐
│  [  📷 Hacer foto     ]  │    │ [miniatura ticket]           │
│  [  📄 Subir PDF      ]  │    │ Comercio   MediaMarkt Ceuta ✓│
│  [  ✍  Sin ticket     ]  │    │ Fecha      14/11/2026      ✓│
│                          │    │ Total      649,00 €        ✓│
│ Consejo: fondo oscuro,   │    │ Producto   Lavadora Bosch…  │
│ ticket estirado.         │    │ Nº serie   [ ________ ] 📷  │
└──────────────────────────┘    │ Vivienda   Habitual  ▾      │
  ↓ subida + "Leyendo tu        │ Estancia   Cocina    ▾      │
    ticket…" (≈5–10 s,          │ Garantía   3 años (legal) ✎ │
    asíncrono; si tarda se      │ ☐ Tiene garantía ampliada   │
    avisa con una notificación) │      [ Guardar artículo ]   │
                                └──────────────────────────────┘
```
Si un ticket contiene varios productos, la revisión muestra una lista con casillas para elegir qué líneas se convierten en artículos.

```
 INVENTARIO                        FICHA DE ARTÍCULO
┌──────────────────────────┐    ┌──────────────────────────────┐
│ [Habitual ▾]  18.430 €   │    │ [foto]  Lavadora Bosch WGG24 │
│ 🔍 Buscar…               │    │ Cocina · 649 € · 14/11/2026  │
│ ▸ Salón        6.200 € 12│    │ ████████░░ Garantía hasta    │
│ ▸ Cocina       4.150 €  9│    │            14/11/2029 ✅      │
│ ▸ Dormitorio 1 3.900 € 11│    │ Nº serie: 12345-AB           │
│ ▸ Estudio      2.780 €  8│    │ 📎 Ticket  📎 Manual          │
│ ▸ Sin asignar  1.400 €  7│    │ [🛠 Se ha estropeado]          │
│                          │    │ [✎ Editar] [🗑]               │
│ [📄 Informe pericial PDF]│    └──────────────────────────────┘
└──────────────────────────┘
```

```
 TRIAJE "SE HA ESTROPEADO"
 Paso 1: ¿Qué artículo? (búsqueda o desde la ficha)
 Paso 2: ¿Qué ha pasado?
   ( ) Ha dejado de funcionar solo (uso normal)
   ( ) Golpe, caída o rotura accidental
   ( ) Subida de tensión / tormenta / apagón
   ( ) Agua / incendio / robo
 Paso 3: resultado automático
   ┌ EN GARANTÍA + avería de uso normal ─────────────┐
   │ ✅ Tu lavadora está en garantía hasta 14/11/2029 │
   │ Contacta con el vendedor o el SAT de la marca:   │
   │ Bosch SAT 976 305 713 [Llamar]                   │
   │ [Ver ticket] [Descargar ticket]                  │
   │ ¿No te lo solucionan? [Avisar a mi mediador]     │
   └──────────────────────────────────────────────────┘
   ┌ FUERA DE GARANTÍA / accidental / eléctrico / agua / robo ┐
   │ ℹ Esto puede estar cubierto por tu seguro de hogar.      │
   │ Describe brevemente: [______________] [📷 foto del daño]  │
   │ [💬 Enviar por WhatsApp a Juan]  [✉ Enviar por la app]    │
   └──────────────────────────────────────────────────────────┘
```
El WhatsApp sale pre-rellenado con el resumen y un **enlace firmado** (72 h) al ticket y a las fotos, porque `wa.me` no permite adjuntar ficheros. A la vez se crea un `triage_request` en el panel del mediador.

```
 BÓVEDA
 [Póliza hogar] [Recibos] [Manuales] [Garantías] [Boletines/Certificados] [Otros]
 ▸ Póliza Hogar 2026.pdf         · vence 01/03/2027   ⏰ aviso 30 días antes
 ▸ Boletín eléctrico.pdf
 Mantenimiento: ▸ Caldera (anual) próxima 12/01/2027  [✓ Hecho]
                ▸ Filtros A/A (semestral) 01/04/2027
```

### 4.2 Mediador (Admin de tenant): escritorio, con versión móvil funcional

```
┌───────────┬──────────────────────────────────────────────────────────────┐
│ [logo]    │  Panel · Delegación Ceuta                     Noviembre 2026 │
│ Panel     │ ┌────────────┬────────────┬────────────┬────────────────────┐│
│ Clientes  │ │ Clientes   │ Altas mes  │ Valor total│ ⚠ Infraseguro      ││
│ Solicitud.│ │   312      │  +27       │ 4,1 M€     │  18 clientes       ││
│ Infraseg. │ └────────────┴────────────┴────────────┴────────────────────┘│
│ Captación │  Solicitudes abiertas (triaje)                               │
│ Marca     │  ● Ana R. · Lavadora · daño eléctrico · hace 2 h  [Abrir]    │
│ Equipo    │  ● Luis M. · Portátil · caída · ayer             [Abrir]     │
│ Facturas  │  Oportunidades de infraseguro                                │
│ Ajustes   │  Cliente   Capital contenido  Inventariado  Exceso  Acción   │
│           │  Pérez     20.000 €          26.300 €      +31 %   [Ofrecer] │
│           │  Gómez     15.000 €          14.100 €       94 %   [Ofrecer] │
└───────────┴──────────────────────────────────────────────────────────────┘
```
- **Ficha del cliente:** datos de la póliza (editable: nº, compañía, capital de contenido, vencimiento), valor inventariado por vivienda y estancia, desglose por categoría (joyas, tecnología, bicicletas…, útil para proponer coberturas específicas), historial de solicitudes. El detalle de artículos solo se ve si el cliente dio su consentimiento.
- **Captación:** enlaces y QR por agente, con altas por código (embudo: visitas → altas → activados), QR descargable en PNG/SVG y cartel A4 en PDF listo para imprimir.
- **Marca:** logo, colores (con vista previa en directo del móvil), teléfono, WhatsApp, horario, texto de bienvenida, dominio propio (Fase 2, verificado por registro TXT).
- **Facturas:** consumo del mes en curso (en tiempo real) y cierres anteriores descargables en PDF/CSV.

### 4.3 SuperAdmin

- **Tenants:** árbol central → delegaciones → colaboradores; estado, plan, clientes facturables y almacenamiento usado. Acciones: crear, suspender, suplantar (solo lectura) y cambiar de plan.
- **Planes y tarifas:** precio por cliente, tramos por volumen, mínimo mensual, cuota de OCR incluida y precio del exceso.
- **Métricas globales:** altas y bajas por semana, activación (email verificado / registrado), clientes con al menos un ticket, retención a 30/90 días.
- **Consumo de API:** llamadas y coste de OCR por tenant y mes, con alertas al superar el 80 % de la cuota.
- **Facturación:** cierre mensual (automático el día 1 a las 03:00, o manual), revisión, bloqueo del periodo y exportación de la liquidación (PDF + CSV para el programa contable).

---

## 5. Lógica de negocio principal

### 5.1 Pipeline de OCR
1. Subida → `files` + `receipts(status='uploaded')` → job `ProcessOcrJob` en la cola.
2. El job llama al `OcrProviderInterface` configurado. Con **OpenAI Vision** (u otro LLM de visión) se pide un **JSON estricto**:
   `{merchant, merchant_tax_id, purchase_date (YYYY-MM-DD), total, currency, lines:[{description, qty, unit_price, total}], serial_numbers:[], confidence}`.
3. Se valida (fechas no futuras, total igual a la suma de líneas ±1 %) y se guarda en `receipts.ocr_json`. Cada llamada registra tokens y coste en `api_usage_log` (tenant_id) para controlar el consumo y facturar el exceso.
4. `status='needs_review'` → el cliente confirma. **Nunca se crean artículos sin confirmación**, y las correcciones del usuario se guardan para medir la precisión.
5. Proveedor de respaldo: si falla o se supera la cuota, se usa `ManualProvider` (formulario vacío) y la app sigue funcionando.

Coste orientativo: entre 0,002 y 0,01 € por ticket con modelos de visión económicos. Hay que fijar una cuota por plan (por ejemplo, 20 tickets por cliente y mes).

### 5.2 Garantía
- Por defecto: **36 meses** (garantía legal en España para bienes nuevos comprados desde 2022, RDL 7/2021). Para bienes de segunda mano, 12 meses. Configurable por categoría y editable por artículo.
- `warranty_expires_on = purchase_date + warranty_months`. Si hay garantía comercial ampliada: `extended_warranty_expires_on` y el proveedor.
- Alertas (`SendWarrantyAlertsJob`, diario a las 09:00): a 30 días y el día del vencimiento, por email y notificación push de la PWA (Web Push con VAPID, Fase 2). Hay un canal WhatsApp preparado (`notifications.channel='whatsapp'`) que solo se activa con plantillas aprobadas en WhatsApp Cloud API.

### 5.3 Infraseguro
- Se recalcula al crear, editar o borrar artículos (listener) y por cron cada noche.
- Umbrales del tenant: `warning` al 90 %, `critical` al 100 %. Una alerta abierta por cliente y nivel. Pasa a `resolved` cuando el mediador actualiza el capital o la marca como gestionada (`dismissed`/`converted`). La tasa de conversión es el KPI comercial que demuestra el retorno a la correduría.
- Alerta por categorías: artículos individuales por encima del límite de objetos de valor de la póliza (`client_profiles.valuables_limit_cents`, por ejemplo joyas de más de 3.000 €) → oportunidad de póliza específica.

### 5.4 Informe pericial en PDF
- Job `GenerateReportJob`: portada con la marca del tenant, datos del asegurado y la póliza, y resumen por vivienda y estancia. Una fila por artículo (foto en miniatura, marca/modelo, nº de serie, fecha, precio, valor) y un anexo con las imágenes de los tickets. Los PDF originales se fusionan con `setasign/fpdi` (opcional).
- Se guarda en `storage/reports/{tenant}/…`, con hash SHA-256 en el pie (integridad) y fecha de generación. Descarga directa o enlace firmado para el perito.
- Para inventarios grandes (más de 200 artículos), las imágenes se comprimen a 1.200 px y el PDF se genera en el cron.

---

## 6. Desarrollo, versiones y despliegue

### 6.1 Ramas
- `main` → producción (despliegue automático). `develop` → staging (`staging.app.tudominio.com`, mismo workflow con otro *environment*). Funcionalidades en `feature/*` con pull request a `develop`.
- Protección de `main`: PR obligatoria y checks en verde (lint + PHPUnit + test de aislamiento de tenants).

### 6.2 Migraciones
- `database/migrations/NNN_descripcion.sql`, **solo hacia delante** (sin "down": se corrige con una nueva migración).
- `schema_migrations(version, checksum, applied_at, execution_ms)`. El runner:
  1. obtiene un `GET_LOCK('migrations')` para evitar ejecuciones simultáneas;
  2. comprueba que las migraciones ya aplicadas no han cambiado (checksum) → **aborta** si alguien editó una migración antigua;
  3. aplica en orden las pendientes y las registra.
- Aviso: en MySQL el DDL hace *commit* implícito. Por eso cada migración debe ser pequeña e idempotente cuando sea posible (`IF NOT EXISTS`), y antes de migrar en producción hay que hacer un `mysqldump` (el workflow lo hace en el modo SSH).
- CLI: `php bin/migrate.php` · `--status` · `--dry-run`. Sin SSH: `POST /deploy-hook.php` con la cabecera `X-Deploy-Token` (comparada con `hash_equals` con `DEPLOY_TOKEN` del `.env`).

### 6.3 Pipeline (`.github/workflows/deploy.yml`)
1. **CI** (en cada push o PR): `composer validate`, `composer install`, `php -l` de todo el árbol y PHPUnit si existe `phpunit.xml`.
2. **Deploy** (solo con push a `main` y CI en verde), con el método elegido en la variable de repositorio `DEPLOY_METHOD`:
   - `ssh` (VPS o Hostinger con SSH): backup de la base de datos → `git fetch && git reset --hard origin/main` → `composer install --no-dev -o` → `php bin/migrate.php` → limpieza de `storage/cache` y opcache → comprobación de que `storage/*` es escribible.
   - `sftp` (hosting compartido sin SSH): compila `vendor/` en el runner, sube con `lftp mirror` **excluyendo `.env`, `storage/`, `.git`** y después llama a `deploy-hook.php` (migraciones, caché y permisos), que devuelve JSON. El job falla si `ok != true`.
3. Secretos en GitHub (*Settings → Secrets and variables → Actions*): `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_PRIVATE_KEY`, `DEPLOY_PATH`, `SFTP_HOST`, `SFTP_PORT`, `SFTP_USER`, `SFTP_PASSWORD`, `SFTP_REMOTE_DIR`, `APP_URL`, `DEPLOY_TOKEN`.

El `.env` de producción **se crea a mano una sola vez** en el servidor y nunca pasa por GitHub.

### 6.4 Cron (una sola línea en el servidor)
```
* * * * * /usr/bin/php /home/USER/apps/garantias/bin/cron.php >> /home/USER/apps/garantias/storage/logs/cron.log 2>&1
```
`bin/cron.php` actúa como planificador interno: procesa la cola cada minuto, las alertas de garantía a diario a las 09:00, el infraseguro cada noche, el mantenimiento a diario, el cierre de facturación el día 1 a las 03:00 y la purga RGPD cada semana. Si el hosting solo permite cron cada 5 o 15 minutos, funciona igual.

---

## 7. Plan de implementación por fases

### Fase 1: MVP para tus clientes (3 semanas, 1 desarrollador)

Un único tenant (tu delegación), pero **con el esquema multi-tenant completo desde el primer día**. Pasar a la Fase 2 no exige migrar datos.

| Semana | Entregables |
|---|---|
| **1. Cimientos** | Repositorio, `.env`, CI/CD funcionando contra staging · Core (router, vistas, PDO, CSRF, sesiones) · migraciones 001–003 · TenantResolver (modo por defecto) · Auth: magic link de cliente + contraseña/TOTP del mediador · Alta `/alta/{codigo}` + QR · layout PWA (manifest, service worker con shell offline, A2HS) |
| **2. Núcleo del cliente** | Subida de tickets (cámara/PDF, compresión, `files` privados) · OCR con un proveedor (OpenAI Vision) + pantalla de revisión · Artículos + viviendas/estancias + inventario con totales · Cálculo de garantía + cron de alertas por email · Ficha del artículo |
| **3. Valor seguro + mediador** | Triaje "Se ha estropeado" + WhatsApp `wa.me` con enlace firmado · Bóveda (póliza, manuales) + mantenimiento básico · Informe pericial en PDF · Panel del mediador: lista de clientes, ficha, capital de contenido, alertas de infraseguro, solicitudes de triaje · Textos legales RGPD + consentimientos · Prueba piloto con 10–20 clientes reales |

**Fuera de la Fase 1:** dominios propios, importación CSV, Web Push, WhatsApp Cloud API, facturación automatizada (aunque **`client_lifecycle_events` ya se registra desde el día 1**, así que habrá histórico facturable cuando se active).

**Criterios de aceptación de la Fase 1:** alta en menos de 60 s desde el QR en un móvil · ticket fotografiado → artículo guardado en menos de 30 s con el OCR correcto en más del 80 % de los campos · PDF pericial con 50 artículos en menos de 20 s · el test de aislamiento de tenants pasa.

### Fase 2: Multi-tenant y facturación B2B (4–6 semanas)

| Bloque | Contenido |
|---|---|
| **Tenants y jerarquía** | Panel de SuperAdmin, crear tenant (central / delegación / colaborador), suspensión, suplantación de solo lectura, contrato de encargo (DPA) aceptado en el alta |
| **Marca blanca completa** | Editor de marca con vista previa, subdominio automático (DNS comodín `*.app.tudominio.com` + certificado comodín), dominio propio con verificación TXT, emails con la marca |
| **Equipo** | Roles `tenant_admin` / `tenant_agent`, permisos y asignación de clientes, códigos de captación por agente, embudo |
| **Facturación** | Planes y tarifas (por cliente, tramos, mínimo), cierre mensual automático, liquidación PDF/CSV, exceso de OCR, histórico de altas y bajas, panel en tiempo real para el tenant |
| **Escalado** | Importación CSV, Web Push (VAPID), WhatsApp Cloud API (plantillas), almacenamiento en S3 compatible (Hetzner / Wasabi / R2) si se supera el disco del hosting, Tesseract/Document AI como alternativa |
| **Operación** | Monitorización (UptimeRobot + registro de errores), backups diarios cifrados fuera del servidor, staging obligatorio, página de estado |

**Fase 3 (opcional):** API REST para que la correduría integre su ERP de pólizas (sincronizar capitales automáticamente), lectura del código de barras o EAN del producto, valoración depreciada automática por antigüedad, app nativa con Capacitor si hace falta cámara avanzada.

### Riesgos y mitigaciones
| Riesgo | Mitigación |
|---|---|
| Disco del hosting compartido (fotos de tickets) | Compresión a 1.600 px / WebP (≈150 KB por ticket), cuota por tenant y `S3Storage` preparado |
| Coste de OCR sin control | Cuota por cliente y mes, `api_usage_log`, respaldo manual |
| Fuga de datos entre tenants | FK compuestas, repositorio con ámbito obligatorio, test automatizado en el CI |
| Desacuerdos al facturar | Eventos inmutables, definición de cliente facturable escrita en el contrato, periodos bloqueados |
| Baja adopción por parte del asegurado | Alta sin contraseña, primer ticket guiado, alertas útiles (garantías), presencia de la marca del mediador |
