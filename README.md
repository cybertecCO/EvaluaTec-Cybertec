# Evalúame Cybertec (EVALUA-TEC)

Plataforma web de capacitación y evaluación para Cybertec SAS. Permite que trabajadores de empresas clientes vean videos de capacitación (canal de YouTube de Cybertec SAS), presenten evaluaciones asociadas y reciban un diploma en PDF por correo cuando aprueban.

Ver:

- [`docs/ARQUITECTURA.md`](docs/ARQUITECTURA.md) — resumen, decisiones, riesgos, stack, flujos, fases, criterios de aceptación y plan de pruebas.
- [`docs/MODELO-DE-DATOS.md`](docs/MODELO-DE-DATOS.md) — entidades, relaciones e índices.
- [`DEPLOY-PLESK.md`](DEPLOY-PLESK.md) — procedimiento completo de despliegue en hosting Plesk, checklist posterior al despliegue e impacto de restricciones típicas de Plesk (sin SSH, sin Composer en servidor, etc.).

## Estado

**Las 9 fases del plan están completas** (ver `docs/ARQUITECTURA.md` para el detalle de cada una). Base de Laravel escrita a mano (no se pudo correr `composer create-project` ni Composer en general en el entorno donde se generó el código: Packagist está bloqueado ahí) — por eso **nada de este código se ha ejecutado todavía**: antes de considerar cualquier fase "lista" hay que correr `composer install`, las migraciones y `php artisan test` en un entorno con acceso normal a internet, y corregir lo que aparezca.

