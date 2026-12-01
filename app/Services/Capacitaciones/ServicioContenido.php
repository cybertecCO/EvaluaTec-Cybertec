<?php

namespace App\Services\Capacitaciones;

use App\Models\Auditoria;
use App\Models\Capacitacion;
use App\Models\Material;
use App\Models\Video;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Agrega videos de YouTube y materiales descargables a una capacitación.
 *
 * Lo usan el formulario único de crear/editar capacitación (que guarda datos,
 * miniatura, varios videos y varios materiales en un solo envío, para que
 * nada de lo escrito se pierda entre recargas) y las rutas sueltas de
 * VideoController / MaterialController.
 */
class ServicioContenido
{
    /**
     * @param  array{titulo: string, youtube_url: string, youtube_video_id: string, obligatorio: bool, porcentaje_minimo_reproduccion: int, descripcion?: ?string}  $datos
     */
    public function agregarVideo(Capacitacion $capacitacion, array $datos): Video
    {
        $video = Video::create([
            'titulo' => $datos['titulo'],
            'descripcion' => $datos['descripcion'] ?? null,
            'youtube_url' => $datos['youtube_url'],
            'youtube_video_id' => $datos['youtube_video_id'],
            'obligatorio' => $datos['obligatorio'],
            'porcentaje_minimo_reproduccion' => $datos['porcentaje_minimo_reproduccion'],
        ]);

        $siguienteOrden = ($capacitacion->videos()->max('capacitacion_video.orden') ?? 0) + 1;
        $capacitacion->videos()->attach($video->id, ['orden' => $siguienteOrden]);

        Auditoria::registrar('agregar_video', 'capacitacion', $capacitacion->id, null, $video->toArray());

        return $video;
    }

    public function agregarMaterial(Capacitacion $capacitacion, UploadedFile $archivo, string $titulo, bool $obligatorio): Material
    {
        $extension = strtolower($archivo->getClientOriginalExtension());
        $nombreArchivo = Str::uuid().'.'.$extension;

        $archivo->storeAs((string) $capacitacion->id, $nombreArchivo, 'materiales');

        $siguienteOrden = ($capacitacion->materiales()->max('orden') ?? 0) + 1;

        $material = $capacitacion->materiales()->create([
            'titulo' => $titulo,
            'tipo' => Material::tipoParaExtension($extension),
            'archivo_path' => "{$capacitacion->id}/{$nombreArchivo}",
            'nombre_original' => $archivo->getClientOriginalName(),
            'extension' => $extension,
            'tamano_bytes' => $archivo->getSize(),
            'obligatorio' => $obligatorio,
            'orden' => $siguienteOrden,
        ]);

        Auditoria::registrar('agregar_material', 'capacitacion', $capacitacion->id, null, $material->toArray());

        return $material;
    }

    /** Título por defecto de un material: el nombre del archivo, sin extensión y legible. */
    public static function tituloDesdeArchivo(UploadedFile $archivo): string
    {
        $base = pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME);
        $limpio = trim(preg_replace('/[\s_\-]+/u', ' ', $base));

        return Str::limit(Str::ucfirst($limpio !== '' ? $limpio : 'Material'), 255, '');
    }
}
