<?php

use App\Http\Controllers\Admin\AdministradorController;
use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\ParticipanteController;
use App\Http\Controllers\Admin\ParticipanteImportController;
use App\Http\Controllers\Admin\CapacitacionController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Admin\MaterialController;
use App\Http\Controllers\Participante\MaterialController as ParticipanteMaterialController;
use App\Http\Controllers\Admin\BancoPreguntasController;
use App\Http\Controllers\Admin\PreguntaController;
use App\Http\Controllers\Admin\PreguntaImportController;
use App\Http\Controllers\Admin\EvaluacionController;
use App\Http\Controllers\Admin\EvaluacionParticipanteController;
use App\Http\Controllers\Admin\InformesController;
use App\Http\Controllers\Admin\PlantillaDiplomaController;
use App\Http\Controllers\CapacitacionPortadaController;
use App\Http\Controllers\DiplomaVerificacionController;
use App\Http\Controllers\Participante\AuthController as ParticipanteAuthController;
use App\Http\Controllers\Participante\CertificadoController;
use App\Http\Controllers\Participante\CapacitacionController as ParticipanteCapacitacionController;
use App\Http\Controllers\Participante\EvaluacionController as ParticipanteEvaluacionController;
use App\Http\Controllers\Participante\IntentoController;
use App\Http\Controllers\Participante\PanelController;
use App\Http\Controllers\Participante\VideoProgresoController;
use Illuminate\Support\Facades\Route;

// Portal público del participante (guard 'participante', usuario y
// contraseña — ver Participante\AuthController).
// Verificación pública de diplomas, sin autenticarse (ver
// DiplomaVerificacionController): por enlace con token (QR/correo) o
// buscando a mano el código único impreso en el diploma. La ruta de
// búsqueda va primero: "/diplomas/verificar" sin nada más nunca calza con
// "{token}", que exige un segmento no vacío, así que el orden no es
// estrictamente necesario, pero se deja explícito para que quede claro que
// son dos puntos de entrada distintos a la misma vista.
Route::get('/diplomas/verificar', [DiplomaVerificacionController::class, 'buscar'])
    ->name('diplomas.verificar.buscar');
Route::get('/diplomas/verificar/{token}', [DiplomaVerificacionController::class, 'mostrar'])
    ->name('diplomas.verificar');

// Miniatura de portada de una capacitación: imagen decorativa, no sensible,
// servida sin autenticación (ver CapacitacionPortadaController). Sin los
// middlewares de sesión/actividad: una página con varias miniaturas dispara
// una petición de imagen por cada una, y forzar sesión + escritura en BD en
// cada una (en vez de servir un archivo estático) volvía la página notablemente
// lenta, sobre todo bajo el servidor de desarrollo de un solo proceso.
Route::get('/capacitaciones/{capacitacion}/portada', [CapacitacionPortadaController::class, 'mostrar'])
    ->name('capacitaciones.portada')
    ->withoutMiddleware([
        \App\Http\Middleware\RegistrarUltimoAcceso::class,
        \App\Http\Middleware\CerrarSesionPorInactividad::class,
        \App\Http\Middleware\CerrarSesionSiCuentaInactiva::class,
    ]);

Route::middleware(['throttle:20,1', 'guest:participante'])->group(function () {
    Route::get('/', [ParticipanteAuthController::class, 'mostrarFormulario'])->name('inicio');
    Route::post('/login', [ParticipanteAuthController::class, 'iniciarSesion'])->name('participante.login.intento');
});

