# Despliegue y piloto (Fase 1)

Guía para poner la app en un servidor y abrir el piloto con 10–20 clientes reales.
Sirve para un hosting compartido con SSH (p. ej. Hostinger Business / Cloud) o un VPS.

## 1. Requisitos del servidor

| | |
|---|---|
| PHP | 8.2 o superior, con `pdo_mysql`, `gd` (con WebP), `fileinfo`, `mbstring`, `sodium`, `intl`, `curl` |
| `php.ini` | `memory_limit` ≥ 256M · `upload_max_filesize` y `post_max_size` ≥ 15M |
| Base de datos | MySQL 8 o MariaDB 10.4+, con una base de datos y un usuario propios |
| Dominio | Un subdominio con HTTPS, p. ej. `app.tudominio.com`, apuntando a la carpeta `public/` |
| Correo | Un buzón SMTP del mismo dominio, p. ej. `no-reply@tudominio.com`, con SPF y DKIM activados |
| Cron | Una tarea cada minuto (o cada 5) |

`storage/` debe quedar **fuera** de la carpeta pública. Con el document root en `public/` ya está así.

## 2. Primera instalación

```bash
git clone https://github.com/galichy/hogar5.git ~/apps/garantias && cd ~/apps/garantias
composer install --no-dev --optimize-autoloader
cp .env.example .env && nano .env      # ver tabla siguiente
php bin/migrate.php
php bin/console.php tenant:update principal display_name="Tu Delegación" legal_name="Razón Social S.L." \
    contact_email=hola@tudominio.com contact_phone=956000000 contact_whatsapp=34600000000
php bin/console.php create-staff principal tu@email.com "Nombre Apellido" tenant_admin
php bin/doctor.php --mail=tu@email.com
```

El comando `create-staff` imprime un enlace de un solo uso (48 h). Con él fijas la contraseña y activas el 2FA.

### Valores del `.env` en producción

| Variable | Valor |
|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | `https://app.tudominio.com` |
| `APP_BASE_DOMAIN` | `app.tudominio.com` |
| `APP_KEY` | `php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"`. **Guárdala aparte**: si se pierde, no se pueden descifrar los 2FA. |
| `SESSION_SECURE_COOKIE` | `true` |
| `MAIL_DRIVER` | `smtp`, con `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` |
| `OCR_PROVIDER` | `openai`, con `OPENAI_API_KEY`. Sin clave, el cliente escribe los datos del ticket a mano. |

### Cron

```
* * * * * /usr/bin/php ~/apps/garantias/bin/cron.php >> ~/apps/garantias/storage/logs/cron.log 2>&1
```

En Hostinger: hPanel → Avanzado → Cron Jobs → «Personalizado». Comprueba la ruta de PHP con `which php`.

## 3. Despliegues siguientes

Cada push a `main` pasa el CI, que incluye el test de aislamiento entre tenants contra MariaDB. Después despliega automáticamente con el método de la variable `DEPLOY_METHOD` (ver README).

Tras cada despliegue:

```bash
php bin/migrate.php && php bin/doctor.php
```

Para cortar el acceso durante una intervención: `touch storage/maintenance.flag`. Hasta que borres el fichero, la web responde con un 503.

## 4. Copias de seguridad

- **Base de datos**, diaria: `mysqldump --single-transaction` comprimido. Mantén 30 días y guarda una copia fuera del servidor.
- **`storage/`**, diaria e incremental (tickets, fotos, pólizas): con `rsync` o la copia del hosting.
- **`.env`**: una copia cifrada en un lugar seguro, sobre todo por `APP_KEY`.
- Prueba una restauración completa **antes** de abrir el piloto.

## 5. Antes de invitar a clientes reales

- [ ] `php bin/doctor.php` termina **sin errores**.
- [ ] Un abogado o tu DPO revisa los borradores de condiciones y privacidad de `/gestion/legal`. Publica también los idiomas que vayas a usar.
- [ ] Marca blanca: nombre, colores, teléfono y WhatsApp del mediador correctos en la app y en los emails.
- [ ] Recorrido completo con tu propio móvil:
  1. QR → alta (< 60 s) → instalar la app.
  2. Foto de un ticket → artículo guardado (< 30 s).
  3. «Se me ha estropeado algo» → el WhatsApp llega al mediador.
  4. Bóveda y mantenimiento: llegan los recordatorios por email.
  5. PDF del inventario.
- [ ] El panel del mediador muestra al cliente de prueba, su ficha, el infraseguro y las solicitudes.
- [ ] El email de prueba no llega a spam (Gmail y Outlook).
- [ ] La copia de seguridad está restaurada y comprobada.

## 6. Durante el piloto (2–4 semanas)

- Imprime el QR del código de alta desde `/gestion/codigos`. Crea un código por canal (oficina, email, WhatsApp) para medir de dónde vienen las altas.
- Revisa cada semana:
  - el panel: altas, artículos y solicitudes;
  - `php bin/doctor.php`;
  - `storage/logs/php-error.log`.
- Criterios de la Fase 1:

| Criterio | Cómo se mide | Estado |
|---|---|---|
| Alta en < 60 s | Cronómetro en 3–5 altas reales | Pendiente del piloto |
| Ticket → artículo en < 30 s con > 80 % de campos correctos | Columna `user_corrected` de `receipts` | Pendiente del piloto |
| PDF de 50 artículos en < 20 s | `tests/Integration/ReportPerformanceTest` | ✓ 5,2 s en local |
| Aislamiento entre tenants | `tests/Integration/TenantIsolationTest` (CI) | ✓ |
