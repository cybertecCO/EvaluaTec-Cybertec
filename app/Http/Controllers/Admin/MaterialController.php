<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Capacitacion;
use App\Models\Material;
use App\Services\Capacitaciones\ServicioContenido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    public function store(Request $request, Capacitacion $capacitacion, ServicioContenido $contenido): RedirectResponse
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

        $contenido->agregarMaterial($capacitacion, $request->file('archivo'), $datos['titulo'], $request->boolean('obligatorio'));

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
