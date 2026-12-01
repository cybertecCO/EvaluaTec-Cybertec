<?php

namespace App\Jobs;

use App\Mail\ResultadoNoAprobadoMail;
use App\Models\HistorialCorreo;
use App\Models\Intento;
use App\Services\Correo\ServicioCorreoEmpresa;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class NotificarResultadoNoAprobadoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $intentoId)
    {
    }

    public function handle(ServicioCorreoEmpresa $servicioCorreoEmpresa): void
    {
        $intento = Intento::with(['participante', 'evaluacion', 'resultado', 'empresaEnMomento'])->find($this->intentoId);

        if (! $intento || $intento->resultado?->aprobado !== false) {
            return;
        }

        $historial = HistorialCorreo::create([
            'tipo' => HistorialCorreo::TIPO_NO_APROBACION,
            'intento_id' => $intento->id,
            'participante_id' => $intento->participante_id,
            'destinatario' => $intento->participante->email,
            'estado' => HistorialCorreo::ESTADO_PENDIENTE,
        ]);

        // No hay SMTP global de respaldo: cada empresa envía desde su propia
        // cuenta (ver ServicioCorreoEmpresa). Si no la configuró, el correo
        // queda marcado como fallido en vez de reintentar indefinidamente.
        $mailer = $servicioCorreoEmpresa->mailerPara($intento->empresaEnMomento);

        if (! $mailer) {
            $historial->marcarFallido('La cuenta de envío de EVALUA-TEC no está configurada (variables MAIL_* del .env).');

            return;
        }

        try {
            Mail::mailer($mailer)->to($intento->participante->email)->send(new ResultadoNoAprobadoMail($intento));
            $historial->marcarEnviado();
        } catch (\Throwable $e) {
            $historial->marcarFallido($e->getMessage());

            throw $e;
        }
    }
}
