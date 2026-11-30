<?php

namespace Database\Seeders;

use App\Models\Administrador;
use App\Models\Area;
use App\Models\BancoPreguntas;
use App\Models\Capacitacion;
use App\Models\Empresa;
use App\Models\Evaluacion;
use App\Models\Intento;
use App\Models\Opcion;
use App\Models\Participante;
use App\Models\Pregunta;
use App\Models\Rol;
use App\Models\Video;
use App\Services\Evaluacion\ServicioIntentos;
use Illuminate\Database\Seeder;

/**
 * Datos ficticios adicionales para que el equipo pueda navegar el panel
 * administrativo con un volumen de información realista (varias empresas,
 * participantes, capacitaciones, bancos de preguntas, evaluaciones e
 * intentos ya calificados con diplomas generados) antes de cargar datos
 * reales de un cliente.
 *
 * NO se ejecuta como parte de `db:seed` por defecto (no está en
 * DatabaseSeeder::run). Se corre a mano:
 *
 *   php artisan db:seed --class=DatosFicticiosSeeder
 *   php artisan queue:work --stop-when-empty --tries=1
 *
 * (el segundo comando procesa los jobs de generación de diplomas que quedan
 * encolados en la tabla `jobs`, ya que QUEUE_CONNECTION=database).
 *
 * Idempotente: todas las inserciones usan firstOrCreate/updateOrCreate (o
 * una verificación previa de existencia para las tablas pivote) claveadas
 * por las mismas columnas únicas que ya usa DemostracionSeeder (nit,
 * numero_documento, email, nombre), de modo que correrlo varias veces no
 * duplica registros ni revienta restricciones únicas. Los intentos ya
 * registrados para un par (participante, evaluación) tampoco se repiten.
 */
class DatosFicticiosSeeder extends Seeder
{
    private const YOUTUBE_IDS = [
        'dQw4w9WgXcQ',
        '9bZkp7q19f0',
        'jNQXAC9IVRw',
        'kJQP7kiw5Fk',
        'fJ9rUzIMcZQ',
    ];

    private int $youtubeIndice = 0;

