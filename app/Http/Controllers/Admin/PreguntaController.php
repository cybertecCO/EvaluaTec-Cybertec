<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\BancoPreguntas;
use App\Models\Opcion;
use App\Models\Pregunta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PreguntaController extends Controller
{
    public function store(Request $request, BancoPreguntas $banco): RedirectResponse
    {
        $this->authorize('update', $banco);

        $datos = $this->validarDatos($request);

        $pregunta = DB::transaction(function () use ($banco, $datos) {
            $pregunta = $banco->preguntas()->create([
                'tipo' => $datos['tipo'],
                'enunciado' => $datos['enunciado'],
                'valor' => $datos['valor'] ?? 1,
                'explicacion' => $datos['explicacion'] ?? null,
                'categoria' => $datos['categoria'] ?? null,
                'dificultad' => $datos['dificultad'] ?? null,
                'estado' => Pregunta::ESTADO_ACTIVA,
            ]);

            $this->guardarOpciones($pregunta, $datos['opciones']);

            return $pregunta;
        });

        Auditoria::registrar('agregar_pregunta', 'banco_preguntas', $banco->id, null, $pregunta->load('opciones')->toArray());

        return redirect()
            ->route('admin.bancos-preguntas.edit', $banco)
            ->with('exito', 'Pregunta agregada.');
    }

    public function update(Request $request, BancoPreguntas $banco, Pregunta $pregunta): RedirectResponse
    {
        $this->authorize('update', $banco);
        abort_unless($pregunta->banco_id === $banco->id, 404);

        $datos = $this->validarDatos($request);
        $datosPrevios = $pregunta->load('opciones')->toArray();

        DB::transaction(function () use ($pregunta, $datos) {
            $pregunta->update([
                'tipo' => $datos['tipo'],
                'enunciado' => $datos['enunciado'],
                'valor' => $datos['valor'] ?? 1,
                'explicacion' => $datos['explicacion'] ?? null,
                'categoria' => $datos['categoria'] ?? null,
                'dificultad' => $datos['dificultad'] ?? null,
            ]);

            $pregunta->opciones()->delete();
            $this->guardarOpciones($pregunta, $datos['opciones']);
        });

        Auditoria::registrar('actualizar_pregunta', 'banco_preguntas', $banco->id, $datosPrevios, $pregunta->fresh('opciones')->toArray());

        return redirect()
            ->route('admin.bancos-preguntas.edit', $banco)
            ->with('exito', 'Pregunta actualizada.');
    }

    public function destroy(BancoPreguntas $banco, Pregunta $pregunta): RedirectResponse
    {
        $this->authorize('update', $banco);
        abort_unless($pregunta->banco_id === $banco->id, 404);

        // Nunca se borra físicamente si ya fue usada en algún intento
        // congelado (Fase 6): por ahora, sin intentos aún, se permite borrar
        // o archivar; se deja "archivada" como opción segura por defecto.
        $pregunta->update(['estado' => Pregunta::ESTADO_ARCHIVADA]);

        Auditoria::registrar('archivar_pregunta', 'banco_preguntas', $banco->id, null, ['pregunta_id' => $pregunta->id]);

        return redirect()
            ->route('admin.bancos-preguntas.edit', $banco)
            ->with('exito', 'Pregunta archivada.');
    }

    private function guardarOpciones(Pregunta $pregunta, array $opciones): void
    {
        foreach (array_values($opciones) as $indice => $opcion) {
            $pregunta->opciones()->create([
                'texto' => $opcion['texto'],
                'es_correcta' => ! empty($opcion['es_correcta']),
                'orden' => $indice + 1,
            ]);
        }

        $pregunta->refresh();

        if (! $pregunta->tieneConfiguracionValida()) {
            throw ValidationException::withMessages([
                'opciones' => $pregunta->tipo === Pregunta::TIPO_MULTIPLE
                    ? 'Marca al menos una opción como correcta.'
                    : 'Marca exactamente una opción como correcta para este tipo de pregunta.',
            ]);
        }
    }

    private function validarDatos(Request $request): array
    {
        $datos = $request->validate([
            'tipo' => ['required', 'string', 'in:'.implode(',', Pregunta::TIPOS)],
            'enunciado' => ['required', 'string'],
            'valor' => ['nullable', 'integer', 'min:1'],
            'explicacion' => ['nullable', 'string'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'dificultad' => ['nullable', 'string', 'max:50'],
            'opciones' => ['required', 'array', 'min:2'],
            'opciones.*.texto' => ['required', 'string', 'max:500'],
            'opciones.*.es_correcta' => ['sometimes'],
        ], [
            'enunciado.required' => 'Falta el enunciado de la pregunta.',
            'opciones.required' => 'La pregunta necesita al menos 2 opciones.',
            'opciones.min' => 'La pregunta necesita al menos 2 opciones.',
            'opciones.*.texto.required' => 'La opción :position está vacía: escríbele un texto o quítala.',
            'opciones.*.texto.max' => 'La opción :position es demasiado larga (máximo 500 caracteres).',
            'valor.min' => 'El valor de la pregunta debe ser de al menos 1 punto.',
        ]);

        if ($datos['tipo'] === Pregunta::TIPO_VERDADERO_FALSO && count($datos['opciones']) !== 2) {
            throw ValidationException::withMessages([
                'opciones' => 'Una pregunta de verdadero/falso debe tener exactamente 2 opciones.',
            ]);
        }

        return $datos;
    }
}
