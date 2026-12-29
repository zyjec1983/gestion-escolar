# Gestión Escolar

Sistema de gestión académica para instituciones educativas, construido con **Laravel 12**, **Blade** y **SQLite/MySQL**, con portales por rol.

## Estado, sprints y credenciales de prueba

**Fuente única de verdad:** [`DOCUMENTACION_UNIFICADA.txt`](DOCUMENTACION_UNIFICADA.txt).
Contiene el estado por módulo con las etiquetas `iniciado`, `en proceso`, `terminado` y `testeado para produccion`, los sprints ejecutados, las reglas de permisos vigentes, los pendientes priorizados y las credenciales mínimas de prueba (2 alumnos por paralelo y docentes registrados). No mantener archivos paralelos con esa información.

## Arquitectura

- **Autenticación y roles**: middleware `auth` + `role:<ROLE>` agrupado por portal en `routes/web.php`.
- **Dominio**:
  - `Alumno` → `Matriculas` → `ClaseDocente` (curso / paralelo / materia / docente)
  - `Agenda` (belongsToMany con `Alumno` vía `agenda_alumnos`, con `entregada_en`)
  - `Foro`, `Material` (con `ArchivoAdjunto` morph), mensajes entre usuarios.
  - Helpers de dominio en el modelo `Agenda`: `estaEntregadaPor(Alumno)` y `marcarEntregada(Alumno)`.
- **Vistas**: Blade por portal (`resources/views/{docente,estudiante,representante,admin,...}`).
- **Base de datos**: SQLite (`database/database.sqlite`) con migraciones versionadas.

## Requisitos

- PHP 8.2+
- Composer
- Laravel 12
- SQLite habilitado

## Instalación

```bash
composer install
cp .env.example .env        # configurar APP_NAME y credenciales
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Visita `http://127.0.0.1:8000` e inicia sesión con un usuario de cada rol para ver los portales.

## Portabilidad (Windows / macOS / Linux / producción)

El proyecto no depende de rutas de Windows ni de un enlace simbólico existente.
Al mover la carpeta a otro equipo:

1. **Reinstala dependencias en el sistema destino** (no copies `vendor/` ni
   `node_modules/`, contienen binarios propios de cada sistema operativo):

   ```bash
   composer install
   npm install && npm run build
   ```

   `composer install` crea automáticamente `public/storage` como enlace
   **relativo** mediante `scripts/ensure-storage-link.php`. Si no se puede
   crear (Windows sin modo desarrollador o sin permisos), no es fatal: Laravel
   sirve `/storage/...` desde `storage/app/public` con
   `App\Http\Controllers\StoragePublicController`.

2. **Configura `.env`** en el destino (`.env` no se versiona):
   `APP_URL` con el dominio/puerto real, `APP_ENV=production`,
   `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` si usa HTTPS. Las URLs de
   archivos son relativas (`/storage/...`), por lo que funcionan igual en
   `127.0.0.1`, `localhost`, una IP de la red o un dominio de producción.

3. **Permisos en Linux/macOS** (si sirves con Apache/Nginx en vez de
   `php artisan serve`, reemplaza `www-data` por el usuario de tu servidor):

   ```bash
   sudo chown -R www-data:www-data storage bootstrap/cache database
   sudo chmod -R ug+rwX storage bootstrap/cache database
   ```

4. **Servidor web**: con Apache activa `mod_rewrite` y `AllowOverride All`
   (viene `public/.htaccess`). Con Nginx redirige todas las peticiones a
   `public/index.php` salvo los archivos existentes.

5. **Base de datos y colas**: `php artisan key:generate` y
   `php artisan migrate --seed`. Si `QUEUE_CONNECTION=database`, deja un
   proceso `php artisan queue:work --tries=1` activo en producción (`composer
   dev` solo lo lanza en desarrollo).

6. **Verificación rápida**: `php artisan test` y abrir
   `http://<host>/comunidad`; las fotos deben cargarse con enlace o sin él.

## Licencia

Proyecto privado de gestión escolar.