    public function run(): void
    {
        $rolEmpresa = Rol::query()->where('nombre', Rol::EMPRESA)->firstOrFail();
        $rolSupervisor = Rol::query()->where('nombre', Rol::SUPERVISOR)->firstOrFail();

        // 1. Empresas nuevas + administradores + participantes.
        $empresasNuevas = [];
        $participantesPorEmpresa = [];

        foreach ($this->datosEmpresas() as $datos) {
            $empresa = Empresa::firstOrCreate(
                ['nit' => $datos['nit']],
                [
                    'nombre' => $datos['nombre'],
                    'email_contacto' => $datos['email_contacto'],
                    'estado' => Empresa::ESTADO_ACTIVA,
                    'porcentaje_aprobacion_default' => 75,
                ]
            );

            $empresasNuevas[$datos['slug']] = $empresa;

            Administrador::firstOrCreate(
                ['email' => "admin.{$datos['slug']}@{$datos['slug']}.com.co"],
                [
                    'nombre' => "Súper administrador — {$datos['nombre']}",
                    'password' => 'demo12345',
                    'rol_id' => $rolEmpresa->id,
                    'empresa_id' => $empresa->id,
                    'estado' => Administrador::ESTADO_ACTIVO,
                ]
            );

            Administrador::firstOrCreate(
                ['email' => "supervisor.{$datos['slug']}@{$datos['slug']}.com.co"],
                [
                    'nombre' => "Supervisor — {$datos['nombre']}",
                    'password' => 'demo12345',
                    'rol_id' => $rolSupervisor->id,
                    'empresa_id' => $empresa->id,
                    'estado' => Administrador::ESTADO_ACTIVO,
                ]
            );

            $participantesPorEmpresa[$datos['slug']] = collect($datos['participantes'])
                ->map(function (array $p) use ($empresa) {
                    $area = Area::firstOrCreate(
                        ['empresa_id' => $empresa->id, 'nombre' => $p['area']],
                        ['estado' => Area::ESTADO_ACTIVA]
                    );

                    $participante = Participante::firstOrCreate(
                        ['tipo_documento' => $p['tipo_documento'], 'numero_documento' => $p['numero_documento']],
                        [
                            'empresa_id' => $empresa->id,
                            'nombre_completo' => $p['nombre_completo'],
                            'email' => $p['email'],
                            'cargo' => $p['cargo'],
                            'estado' => Participante::ESTADO_ACTIVO,
                        ]
                    );

                    $participante->areas()->syncWithoutDetaching([$area->id]);

                    return $participante;
                })
                ->values();
        }

        $this->command?->info('Empresas, administradores y participantes ficticios creados/verificados.');

        // Capacitaciones, bancos de preguntas y evaluaciones ya no son
        // contenido compartido asignable a varias empresas: cada uno
        // pertenece directamente a una sola empresa (empresa_id). Cuando el
        // dato ficticio original listaba varias empresas, se la queda la
        // primera (mismo criterio usado al migrar los datos ya existentes,
        // ver 2025_01_11_*_add_empresa_id_a_*).
        $empresaCybertec = Empresa::find(1);
        $empresaDemo = Empresa::find(2);
        $datosBancos = $this->datosBancos();

        // 2. Capacitaciones + videos (empresa dueña = la primera de la lista).
        $capacitaciones = [];
        $empresaPorCapacitacion = [];

        foreach ($this->datosCapacitaciones() as $slug => $datos) {
            $empresaDueña = $this->resolverEmpresas($datos['empresas'], $empresasNuevas, $empresaCybertec, $empresaDemo)[0];

            // Toda capacitación exige un área: se usa la primera de la
            // empresa dueña (mismo criterio que la migración
            // 2025_01_13_000001_area_id_obligatorio_en_capacitaciones).
            $areaDueña = Area::where('empresa_id', $empresaDueña->id)->orderBy('id')->first()
                ?? Area::create(['empresa_id' => $empresaDueña->id, 'nombre' => 'General', 'estado' => Area::ESTADO_ACTIVA]);

            $capacitacion = Capacitacion::firstOrCreate(
                ['nombre' => $datos['nombre']],
                [
                    'empresa_id' => $empresaDueña->id,
                    'area_id' => $areaDueña->id,
                    'descripcion' => $datos['descripcion'],
                    'categoria' => $datos['categoria'],
                    'estado' => Capacitacion::ESTADO_PUBLICADA,
                ]
            );

            foreach ($datos['videos'] as $orden => $tituloVideo) {
                $youtubeId = self::YOUTUBE_IDS[$this->youtubeIndice % count(self::YOUTUBE_IDS)];
                $this->youtubeIndice++;

                $video = Video::firstOrCreate(
                    ['titulo' => $tituloVideo],
                    [
                        'descripcion' => "Video de la capacitación «{$datos['nombre']}» (dato ficticio de demostración).",
                        'youtube_url' => "https://www.youtube.com/watch?v={$youtubeId}",
                        'youtube_video_id' => $youtubeId,
                        'obligatorio' => true,
                        'porcentaje_minimo_reproduccion' => 80,
                    ]
                );

                if (! $capacitacion->videos()->where('videos.id', $video->id)->exists()) {
                    $capacitacion->videos()->attach($video->id, ['orden' => $orden + 1]);
                }
            }

            $capacitaciones[$slug] = $capacitacion;
            $empresaPorCapacitacion[$slug] = $empresaDueña;
        }

        $this->command?->info('Capacitaciones y videos ficticios creados/verificados.');

        // 3. Evaluaciones (empresa dueña = la primera de la lista) + su
        // banco de preguntas, creado/duplicado por empresa (ver
        // obtenerOCrearBanco) para que nunca quede un banco de otra empresa.
        $evaluaciones = [];
        $empresasNuevasPorEvaluacion = [];

        foreach ($this->datosEvaluaciones() as $slug => $datos) {
            $empresaDueña = $this->resolverEmpresas($datos['empresas'], $empresasNuevas, $empresaCybertec, $empresaDemo)[0];
            $datosBanco = $datosBancos[$datos['banco']];
            $banco = $this->obtenerOCrearBanco($datosBanco, $empresaDueña);

            $evaluacion = Evaluacion::firstOrCreate(
                ['nombre' => $datos['nombre']],
                [
                    'empresa_id' => $empresaDueña->id,
                    'capacitacion_id' => $capacitaciones[$datos['capacitacion']]->id,
                    'banco_id' => $banco->id,
                    'numero_preguntas_mostradas' => $datos['numero_preguntas_mostradas'],
                    'porcentaje_aprobacion' => $datos['porcentaje_aprobacion'],
                    'intentos_maximos' => $datos['intentos_maximos'],
                    'tiempo_limite_minutos' => $datos['tiempo_limite_minutos'],
                    'estado' => Evaluacion::ESTADO_PUBLICADA,
                    'orden_preguntas_aleatorio' => true,
                    'orden_opciones_aleatorio' => true,
                    'permite_regresar' => true,
                    'mostrar_puntaje' => true,
                    'mostrar_respuestas_correctas' => false,
                ]
            );

            $evaluaciones[$slug] = $evaluacion;
            // Ya no se recorren "todas las empresas asignadas": solo la
            // dueña genera intentos de prueba más abajo.
            $empresasNuevasPorEvaluacion[$slug] = collect([$empresaDueña])
                ->filter(fn ($empresa) => in_array($empresa, $empresasNuevas, true))
                ->values();
        }

        $this->command?->info('Bancos de preguntas y evaluaciones ficticios creados/verificados.');

        // 5. Intentos + resultados reales, vía el servicio de dominio real
        // (mismo flujo que usa IntentoController), para ~20 pares
        // (participante, evaluación asignada a su empresa), apuntando a una
        // tasa de aprobación creíble (~60-70%), no perfecta.
        $servicioIntentos = app(ServicioIntentos::class);
        $punteros = [];
        $indicePar = 0;
        $creados = 0;

        foreach ($evaluaciones as $slug => $evaluacion) {
            foreach ($empresasNuevasPorEvaluacion[$slug] as $empresa) {
                $participantes = $participantesPorEmpresa[array_search($empresa, $empresasNuevas, true)] ?? null;

                if (! $participantes) {
                    continue;
                }

                $punteros[$empresa->id] ??= 0;

                for ($i = 0; $i < 2; $i++) {
                    $participante = $participantes[$punteros[$empresa->id] % $participantes->count()];
                    $punteros[$empresa->id]++;

                    $yaExiste = Intento::where('participante_id', $participante->id)
                        ->where('evaluacion_id', $evaluacion->id)
                        ->exists();

                    if ($yaExiste) {
                        continue;
                    }

                    // Aproximadamente 2 de cada 3 pares resultan aprobados.
                    $aprobado = ($indicePar % 3) !== 2;
                    $indicePar++;

                    $this->driveIntento($servicioIntentos, $participante, $evaluacion, $aprobado);
                    $creados++;
                }
            }
        }

        $this->command?->info("Intentos ficticios creados/verificados: {$creados} (ejecutados vía ServicioIntentos, incluye entrega y encolado de diplomas para los aprobados).");
        $this->command?->warn('Corre `php artisan queue:work --stop-when-empty --tries=1` para procesar los diplomas encolados.');
    }

