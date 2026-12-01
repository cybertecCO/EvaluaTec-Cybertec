{{--
    Base de los correos de EVALUA-TEC. Hecho con tablas y estilos en línea a
    propósito: es lo único que Gmail, Outlook y los celulares muestran igual
    (no admiten hojas de estilo ni diseño moderno). Sin imágenes externas: el
    logo y los íconos son texto, así se ve bien aunque el correo bloquee imágenes.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('titulo', 'EVALUA-TEC')</title>
</head>
<body style="margin:0; padding:0; background-color:#0b0a24; -webkit-text-size-adjust:100%;">
    {{-- Texto de vista previa (lo que se ve en la bandeja junto al asunto). --}}
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">@yield('preheader')&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#0b0a24" style="background-color:#0b0a24; background-image:linear-gradient(180deg,#120f3a 0%,#0b0a24 60%);">
        <tr>
            <td align="center" style="padding:28px 12px 36px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px;">

                    {{-- Marca --}}
                    <tr>
                        <td style="padding:0 6px 20px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="38" height="38" align="center" valign="middle" bgcolor="#4b5cff"
                                        style="width:38px; height:38px; border-radius:11px; background-color:#4b5cff; background-image:linear-gradient(135deg,#2f6bff,#7c4dff); color:#ffffff; font:700 20px/38px Arial,Helvetica,sans-serif;">&#10003;</td>
                                    <td style="padding-left:11px; font:800 19px Arial,Helvetica,sans-serif; letter-spacing:1px; color:#ffffff;">
                                        EVALUA<span style="color:#7aa2ff;">-TEC</span>
                                        <div style="font:600 10px Arial,Helvetica,sans-serif; letter-spacing:2px; color:#8f8ab8; margin-top:2px;">CYBERTEC SAS</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Tarjeta principal --}}
                    <tr>
                        <td bgcolor="#ffffff" style="background-color:#ffffff; border-radius:18px; overflow:hidden;">
                            {{-- Franja de color arriba (verde = aprobado, ámbar = no aprobado). --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr><td height="6" bgcolor="@yield('color', '#2f6bff')" style="height:6px; line-height:6px; font-size:0; background-color:@yield('color', '#2f6bff'); background-image:@yield('franja', 'linear-gradient(90deg,#2f6bff,#7c4dff)'); border-radius:18px 18px 0 0;">&nbsp;</td></tr>
                            </table>
                            @yield('contenido')
                        </td>
                    </tr>

                    {{-- Pie --}}
                    <tr>
                        <td align="center" style="padding:22px 18px 0; font:12px/1.6 Arial,Helvetica,sans-serif; color:#8f8ab8;">
                            Este correo lo envía <strong style="color:#c9c3ee;">EVALUA-TEC</strong>, la plataforma de capacitaciones de Cybertec SAS.<br>
                            Por favor no respondas a este mensaje: si tienes dudas, consulta con el administrador de tu empresa.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
