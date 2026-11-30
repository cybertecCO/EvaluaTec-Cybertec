<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Participante;
use App\Services\Importacion\ImportadorParticipantes;
use App\Services\Importacion\PlantillaParticipantesGenerador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;

class ParticipanteImportController extends Controller
{
    public function mostrarFormulario(): View
    {
        $this->authorize('importar', Participante::class);

        return view('admin.participantes.importar');
    }

    public function descargarPlantilla(PlantillaParticipantesGenerador $generador)
    {
        $this->authorize('importar', Participante::class);

        $ruta = $generador->generar();

        return Response::download($ruta, 'plantilla-participantes-evalua-tec.xlsx')->deleteFileAfterSend(true);
    }

    public function previsualizar(Request $request, ImportadorParticipantes $importador): View
    {
        $this->authorize('importar', Participante::class);

        $request->validate([
            'archivo' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);

        $resultado = $importador->previsualizar($request->file('archivo'), $request->user());

        return view('admin.participantes.importar_preview', [
            'token' => $resultado['token'],
            'extension' => $resultado['extension'],
            'filas' => $resultado['filas'],
            'resumen' => $resultado['resumen'],
        ]);
    }

    public function confirmar(Request $request, ImportadorParticipantes $importador): RedirectResponse
    {
        $this->authorize('importar', Participante::class);

        $datos = $request->validate([
            'token' => ['required', 'uuid'],
            'extension' => ['required', 'string', 'max:5'],
        ]);

        $resumen = $importador->confirmar($datos['token'], $datos['extension'], $request->user());

        return redirect()
            ->route('admin.participantes.index')
            ->with('exito', "Importación completada: {$resumen['creados']} creados, {$resumen['actualizados']} actualizados, {$resumen['rechazados']} rechazados.");
    }
}
