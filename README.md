<div align="center">

<img src="docs/banner.svg" alt="EVALUA-TEC — Capacitación, evaluación y diplomas verificables" width="100%">

<br>

**Plataforma de capacitación y evaluación de [Cybertec SAS](https://www.cybertec.com.co).**<br>
Los trabajadores de las empresas clientes ven sus capacitaciones, presentan evaluaciones<br>
y reciben por correo un **diploma con código QR verificable** cuando aprueban.

<br>

![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-listo-2496ED?style=for-the-badge&logo=docker&logoColor=white)
![Plesk](https://img.shields.io/badge/Despliegue-Plesk-52BBE6?style=for-the-badge&logo=plesk&logoColor=white)

[**Características**](#-características) ·
[**Capturas**](#-capturas) ·
[**Cómo funciona**](#-cómo-funciona) ·
[**Inicio rápido**](#-inicio-rápido-con-docker) ·
[**Despliegue**](#-despliegue-en-plesk)

<br>

<img src="docs/capturas/login-participante.jpg" alt="Portal de ingreso del participante" width="92%">

</div>

<br>

## ✨ Características

<table>
<tr>
<td width="50%" valign="top">

### 🎓 Para el participante
- Ingreso con su **documento** (la primera vez, la contraseña es el mismo documento).
- Panel con su avance, capacitaciones, evaluaciones y diplomas.
- **Videos de YouTube que no se pueden adelantar**: solo reproducir y pausar; el avance se valida contra el tiempo real.
- Materiales descargables (PDF, PowerPoint, imágenes) con vista previa.
- Evaluaciones con guardado instantáneo, cronómetro y **plazo por persona** (minutos, horas o días desde que empieza).
- Diploma **directo al correo** al aprobar, con botón para pedir que se lo reenvíen.

</td>
<td width="50%" valign="top">

### 🛠️ Para el administrador
- **Dashboard** con alertas (“Requiere atención”) y embudo de participantes.
- Empresas, **áreas** y participantes, con **importación masiva desde Excel** y plantilla guiada.
- Capacitaciones con varios videos y materiales en **un solo guardado**.
- Bancos de preguntas (única, múltiple, verdadero/falso) e importación desde Excel.
- **Editor visual de diplomas**: imagen de fondo, datos que se arrastran y **QR real** por diploma.
- **Informes** filtrables y exportables a Excel, CSV, PDF y ZIP de diplomas.

</td>
</tr>
<tr>
<td width="50%" valign="top">

### 📜 Diplomas verificables
- PDF en calidad de impresión, con la **forma de la imagen** que se suba (horizontal o vertical).
- Tipografía fija de la marca (Open Sans) y tildes correctas.
- **No se guardan en el servidor**: se generan al momento y viajan adjuntos en el correo.
- Página pública de **verificación** por QR o por código (`EVT-XXXXXXXX`).

</td>
<td width="50%" valign="top">

### 🔒 Seguridad
- 3 perfiles de administrador aislados por empresa (con políticas en el servidor, no solo en pantalla).
- Protección contra fuerza bruta, CSRF y cabeceras de seguridad.
- Preguntas y opciones **congeladas** en cada intento: editar el banco nunca altera un resultado.
- Auditoría de cambios y documento del participante siempre **enmascarado** en lo público.

</td>
</tr>
</table>

<br>

## 📸 Capturas

<table>
<tr>
<td width="50%" align="center"><img src="docs/capturas/panel-participante.jpg" alt="Panel del participante"><br><sub><b>Panel del participante</b> — avance, capacitaciones y diplomas</sub></td>
<td width="50%" align="center"><img src="docs/capturas/dashboard-admin.jpg" alt="Dashboard administrativo"><br><sub><b>Dashboard</b> — alertas, indicadores y embudo de participantes</sub></td>
</tr>
<tr>
<td width="50%" align="center"><img src="docs/capturas/capacitaciones.jpg" alt="Capacitaciones del participante"><br><sub><b>Mis capacitaciones</b> — progreso de cada curso</sub></td>
<td width="50%" align="center"><img src="docs/capturas/mis-diplomas.jpg" alt="Mis diplomas"><br><sub><b>Mis diplomas</b> — código, reenvío al correo y verificación</sub></td>
</tr>
<tr>
<td width="50%" align="center"><img src="docs/capturas/verificacion.jpg" alt="Verificación pública de un diploma"><br><sub><b>Verificación pública</b> — lo que abre el QR del diploma</sub></td>
<td width="50%" align="center"><img src="docs/capturas/correo-diploma.jpg" alt="Correo con el diploma adjunto" width="78%"><br><sub><b>Correo de aprobación</b> — con el diploma en PDF adjunto</sub></td>
</tr>
<tr>
<td colspan="2" align="center"><img src="docs/capturas/login-admin.jpg" alt="Ingreso al panel administrativo" width="70%"><br><sub><b>Panel administrativo</b> — ingreso</sub></td>
</tr>
</table>

<br>

## 🧭 Cómo funciona

```mermaid
flowchart LR
    A["👤 Participante<br/>de un área"] --> B["🎬 Capacitación<br/>videos + materiales"]
    B --> C["📝 Evaluación<br/>intentos y plazo"]
    C --> D{"¿Aprobó?"}
    D -- Sí --> E["📧 Diploma PDF<br/>por correo"]
    E --> F["🔍 Verificación<br/>por QR o código"]
    D -- No --> G["🔁 Aviso en la página<br/>y por correo"]
    G -->|si le quedan intentos| C
```

- Las capacitaciones se asignan **por área**: un participante ve las capacitaciones **publicadas** del área (o áreas) a la que pertenece.
- La evaluación se habilita cuando el participante termina el contenido **obligatorio** de la capacitación.
- Todos los correos salen de una sola cuenta: **evalua-tec@cybertec.com.co**.

### 👥 Perfiles

| Perfil | Qué puede hacer |
|---|---|
| 🛡️ **Super Admin** (Cybertec) | Todo, en todas las empresas. No pertenece a ninguna empresa. |
| 🏢 **Administrador** de empresa | Gestiona participantes, usuarios y contenido de **su** empresa. |
| 👁️ **Usuario avanzado** | Solo consulta: participantes, contenido e informes de su empresa. |
| 🎓 **Participante** | Ve sus capacitaciones, presenta evaluaciones y recibe sus diplomas. |

<br>

## 🚀 Inicio rápido con Docker

> Requiere **Docker Desktop**. Levanta la app (PHP 8.4 + Apache), MySQL 8, el procesador de la cola de correos y **Mailpit** (buzón de pruebas).

```bash
docker compose up -d --build     # primera vez (o tras cambiar dependencias)
docker compose up -d             # siguientes veces
docker compose logs -f app       # ver el log
docker compose down              # detener (conserva los datos)
```

| Servicio | Dirección |
|---|---|
| 🌐 Portal del participante | <http://localhost:8080> |
| 🛠️ Panel administrativo | <http://localhost:8080/admin/login> |
| 🔍 Verificación de diplomas | <http://localhost:8080/diplomas/verificar> |
| 📬 Mailpit (correos de prueba) | <http://localhost:8025> |

En local **ningún correo sale a internet**: todos quedan en Mailpit para revisarlos. La configuración local vive en `.env.docker` (no se usa en producción).

<details>
<summary><b>🔑 Accesos de prueba (solo locales)</b></summary>

<br>

| Perfil | Dónde | Usuario | Contraseña |
|---|---|---|---|
| Super Admin | `/admin/login` | `admin@cybertec.com.co` | `Admin12345` |
| Administrador de empresa | `/admin/login` | `admin.empresademo@empresademo.com` | `demo12345` |
| Usuario avanzado | `/admin/login` | `supervisor.empresademo@empresademo.com` | `demo12345` |
| Participante de demostración | `/` | documento `1000000000` | `demo12345` |
| Participantes ficticios | `/` | su documento (ej. `2000000002`) | el mismo documento |

Son datos sembrados por `DemostracionSeeder` y `DatosFicticiosSeeder`. **Nunca los uses en producción.**

</details>

<details>
<summary><b>🧰 Sin Docker (PHP local)</b></summary>

<br>

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Para tener datos de prueba: `php artisan db:seed --class=DemostracionSeeder`. Los correos y diplomas se procesan con la cola: `php artisan queue:work`.

</details>

<br>

## 🗂️ Estructura del proyecto

```text
app/
├── Http/Controllers/
│   ├── Admin/              # panel administrativo
│   └── Participante/       # portal del participante
├── Jobs/                   # envío de diplomas y avisos (cola)
├── Mail/                   # correos
├── Models/
├── Policies/               # quién puede hacer qué
└── Services/               # certificados, importaciones, informes, dashboard…
resources/views/
├── admin/  participante/   # pantallas
├── emails/                 # plantillas de correo
└── diplomas/               # verificación pública
public/assets/              # CSS, JS, fuentes del diploma
database/                   # migraciones y seeders
docs/                       # banner y capturas de este README
```

<br>

## 🌍 Despliegue en Plesk

El procedimiento completo está en **[DEPLOY-PLESK.md](DEPLOY-PLESK.md)**. Lo esencial:

- [ ] Subir el código (con `vendor/`, o correr `composer install --no-dev --optimize-autoloader`).
- [ ] Configurar el `.env` de producción, incluida la contraseña de **evalua-tec@cybertec.com.co** en `MAIL_PASSWORD`.
- [ ] `php artisan migrate --force`.
- [ ] Límites de PHP: `upload_max_filesize = 25M`, `post_max_size = 200M`, `max_file_uploads = 30`.
- [ ] Tarea programada (cron) para la cola de correos.
- [ ] Permisos de escritura en `storage/` y `bootstrap/cache/`.

<br>

## 🧪 Comandos útiles

| Comando | Para qué |
|---|---|
| `php artisan migrate --force` | Aplicar cambios de base de datos |
| `php artisan queue:work --stop-when-empty` | Procesar correos pendientes |
| `php artisan view:clear` | Limpiar vistas compiladas |
| `php artisan route:list` | Ver todas las rutas |

<br>

<div align="center">

<sub>Hecho con 💜 por **Cybertec SAS** · EVALUA-TEC · Software propietario</sub>

</div>
