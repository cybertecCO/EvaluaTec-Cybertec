<?php

namespace Database\Seeders;

use App\Models\Administrador;
use App\Models\Area;
use App\Models\BancoPreguntas;
use App\Models\Capacitacion;
use App\Models\Empresa;
use App\Models\Evaluacion;
use App\Models\Opcion;
use App\Models\Participante;
use App\Models\Pregunta;
use App\Models\Rol;
use App\Models\Video;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración: NO se ejecuta como parte de `db:seed` por defecto
 * (no está en DatabaseSeeder::$this->call) para no ensuciar una base de
 * datos de producción. Se corre a mano, solo en un ambiente de prueba:
 *
 *   php artisan db:seed --class=DemostracionSeeder
 *
 * Crea una empresa cliente, una capacitación con un video, un banco de
 * preguntas, una evaluación publicada, un participante de ejemplo y los dos
 * perfiles administrativos propios de una empresa (súper admin de empresa y
 * supervisor de solo lectura), de modo que se pueda probar el flujo completo
 * (ver capacitación → presentar evaluación → recibir diploma, y también los
 * tres perfiles de acceso) sin capturar datos reales primero.
 */
class DemostracionSeeder extends Seeder
{
    public function run(): void
    {
        $empresa = Empresa::firstOrCreate(
            ['nit' => '900999999-1'],
            [
                'nombre' => 'Empresa Demo S.A.S.',
                'email_contacto' => 'contacto@empresademo.com',
                'estado' => Empresa::ESTADO_ACTIVA,
                'porcentaje_aprobacion_default' => 80,
            ]
        );

        $video = Video::firstOrCreate(
            ['youtube_video_id' => 'dQw4w9WgXcQ'],
            [
                'titulo' => 'Inducción en seguridad y salud en el trabajo',
                'descripcion' => 'Video de ejemplo para la capacitación de demostración.',
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'obligatorio' => true,
                'porcentaje_minimo_reproduccion' => 80,
            ]
        );

        // Toda capacitación exige un área (ver migración
        // 2025_01_13_000001_area_id_obligatorio_en_capacitaciones).
        $area = Area::firstOrCreate(
            ['empresa_id' => $empresa->id, 'nombre' => 'General'],
            ['estado' => Area::ESTADO_ACTIVA]
        );

        $capacitacion = Capacitacion::firstOrCreate(
            ['nombre' => 'Inducción SST (demostración)'],
            [
                'empresa_id' => $empresa->id,
                'area_id' => $area->id,
                'descripcion' => 'Capacitación de ejemplo generada por DemostracionSeeder.',
                'categoria' => 'Seguridad y salud en el trabajo',
                'estado' => Capacitacion::ESTADO_PUBLICADA,
            ]
        );

        if (! $capacitacion->videos()->where('videos.id', $video->id)->exists()) {
            $capacitacion->videos()->attach($video->id, ['orden' => 1]);
        }

        $banco = BancoPreguntas::firstOrCreate(
            ['nombre' => 'Banco de demostración — SST'],
            ['empresa_id' => $empresa->id, 'estado' => BancoPreguntas::ESTADO_ACTIVO]
        );

        if ($banco->preguntas()->count() === 0) {
            $preguntasDemo = [
                [
                    'enunciado' => '¿Cuál es el objetivo principal de la inducción en SST?',
                    'opciones' => [
                        ['texto' => 'Prevenir accidentes y enfermedades laborales', 'correcta' => true],
                        ['texto' => 'Aumentar la producción a cualquier costo', 'correcta' => false],
                        ['texto' => 'Reducir el número de empleados', 'correcta' => false],
                    ],
                ],
                [
                    'enunciado' => 'El uso de elementos de protección personal (EPP) es...',
                    'opciones' => [
                        ['texto' => 'Obligatorio en las áreas señaladas', 'correcta' => true],
                        ['texto' => 'Opcional según el gusto del trabajador', 'correcta' => false],
                        ['texto' => 'Solo necesario para visitantes', 'correcta' => false],
                    ],
                ],
                [
                    'enunciado' => 'Ante un accidente de trabajo, lo primero que se debe hacer es...',
                    'opciones' => [
                        ['texto' => 'Garantizar la seguridad de la zona y reportar de inmediato', 'correcta' => true],
                        ['texto' => 'Continuar la labor sin informar a nadie', 'correcta' => false],
                        ['texto' => 'Esperar al día siguiente para reportarlo', 'correcta' => false],
                    ],
                ],
                [
                    'enunciado' => 'El COPASST es...',
                    'opciones' => [
                        ['texto' => 'El Comité Paritario de Seguridad y Salud en el Trabajo', 'correcta' => true],
                        ['texto' => 'Un tipo de extintor', 'correcta' => false],
                        ['texto' => 'Una entidad bancaria', 'correcta' => false],
                    ],
                ],
                [
                    'enunciado' => 'Señalar una salida de emergencia sirve para...',
                    'opciones' => [
                        ['texto' => 'Facilitar la evacuación segura en caso de emergencia', 'correcta' => true],
                        ['texto' => 'Decorar las instalaciones', 'correcta' => false],
                        ['texto' => 'Indicar dónde fumar', 'correcta' => false],
                    ],
                ],
            ];

            foreach ($preguntasDemo as $orden => $datos) {
                $pregunta = Pregunta::create([
                    'banco_id' => $banco->id,
                    'tipo' => Pregunta::TIPO_UNICA,
                    'enunciado' => $datos['enunciado'],
                    'valor' => 1,
                    'estado' => Pregunta::ESTADO_ACTIVA,
                ]);

                foreach ($datos['opciones'] as $i => $opcion) {
                    Opcion::create([
                        'pregunta_id' => $pregunta->id,
                        'texto' => $opcion['texto'],
                        'es_correcta' => $opcion['correcta'],
                        'orden' => $i + 1,
                    ]);
                }
            }
        }

        $evaluacion = Evaluacion::firstOrCreate(
            ['nombre' => 'Evaluación de demostración — Inducción SST'],
            [
                'empresa_id' => $empresa->id,
                'capacitacion_id' => $capacitacion->id,
                'banco_id' => $banco->id,
                'numero_preguntas_mostradas' => 5,
                'porcentaje_aprobacion' => 80,
                'intentos_maximos' => 3,
                'tiempo_limite_minutos' => 15,
                'estado' => Evaluacion::ESTADO_PUBLICADA,
                'orden_preguntas_aleatorio' => true,
                'orden_opciones_aleatorio' => true,
                'permite_regresar' => true,
                'mostrar_puntaje' => true,
                'mostrar_respuestas_correctas' => false,
            ]
        );

        $participanteDemo = Participante::firstOrCreate(
            ['tipo_documento' => 'CC', 'numero_documento' => '1000000000'],
            [
                'empresa_id' => $empresa->id,
                'nombre_completo' => 'Participante de Demostración',
                'email' => 'participante.demo@empresademo.com',
                'password' => 'demo12345', // el cast 'hashed' del modelo lo cifra; cambiar en un ambiente real
                'cargo' => 'Operario',
                'estado' => Participante::ESTADO_ACTIVO,
            ]
        );

        // Sin área asignada el participante no ve ninguna capacitación.
        $participanteDemo->areas()->syncWithoutDetaching([$area->id]);

        $rolEmpresa = Rol::query()->where('nombre', Rol::EMPRESA)->firstOrFail();
        $rolSupervisor = Rol::query()->where('nombre', Rol::SUPERVISOR)->firstOrFail();

        Administrador::firstOrCreate(
            ['email' => 'admin.empresademo@empresademo.com'],
            [
                'nombre' => 'Súper administrador — Empresa Demo',
                'password' => 'demo12345', // el cast 'hashed' del modelo lo cifra; cambiar en un ambiente real
                'rol_id' => $rolEmpresa->id,
                'empresa_id' => $empresa->id,
                'estado' => Administrador::ESTADO_ACTIVO,
            ]
        );

        Administrador::firstOrCreate(
            ['email' => 'supervisor.empresademo@empresademo.com'],
            [
                'nombre' => 'Supervisor — Empresa Demo',
                'password' => 'demo12345',
                'rol_id' => $rolSupervisor->id,
                'empresa_id' => $empresa->id,
                'estado' => Administrador::ESTADO_ACTIVO,
            ]
        );

        $this->command?->info('Datos de demostración creados: empresa, capacitación, video, banco de preguntas, evaluación y participante.');
        $this->command?->info('Participante: documento CC 1000000000 / contraseña demo12345.');
        $this->command?->info('Súper admin de empresa: admin.empresademo@empresademo.com / demo12345');
        $this->command?->info('Supervisor (solo lectura): supervisor.empresademo@empresademo.com / demo12345');
        $this->command?->warn('Estas contraseñas de demostración NUNCA deben usarse en producción.');
    }
}
