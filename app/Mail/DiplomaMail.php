<?php

namespace App\Mail;

use App\Models\Certificado;
use App\Models\Intento;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Deliberadamente no implementa ShouldQueue: ya se envía desde dentro de
 * GenerarYEnviarDiplomaJob (que sí está encolado). Si esta clase también se
 * encolara, Mail::send() solo la re-encolaría como un job aparte en vez de
 * enviarla de inmediato, y el try/catch del job que la despacha nunca vería
 * un fallo real de envío (quedaría marcada "enviado" en historial_correos
 * aunque el correo jamás saliera).
 */
class DiplomaMail extends Mailable
{
    use SerializesModels;

    /**
     * @param  string  $pdf  El diploma ya generado (binario): no se guarda en
     *                       el servidor, viaja solo como adjunto.
     */
    public function __construct(
        public readonly Intento $intento,
        public readonly Certificado $certificado,
        private readonly string $pdf,
        private readonly string $nombreArchivo = 'diploma.pdf',
    ) {
    }

    public function build(): self
    {
        return $this
            ->subject('¡Aprobaste! Tu diploma — EVALUA-TEC')
            ->view('emails.diploma', [
                'intento' => $this->intento,
                'certificado' => $this->certificado,
            ])
            ->attachData($this->pdf, $this->nombreArchivo, [
                'mime' => 'application/pdf',
            ]);
    }
}
