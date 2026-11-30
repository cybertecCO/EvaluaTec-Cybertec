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

    public function __construct(
        public readonly Intento $intento,
        public readonly Certificado $certificado,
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
            ->attachFromStorageDisk('privado', $this->certificado->pdf_path, 'diploma.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}
