<?php

namespace App\Services\Evaluacion;

use App\Jobs\GenerarYEnviarDiplomaJob;
use App\Jobs\NotificarResultadoNoAprobadoJob;
use App\Models\Evaluacion;
use App\Models\Intento;
use App\Models\IntentoPregunta;
use App\Models\Participante;
use App\Models\Pregunta;
use App\Models\RespuestaParticipante;
use App\Models\Resultado;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Motor de intentos: generación aleatoria (y congelada) de preguntas,
 * registro de respuestas y calificación automática. Ver docs/ARQUITECTURA.md
 * y docs/MODELO-DE-DATOS.md (sección "Intentos y resultados") para las
 * reglas que esta clase implementa.
 */
class ServicioIntentos
{
    /**
     * Retoma un intento "en curso" si existe, o crea uno nuevo si el
     * participante todavía tiene intentos disponibles. Nunca crea un
     * segundo intento "iniciado" en paralelo para la misma evaluación.
     */
    public function iniciarOReanudar(Participante $participante, Evaluacion $evaluacion, ?string $ip = null): Intento
    {
        $enCurso = Intento::where('participante_id', $participante->id)
            ->where('evaluacion_id', $evaluacion->id)
            ->where('estado', Intento::ESTADO_INICIADO)
            ->first();

        if ($enCurso) {
            if ($enCurso->tiempoAgotado()) {
                $this->entregar($enCurso, porVencimiento: true);
            } else {
                return $enCurso;
            }
        }

        $yaAprobado = Intento::where('participante_id', $participante->id)
            ->where('evaluacion_id', $evaluacion->id)
            ->whereHas('resultado', fn ($consulta) => $consulta->where('aprobado', true))
            ->exists();

        if ($yaAprobado) {
            throw ValidationException::withMessages([
                'evaluacion' => 'Ya aprobaste esta evaluación; no puedes volver a presentarla.',
            ]);
        }

        // Plazo por participante (desde su primer intento). Va después del
        // "intento en curso": quien ya tenía uno abierto puede terminarlo, pero
        // vencido el plazo no puede empezar otro.
        if ($evaluacion->plazoVencidoPara($participante)) {
            $vence = $evaluacion->vencimientoPlazoPara($participante);

            throw ValidationException::withMessages([
                'evaluacion' => 'Tu plazo de '.$evaluacion->plazoTexto().' para presentar esta evaluación terminó el '
                    .$vence->locale('es')->isoFormat('D [de] MMMM [a las] h:mm a').' — si necesitas más tiempo, consulta con tu administrador.',
            ]);
        }

        $intentosUsados = Intento::where('participante_id', $participante->id)
            ->where('evaluacion_id', $evaluacion->id)
            ->whereIn('estado', [Intento::ESTADO_ENTREGADO, Intento::ESTADO_VENCIDO])
            ->count();

        $maximo = $evaluacion->intentosMaximosPara($participante->empresa_id);

        if ($intentosUsados >= $maximo) {
            throw ValidationException::withMessages([
                'evaluacion' => "Ya usaste tus {$maximo} intento(s) disponibles para esta evaluación.",
            ]);
        }

        return DB::transaction(function () use ($participante, $evaluacion, $intentosUsados, $ip) {
            $intento = Intento::create([
                'evaluacion_id' => $evaluacion->id,
                'participante_id' => $participante->id,
                'empresa_id_en_momento' => $participante->empresa_id,
                'numero_intento' => $intentosUsados + 1,
                'estado' => Intento::ESTADO_INICIADO,
                'iniciado_at' => now(),
                'ip' => $ip,
            ]);

            $this->generarPreguntas($intento, $evaluacion);

            return $intento;
        });
    }

    private function generarPreguntas(Intento $intento, Evaluacion $evaluacion): void
    {
        $preguntas = $evaluacion->banco->preguntasActivas()->with('opciones')->get();

        if ($evaluacion->orden_preguntas_aleatorio) {
            $preguntas = $preguntas->shuffle();
        }

        $seleccionadas = $preguntas->take($evaluacion->numero_preguntas_mostradas)->values();

        foreach ($seleccionadas as $indice => $pregunta) {
            $opciones = $pregunta->opciones->map(fn ($opcion) => [
                'id' => $opcion->id,
                'texto' => $opcion->texto,
                'es_correcta' => $opcion->es_correcta,
            ]);

            if ($evaluacion->orden_opciones_aleatorio) {
                $opciones = $opciones->shuffle();
            }

            IntentoPregunta::create([
                'intento_id' => $intento->id,
                'pregunta_id' => $pregunta->id,
                'tipo_congelado' => $pregunta->tipo,
                'pregunta_texto_congelado' => $pregunta->enunciado,
                'valor_congelado' => $pregunta->valor,
                'opciones_congeladas' => $opciones->values()->all(),
                'orden' => $indice + 1,
            ]);
        }
    }

