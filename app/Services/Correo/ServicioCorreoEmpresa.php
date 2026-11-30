<?php

namespace App\Services\Correo;

use App\Models\Empresa;

/**
 * Cada empresa envía sus correos desde su propia cuenta SMTP: no existe un
 * remitente global de respaldo (ver Empresa::tieneCorreoConfigurado()). Esta
 * clase registra en caliente un mailer exclusivo para la empresa dada, listo
 * para usarse con Mail::mailer($nombre)-&gt;send(...).
 */
class ServicioCorreoEmpresa
{
    public function mailerPara(Empresa $empresa): ?string
    {
        if (! $empresa->tieneCorreoConfigurado()) {
            return null;
        }

        $nombreMailer = "empresa_{$empresa->id}";

        config(["mail.mailers.{$nombreMailer}" => [
            'transport' => 'smtp',
            'host' => $empresa->smtp_host,
            'port' => $empresa->smtp_puerto,
            'username' => $empresa->smtp_usuario,
            'password' => $empresa->smtp_password,
            'encryption' => $empresa->smtp_cifrado,
        ]]);

        // Laravel resuelve el remitente ("from") de forma global, no por
        // mailer, así que se fija junto con la configuración de transporte.
        config(['mail.from' => [
            'address' => $empresa->correo_remitente_email,
            'name' => $empresa->correo_remitente_nombre ?: $empresa->nombre,
        ]]);

        return $nombreMailer;
    }
}
