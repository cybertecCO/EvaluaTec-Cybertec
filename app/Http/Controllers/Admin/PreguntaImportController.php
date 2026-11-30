<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BancoPreguntas;
use App\Services\Importacion\ImportadorPreguntas;
use App\Services\Importacion\PlantillaPreguntasGenerador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;

class PreguntaImportController extends Controller
{
    public function mostrarFormulario(BancoPreguntas $banco): View
    {
        $this->authorize('update', $banco);

        return view('admin.bancos-preguntas.importar_preguntas', compact('banco'));
    }

    public function descargarPlantilla(Request $request, BancoPreguntas $banco, PlantillaPreguntasGenerador $generador)
    {
        $this->authorize('update', $banco);

        $datos = $request->validate([
            'tipo' => ['required', 'string', 'in:'.implode(',', PlantillaPreguntasGenerador::TIPOS)],
        ]);

        $ruta = $generador->generar($datos['tipo']);

        return Response::download($ruta, "plantilla-preguntas-{$datos['tipo']}-evalua-tec.xlsx")->deleteFileAfterSend(true);
    }

    public function previsualizar(Request $request, BancoPreguntas $banco, ImportadorPreguntas $importador): View
    {
        $this->authorize('update', $banco);

        $request->validate([
            'archivo' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);

        $resultado = $importador->previsualizar($request->file('archivo'), $banco);

        return view('admin.bancos-preguntas.importar_preguntas_preview', [
            'banco' => $banco,
            'token' => $resultado['token'],
            'extension' => $resultado['extension'],
            'filas' => $resultado['filas'],
            'resumen' => $resultado['resumen'],
        ]);
    }

    public function confirmar(Request $request, BancoPreguntas $banco, ImportadorPreguntas $importador): RedirectResponse
    {
        $this->authorize('update', $banco);

        $datos = $request->validate([
            'token' => ['required', 'uuid'],
            'extension' => ['required', 'string', 'max:5'],
        ]);

        $resumen = $importador->confirmar($datos['token'], $datos['extension'], $banco);

        return redirect()
            ->route('admin.bancos-preguntas.edit', $banco)
            ->with('exito', "Importación completada: {$resumen['creadas']} pregunta(s) creada(s), {$resumen['rechazadas']} rechazada(s).");
    }
}
