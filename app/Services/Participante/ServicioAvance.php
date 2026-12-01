<?php

namespace App\Services\Participante;

use App\Models\Capacitacion;
use App\Models\Participante;
use App\Models\ParticipanteMaterialProgreso;
use App\Models\ParticipanteVideoProgreso;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Avance de un participante en sus capacitaciones: cuántos contenidos
 * obligatorios (videos confirmados con el % mínimo + materiales abiertos) ya
 * completó. Lo comparten el panel, "Mis capacitaciones" y el detalle de una
 * capacitación, para que el mismo porcentaje se vea igual en todas partes.
 *
 * Mismo criterio que Capacitacion::contenidoObligatorioCompletoPara() (el que
 * habilita la evaluación), pero consultando el progreso de todas las
 * capacitaciones de una sola vez (sin N+1).
 */
class ServicioAvance
{
    /**
     * @param  EloquentCollection<int, Capacitacion>  $capacitaciones  con videos y materiales ya cargados (o se cargan aquí)
     * @return Collection<int, array{total:int, hechos:int, porcentaje:int, completa:bool}>  indexado por id de capacitación
     */
    public function deCapacitaciones(Participante $participante, EloquentCollection $capacitaciones): Collection
    {
        $capacitaciones->loadMissing(['videos', 'materiales']);

        $progresoVideos = ParticipanteVideoProgreso::where('participante_id', $participante->id)
            ->whereIn('video_id', $capacitaciones->flatMap->videos->pluck('id'))
            ->get()
            ->keyBy('video_id');

        $materialesVistos = ParticipanteMaterialProgreso::where('participante_id', $participante->id)
            ->whereIn('material_id', $capacitaciones->flatMap->materiales->pluck('id'))
            ->whereNotNull('visto_at')
            ->pluck('material_id');

        return $capacitaciones->mapWithKeys(function (Capacitacion $capacitacion) use ($progresoVideos, $materialesVistos) {
            $videos = $capacitacion->videos->where('obligatorio', true);
            $materiales = $capacitacion->materiales->where('obligatorio', true);

            $videosHechos = $videos->filter(function ($video) use ($progresoVideos) {
                $progreso = $progresoVideos->get($video->id);

                return $progreso
                    && $progreso->confirmado
                    && $progreso->porcentaje_maximo_reportado >= $video->porcentaje_minimo_reproduccion;
            })->count();
            $materialesHechos = $materiales->filter(fn ($m) => $materialesVistos->contains($m->id))->count();

            $total = $videos->count() + $materiales->count();
            $hechos = $videosHechos + $materialesHechos;

            return [$capacitacion->id => [
                'total' => $total,
                'hechos' => $hechos,
                // Sin contenido obligatorio no hay nada pendiente: cuenta como completa.
                'porcentaje' => $total > 0 ? (int) round($hechos / $total * 100) : 100,
                'completa' => $hechos >= $total,
            ]];
        });
    }
}
