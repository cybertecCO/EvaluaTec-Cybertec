<?php

namespace App\Jobs;

use App\Mail\DiplomaMail;
use App\Models\HistorialCorreo;
use App\Models\Intento;
use App\Services\Certificados\ServicioCertificados;
use App\Services\Correo\ServicioCorreoEmpresa;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Genera el diploma al momento y lo envía adjunto (no se guarda en el
 * servidor; ver ServicioCertificados). También lo usa "Reenviármelo" del
 * portal del participante: generarPara() reutiliza el certificado existente.
 *
 * Se encola cuando un intento resulta aprobado (ver ServicioIntentos::
 * entregar). Corre bajo el driver de cola 'database' (sin Redis ni worker
 * permanente): en Plesk lo procesa el cron de `php artisan schedule:run`
 * disparando `queue:work --stop-when-empty` (ver DEPLOY-PLESK.md).
 */
class GenerarYEnviarDiplomaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $intentoId)
    {
    }

    public function handle(ServicioCertificados $servicioCertificados, ServicioCorreoEmpresa $servicioCorreoEmpresa): void
    {
        $intento = Intento::with(['participante', 'resultado', 'empresaEnMomento'])->find($this->intentoId);

        if (! $intento || ! $intento->resultado?->aprobado) {
            return;
        }

        $certificado = $servicioCertificados->generarPara($intento);

        $historial = HistorialCorreo::create([
            'tipo' => HistorialCorreo::TIPO_APROBACION,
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
            $pdf = $servicioCertificados->pdfPara($certificado);
            Mail::mailer($mailer)->to($intento->participante->email)->send(
                new DiplomaMail($intento, $certificado, $pdf, $servicioCertificados->nombreArchivo($certificado))
            );
            $historial->marcarEnviado();
        } catch (\Throwable $e) {
            $historial->marcarFallido($e->getMessage());

            throw $e;
        }
    }
}
