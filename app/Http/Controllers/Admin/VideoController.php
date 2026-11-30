<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Capacitacion;
use App\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VideoController extends Controller
{
    public function store(Request $request, Capacitacion $capacitacion): RedirectResponse
    {
        $this->authorize('update', $capacitacion);

        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'youtube_url' => ['required', 'string', 'max:255'],
            'obligatorio' => ['sometimes', 'boolean'],
            'porcentaje_minimo_reproduccion' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $youtubeId = Video::extraerIdDeUrl($datos['youtube_url']);

        if (! $youtubeId) {
            throw ValidationException::withMessages([
                'youtube_url' => 'No se pudo reconocer un ID de video de YouTube válido en esa URL.',
            ]);
        }

        $video = Video::create([
            'titulo' => $datos['titulo'],
            'descripcion' => $datos['descripcion'] ?? null,
            'youtube_url' => $datos['youtube_url'],
            'youtube_video_id' => $youtubeId,
            'obligatorio' => $request->boolean('obligatorio', true),
            'porcentaje_minimo_reproduccion' => $datos['porcentaje_minimo_reproduccion'],
        ]);

        $siguienteOrden = ($capacitacion->videos()->max('capacitacion_video.orden') ?? 0) + 1;
        $capacitacion->videos()->attach($video->id, ['orden' => $siguienteOrden]);

        Auditoria::registrar('agregar_video', 'capacitacion', $capacitacion->id, null, $video->toArray());

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Video agregado.');
    }

    public function destroy(Capacitacion $capacitacion, Video $video): RedirectResponse
    {
        $this->authorize('update', $capacitacion);

        $capacitacion->videos()->detach($video->id);

        Auditoria::registrar('quitar_video', 'capacitacion', $capacitacion->id, ['video_id' => $video->id], null);

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Video quitado de la capacitación.');
    }

    public function moverOrden(Request $request, Capacitacion $capacitacion, Video $video): RedirectResponse
    {
        $this->authorize('update', $capacitacion);

        $direccion = $request->validate(['direccion' => ['required', 'in:subir,bajar']])['direccion'];

        $videos = $capacitacion->videos()->orderBy('capacitacion_video.orden')->get();
        $posicionActual = $videos->search(fn ($v) => $v->id === $video->id);

        $posicionDestino = $direccion === 'subir' ? $posicionActual - 1 : $posicionActual + 1;

        if ($posicionActual === false || $posicionDestino < 0 || $posicionDestino >= $videos->count()) {
            return back();
        }

        // $video llega por route model binding (Video::find($id) directo),
        // así que no trae el pivote cargado: para leer su "orden" actual
        // hay que usar la instancia de $videos (cargada vía la relación
        // belongsToMany), no $video->pivot directamente (viene null).
        $videoActual = $videos[$posicionActual];
        $videoDestino = $videos[$posicionDestino];

        // Intercambia el "orden" entre el video movido y su vecino.
        $capacitacion->videos()->updateExistingPivot($video->id, ['orden' => $videoDestino->pivot->orden]);
        $capacitacion->videos()->updateExistingPivot($videoDestino->id, ['orden' => $videoActual->pivot->orden]);

        return redirect()->route('admin.capacitaciones.edit', $capacitacion);
    }
}
