<?php

namespace App\Mail;

use App\Models\Intento;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Deliberadamente no implementa ShouldQueue: ver DiplomaMail para la
 * explicación (se envía desde dentro de un job ya encolado).
 */
class ResultadoNoAprobadoMail extends Mailable
{
    use SerializesModels;

    public function __construct(public readonly Intento $intento)
    {
    }

    public function build(): self
    {
        return $this
            ->subject('Resultado de tu evaluación — EVALUA-TEC')
            ->view('emails.resultado-no-aprobado', ['intento' => $this->intento]);
    }
}
