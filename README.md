# Gestor de Garantías, Tickets e Inventario del Hogar

SaaS multi-tenant (PHP 8.2 + MySQL/MariaDB + PWA) que los mediadores de seguros regalan a sus clientes de pólizas de Hogar.
Diseño completo: [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md). Idiomas: es, ca, va, eu, gl, en, fr.

## Estado (Fase 1 · semana 1)

| Hecho | Pendiente (semanas 2–3) |
|---|---|
| Núcleo MVC propio (router, vistas, CSRF, sesiones, rate limit) | Subida de tickets + OCR |
| Resolución de tenant (dominio, subdominio, código, sesión) y marca blanca por variables CSS | Artículos, inventario por estancias, garantías + cron de alertas |
| Multi-idioma (7 idiomas) con plurales y negociación por navegador | Triaje "Se ha estropeado", bóveda, PDF pericial |
| Alta del cliente `/alta/{codigo}` + magic link + evento facturable | Ficha de cliente e infraseguro en el panel del mediador |
| Acceso del mediador con contraseña + TOTP obligatorio | Recuperación de contraseña desde la web |
| Panel del mediador: KPIs, clientes, códigos y QR de captación | Textos legales (los redacta la correduría) |
| PWA: manifest e iconos por tenant, service worker, instalación | |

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
- Tests: `C:\xampp\php\php.exe -d extension=sodium vendor\bin\phpunit`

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
