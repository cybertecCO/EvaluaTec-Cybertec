<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Capacitacion;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MaterialController extends Controller
{
    public function store(Request $request, Capacitacion $capacitacion): RedirectResponse
    {
        $this->authorize('update', $capacitacion);

        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'archivo' => [
                'required', 'file', 'max:20480',
                'mimes:'.implode(',', Material::extensionesAceptadas()),
            ],
            'obligatorio' => ['sometimes', 'boolean'],
        ]);

        $archivo = $request->file('archivo');
        $extension = strtolower($archivo->getClientOriginalExtension());
        $nombreArchivo = Str::uuid().'.'.$extension;

        $archivo->storeAs((string) $capacitacion->id, $nombreArchivo, 'materiales');

        $siguienteOrden = ($capacitacion->materiales()->max('orden') ?? 0) + 1;

        $material = $capacitacion->materiales()->create([
            'titulo' => $datos['titulo'],
            'tipo' => Material::tipoParaExtension($extension),
            'archivo_path' => "{$capacitacion->id}/{$nombreArchivo}",
            'nombre_original' => $archivo->getClientOriginalName(),
            'extension' => $extension,
            'tamano_bytes' => $archivo->getSize(),
            'obligatorio' => $request->boolean('obligatorio'),
            'orden' => $siguienteOrden,
        ]);

        Auditoria::registrar('agregar_material', 'capacitacion', $capacitacion->id, null, $material->toArray());

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Material agregado.');
    }

    public function destroy(Capacitacion $capacitacion, Material $material): RedirectResponse
    {
        $this->authorize('update', $capacitacion);
        abort_unless($material->capacitacion_id === $capacitacion->id, 404);

        Storage::disk('materiales')->delete($material->archivo_path);
        $material->delete();

        Auditoria::registrar('quitar_material', 'capacitacion', $capacitacion->id, ['material_id' => $material->id], null);

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Material quitado de la capacitación.');
    }

    public function moverOrden(Request $request, Capacitacion $capacitacion, Material $material): RedirectResponse
    {
        $this->authorize('update', $capacitacion);
        abort_unless($material->capacitacion_id === $capacitacion->id, 404);

        $direccion = $request->validate(['direccion' => ['required', 'in:subir,bajar']])['direccion'];

        $materiales = $capacitacion->materiales()->get();
        $posicionActual = $materiales->search(fn ($m) => $m->id === $material->id);

        $posicionDestino = $direccion === 'subir' ? $posicionActual - 1 : $posicionActual + 1;

        if ($posicionActual === false || $posicionDestino < 0 || $posicionDestino >= $materiales->count()) {
            return back();
        }

        $materialDestino = $materiales[$posicionDestino];

        $ordenActual = $material->orden;
        $material->update(['orden' => $materialDestino->orden]);
        $materialDestino->update(['orden' => $ordenActual]);

        return redirect()->route('admin.capacitaciones.edit', $capacitacion);
    }
}