    /**
     * Un banco ya no es contenido compartido: pertenece a una sola empresa.
     * Si el mismo banco ficticio (por nombre) hace falta para más de una
     * empresa (porque varias evaluaciones lo usan y quedaron en empresas
     * distintas), se crea una copia propia por empresa en vez de
     * compartirlo — mismo criterio que la duplicación en
     * 2025_01_11_000003_add_empresa_id_a_bancos_preguntas.
     */
    private function obtenerOCrearBanco(array $datos, Empresa $empresa): BancoPreguntas
    {
        $banco = BancoPreguntas::firstOrCreate(
            ['nombre' => $datos['nombre'], 'empresa_id' => $empresa->id],
            ['estado' => BancoPreguntas::ESTADO_ACTIVO]
        );

        if ($banco->preguntas()->count() === 0) {
            foreach ($datos['preguntas'] as $preguntaDatos) {
                $pregunta = Pregunta::create([
                    'banco_id' => $banco->id,
                    'tipo' => Pregunta::TIPO_UNICA,
                    'enunciado' => $preguntaDatos['enunciado'],
                    'valor' => 1,
                    'categoria' => $datos['categoria'],
                    'dificultad' => 'media',
                    'estado' => Pregunta::ESTADO_ACTIVA,
                ]);

                foreach ($preguntaDatos['opciones'] as $i => $opcion) {
                    Opcion::create([
                        'pregunta_id' => $pregunta->id,
                        'texto' => $opcion['texto'],
                        'es_correcta' => $opcion['correcta'],
                        'orden' => $i + 1,
                    ]);
                }
            }
        }

        return $banco;
    }

    /**
     * @param  array<int, string>  $claves  claves de empresasNuevas, o 'cybertec'/'demo' para las dos empresas ya existentes.
     * @param  array<string, Empresa>  $empresasNuevas
     */
    private function resolverEmpresas(array $claves, array $empresasNuevas, Empresa $empresaCybertec, Empresa $empresaDemo): array
    {
        return collect($claves)->map(function (string $clave) use ($empresasNuevas, $empresaCybertec, $empresaDemo) {
            return match ($clave) {
                'cybertec' => $empresaCybertec,
                'demo' => $empresaDemo,
                default => $empresasNuevas[$clave],
            };
        })->all();
    }

    /**
     * Recorre las preguntas ya generadas para el intento (congeladas por
     * ServicioIntentos::iniciarOReanudar), respondiendo correctamente las
     * primeras $numCorrectas y de forma incorrecta el resto, y entrega el
     * intento (lo que dispara el job de diploma si queda aprobado).
     */
    private function driveIntento(ServicioIntentos $servicio, Participante $participante, Evaluacion $evaluacion, bool $aprobado): void
    {
        $intento = $servicio->iniciarOReanudar($participante, $evaluacion);

        if (! $intento->estaEnCurso()) {
            return;
        }

        $intento->load('preguntas');
        $total = $intento->preguntas->count();
        $numCorrectas = $aprobado ? $total : (int) floor($total * 0.25);

        foreach ($intento->preguntas as $indice => $intentoPregunta) {
            $debeSerCorrecta = $indice < $numCorrectas;
            $opciones = collect($intentoPregunta->opciones_congeladas);
            $opcion = $debeSerCorrecta
                ? $opciones->firstWhere('es_correcta', true)
                : $opciones->firstWhere('es_correcta', false);

            $servicio->responder($intento, $intentoPregunta, [$opcion['id']]);
        }

        $servicio->entregar($intento);
    }