Route::middleware('auth:participante')->group(function () {
    Route::get('/panel', PanelController::class)->name('participante.panel');
    Route::post('/salir', [ParticipanteAuthController::class, 'cerrarSesion'])->name('participante.salir');

    Route::get('/panel/capacitaciones', [ParticipanteCapacitacionController::class, 'index'])
        ->name('participante.capacitaciones.index');
    Route::get('/panel/capacitaciones/{capacitacion}', [ParticipanteCapacitacionController::class, 'show'])
        ->name('participante.capacitaciones.show');

    Route::post('/panel/videos/{video}/progreso', [VideoProgresoController::class, 'actualizar'])
        ->name('participante.videos.progreso');
    Route::post('/panel/videos/{video}/confirmar', [VideoProgresoController::class, 'confirmar'])
        ->name('participante.videos.confirmar');

    Route::get('/panel/materiales/{material}/ver', [ParticipanteMaterialController::class, 'ver'])
        ->name('participante.materiales.ver');
    Route::get('/panel/materiales/{material}/descargar', [ParticipanteMaterialController::class, 'descargar'])
        ->name('participante.materiales.descargar');

    Route::get('/panel/evaluaciones', [ParticipanteEvaluacionController::class, 'index'])
        ->name('participante.evaluaciones.index');

    Route::get('/panel/evaluaciones/{evaluacion}/iniciar', [IntentoController::class, 'iniciar'])
        ->name('participante.intentos.iniciar');
    Route::get('/panel/intentos/{intento}', [IntentoController::class, 'mostrar'])
        ->name('participante.intentos.mostrar');
    Route::post('/panel/intentos/{intento}/preguntas/{intentoPregunta}/responder', [IntentoController::class, 'responder'])
        ->name('participante.intentos.responder');
    Route::post('/panel/intentos/{intento}/entregar', [IntentoController::class, 'entregar'])
        ->name('participante.intentos.entregar');
    Route::get('/panel/intentos/{intento}/resultado', [IntentoController::class, 'resultado'])
        ->name('participante.intentos.resultado');

    Route::get('/panel/diplomas', [CertificadoController::class, 'index'])
        ->name('participante.certificados.index');
    Route::get('/panel/certificados/{certificado}/descargar', [CertificadoController::class, 'descargar'])
        ->name('participante.certificados.descargar');
    Route::get('/panel/certificados/{certificado}/previsualizar', [CertificadoController::class, 'previsualizar'])
        ->name('participante.certificados.previsualizar');
});

Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'mostrarFormulario'])->name('login');
        Route::post('login', [AuthController::class, 'iniciarSesion'])->name('login.intento');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'cerrarSesion'])->name('logout');

        Route::get('dashboard', DashboardController::class)->name('dashboard');

        // Gestión de empresas: solo el administrador general puede crear,
        // editar, archivar, desactivar o eliminar (ver EmpresaPolicy). Un
        // administrador de empresa solo puede consultar la suya (acción
        // "show"). destroy() queda fuera del resource (igual que archivar/
        // alternar-estado) para poder exigirle aquí también el middleware
        // admin.general, no solo la policy.
        Route::resource('empresas', EmpresaController::class)
            ->except(['destroy'])
            ->names('empresas');

        // Configuración SMTP propia de la empresa: a diferencia del resto
        // del resource, también la puede gestionar el Administrador de esa
        // empresa (no solo el general), ver EmpresaPolicy::gestionarCorreo().
        Route::get('empresas/{empresa}/correo', [EmpresaController::class, 'editarCorreo'])
            ->name('empresas.correo.edit');
        Route::put('empresas/{empresa}/correo', [EmpresaController::class, 'actualizarCorreo'])
            ->name('empresas.correo.update');

        Route::delete('empresas/{empresa}', [EmpresaController::class, 'destroy'])
            ->name('empresas.destroy')
            ->middleware('admin.general');

        Route::patch('empresas/{empresa}/archivar', [EmpresaController::class, 'archivar'])
            ->name('empresas.archivar')
            ->middleware('admin.general');

        Route::patch('empresas/{empresa}/alternar-estado', [EmpresaController::class, 'alternarEstado'])
            ->name('empresas.alternar-estado')
            ->middleware('admin.general');

        // Usuarios administrativos (los tres perfiles: general, empresa y
        // supervisor). El general gestiona cualquiera; un súper
        // administrador de empresa solo gestiona los de su propia empresa
        // con rol empresa/supervisor (ver AdministradorPolicy y
        // AdministradorController). Un supervisor no tiene acceso aquí.
        // parameters() explícito: Str::singular('administradores') da
        // "administradore" (falta la "r"), lo que rompía en silencio el
        // binding de ruta en edit/update (ver el mismo problema, ya
        // corregido, en el resource de evaluaciones más abajo).
        Route::resource('administradores', AdministradorController::class)
            ->parameters(['administradores' => 'administrador'])
            ->except(['show', 'destroy'])
            ->names('administradores');

        Route::patch('administradores/{administrador}/alternar-estado', [AdministradorController::class, 'alternarEstado'])
            ->name('administradores.alternar-estado');

        // Participantes: el propio controlador restringe por empresa a un
        // administrador de empresa (ver ParticipanteController y
        // ParticipantePolicy).
        Route::resource('participantes', ParticipanteController::class)
            ->except(['show', 'destroy'])
            ->names('participantes');

        Route::patch('participantes/{participante}/alternar-estado', [ParticipanteController::class, 'alternarEstado'])
            ->name('participantes.alternar-estado');

        // Áreas: catálogo propio de cada empresa (ver AreaController y
        // AreaPolicy) — mismo criterio de aislamiento que participantes.
        Route::resource('areas', AreaController::class)
            ->except(['show'])
            ->names('areas');

        Route::patch('areas/{area}/alternar-estado', [AreaController::class, 'alternarEstado'])
            ->name('areas.alternar-estado');

        Route::prefix('participantes/importar')->name('participantes.importar.')->group(function () {
            Route::get('/', [ParticipanteImportController::class, 'mostrarFormulario'])->name('formulario');
            Route::get('plantilla', [ParticipanteImportController::class, 'descargarPlantilla'])->name('plantilla');
            Route::post('previsualizar', [ParticipanteImportController::class, 'previsualizar'])->name('previsualizar');
            Route::post('confirmar', [ParticipanteImportController::class, 'confirmar'])->name('confirmar');
        });

        // Capacitaciones y videos: cada una pertenece a una sola empresa
        // (ver CapacitacionPolicy) — su administrador la gestiona por
        // completo, un usuario avanzado solo la consulta.
        // parameters() explícito: Str::singular('capacitaciones') da
        // "capacitacione" (Laravel no reconoce el patrón español
        // "-ciones" -> "-ción"), mismo problema de binding que en
        // evaluaciones/administradores más arriba.
        Route::resource('capacitaciones', CapacitacionController::class)
            ->parameters(['capacitaciones' => 'capacitacion'])
            ->except(['show', 'destroy'])
            ->names('capacitaciones');

        Route::patch('capacitaciones/{capacitacion}/estado', [CapacitacionController::class, 'cambiarEstado'])
            ->name('capacitaciones.estado');

        Route::post('capacitaciones/{capacitacion}/videos', [VideoController::class, 'store'])
            ->name('capacitaciones.videos.store');
        Route::delete('capacitaciones/{capacitacion}/videos/{video}', [VideoController::class, 'destroy'])
            ->name('capacitaciones.videos.destroy');
        Route::patch('capacitaciones/{capacitacion}/videos/{video}/orden', [VideoController::class, 'moverOrden'])
            ->name('capacitaciones.videos.orden');

        // Materiales (documentos, diapositivas, fotografías): archivos
        // subidos que pertenecen directamente a una sola capacitación (no
        // son contenido de catálogo reutilizable como los videos).
        Route::post('capacitaciones/{capacitacion}/materiales', [MaterialController::class, 'store'])
            ->name('capacitaciones.materiales.store');
        Route::delete('capacitaciones/{capacitacion}/materiales/{material}', [MaterialController::class, 'destroy'])
            ->name('capacitaciones.materiales.destroy');
        Route::patch('capacitaciones/{capacitacion}/materiales/{material}/orden', [MaterialController::class, 'moverOrden'])
            ->name('capacitaciones.materiales.orden');

        // Bancos de preguntas y preguntas: cada uno pertenece a una sola
        // empresa (ver BancoPreguntasPolicy).
        Route::resource('bancos-preguntas', BancoPreguntasController::class)
            ->parameters(['bancos-preguntas' => 'banco'])
            ->except(['show', 'destroy'])
            ->names('bancos-preguntas');

        Route::post('bancos-preguntas/{banco}/preguntas', [PreguntaController::class, 'store'])
            ->name('bancos-preguntas.preguntas.store');
        Route::put('bancos-preguntas/{banco}/preguntas/{pregunta}', [PreguntaController::class, 'update'])
            ->name('bancos-preguntas.preguntas.update');
        Route::delete('bancos-preguntas/{banco}/preguntas/{pregunta}', [PreguntaController::class, 'destroy'])
            ->name('bancos-preguntas.preguntas.destroy');

        Route::prefix('bancos-preguntas/{banco}/preguntas/importar')->name('bancos-preguntas.preguntas.importar.')->group(function () {
            Route::get('/', [PreguntaImportController::class, 'mostrarFormulario'])->name('formulario');
            Route::get('plantilla', [PreguntaImportController::class, 'descargarPlantilla'])->name('plantilla');
            Route::post('previsualizar', [PreguntaImportController::class, 'previsualizar'])->name('previsualizar');
            Route::post('confirmar', [PreguntaImportController::class, 'confirmar'])->name('confirmar');
        });

        // Evaluaciones: solo el administrador general crea y edita (ver
        // EvaluacionPolicy); un administrador de empresa solo consulta las
        // asignadas a la suya.
        // parameters() explícito a propósito: Str::singular('evaluaciones')
        // da "evaluacione" (Laravel singulariza en inglés, no reconoce el
        // patrón español "-ciones" -> "-ción"), lo que dejaba el parámetro
        // de ruta sin coincidir con el `Evaluacion $evaluacion` del
        // controlador — el binding fallaba en silencio y llegaba un
        // modelo vacío en vez de un 404 o un error claro.
        Route::resource('evaluaciones', EvaluacionController::class)
            ->parameters(['evaluaciones' => 'evaluacion'])
            ->except(['show', 'destroy'])
            ->names('evaluaciones');

        Route::patch('evaluaciones/{evaluacion}/estado', [EvaluacionController::class, 'cambiarEstado'])
            ->name('evaluaciones.estado');

        Route::post('evaluaciones/{evaluacion}/participantes', [EvaluacionParticipanteController::class, 'store'])
            ->name('evaluaciones.participantes.store');
        Route::delete('evaluaciones/{evaluacion}/participantes/{asignacion}', [EvaluacionParticipanteController::class, 'destroy'])
            ->name('evaluaciones.participantes.destroy');

        // Plantillas de diploma: cada una pertenece a una sola empresa,
        // salvo la global de Cybertec, exclusiva del general (ver
        // PlantillaDiplomaPolicy).
        // La ruta de vista previa va ANTES del resource: "previsualizar"
        // también calza con el patrón PUT plantillas-diploma/{plantilla}
        // del resource, y Laravel resuelve por orden de registro — si el
        // resource quedara primero, intentaría bindear "previsualizar"
        // como si fuera el id de una plantilla (404).
        // Acepta POST y PUT: el botón de vista previa reutiliza el mismo
        // <form> de crear (POST) o editar (que agrega @method('PUT'), lo
        // que cambia el método efectivo de la petición pese a apuntar a
        // esta ruta vía formaction/formtarget).
        Route::match(['post', 'put'], 'plantillas-diploma/previsualizar', [PlantillaDiplomaController::class, 'previsualizar'])
            ->name('plantillas-diploma.previsualizar');

        Route::resource('plantillas-diploma', PlantillaDiplomaController::class)
            ->parameters(['plantillas-diploma' => 'plantilla'])
            ->except(['show', 'destroy'])
            ->names('plantillas-diploma');

        Route::patch('plantillas-diploma/{plantilla}/predeterminada', [PlantillaDiplomaController::class, 'marcarPredeterminada'])
            ->name('plantillas-diploma.predeterminada');

        Route::get('plantillas-diploma/{plantilla}/fondo', [PlantillaDiplomaController::class, 'verFondo'])
            ->name('plantillas-diploma.fondo');

        // Informes: cualquier administrador puede entrar, pero el propio
        // ServicioInformes restringe a un admin de empresa a la suya (ver
        // InformesController).
        Route::get('informes', [InformesController::class, 'index'])->name('informes.index');
        Route::get('informes/exportar/csv', [InformesController::class, 'exportarCsv'])->name('informes.exportar.csv');
        Route::get('informes/exportar/excel', [InformesController::class, 'exportarExcel'])->name('informes.exportar.excel');
        Route::get('informes/exportar/pdf', [InformesController::class, 'exportarPdf'])->name('informes.exportar.pdf');
        Route::get('informes/exportar/diplomas', [InformesController::class, 'exportarDiplomas'])->name('informes.exportar.diplomas');
    });
});
