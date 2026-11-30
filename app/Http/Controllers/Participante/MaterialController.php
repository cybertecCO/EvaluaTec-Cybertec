<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Capacitacion;
use App\Models\Material;
use App\Models\ParticipanteMaterialProgreso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    /**
     * Ventana de vista previa embebida (misma idea que el reproductor de
     * video en la capacitación): Content-Disposition "inline" para que el
     * navegador la muestre en un <img>/<iframe> en vez de descargarla.
     */
    public function ver(Request $request, Material $material): StreamedResponse
    {
        $this->autorizarAcceso($request, $material);
        $this->marcarVisto($request, $material);

        $respuesta = Storage::disk('materiales')->response($material->archivo_path, $material->nombre_original);

        // AplicarCabecerasSeguridad fuerza X-Frame-Options: DENY en toda la
        // app; aquí se relaja a SAMEORIGIN (nunca cross-site) para permitir
        // la ventana de vista previa embebida en la capacitación (mismo
        // criterio que Participante\CertificadoController::previsualizar()).
        $respuesta->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $respuesta;
    }

    public function descargar(Request $request, Material $material): StreamedResponse
    {
        $this->autorizarAcceso($request, $material);
        $this->marcarVisto($request, $material);

        return Storage::disk('materiales')->download($material->archivo_path, $material->nombre_original);
    }

    private function autorizarAcceso(Request $request, Material $material): void
    {
        $participante = $request->user('participante');

        $pertenece = Capacitacion::visiblesParaEmpresa($participante->empresa_id, $participante->areas()->pluck('areas.id')->all(), filtrarPorArea: true)
            ->where('id', $material->capacitacion_id)
            ->exists();

        abort_unless($pertenece, 403, 'Este material no pertenece a tus capacitaciones asignadas.');
    }

    /**
     * A diferencia de un video, un material no tiene "% visto": abrirlo (vista
     * previa) o descargarlo ya cuenta como visto, usado para exigir los
     * materiales obligatorios antes de habilitar la evaluación asociada (ver
     * Capacitacion::materialesObligatoriosVistosPara()).
     */
    private function marcarVisto(Request $request, Material $material): void
    {
        $participante = $request->user('participante');

        ParticipanteMaterialProgreso::updateOrCreate(
            ['participante_id' => $participante->id, 'material_id' => $material->id],
            ['visto_at' => now()]
        );
    }
}