    private function datosEmpresas(): array
    {
        return [
            [
                'slug' => 'transportesandinos',
                'nombre' => 'Transportes Andinos del Valle S.A.S.',
                'nit' => '901234567-8',
                'email_contacto' => 'contacto@transportesandinos.com.co',
                'participantes' => [
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000001', 'nombre_completo' => 'Laura Camila Rojas Méndez', 'email' => 'laura.rojas@transportesandinos.com.co', 'cargo' => 'Conductora', 'area' => 'Operaciones'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000002', 'nombre_completo' => 'Andrés Felipe Gómez Torres', 'email' => 'andres.gomez@transportesandinos.com.co', 'cargo' => 'Supervisor de Flota', 'area' => 'Operaciones'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000003', 'nombre_completo' => 'Diana Marcela Peña Ríos', 'email' => 'diana.pena@transportesandinos.com.co', 'cargo' => 'Analista de Logística', 'area' => 'Logística'],
                    ['tipo_documento' => 'CE', 'numero_documento' => '2000000004', 'nombre_completo' => 'Jorge Iván Salazar Duarte', 'email' => 'jorge.salazar@transportesandinos.com.co', 'cargo' => 'Mecánico', 'area' => 'Mantenimiento'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000005', 'nombre_completo' => 'Katherine Lorena Bustos Vargas', 'email' => 'katherine.bustos@transportesandinos.com.co', 'cargo' => 'Auxiliar Administrativa', 'area' => 'Administración'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000006', 'nombre_completo' => 'Camilo Ernesto Rincón Ospina', 'email' => 'camilo.rincon@transportesandinos.com.co', 'cargo' => 'Coordinador de Seguridad Vial', 'area' => 'SST'],
                    ['tipo_documento' => 'TI', 'numero_documento' => '2000000007', 'nombre_completo' => 'Paula Andrea Cárdenas Nieto', 'email' => 'paula.cardenas@transportesandinos.com.co', 'cargo' => 'Practicante de Logística', 'area' => 'Logística'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000008', 'nombre_completo' => 'Sergio Alberto Molina Escobar', 'email' => 'sergio.molina@transportesandinos.com.co', 'cargo' => 'Jefe de Mantenimiento', 'area' => 'Mantenimiento'],
                ],
            ],
            [
                'slug' => 'horizontebogota',
                'nombre' => 'Constructora Horizonte Bogotá S.A.S.',
                'nit' => '900456789-3',
                'email_contacto' => 'contacto@horizontebogota.com.co',
                'participantes' => [
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000101', 'nombre_completo' => 'Mónica Patricia León Guzmán', 'email' => 'monica.leon@horizontebogota.com.co', 'cargo' => 'Ingeniera Residente', 'area' => 'Obra'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000102', 'nombre_completo' => 'Wilmer Alexander Cuéllar Pardo', 'email' => 'wilmer.cuellar@horizontebogota.com.co', 'cargo' => 'Maestro de Obra', 'area' => 'Obra'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000103', 'nombre_completo' => 'Natalia Andrea Forero Buitrago', 'email' => 'natalia.forero@horizontebogota.com.co', 'cargo' => 'Coordinadora SST', 'area' => 'SST'],
                    ['tipo_documento' => 'CE', 'numero_documento' => '2000000104', 'nombre_completo' => 'Édgar Fabián Quintero Mora', 'email' => 'edgar.quintero@horizontebogota.com.co', 'cargo' => 'Oficial de Construcción', 'area' => 'Obra'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000105', 'nombre_completo' => 'Yesenia Alexandra Beltrán Suárez', 'email' => 'yesenia.beltran@horizontebogota.com.co', 'cargo' => 'Auxiliar Contable', 'area' => 'Administración'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000106', 'nombre_completo' => 'Julián David Pinzón Aldana', 'email' => 'julian.pinzon@horizontebogota.com.co', 'cargo' => 'Almacenista', 'area' => 'Logística'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000107', 'nombre_completo' => 'Carolina Isabel Núñez Herrera', 'email' => 'carolina.nunez@horizontebogota.com.co', 'cargo' => 'Analista de Compras', 'area' => 'Compras'],
                    ['tipo_documento' => 'TI', 'numero_documento' => '2000000108', 'nombre_completo' => 'Héctor Manuel Zambrano Ortiz', 'email' => 'hector.zambrano@horizontebogota.com.co', 'cargo' => 'Practicante de Ingeniería', 'area' => 'Obra'],
                ],
            ],
            [
                'slug' => 'sabanareal',
                'nombre' => 'Alimentos Sabana Real S.A.S.',
                'nit' => '901789456-2',
                'email_contacto' => 'contacto@sabanareal.com.co',
                'participantes' => [
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000201', 'nombre_completo' => 'Angie Vanessa Contreras Lozano', 'email' => 'angie.contreras@sabanareal.com.co', 'cargo' => 'Operaria de Producción', 'area' => 'Producción'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000202', 'nombre_completo' => 'Fabián Ricardo Sierra Camacho', 'email' => 'fabian.sierra@sabanareal.com.co', 'cargo' => 'Supervisor de Planta', 'area' => 'Producción'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000203', 'nombre_completo' => 'Liliana Marcela Guevara Rojas', 'email' => 'liliana.guevara@sabanareal.com.co', 'cargo' => 'Analista de Calidad', 'area' => 'Calidad'],
                    ['tipo_documento' => 'CE', 'numero_documento' => '2000000204', 'nombre_completo' => 'Óscar Iván Barrera Medina', 'email' => 'oscar.barrera@sabanareal.com.co', 'cargo' => 'Técnico de Mantenimiento', 'area' => 'Mantenimiento'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000205', 'nombre_completo' => 'Diana Sofía Malaver Trujillo', 'email' => 'diana.malaver@sabanareal.com.co', 'cargo' => 'Auxiliar de Bodega', 'area' => 'Logística'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000206', 'nombre_completo' => 'Ramiro Andrés Peláez Cifuentes', 'email' => 'ramiro.pelaez@sabanareal.com.co', 'cargo' => 'Coordinador de Seguridad Alimentaria', 'area' => 'Calidad'],
                    ['tipo_documento' => 'TI', 'numero_documento' => '2000000207', 'nombre_completo' => 'Sandra Milena Cortés Ariza', 'email' => 'sandra.cortes@sabanareal.com.co', 'cargo' => 'Practicante de Recursos Humanos', 'area' => 'RRHH'],
                    ['tipo_documento' => 'CC', 'numero_documento' => '2000000208', 'nombre_completo' => 'Nelson Enrique Villalba Rueda', 'email' => 'nelson.villalba@sabanareal.com.co', 'cargo' => 'Jefe de Producción', 'area' => 'Producción'],
                ],
            ],
        ];
    }

    private function datosBancos(): array
    {
        return [
            'seguridad_informatica' => [
                'nombre' => 'Banco de preguntas — Seguridad Informática',
                'categoria' => 'Seguridad Informática',
                'preguntas' => [
                    ['enunciado' => '¿Qué es el phishing?', 'opciones' => [
                        ['texto' => 'Un engaño por correo o mensaje para robar información confidencial', 'correcta' => true],
                        ['texto' => 'Un virus que borra archivos automáticamente', 'correcta' => false],
                        ['texto' => 'Un tipo de conexión Wi-Fi segura', 'correcta' => false],
                        ['texto' => 'Un método de cifrado de contraseñas', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Cuál es una buena práctica para crear contraseñas seguras?', 'opciones' => [
                        ['texto' => 'Combinar mayúsculas, minúsculas, números y símbolos, sin datos personales', 'correcta' => true],
                        ['texto' => 'Usar la misma contraseña en todos los sistemas', 'correcta' => false],
                        ['texto' => 'Usar el nombre de la empresa como contraseña', 'correcta' => false],
                        ['texto' => 'Compartirla con un compañero de confianza', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué se debe hacer si se recibe un correo sospechoso con un enlace?', 'opciones' => [
                        ['texto' => 'No hacer clic y reportarlo al área de sistemas', 'correcta' => true],
                        ['texto' => 'Reenviarlo a todos los compañeros', 'correcta' => false],
                        ['texto' => 'Hacer clic para verificar si es real', 'correcta' => false],
                        ['texto' => 'Responder pidiendo más información', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué es la autenticación de dos factores (2FA)?', 'opciones' => [
                        ['texto' => 'Un segundo paso de verificación además de la contraseña', 'correcta' => true],
                        ['texto' => 'Un tipo de antivirus', 'correcta' => false],
                        ['texto' => 'Una copia de seguridad automática', 'correcta' => false],
                        ['texto' => 'Un protocolo de red inalámbrica', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Por qué se debe bloquear el computador al alejarse del puesto de trabajo?', 'opciones' => [
                        ['texto' => 'Para evitar accesos no autorizados a la información', 'correcta' => true],
                        ['texto' => 'Para ahorrar energía únicamente', 'correcta' => false],
                        ['texto' => 'Porque lo exige el proveedor de internet', 'correcta' => false],
                        ['texto' => 'Para acelerar el equipo', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué información NUNCA se debe compartir por correo sin cifrar?', 'opciones' => [
                        ['texto' => 'Contraseñas y datos financieros confidenciales', 'correcta' => true],
                        ['texto' => 'El horario de reuniones del equipo', 'correcta' => false],
                        ['texto' => 'El menú de la cafetería', 'correcta' => false],
                        ['texto' => 'Noticias públicas de la empresa', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué es el ransomware?', 'opciones' => [
                        ['texto' => 'Software malicioso que cifra archivos y exige un pago por liberarlos', 'correcta' => true],
                        ['texto' => 'Un programa para acelerar el computador', 'correcta' => false],
                        ['texto' => 'Una herramienta de respaldo en la nube', 'correcta' => false],
                        ['texto' => 'Un antivirus gratuito', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué se debe hacer antes de conectar una memoria USB desconocida al computador de la empresa?', 'opciones' => [
                        ['texto' => 'Verificarla con el antivirus o consultar con el área de sistemas', 'correcta' => true],
                        ['texto' => 'Conectarla de inmediato sin revisión', 'correcta' => false],
                        ['texto' => 'Formatearla después de usarla', 'correcta' => false],
                        ['texto' => 'Compartirla con todo el equipo', 'correcta' => false],
                    ]],
                ],
            ],
            'atencion_cliente' => [
                'nombre' => 'Banco de preguntas — Atención al Cliente',
                'categoria' => 'Servicio al Cliente',
                'preguntas' => [
                    ['enunciado' => '¿Cuál es la actitud correcta al recibir una queja de un cliente?', 'opciones' => [
                        ['texto' => 'Escuchar con atención, mostrar empatía y buscar una solución', 'correcta' => true],
                        ['texto' => 'Justificar de inmediato a la empresa', 'correcta' => false],
                        ['texto' => 'Ignorar la queja si parece exagerada', 'correcta' => false],
                        ['texto' => 'Discutir con el cliente', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué significa la escucha activa?', 'opciones' => [
                        ['texto' => 'Prestar atención total y confirmar que se comprendió al cliente', 'correcta' => true],
                        ['texto' => 'Responder rápido sin dejar terminar al cliente', 'correcta' => false],
                        ['texto' => 'Pensar en la respuesta mientras el cliente habla', 'correcta' => false],
                        ['texto' => 'Interrumpir para agilizar la atención', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Cómo se debe iniciar una llamada de atención al cliente?', 'opciones' => [
                        ['texto' => 'Con un saludo cordial, el nombre del asesor y el de la empresa', 'correcta' => true],
                        ['texto' => 'Preguntando de inmediato el número de cédula', 'correcta' => false],
                        ['texto' => 'Sin saludo, directo al tema', 'correcta' => false],
                        ['texto' => 'Con una disculpa aunque no haya error', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué se debe hacer si no se conoce la respuesta a una pregunta del cliente?', 'opciones' => [
                        ['texto' => 'Indicarlo con honestidad y ofrecer consultarlo o escalarlo', 'correcta' => true],
                        ['texto' => 'Inventar una respuesta para no quedar mal', 'correcta' => false],
                        ['texto' => 'Colgar la llamada', 'correcta' => false],
                        ['texto' => 'Decir que eso no es su trabajo', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Cuál es un ejemplo de lenguaje positivo en atención al cliente?', 'opciones' => [
                        ['texto' => '"Con gusto reviso eso y le doy una solución"', 'correcta' => true],
                        ['texto' => '"Ese no es mi problema"', 'correcta' => false],
                        ['texto' => '"Eso nunca se puede hacer"', 'correcta' => false],
                        ['texto' => '"Usted tiene que hacerlo así"', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué se debe hacer al finalizar la atención de un cliente?', 'opciones' => [
                        ['texto' => 'Confirmar que su necesidad quedó resuelta y agradecer', 'correcta' => true],
                        ['texto' => 'Cortar la comunicación de inmediato', 'correcta' => false],
                        ['texto' => 'Pasarlo a otro asesor sin explicación', 'correcta' => false],
                        ['texto' => 'Pedirle que vuelva a llamar después', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Por qué es importante el tiempo de respuesta en atención al cliente?', 'opciones' => [
                        ['texto' => 'Porque afecta directamente la satisfacción y confianza del cliente', 'correcta' => true],
                        ['texto' => 'No tiene ninguna importancia', 'correcta' => false],
                        ['texto' => 'Solo importa en ventas, no en servicio', 'correcta' => false],
                        ['texto' => 'Es relevante solo para clientes VIP', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Cuál de las siguientes actitudes se debe EVITAR al atender a un cliente molesto?', 'opciones' => [
                        ['texto' => 'Levantar la voz o responder de forma agresiva', 'correcta' => true],
                        ['texto' => 'Mantener la calma y la cordialidad', 'correcta' => false],
                        ['texto' => 'Ofrecer disculpas cuando corresponda', 'correcta' => false],
                        ['texto' => 'Buscar una solución concreta', 'correcta' => false],
                    ]],
                ],
            ],
            'seguridad_industrial' => [
                'nombre' => 'Banco de preguntas — Seguridad Industrial',
                'categoria' => 'Seguridad y Salud en el Trabajo',
                'preguntas' => [
                    ['enunciado' => '¿Qué son los elementos de protección personal (EPP)?', 'opciones' => [
                        ['texto' => 'Equipos usados para reducir el riesgo de lesiones en el trabajo', 'correcta' => true],
                        ['texto' => 'Herramientas de uso exclusivo administrativo', 'correcta' => false],
                        ['texto' => 'Uniformes decorativos de la empresa', 'correcta' => false],
                        ['texto' => 'Equipos opcionales sin relación con la seguridad', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué se debe hacer al identificar una condición insegura en el área de trabajo?', 'opciones' => [
                        ['texto' => 'Reportarla de inmediato al supervisor o al área de SST', 'correcta' => true],
                        ['texto' => 'Ignorarla si no afecta directamente', 'correcta' => false],
                        ['texto' => 'Corregirla sin avisar a nadie', 'correcta' => false],
                        ['texto' => 'Esperar a que otro compañero la reporte', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué es una señal de advertencia en el entorno laboral?', 'opciones' => [
                        ['texto' => 'Una indicación visual de un riesgo o peligro potencial', 'correcta' => true],
                        ['texto' => 'Un aviso publicitario de la empresa', 'correcta' => false],
                        ['texto' => 'Una decoración de seguridad', 'correcta' => false],
                        ['texto' => 'Una norma opcional de tránsito interno', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué se debe hacer al escuchar la alarma de evacuación?', 'opciones' => [
                        ['texto' => 'Suspender la actividad y dirigirse a la salida de emergencia más cercana', 'correcta' => true],
                        ['texto' => 'Terminar la tarea antes de salir', 'correcta' => false],
                        ['texto' => 'Usar el ascensor para salir más rápido', 'correcta' => false],
                        ['texto' => 'Esperar instrucciones sin moverse del puesto', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué es el COPASST?', 'opciones' => [
                        ['texto' => 'El Comité Paritario de Seguridad y Salud en el Trabajo', 'correcta' => true],
                        ['texto' => 'Un tipo de extintor industrial', 'correcta' => false],
                        ['texto' => 'Una entidad bancaria del sector', 'correcta' => false],
                        ['texto' => 'Un programa de vacaciones laborales', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Cuál es el objetivo principal de un plan de emergencias?', 'opciones' => [
                        ['texto' => 'Proteger la vida de las personas ante una situación de riesgo', 'correcta' => true],
                        ['texto' => 'Reducir costos operativos de la empresa', 'correcta' => false],
                        ['texto' => 'Cumplir un trámite administrativo sin más fin', 'correcta' => false],
                        ['texto' => 'Aumentar la producción diaria', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué se debe hacer antes de operar maquinaria industrial?', 'opciones' => [
                        ['texto' => 'Verificar que se cuenta con la capacitación y los EPP adecuados', 'correcta' => true],
                        ['texto' => 'Operarla de inmediato si hay urgencia', 'correcta' => false],
                        ['texto' => 'Pedirle a un compañero que la revise después', 'correcta' => false],
                        ['texto' => 'Ignorar el manual de uso', 'correcta' => false],
                    ]],
                    ['enunciado' => '¿Qué es un accidente de trabajo?', 'opciones' => [
                        ['texto' => 'Un suceso repentino relacionado con la labor que causa lesión o daño', 'correcta' => true],
                        ['texto' => 'Cualquier retraso en la jornada laboral', 'correcta' => false],
                        ['texto' => 'Un descanso no autorizado', 'correcta' => false],
                        ['texto' => 'Una falta de puntualidad', 'correcta' => false],
                    ]],
                    ['enunciado' => 'Respecto a la protección de datos personales en la empresa, ¿qué se debe hacer con la información de clientes y empleados?', 'opciones' => [
                        ['texto' => 'Tratarla de forma confidencial y solo para los fines autorizados', 'correcta' => true],
                        ['texto' => 'Compartirla libremente entre áreas sin control', 'correcta' => false],
                        ['texto' => 'Publicarla en redes internas sin restricción', 'correcta' => false],
                        ['texto' => 'Guardarla en dispositivos personales sin cifrado', 'correcta' => false],
                    ]],
                ],
            ],
        ];
    }

    private function datosCapacitaciones(): array
    {
        return [
            'seguridad_informatica' => [
                'nombre' => 'Fundamentos de Seguridad Informática',
                'descripcion' => 'Capacitación ficticia de demostración sobre buenas prácticas de seguridad de la información en el trabajo diario.',
                'categoria' => 'Seguridad Informática',
                'videos' => ['Fundamentos de Seguridad Informática — Parte 1', 'Fundamentos de Seguridad Informática — Parte 2'],
                'empresas' => ['cybertec', 'transportesandinos', 'horizontebogota'],
            ],
            'atencion_cliente' => [
                'nombre' => 'Excelencia en Atención al Cliente',
                'descripcion' => 'Capacitación ficticia de demostración sobre habilidades de servicio y comunicación con el cliente.',
                'categoria' => 'Servicio al Cliente',
                'videos' => ['Excelencia en Atención al Cliente — Parte 1', 'Excelencia en Atención al Cliente — Parte 2', 'Excelencia en Atención al Cliente — Parte 3'],
                'empresas' => ['horizontebogota', 'sabanareal'],
            ],
            'seguridad_industrial' => [
                'nombre' => 'Seguridad Industrial en Planta',
                'descripcion' => 'Capacitación ficticia de demostración sobre riesgos, EPP y planes de emergencia en entornos industriales.',
                'categoria' => 'Seguridad y Salud en el Trabajo',
                'videos' => ['Seguridad Industrial en Planta — Parte 1', 'Seguridad Industrial en Planta — Parte 2'],
                'empresas' => ['transportesandinos', 'sabanareal'],
            ],
            'proteccion_datos' => [
                'nombre' => 'Protección de Datos Personales (Ley 1581)',
                'descripcion' => 'Capacitación ficticia de demostración sobre el tratamiento adecuado de datos personales de clientes y empleados.',
                'categoria' => 'Cumplimiento Normativo',
                'videos' => ['Protección de Datos Personales — Parte 1', 'Protección de Datos Personales — Parte 2'],
                'empresas' => ['transportesandinos', 'horizontebogota', 'sabanareal'],
            ],
            'liderazgo' => [
                'nombre' => 'Liderazgo y Trabajo en Equipo',
                'descripcion' => 'Capacitación ficticia de demostración sobre liderazgo, comunicación y trabajo colaborativo.',
                'categoria' => 'Desarrollo Organizacional',
                'videos' => ['Liderazgo y Trabajo en Equipo — Parte 1', 'Liderazgo y Trabajo en Equipo — Parte 2'],
                'empresas' => ['demo', 'transportesandinos'],
            ],
        ];
    }

    private function datosEvaluaciones(): array
    {
        return [
            'seguridad_informatica' => [
                'nombre' => 'Evaluación — Seguridad Informática',
                'banco' => 'seguridad_informatica',
                'capacitacion' => 'seguridad_informatica',
                'numero_preguntas_mostradas' => 6,
                'porcentaje_aprobacion' => 75,
                'intentos_maximos' => 3,
                'tiempo_limite_minutos' => 20,
                'empresas' => ['cybertec', 'transportesandinos', 'horizontebogota'],
            ],
            'atencion_cliente' => [
                'nombre' => 'Evaluación — Atención al Cliente',
                'banco' => 'atencion_cliente',
                'capacitacion' => 'atencion_cliente',
                'numero_preguntas_mostradas' => 6,
                'porcentaje_aprobacion' => 70,
                'intentos_maximos' => 3,
                'tiempo_limite_minutos' => 15,
                'empresas' => ['horizontebogota', 'sabanareal'],
            ],
            'seguridad_industrial' => [
                'nombre' => 'Evaluación — Seguridad Industrial',
                'banco' => 'seguridad_industrial',
                'capacitacion' => 'seguridad_industrial',
                'numero_preguntas_mostradas' => 7,
                'porcentaje_aprobacion' => 80,
                'intentos_maximos' => 2,
                'tiempo_limite_minutos' => 20,
                'empresas' => ['transportesandinos', 'sabanareal'],
            ],
            'proteccion_datos' => [
                'nombre' => 'Evaluación — Protección de Datos Personales',
                'banco' => 'seguridad_informatica',
                'capacitacion' => 'proteccion_datos',
                'numero_preguntas_mostradas' => 5,
                'porcentaje_aprobacion' => 70,
                'intentos_maximos' => 2,
                'tiempo_limite_minutos' => 15,
                'empresas' => ['transportesandinos', 'horizontebogota', 'sabanareal'],
            ],
            'liderazgo' => [
                'nombre' => 'Evaluación — Liderazgo y Trabajo en Equipo',
                'banco' => 'atencion_cliente',
                'capacitacion' => 'liderazgo',
                'numero_preguntas_mostradas' => 5,
                'porcentaje_aprobacion' => 75,
                'intentos_maximos' => 3,
                'tiempo_limite_minutos' => 15,
                'empresas' => ['demo', 'horizontebogota'],
            ],
        ];
    }
}
