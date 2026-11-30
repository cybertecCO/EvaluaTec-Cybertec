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
    public function actualizar(Request $request, Video $video): JsonResponse
    {
        $participante = $request->user('participante');
        $this->verificarVideoAsignado($participante, $video);

        $datos = $request->validate([
            'porcentaje' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $progreso = ParticipanteVideoProgreso::firstOrNew([
            'participante_id' => $participante->id,
            'video_id' => $video->id,
        ]);

        $progreso->porcentaje_maximo_reportado = max(
            $progreso->porcentaje_maximo_reportado ?? 0,
            $datos['porcentaje']
        );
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
