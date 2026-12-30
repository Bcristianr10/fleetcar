# FleetCar

Compras, inventario y mantenimiento de la flota (mulas, chasis, generadores, equipo pesado y liviano). Portal web (incluida la administración) y pantalla del mecánico instalable (PWA) que funciona sin conexión.

## Requisitos

- PHP 8.5, Composer, Node.js y npm
- SQLite 3

## Instalación local

```bash
composer run setup
php artisan db:seed
composer run dev
```

La aplicación queda en http://localhost:8000. En entorno local el seeder crea datos de demostración y usuarios de prueba por rol.

## Datos de muestra

Cargan información de todo el sistema (empresas, talleres, vehículos, compras, inventario, órdenes en cada estado, alertas e indicadores). No se ejecutan con `php artisan migrate`, solo con:

```bash
php artisan migrate --path=database/migrations/demo
```

Corren una sola vez y no se borran con `rollback`. No usarlos en producción.

## Administrador inicial

Crea el usuario administrador (`AdminUserSeeder`) con una contraseña temporal aleatoria, que se muestra una sola vez en la consola y debe cambiarse en el primer ingreso. Tampoco corre con `php artisan migrate`, solo con:

```bash
php artisan migrate --path=database/migrations/admin --force
```

## Variables de entorno

| Variable | Uso |
|---|---|
| `APP_URL` | URL pública |
| `AZURE_CLIENT_ID`, `AZURE_CLIENT_SECRET`, `AZURE_TENANT_ID`, `AZURE_REDIRECT_URI` | inicio de sesión con Microsoft 365 |
| `AZURE_MOCK`, `AZURE_MOCK_EMAIL` | acceso simulado para desarrollo |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` | notificaciones push |
| `MAP_TILE_URL`, `MAP_TILE_ATTRIBUTION` | proveedor de las imágenes del mapa (plantilla con `{z}/{x}/{y}`); vacío usa OpenStreetMap, sin garantía de servicio |
| `MAIL_*` | correo (por defecto solo se escribe en el log) |

> **Cuidado:** `AZURE_MOCK=true` permite entrar sin contraseña. En producción debe ser `false`.

Las claves push se generan una sola vez con `php artisan webpush:keys`. En Windows hay que definir antes la variable de entorno `OPENSSL_CONF` apuntando al `openssl.cnf` de PHP (carpeta `extras/ssl`).

## Despliegue

```bash
composer install --no-dev
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
php artisan db:seed --class=SystemSettingSeeder --force
php artisan db:seed --class=CatalogSeeder --force
npm ci
npm run build
php artisan config:cache
```

El primer usuario administrador se crea con `AdminUserSeeder` (correo fijo en el seeder: ajustarlo antes). Los datos históricos de Excel se cargan en **Administración → Carga inicial**.

La cámara, la ubicación, la instalación como app y las notificaciones push requieren HTTPS.

## Tareas programadas

Un solo cron cada minuto:

```cron
* * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

Ejecuta los indicadores, las alertas, la cola (correos y push) y el respaldo diario.

## Respaldos

`php artisan backup:run` copia la base SQLite (conserva 14 copias) y los archivos privados en `storage/app/backups`. Hay que copiar esa carpeta fuera del servidor.

## Documentación

- [Contexto general](.agents/rules/Documentation/00-README-contexto.md)
- [Base de datos](.agents/rules/Documentation/01-base-de-datos-laravel.md)
- [Flujos](.agents/rules/Documentation/flujos/)
- [Inicio de sesión con Microsoft 365](.agents/rules/02_Integracion_sso_m365_functional_spec.md)
