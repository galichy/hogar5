# Gestor de Garantías, Tickets e Inventario del Hogar

SaaS multi-tenant (PHP 8.2 + MySQL/MariaDB + PWA) que los mediadores de seguros regalan a sus clientes de pólizas de Hogar.
Diseño completo: [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md). Idiomas: es, ca, va, eu, gl, en, fr.

## Estado (Fase 1 · semana 5: bonos regalo y Premium)

| Hecho | Pendiente |
|---|---|
| Núcleo MVC propio (router, vistas, CSRF, sesiones, rate limit) | Push / WhatsApp en los avisos (hoy solo email) |
| Resolución de tenant (dominio, subdominio, código, sesión) y marca blanca por variables CSS | Revisión legal de los borradores de condiciones y privacidad |
| Multi-idioma (7 idiomas) con plurales y negociación por navegador | Despliegue en producción y piloto con 10–20 clientes: guía en [docs/DESPLIEGUE_PILOTO.md](docs/DESPLIEGUE_PILOTO.md) |
| Alta del cliente `/alta/{codigo}` + magic link + evento facturable | |
| Acceso del mediador con contraseña + TOTP obligatorio; **recuperación de contraseña** `/gestion/recuperar` | |
| Panel del mediador: KPIs, clientes, códigos y QR de captación | |
| PWA: manifest e iconos por tenant, service worker, instalación | |
| **Tickets**: foto (comprimida en el móvil) o PDF → OCR (OpenAI) → revisión → artículos | |
| **Ficheros privados** fuera de `public/`, WebP + miniatura, servidos por `/f/{uuid}` con control de acceso | |
| **Artículos**: alta manual, ficha, edición, fotos, borrado lógico; garantía automática (36 meses / 12 segunda mano) | |
| **Inventario** por vivienda y estancia con totales; alta de viviendas y estancias | |
| **Avería** `/averia`: artículo → causa → servicio técnico si está en garantía, o solicitud al mediador con fotos; enlace firmado `/s/{token}` (72 h) para WhatsApp | |
| **Bóveda** `/boveda`: pólizas y documentos con vencimiento y recordatorio por email | |
| **Informe PDF** del inventario (cliente y mediador) con fotos, anexo de tickets y huella SHA-256 | |
| **Panel**: ficha de cliente (póliza, agregados, artículos solo con consentimiento), solicitudes, **infraseguro** con conversión y prima | |
| **Textos legales** editables por la correduría `/gestion/legal` (por idioma, con borrador de partida) | |
| **Ajustes del cliente** `/ajustes`: teléfono y consentimiento para compartir el inventario (queda registrado) | |
| **Mantenimiento** `/mantenimiento`: tareas puntuales o periódicas (caldera, filtros, detectores…), ligadas o no a un artículo, con aviso por email y reprogramación al marcarlas hechas | |
| **Bonos regalo y Premium** `/gestion/bonos`: el mediador genera bonos de un solo uso (uno por cliente, con QR, impresión y envío por WhatsApp); el cliente los canjea en `/bono/{codigo}` (alta nueva o cuenta existente) y obtiene N meses de Premium «regalo de…» con su valor de venta al público; renovación de 12 meses desde la ficha o el panel de bonos | Pago directo (Stripe) para el canal B2C |
| **Cron**: reintentos de OCR, avisos de garantía, recordatorios de bóveda y de mantenimiento, recálculo de infraseguro, limpieza | |
| **Tests de integración** contra MariaDB (también en el CI): aislamiento entre tenants y PDF de 50 artículos en < 20 s | |
| **Diagnóstico** `php bin/doctor.php [--mail=…]`: revisa PHP, `.env`, BD, almacenamiento, correo, OCR, cron y datos del tenant | |

## Desarrollo local (Windows + XAMPP)

```powershell
# 1. Dependencias
C:\xampp\php\php.exe -d extension=sodium -d extension=gd -d extension=zip tools\composer.phar install
npm install
npm run build:css          # o npm run watch:css mientras editas vistas

# 2. Base de datos (MariaDB de XAMPP arrancada) y .env
copy .env.example .env     # DB_DATABASE, APP_KEY, MAIL_DRIVER=log
C:\xampp\php\php.exe -d extension=sodium bin\migrate.php

# 3. Mediador de prueba (imprime un enlace para fijar la contraseña y configurar el 2FA)
C:\xampp\php\php.exe -d extension=sodium bin\console.php create-staff principal tu@email.com "Nombre Apellido"

# 4. Servidor
C:\xampp\php\php.exe -d extension=sodium -d extension=gd -d extension=intl -S localhost:8000 -t public public\index.php
```

- El cliente se registra en `http://localhost:8000/alta/BIENVENIDA`. Con `MAIL_DRIVER=log` los emails se escriben en `storage/logs/mail.log` y el enlace mágico aparece en pantalla.
- Para probar otro tenant, usa `http://{slug}.localhost:8000` (Chrome resuelve `*.localhost` a 127.0.0.1).
- Tests: `C:\xampp\php\php.exe -d extension=sodium -d extension=gd -d extension=intl vendor\bin\phpunit`
- OCR sin gastar: `OCR_PROVIDER=demo` en el `.env` devuelve un ticket de ejemplo (nunca en producción). Con `openai` hace falta `OPENAI_API_KEY`; sin clave, o al superar `OCR_MAX_PER_CLIENT_MONTH`, el cliente rellena los datos a mano.
- Cron a mano: `C:\xampp\php\php.exe -d extension=sodium -d extension=intl bin\cron.php` (o `--force=warranty_alerts`). En el servidor: `* * * * * php /ruta/bin/cron.php >> /ruta/storage/logs/cron.log 2>&1`.

## Añadir un texto o un idioma

1. Añade la clave en `lang/es.php` y después en `ca`, `eu`, `gl`, `en` y `fr` (`va` solo si difiere de `ca`).
2. En las vistas: `<?= e(__('clave', ['nombre' => $x])) ?>`, y para plurales `__n('clave', $n, [...])`.
3. Los tests fallan si a un idioma le falta una clave o tiene marcadores distintos.

## Migraciones

- Nuevo cambio de esquema → nuevo fichero `database/migrations/NNN_descripcion.sql`.
- **Nunca** edites una migración ya aplicada: el runner compara checksums y aborta.
- Sin `DELIMITER`, procedimientos ni triggers (el runner divide por `;`).

## Despliegue

Push a `main` → GitHub Actions (`.github/workflows/deploy.yml`). El CSS compilado (`public/assets/app.css`) se versiona en el repo, así que el servidor no necesita Node.

| `DEPLOY_METHOD` (variable de repo) | Requisitos |
|---|---|
| `ssh` | Repo clonado en el servidor, `.env` creado a mano, secrets `SSH_*` + `DEPLOY_PATH` |
| `sftp` | Secrets `SFTP_*`, `APP_URL`, `DEPLOY_TOKEN`; en el `.env` del servidor `DEPLOY_HOOK_ENABLED=true` y el mismo `DEPLOY_TOKEN` |

`storage/` y `.env` nunca se sobrescriben con un despliegue.