- **Fase 1 — Núcleo y empresas**: administradores/roles/permisos, gestión de empresas con aislamiento por rol y auditoría básica.
- **Fase 2 — Participantes**: CRUD de participantes, historial de cambios, importación masiva desde Excel/CSV con vista previa, detección de duplicados y de empresa por NIT, plantilla descargable.
- **Fase 3 — Autenticación de participantes**: portal público en `/`, búsqueda con resultados enmascarados y limitados, código de un solo uso (OTP) por correo con expiración, límite de reenvíos e intentos, bloqueo temporal, guard `participante` independiente del panel administrativo, y la opción "no tengo acceso a este correo" que crea una solicitud para el administrador.
- **Fase 4 — Capacitaciones y videos**: CRUD de capacitaciones (solo administrador general), videos de YouTube con orden y % mínimo de reproducción, asignación a empresas, y el panel del participante con reproductor (IFrame Player API), registro de progreso y confirmación explícita antes de habilitar la evaluación.
- **Fase 5 — Evaluaciones y banco de preguntas**: bancos de preguntas con preguntas de selección única/múltiple/verdadero-falso y sus opciones, validación de que cada pregunta tenga la cantidad correcta de opciones marcadas como correctas, configuración de evaluaciones (preguntas mostradas por intento, % de aprobación, intentos máximos, tiempo límite, orden aleatorio de preguntas/opciones, qué se muestra al finalizar), asignación N:N a empresas con sobreescritura particular de % de aprobación/intentos/fechas/instrucciones, y asignación directa a un participante puntual o segmentada por área/cargo/dependencia. No se puede publicar una evaluación si el banco no tiene preguntas activas suficientes.
- **Fase 6 — Motor de intentos y calificación**: al iniciar un intento se seleccionan y "congelan" las preguntas y opciones (con orden aleatorio si la evaluación lo pide) para que editar o archivar una pregunta después nunca altere un resultado ya calculado; el participante responde pregunta por pregunta (guardado inmediato vía AJAX), puede tener un tiempo límite con entrega automática al agotarse, y al entregar se califica de inmediato ponderando por el valor de cada pregunta, respetando el % de aprobación y los intentos máximos particulares de su empresa (Fase 5). El panel del participante muestra sus evaluaciones disponibles, intentos usados y resultado.
- **Fase 7 — Diplomas y correo**: plantillas de diploma configurables por HTML con marcadores de texto (globales de Cybertec, o propias de una empresa/evaluación), generación del PDF con Dompdf (pura PHP, sin Chromium) al disco privado, código único y token de verificación pública sin autenticación, descarga del PDF por el propio participante, y envío por correo (diploma si aprueba, aviso simple si no) encolado vía el driver de cola `database` — nunca de forma síncrona en la petición HTTP del participante. Todo intento de envío queda registrado en `historial_correos` con reintentos.
- **Fase 8 — Informes y exportación**: módulo de informes filtrable principalmente por empresa (bloqueado a la propia para un administrador de empresa, aunque manipule el filtro), además de evaluación, capacitación, estado (aprobado/no aprobado) y rango de fechas; indicadores agregados (intentos, aprobados, % promedio, participantes únicos), detalle paginado, y exportación por lotes en Excel, CSV y PDF, más un ZIP con los diplomas ya generados de los resultados filtrados. Todo con librerías PHP puras (PhpSpreadsheet, Dompdf, ZipArchive), sin depender de herramientas externas.
- **Fase 9 — Hardening y despliegue**: cabeceras de seguridad de defensa en profundidad (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Strict-Transport-Security` en HTTPS), middleware que cierra de inmediato la sesión de un administrador o participante desactivado (o cuya empresa fue desactivada) aunque ya estuviera autenticado, revisión de lo que ya existía desde fases anteriores (CSRF, protección contra fuerza bruta en login, validación de archivos subidos, cookies de sesión seguras), un seeder de datos de demostración opcional (`DemostracionSeeder`, no se corre en producción) para probar el flujo completo sin datos reales, y el procedimiento de despliegue en Plesk terminado en `DEPLOY-PLESK.md`.
- **Perfiles administrativos por empresa (posterior a la Fase 9)**: el panel pasó de 2 a 3 perfiles asignables por rol — **general** (súper admin de Cybertec, sin cambios), **empresa** (súper admin de su propia empresa: crea/edita/desactiva participantes y usuarios de su empresa) y **supervisor**, nuevo, de solo lectura (consulta participantes, capacitaciones/evaluaciones asignadas e informes/resultados de su empresa, sin poder crear ni modificar nada). Se agregó la gestión de usuarios administrativos (`admin/administradores`, antes inexistente): el general puede crear cualquier perfil en cualquier empresa; un súper admin de empresa solo puede crear/editar usuarios de rol empresa o supervisor dentro de su propia empresa (nunca general, nunca de otra empresa, reforzado en `AdministradorPolicy` y `AdministradorController`, no solo en el formulario). El tercer perfil de negocio — el trabajador que solo ve los cursos disponibles para él — es el Participante del portal OTP ya existente desde la Fase 3, no un rol nuevo de este panel.

## Vista previa con Docker

Requiere Docker Desktop. Levanta la app (PHP 8.4 + Apache), MySQL 8 y un worker de la cola:

```bash
docker compose up -d --build     # primera vez (o tras cambiar código PHP/vistas)
docker compose up -d             # siguientes veces
docker compose logs -f app       # ver el log
docker compose down              # detener (conserva datos)
docker compose down -v           # detener y BORRAR base de datos y archivos subidos
```

Abre <http://localhost:8080>. La configuración local está en `.env.docker` (no se usa en producción). Accesos de prueba:

| Perfil | Dónde | Usuario | Contraseña |
|---|---|---|---|
| Administrador general | `/admin/login` | `admin@cybertec.com.co` | `Admin12345` |
| Súper admin de empresa | `/admin/login` | `admin.empresademo@empresademo.com` | `demo12345` |
| Supervisor | `/admin/login` | `supervisor.empresademo@empresademo.com` | `demo12345` |
| Participante | `/` | `1000000000` | `demo12345` |

Los correos no se envían: quedan en el log (`MAIL_MAILER=log`).

## Puesta en marcha local

```bash
composer install
cp .env.example .env
php artisan key:generate

# Base de datos local rápida con SQLite (para MySQL/MariaDB usar las
# variables DB_* del .env, ver docs/ARQUITECTURA.md)
touch database/database.sqlite
# y en .env: DB_CONNECTION=sqlite ; DB_DATABASE=<ruta absoluta a database/database.sqlite>

php artisan migrate --seed
php artisan serve
```

El seeder crea el primer administrador general. Si no defines `ADMIN_INICIAL_EMAIL`/`ADMIN_INICIAL_PASSWORD` en `.env`, se genera una contraseña aleatoria que se imprime una sola vez en la consola — cámbiala de inmediato.

Para probar el flujo completo (capacitación → video → evaluación → diploma) sin cargar datos reales, corre además:

```bash
php artisan db:seed --class=DemostracionSeeder
```

Esto crea una empresa, capacitación, video, banco de preguntas, evaluación publicada y un participante de ejemplo (documento CC 1000000000) que puedes buscar desde el portal público en `/`, además de un usuario de cada uno de los otros dos perfiles de esa empresa para probar el aislamiento entre ellos: `admin.empresademo@empresademo.com` (súper admin de la empresa) y `supervisor.empresademo@empresademo.com` (solo lectura), ambos con la contraseña `demo12345`. **No lo corras en producción.**

Como el código se escribió sin poder ejecutarlo (Composer bloqueado en el entorno de generación), revisa el resultado de `composer install` y de las pruebas (`php artisan test`) antes de dar por buena esta fase — ninguna línea de este proyecto ha corrido todavía en un entorno real.

La pantalla de administración de preguntas usa Alpine.js (vía CDN, igual que Tailwind) para el formulario dinámico de opciones; se compilará localmente junto con Tailwind antes de producción (ver `docs/ARQUITECTURA.md`).
