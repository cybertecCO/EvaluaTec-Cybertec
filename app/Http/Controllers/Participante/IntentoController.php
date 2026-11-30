<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Evaluacion;
use App\Models\Intento;
use App\Models\IntentoPregunta;
use App\Services\Evaluacion\ServicioIntentos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class IntentoController extends Controller
{
    public function __construct(private readonly ServicioIntentos $servicioIntentos)
    {
    }

    public function iniciar(Request $request, Evaluacion $evaluacion): RedirectResponse
    {
        $participante = $request->user('participante');

        // Se distingue del resto de motivos de accesibleParaParticipante()
        // (empresa/área/vigencia ajenas, que no deben dar pistas) porque este
        // es un estado normal y accionable: se le dice exactamente qué le
        // falta ver, en vez de un 403 genérico.
        if ($evaluacion->capacitacion_id) {
            $evaluacion->loadMissing('capacitacion');

            if (! $evaluacion->capacitacion->contenidoObligatorioCompletoPara($participante)) {
                throw ValidationException::withMessages([
                    'evaluacion' => 'Primero debes ver la capacitación "'.$evaluacion->capacitacion->nombre.'" (sus videos y materiales obligatorios) antes de presentar esta evaluación.',
                ]);
            }
        }

        abort_unless($evaluacion->accesibleParaParticipante($participante), Response::HTTP_FORBIDDEN,
            'Esta evaluación no está disponible para ti todavía.');

        $intento = $this->servicioIntentos->iniciarOReanudar($participante, $evaluacion, $request->ip());

        if (! $intento->estaEnCurso()) {
            return redirect()->route('participante.intentos.resultado', $intento);
        }

        return redirect()->route('participante.intentos.mostrar', $intento);
    }

    public function mostrar(Request $request, Intento $intento): View|RedirectResponse
    {
        $this->verificarPropietario($request, $intento);

        if (! $intento->estaEnCurso()) {
            return redirect()->route('participante.intentos.resultado', $intento);
        }

        if ($intento->tiempoAgotado()) {
            $this->servicioIntentos->entregar($intento, porVencimiento: true);

            return redirect()->route('participante.intentos.resultado', $intento)
                ->with('exito', 'Se acabó el tiempo disponible; la evaluación se entregó automáticamente.');
        }

        $intento->load(['preguntas.respuesta', 'evaluacion']);

        return view('participante.intentos.mostrar', ['intento' => $intento]);
    }

    public function responder(Request $request, Intento $intento, IntentoPregunta $intentoPregunta): JsonResponse
    {
        $this->verificarPropietario($request, $intento);

        if ($intento->tiempoAgotado()) {
            $this->servicioIntentos->entregar($intento, porVencimiento: true);

            return response()->json(['ok' => false, 'mensaje' => 'El tiempo de la evaluación ya se agotó.'], 422);
        }

        $datos = $request->validate([
            'opciones' => ['required', 'array', 'min:1'],
            'opciones.*' => ['integer'],
        ]);

        $respuesta = $this->servicioIntentos->responder($intento, $intentoPregunta, $datos['opciones']);

        return response()->json(['ok' => true, 'guardada' => true]);
    }

    public function entregar(Request $request, Intento $intento): RedirectResponse
    {
        $this->verificarPropietario($request, $intento);

        $this->servicioIntentos->entregar($intento);

        return redirect()->route('participante.intentos.resultado', $intento)
            ->with('exito', 'Evaluación entregada.');
    }

    public function resultado(Request $request, Intento $intento): View
    {
        $this->verificarPropietario($request, $intento);

        abort_if($intento->estaEnCurso(), Response::HTTP_FORBIDDEN, 'Esta evaluación todavía no ha sido entregada.');

        $intento->load(['resultado', 'evaluacion', 'preguntas.respuesta', 'certificado']);

        return view('participante.intentos.resultado', ['intento' => $intento]);
    }

    private function verificarPropietario(Request $request, Intento $intento): void
    {
        $participante = $request->user('participante');

        abort_unless($intento->participante_id === $participante->id, Response::HTTP_FORBIDDEN);
    }
}
