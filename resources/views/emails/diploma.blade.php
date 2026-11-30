<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; color: #1C1F26;">
    <p>Hola {{ $intento->participante->nombre_completo }},</p>

    <p>
        ¡Felicitaciones! Aprobaste la evaluación <strong>{{ $intento->evaluacion->nombre }}</strong>
        con un {{ rtrim(rtrim(number_format((float) $intento->resultado->porcentaje, 2), '0'), '.') }}%.
    </p>

    <p>Adjunto encontrarás tu diploma en PDF. También puedes verificar su autenticidad en cualquier momento con este enlace:</p>

    <p>
        <a href="{{ route('diplomas.verificar', $certificado->token_publico) }}" style="color: #1B92D0;">
            {{ route('diplomas.verificar', $certificado->token_publico) }}
        </a>
    </p>

    <p style="color: #6b7280; font-size: 12px;">
        Código de verificación: {{ $certificado->codigo_unico }} — también puedes escribir este código en
        {{ route('diplomas.verificar.buscar') }} para verificar el diploma sin necesidad del enlace.<br>
        Cybertec SAS — EVALUA-TEC
    </p>
</body>
</html>
