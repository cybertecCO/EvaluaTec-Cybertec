<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Jobs\GenerarYEnviarDiplomaJob;
use App\Models\Certificado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Los diplomas ya no se descargan desde el portal: no se guardan en el
 * servidor y se envían por correo al aprobar (ver ServicioCertificados). Aquí
 * el participante ve los suyos (código y verificación) y puede pedir que se
 * lo reenvíen si no le llegó.
 */
class CertificadoController extends Controller
{
    /** Reenvíos permitidos por diploma en una hora (generar un PDF cuesta). */
    private const REENVIOS_POR_HORA = 3;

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

    public function reenviar(Request $request, Certificado $certificado): RedirectResponse
    {
        $participante = $request->user('participante');

        abort_unless($certificado->intento->participante_id === $participante->id, Response::HTTP_FORBIDDEN);

        $clave = "reenviar-diploma:{$participante->id}:{$certificado->id}";

        if (RateLimiter::tooManyAttempts($clave, self::REENVIOS_POR_HORA)) {
            $minutos = max(1, (int) ceil(RateLimiter::availableIn($clave) / 60));

            return back()->with('error', "Ya te reenviamos este diploma varias veces. Podrás pedirlo de nuevo en {$minutos} ".($minutos === 1 ? 'minuto' : 'minutos').'. Revisa también tu carpeta de spam.');
        }

        RateLimiter::hit($clave, 3600);
        GenerarYEnviarDiplomaJob::dispatch($certificado->intento_id);

        return back()->with('exito', "Listo: te enviamos el diploma de nuevo a {$participante->email}. Llega en unos minutos; si no lo ves, revisa la carpeta de spam.");
    }
}
