<?php

namespace App\Services\Correo;

use App\Models\Empresa;
use Illuminate\Support\Facades\Mail;

/**
 * Todos los correos de la plataforma (diploma y aviso de no aprobado) salen de
 * UNA sola cuenta: la de EVALUA-TEC (evalua-tec@cybertec.com.co), configurada
 * con las variables MAIL_* del .env (ver config/mail.php → general).
 *
 * Antes cada empresa configuraba su propia cuenta SMTP; eso ya no se usa (las
 * columnas smtp_* de empresas se conservan, pero la app no las lee).
 *
 * Se mantiene el parámetro $empresa en mailerPara() para no cambiar a quienes
 * ya lo llaman (los jobs de diploma y de no aprobado).
 */
class ServicioCorreoEmpresa
{
    /** ¿Está configurada la cuenta de envío de EVALUA-TEC en el .env? */
    public static function hayCorreoGeneral(): bool
    {
        return (bool) config('mail.general.habilitado');
    }

    /** Nombre del mailer para enviar, o null si la cuenta de EVALUA-TEC no está configurada. */
    public function mailerPara(Empresa $empresa): ?string
    {
        if (! self::hayCorreoGeneral()) {
            return null;
        }

        // Siempre con el remitente de EVALUA-TEC. Se descarta el mailer guardado en
        // memoria (el worker de la cola no se reinicia) para que tome la
        // configuración vigente del .env.
        config(['mail.from' => config('mail.general.from')]);
        Mail::purge('smtp');

        return 'smtp';
    }
}
