# Despliegue en Plesk — EVALUA-TEC

Procedimiento concreto para desplegar EVALUA-TEC en un hosting compartido con Plesk, sin acceso root, sin Docker, sin procesos permanentes y sin depender de Redis.

## 1. Información a verificar en el Plesk real antes de empezar

- **PHP 8.2 o superior**, con las extensiones: `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` (miniaturas de capacitación e imágenes de fondo de diploma), `zip` (exportación de informes).
- **MySQL/MariaDB** con un usuario dedicado (no el usuario root de la base de datos) con privilegios solo sobre la base de EVALUA-TEC.
- **Límites de PHP** (`php.ini` del dominio en Plesk → "Configuración de PHP"):
  - `upload_max_filesize` — **mínimo 10M**. El valor por defecto de muchos hostings (2M) es insuficiente: una foto de fondo para una plantilla de diploma o una miniatura de capacitación real suele pesar más de 2MB, y con el límite por defecto el archivo se descarta en silencio antes de llegar a Laravel (el formulario falla sin explicación clara).
  - `upload_max_filesize` recomendado: **25M** (cada material admite hasta 20 MB).
  - `post_max_size` — **200M**. Al crear o editar una capacitación, los datos, la miniatura y VARIOS videos y materiales se guardan en un solo envío; este valor es lo máximo que pueden sumar los archivos de un mismo guardado (el formulario lo lee y avisa antes de enviar si se pasa).
  - `max_file_uploads` — **30** (hasta 20 materiales + la miniatura en un mismo guardado).
  - `memory_limit` — **mínimo 256M** (Dompdf incrusta la imagen de fondo del diploma como base64 en el HTML antes de generar el PDF; con 128M puede agotarse la memoria).
  - `max_execution_time` — al menos 60 segundos (generación de PDF + envío de correo).