    /**
     * Registra (o reemplaza) la respuesta del participante a una pregunta
     * del intento, calificándola de inmediato contra la copia congelada de
     * las opciones (nunca contra el modelo Pregunta/Opcion en vivo).
     */
    public function responder(Intento $intento, IntentoPregunta $intentoPregunta, array $idsSeleccionados): RespuestaParticipante
    {
        abort_unless($intentoPregunta->intento_id === $intento->id, 404);
        abort_unless($intento->estaEnCurso(), 422, 'Este intento ya fue entregado.');

        $correctas = $intentoPregunta->idsOpcionesCorrectas();
        $esCorrecta = $this->coincideConLasCorrectas($intentoPregunta->tipo_congelado, $idsSeleccionados, $correctas);

        return RespuestaParticipante::updateOrCreate(
            ['intento_pregunta_id' => $intentoPregunta->id],
            [
                'intento_id' => $intento->id,
                'opcion_seleccionada_id' => count($idsSeleccionados) === 1 ? $idsSeleccionados[0] : null,
                'opciones_seleccionadas' => count($idsSeleccionados) > 1 ? array_values($idsSeleccionados) : null,
                'es_correcta' => $esCorrecta,
            ]
        );
    }

    private function coincideConLasCorrectas(string $tipo, array $seleccionados, array $correctas): bool
    {
        sort($seleccionados);
        sort($correctas);

        if ($tipo === Pregunta::TIPO_MULTIPLE) {
            return $seleccionados === $correctas;
        }

        // Selección única / verdadero-falso: exactamente una opción, y debe
        // ser la correcta.
        return count($seleccionados) === 1 && $seleccionados === $correctas;
    }

    /**
     * Cierra el intento (por entrega voluntaria o por vencimiento del
     * tiempo límite) y calcula su resultado. El puntaje pondera por el
     * "valor" congelado de cada pregunta, no solo por cantidad de aciertos.
     */
    public function entregar(Intento $intento, bool $porVencimiento = false): Resultado
    {
        if (! $intento->estaEnCurso()) {
            return $intento->resultado;
        }

        $intento->loadMissing('preguntas.respuesta', 'evaluacion');

        $total = $intento->preguntas->count();
        $correctas = $intento->preguntas->filter(fn ($p) => $p->respuesta?->es_correcta)->count();
        $incorrectas = $total - $correctas;

        $puntajeObtenido = $intento->preguntas
            ->filter(fn ($p) => $p->respuesta?->es_correcta)
            ->sum('valor_congelado');
        $puntajeTotal = $intento->preguntas->sum('valor_congelado');

        $porcentaje = $puntajeTotal > 0 ? round(($puntajeObtenido / $puntajeTotal) * 100, 2) : 0;
        $aprobado = $porcentaje >= $intento->evaluacion->porcentajeAprobacionPara($intento->empresa_id_en_momento);

        $entregadoEn = now();

        return DB::transaction(function () use ($intento, $total, $correctas, $incorrectas, $puntajeObtenido, $porcentaje, $aprobado, $entregadoEn, $porVencimiento) {
            $resultado = Resultado::create([
                'intento_id' => $intento->id,
                'preguntas_totales' => $total,
                'correctas' => $correctas,
                'incorrectas' => $incorrectas,
                'puntaje' => $puntajeObtenido,
                'porcentaje' => $porcentaje,
                'aprobado' => $aprobado,
                'duracion_segundos' => $intento->iniciado_at->diffInSeconds($entregadoEn),
            ]);

            $intento->update([
                'estado' => $porVencimiento ? Intento::ESTADO_VENCIDO : Intento::ESTADO_ENTREGADO,
                'entregado_at' => $entregadoEn,
            ]);

            // El diploma (o el aviso de no aprobación) se genera/envía de
            // forma asíncrona vía la cola 'database': nunca de forma
            // síncrona dentro de la petición HTTP del participante (ver
            // config/queue.php y DEPLOY-PLESK.md).
            if ($aprobado) {
                GenerarYEnviarDiplomaJob::dispatch($intento->id);
            } else {
                NotificarResultadoNoAprobadoJob::dispatch($intento->id);
            }

            return $resultado;
        });
    }
}
