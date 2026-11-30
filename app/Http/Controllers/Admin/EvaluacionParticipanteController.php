<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Evaluacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Asignación directa (a un participante puntual) o segmentada (por
 * área/cargo/dependencia) dentro de la propia empresa de la evaluación,
 * para obligarla a un subconjunto de participantes en vez de a todos.
 */
class EvaluacionParticipanteController extends Controller
{
    public function store(Request $request, Evaluacion $evaluacion): RedirectResponse
    {
        $this->authorize('update', $evaluacion);

        $datos = $request->validate([
            'participante_id' => ['nullable', 'exists:participantes,id'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'cargo' => ['nullable', 'string', 'max:100'],
            'dependencia' => ['nullable', 'string', 'max:100'],
            'obligatorio' => ['sometimes', 'boolean'],
        ]);

        if (empty($datos['participante_id']) && empty($datos['area_id']) && empty($datos['cargo']) && empty($datos['dependencia'])) {
            throw ValidationException::withMessages([
                'participante_id' => 'Indica un participante puntual o al menos un criterio de segmento (área, cargo o dependencia).',
            ]);
        }

        $asignacion = $evaluacion->asignaciones()->create([
            'participante_id' => $datos['participante_id'] ?? null,
            'area_id' => $datos['area_id'] ?? null,
            'cargo' => $datos['cargo'] ?? null,
            'dependencia' => $datos['dependencia'] ?? null,
            'obligatorio' => $request->boolean('obligatorio', true),
        ]);

        Auditoria::registrar('asignar_participante', 'evaluacion', $evaluacion->id, null, $asignacion->toArray());

        return redirect()
            ->route('admin.evaluaciones.edit', $evaluacion)
            ->with('exito', 'Asignación agregada.');
    }

    public function destroy(Evaluacion $evaluacion, int $asignacion): RedirectResponse
    {
        $this->authorize('update', $evaluacion);

        $registro = $evaluacion->asignaciones()->findOrFail($asignacion);
        $registro->delete();

        Auditoria::registrar('quitar_asignacion_participante', 'evaluacion', $evaluacion->id, $registro->toArray(), null);

        return redirect()
            ->route('admin.evaluaciones.edit', $evaluacion)
            ->with('exito', 'Asignación eliminada.');
    }
}