- **Tareas programadas (cron)** disponibles en el panel de Plesk — imprescindible: sin cron, los diplomas y correos de resultado quedan encolados sin procesarse jamás (ver sección 2, paso 13).
- **SSH y Composer en el servidor**, si el plan de hosting los ofrece (simplifica el despliegue). Si no los ofrece, se sube `vendor/` ya generado localmente (ver paso 4).
- **Certificado SSL** (Let's Encrypt gestionado por Plesk es suficiente).

**Sobre el correo**: todos los correos de la plataforma (diplomas y avisos de resultado) salen de **una sola cuenta**, la de EVALUA-TEC: `evalua-tec@cybertec.com.co`, sin importar la empresa del participante. Se configura con las variables `MAIL_*` del `.env` del servidor (host `mail.cybertec.com.co`, puerto 465 con `MAIL_SCHEME=smtps`, usuario y remitente `evalua-tec@cybertec.com.co`, y su contraseña en `MAIL_PASSWORD`). Si `MAIL_HOST` queda vacío, no sale ningún correo: quedan como "fallido" en el historial y el Dashboard lo avisa, pero el resultado y el diploma del participante no se pierden.

## 2. Procedimiento de instalación

1. **Crear el dominio o subdominio** en Plesk (`evaluatec.cybertec.com.co`), con el *document root* apuntando a la carpeta `public/` del proyecto — nunca a la raíz del repositorio.
2. **Crear la base de datos** MySQL/MariaDB y el usuario dedicado.
3. **Seleccionar PHP 8.2+** en la configuración del dominio y ajustar los límites de la sección 1 ("Configuración de PHP" por dominio en Plesk).
4. **Subir el proyecto**: con Git deploy de Plesk, o por SFTP/administrador de archivos subiendo el proyecto completo **incluyendo `vendor/` ya generado** (correr `composer install --no-dev --optimize-autoloader` en tu máquina, o en el servidor si hay SSH+Composer).
5. **Configurar variables de entorno**: copiar `.env.example` a `.env` y completar, como mínimo:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://evaluatec.cybertec.com.co`
   - `APP_KEY` — generar con `php artisan key:generate` si el `.env` subido no trae uno ya (el paquete de despliegue preparado localmente ya incluye uno único generado para este despliegue; no lo reutilices en más de un dominio).
   - Credenciales de base de datos (`DB_*`).
   - `SESSION_SECURE_COOKIE=true` (obligatorio detrás de HTTPS).
   - `QUEUE_CONNECTION=database` y `CACHE_STORE=database` (no se requiere Redis).
   - `ADMIN_INICIAL_EMAIL` y, opcionalmente, `ADMIN_INICIAL_PASSWORD` (ver paso 8; si se deja vacía, el seeder genera una contraseña aleatoria y la muestra una sola vez en consola).
6. **Verificar el *document root***: debe apuntar a `public/`. Confirmar que `https://tu-dominio/../.env` y `https://tu-dominio/../app` no son accesibles desde el navegador.
7. **Ejecutar migraciones y seeders base**:
   ```
   php artisan migrate --force
   php artisan db:seed --force
   ```
   Esto corre `RolPermisoSeeder` (crea los 3 roles: general/empresa/supervisor — **sin esto el selector de "Perfil" al crear un usuario aparece vacío o incompleto**) y `AdministradorInicialSeeder` (ver `database/seeders/DatabaseSeeder.php`). Los seeders de datos de ejemplo (`DatosFicticiosSeeder`, `DemostracionSeeder`, `PlantillaDiplomaSeeder`) **no** se incluyen aquí a propósito — son solo para un ambiente de prueba, nunca para producción.
8. **Anotar el administrador inicial**: `AdministradorInicialSeeder` solo crea uno si no existe ningún administrador todavía. Revisar la salida de consola del paso anterior — si no se definió `ADMIN_INICIAL_PASSWORD` en `.env`, ahí aparece la contraseña generada (una sola vez). Iniciar sesión de inmediato y cambiarla, luego borrar `ADMIN_INICIAL_EMAIL`/`ADMIN_INICIAL_PASSWORD` del `.env` de producción.
9. **Configurar la cuenta de envío y crear la primera empresa**: en el `.env` del servidor, completar `MAIL_PASSWORD` de `evalua-tec@cybertec.com.co` (el resto de `MAIL_*` ya viene listo). Después, desde el panel del administrador general, crear la empresa. Sin la contraseña, los diplomas y correos de resultado quedan marcados como "fallido" en el historial (no se pierde el resultado del participante, solo no se envía el correo — ver paso 15).
10. **Crear al menos una plantilla de diploma activa** (global o de la empresa, en **Plantillas de diploma**): subir una imagen de fondo y ubicar los campos (nombre, evaluación, porcentaje, código único, etc.). Sin ninguna plantilla activa configurada, la generación del diploma falla (de forma controlada: el resultado del participante se guarda igual, el diploma queda pendiente).
11. **Permisos de archivos**: el usuario del proceso PHP del dominio necesita escritura sobre `storage/` y `bootstrap/cache/` (típicamente `chmod -R 775`, que Plesk ya asigna al crear el dominio). `storage/app/private/diplomas` y `storage/app/private/materiales` (discos `privado`/`materiales`) nunca deben tener symlink público ni quedar dentro de `public/` — el proyecto los sirve mediante rutas propias controladas, nunca por URL directa (no hace falta correr `php artisan storage:link`; de hecho, no se debe).
12. **Activar SSL**: emitir certificado Let's Encrypt desde Plesk y activar "Redirigir siempre HTTP a HTTPS". Confirmar que `APP_URL` en `.env` usa `https://`.
13. **Configurar la tarea cron** en Plesk → Dominio → Tareas programadas, cada minuto:
    ```
    * * * * * /usr/bin/php /var/www/vhosts/tu-dominio/evalua-tec/artisan schedule:run >> /dev/null 2>&1
    ```
    (ajustar la ruta al PHP-CLI y al proyecto según lo que muestre el panel de Plesk). `schedule:run` dispara internamente `queue:work --stop-when-empty` (programado en `routes/console.php`), que procesa en ráfagas lo que haya en la tabla `jobs` (diplomas, correos de resultado) y cierra el proceso al vaciarla — nunca queda un worker permanente corriendo. **Esta tarea cron es un requisito real, no opcional**: sin ella, ningún diploma ni correo de resultado se procesa jamás, aunque el resto de la aplicación funcione con normalidad.
14. **Compilar/optimizar para producción**:
    ```
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    ```
15. **Probar el flujo completo de punta a punta**: crear un participante de prueba (con un correo real al que tengas acceso), asignarle una capacitación con un material obligatorio y una evaluación ligada, verificar que no puede presentarla sin antes ver el material, aprobarla, y confirmar que el diploma se genera y el correo llega desde `evalua-tec@cybertec.com.co`.
16. **Configurar copias de seguridad** con el backup manager de Plesk (base de datos + carpeta `storage/`), con una periodicidad definida (diaria recomendada). Los diplomas en PDF **no** se guardan en el servidor: se generan al momento y se envían por correo, así que no ocupan disco.

## 3. Procedimiento de actualización (despliegues posteriores)

1. Subir el código nuevo (Git deploy o SFTP) sin sobrescribir `.env` ni `storage/`.
2. `composer install --no-dev --optimize-autoloader` (si hay Composer en servidor).
3. `php artisan migrate --force`.
   - **Actualización "diplomas solo por correo"** (migración `2025_01_21_000001_diplomas_solo_por_correo`): al correrla se **borran los PDF de diplomas ya guardados** en `storage/app/private/` y los diplomas pasan a generarse al momento y enviarse por correo. Los códigos y la verificación (QR) siguen funcionando. Requiere la librería nueva `chillerlan/php-qrcode` (ya está en `composer.json`/`composer.lock`): correr `composer install` o subir el `vendor/` actualizado.
   - La carpeta `storage/fonts/` debe existir y tener permisos de escritura: el generador de PDF guarda ahí los datos de la tipografía de los diplomas (Open Sans, incluida en `public/assets/fonts/diploma/`; la app crea la carpeta sola si tiene permisos sobre `storage/`).
4. `php artisan optimize:clear` seguido de `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
5. Confirmar que la tarea cron sigue apuntando a la ruta correcta si el despliegue cambió la carpeta del proyecto.

## 4. Checklist posterior al despliegue

- [ ] El sitio carga por HTTPS sin advertencias de certificado.
- [ ] El *document root* apunta a `public/` (no se puede navegar a `app/` ni `.env` desde el navegador).
- [ ] Login de administrador funciona y el administrador inicial pudo cambiar su contraseña.
- [ ] El selector de "Perfil" al crear un usuario administrativo muestra los 3 roles (Super Admin, Administrador, Usuario avanzado) — confirma que `RolPermisoSeeder` corrió.
- [ ] La cuenta `evalua-tec@cybertec.com.co` está configurada en el `.env` (`MAIL_PASSWORD` incluida) y un correo de prueba (diploma o resultado) realmente llega.
- [ ] Hay al menos una plantilla de diploma activa (global o de alguna empresa).
- [ ] Un video de YouTube reproduce embebido sin errores de consola.
- [ ] Un participante no puede presentar una evaluación ligada a una capacitación sin antes ver sus videos y materiales obligatorios (recibe un mensaje claro, no un error genérico).
- [ ] Un intento de evaluación completo genera resultado y, si aprueba, un diploma descargable — y esto sigue funcionando aunque **no** haya ninguna plantilla/SMTP configurado (el resultado del participante nunca debe perderse por eso).
- [ ] El cron está corriendo (revisar en Plesk el historial de la tarea programada, o `storage/logs/laravel-*.log`; también se puede confirmar que la tabla `jobs` no acumula filas indefinidamente).
- [ ] Los diplomas no son accesibles por URL directa sin el token correspondiente (`/diplomas/verificar/{token}`); la verificación pública por código único (`/diplomas/verificar`) funciona para un código válido y muestra un mensaje claro para uno inválido.
- [ ] Un usuario administrador de una empresa no puede ver datos de otra empresa cambiando IDs manualmente.
- [ ] Una cuenta desactivada (administrador o participante) es expulsada de inmediato aunque tuviera sesión abierta.
- [ ] Las copias de seguridad automáticas están configuradas y se probó una restauración.
- [ ] El módulo de informes filtra correctamente por empresa y las exportaciones (Excel, CSV, ZIP de diplomas) descargan sin error.
- [ ] `APP_DEBUG=false` en producción (nunca mostrar stack traces a usuarios finales).
- [ ] Los mensajes de validación aparecen en español legible (no texto crudo tipo `validation.required`) — confirma que la carpeta `lang/` se subió completa.
- [ ] `ADMIN_INICIAL_EMAIL` / `ADMIN_INICIAL_PASSWORD` fueron removidos del `.env` de producción tras crear el administrador inicial.

## 5. Impacto de restricciones típicas de Plesk

| Si falta... | Qué se ve afectado |
|---|---|
| SSH | Se despliega por Git deploy o subida de archivos; Composer se corre localmente y se sube `vendor/` ya generado |
| Composer en servidor | Se sube `vendor/` ya generado localmente |
| Cron jobs | Sin cron no hay procesamiento de la cola: los diplomas y correos de resultado quedarían encolados sin enviarse jamás. Es un requisito real, no opcional |
| Redis | Sin impacto funcional; `QUEUE_CONNECTION=database` y `CACHE_STORE=database` no dependen de él |
| Node.js en servidor | Sin impacto; el proyecto no tiene paso de build (Tailwind se carga por CDN — ver nota en `resources/views/partials/head-assets.blade.php`), así que no hay ningún `public/build` que compilar ni subir |

## 6. Pendiente conocido (no bloquea el despliegue)

- **Tailwind por CDN**: las vistas cargan Tailwind desde `cdn.tailwindcss.com` en vez de un CSS compilado localmente. Funciona en producción tal cual, pero depende de que ese CDN esté disponible y añade una petición externa a cada carga de página. Migrar a un build local con Vite es una mejora pendiente, no un requisito para salir a producción.
- **Base de datos de desarrollo con SQLite**: todo el desarrollo y las pruebas automatizadas de este proyecto corrieron sobre SQLite; la primera vez que se despliegue sobre MySQL/MariaDB real, vale la pena correr el flujo de prueba completo (paso 15 de la sección 2) una vez más ya en ese motor antes de considerar el despliegue definitivo.

*Este procedimiento no asume acceso root, Docker ni procesos permanentes en ningún punto.*
