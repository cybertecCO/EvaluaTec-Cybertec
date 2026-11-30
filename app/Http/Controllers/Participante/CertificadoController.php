<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Certificado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificadoController extends Controller
{
    public function index(Request $request): View
    {
        $participante = $request->user('participante');

        $certificados = Certificado::whereHas('intento', function ($consulta) use ($participante) {
                $consulta->where('participante_id', $participante->id);
            })
            ->with(['intento.evaluacion.capacitacion'])
            ->latest('generado_at')
            ->get();

        return view('participante.certificados.index', [
            'certificados' => $certificados,
        ]);
    }

    public function descargar(Request $request, Certificado $certificado): StreamedResponse
    {
        $this->verificarPropiedad($request, $certificado);

        if (!Storage::disk('privado')->exists($certificado->pdf_path)) {
            abort(404, 'El archivo del certificado no se encuentra en el servidor.');
        }

        return Storage::disk('privado')->download($certificado->pdf_path, 'diploma-evalua-tec.pdf');
    }

    public function previsualizar(Request $request, Certificado $certificado): StreamedResponse
    {
        $this->verificarPropiedad($request, $certificado);

        if (!Storage::disk('privado')->exists($certificado->pdf_path)) {
            abort(404, 'El archivo del certificado no se encuentra en el servidor.');
        }

        $respuesta = Storage::disk('privado')->response($certificado->pdf_path, 'diploma-evalua-tec.pdf');

        // AplicarCabecerasSeguridad fuerza X-Frame-Options: DENY en toda la
        // app; aquí se relaja a SAMEORIGIN (nunca cross-site) para permitir
        // la miniatura embebida en Mis diplomas.
        $respuesta->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $respuesta;
    }

    private function verificarPropiedad(Request $request, Certificado $certificado): void
    {
        $participante = $request->user('participante');

        abort_unless(
            $certificado->intento->participante_id === $participante->id,
            Response::HTTP_FORBIDDEN
        );
    }
}
