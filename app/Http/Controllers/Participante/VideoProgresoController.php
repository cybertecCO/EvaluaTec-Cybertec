<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Capacitacion;
use App\Models\ParticipanteVideoProgreso;
use App\Models\Video;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Registra el progreso reportado por el reproductor de YouTube y la
 * confirmación explícita del participante. Ninguna de las dos señales por
 * sí sola demuestra atención real; se combinan como aproximación razonable
 * (ver docs/ARQUITECTURA.md).
 */
class VideoProgresoController extends Controller
{
    /** Holgura sobre la velocidad normal (red lenta, reportes atrasados). */
    private const MARGEN_VELOCIDAD = 1.25;

    /** Tiempo que se asume visto en el primer reporte de un video. */
    private const SEGUNDOS_PRIMER_REPORTE = 15;

    public function actualizar(Request $request, Video $video): JsonResponse
    {
        $participante = $request->user('participante');
        $this->verificarVideoAsignado($participante, $video);

        $datos = $request->validate([
            'porcentaje' => ['required', 'integer', 'min:0', 'max:100'],
            'duracion' => ['nullable', 'numeric', 'min:1', 'max:86400'],
        ]);

        // Se guarda la MAYOR duración reportada: así nadie puede "acortar" el
        // video para avanzar más rápido (alargarlo solo lo haría más lento).
        $duracionReportada = (int) round($datos['duracion'] ?? 0);
        if ($duracionReportada > (int) $video->duracion_segundos) {
            $video->forceFill(['duracion_segundos' => $duracionReportada])->save();
        }

        $progreso = ParticipanteVideoProgreso::firstOrNew([
            'participante_id' => $participante->id,
            'video_id' => $video->id,
        ]);

        $previo = (int) ($progreso->porcentaje_maximo_reportado ?? 0);
        $nuevo = max($previo, (int) $datos['porcentaje']);

        // El avance no puede ser más rápido que el tiempo real: desde el último
        // reporte solo se suma lo que daba tiempo de ver (con un margen por
        // pausas de red). Adelantar el video no cuenta como verlo.
        if ($video->duracion_segundos && $nuevo > $previo) {
            $segundos = $progreso->exists
                ? max(0, now()->diffInSeconds($progreso->updated_at, true))
                : self::SEGUNDOS_PRIMER_REPORTE;
            // floor y sin "+1": muchos envíos seguidos no suman nada. Si no
            // alcanza ni 1 %, no se guarda y el tiempo se sigue acumulando.
            $maximoPosible = $previo + (int) floor(($segundos * self::MARGEN_VELOCIDAD) / $video->duracion_segundos * 100);
            $nuevo = min($nuevo, $maximoPosible);
        }

        $progreso->porcentaje_maximo_reportado = min(100, $nuevo);
        $progreso->save();

        return response()->json(['ok' => true, 'porcentaje_maximo' => $progreso->porcentaje_maximo_reportado]);
    }

    public function confirmar(Request $request, Video $video): JsonResponse
    {
        $participante = $request->user('participante');
        $this->verificarVideoAsignado($participante, $video);

        $progreso = ParticipanteVideoProgreso::firstOrNew([
            'participante_id' => $participante->id,
            'video_id' => $video->id,
        ]);

        if (($progreso->porcentaje_maximo_reportado ?? 0) < $video->porcentaje_minimo_reproduccion) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'Aún no alcanzas el porcentaje mínimo de reproducción para confirmar este video.',
            ], 422);
        }

        $progreso->confirmado = true;
        $progreso->confirmado_at = now();
        $progreso->save();

        return response()->json(['ok' => true]);
    }

    private function verificarVideoAsignado($participante, Video $video): void
    {
        $pertenece = Capacitacion::visiblesParaEmpresa($participante->empresa_id)
            ->whereHas('videos', fn ($q) => $q->where('videos.id', $video->id))
            ->exists();

        abort_unless($pertenece, 403, 'Este video no pertenece a tus capacitaciones asignadas.');
    }
}
