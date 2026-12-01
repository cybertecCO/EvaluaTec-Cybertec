@extends('emails.layout')

@php
    $participante = $intento->participante;
    $evaluacion = $intento->evaluacion;
    $resultado = $intento->resultado;
    $primerNombre = \Illuminate\Support\Str::of($participante->nombre_completo)->explode(' ')->first();
    $porcentaje = rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.');
    $urlVerificar = route('diplomas.verificar', $certificado->token_publico);
@endphp

@section('titulo', '¡Aprobaste! Tu diploma')
@section('preheader', "¡Felicitaciones, {$primerNombre}! Aprobaste {$evaluacion->nombre} con {$porcentaje}%. Tu diploma va adjunto.")
@section('color', '#16a34a')
@section('franja', 'linear-gradient(90deg,#22c55e,#2f6bff,#7c4dff)')

@section('contenido')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        {{-- Encabezado --}}
        <tr>
            <td align="center" style="padding:34px 32px 8px;">
                <div style="font-size:46px; line-height:1;">&#127891;</div>
                <div style="margin-top:14px; display:inline-block; padding:5px 14px; border-radius:999px; background-color:#dcfce7; color:#15803d; font:700 11px Arial,Helvetica,sans-serif; letter-spacing:1.5px;">EVALUACIÓN APROBADA</div>
                <h1 style="margin:14px 0 6px; font:800 27px/1.25 Arial,Helvetica,sans-serif; color:#14123a;">¡Felicitaciones, {{ $primerNombre }}!</h1>
                <p style="margin:0; font:15px/1.6 Arial,Helvetica,sans-serif; color:#55527a;">
                    Aprobaste <strong style="color:#14123a;">{{ $evaluacion->nombre }}</strong>
                    @if ($evaluacion->capacitacion)
                        <br>de la capacitación {{ $evaluacion->capacitacion->nombre }}
                    @endif
                </p>
            </td>
        </tr>

        {{-- Calificación --}}
        <tr>
            <td align="center" style="padding:22px 32px 6px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td width="132" height="132" align="center" valign="middle"
                            style="width:132px; height:132px; border-radius:50%; border:8px solid #22c55e; background-color:#f0fdf4;">
                            <div style="font:800 36px/1 Arial,Helvetica,sans-serif; color:#14123a;">{{ $porcentaje }}<span style="font-size:20px;">%</span></div>
                            <div style="font:700 10px Arial,Helvetica,sans-serif; letter-spacing:1.5px; color:#15803d; margin-top:6px;">TU NOTA</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Datos rápidos --}}
        <tr>
            <td style="padding:16px 28px 4px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td width="33%" align="center" style="padding:6px;">
                            <div style="background-color:#f4f3fb; border-radius:12px; padding:12px 6px;">
                                <div style="font:600 10px Arial,Helvetica,sans-serif; letter-spacing:1px; color:#7c79a3;">MÍNIMO</div>
                                <div style="font:800 17px Arial,Helvetica,sans-serif; color:#14123a; margin-top:4px;">{{ (int) $evaluacion->porcentaje_aprobacion }}%</div>
                            </div>
                        </td>
                        <td width="34%" align="center" style="padding:6px;">
                            <div style="background-color:#f4f3fb; border-radius:12px; padding:12px 6px;">
                                <div style="font:600 10px Arial,Helvetica,sans-serif; letter-spacing:1px; color:#7c79a3;">{{ $evaluacion->mostrar_puntaje ? 'CORRECTAS' : 'INTENTO' }}</div>
                                <div style="font:800 17px Arial,Helvetica,sans-serif; color:#14123a; margin-top:4px;">
                                    {{ $evaluacion->mostrar_puntaje ? $resultado->correctas.' de '.$resultado->preguntas_totales : '#'.$intento->numero_intento }}
                                </div>
                            </div>
                        </td>
                        <td width="33%" align="center" style="padding:6px;">
                            <div style="background-color:#f4f3fb; border-radius:12px; padding:12px 6px;">
                                <div style="font:600 10px Arial,Helvetica,sans-serif; letter-spacing:1px; color:#7c79a3;">FECHA</div>
                                <div style="font:800 17px Arial,Helvetica,sans-serif; color:#14123a; margin-top:4px;">{{ $intento->entregado_at?->format('d/m/Y') }}</div>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Diploma adjunto --}}
        <tr>
            <td style="padding:18px 34px 6px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                       style="border:1px solid #e4e1f7; border-radius:14px; background-color:#fbfaff;">
                    <tr>
                        <td width="64" valign="middle" style="padding:16px 0 16px 16px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="46" height="56" align="center" valign="middle" bgcolor="#e11d48"
                                        style="width:46px; height:56px; border-radius:8px; background-color:#e11d48; color:#ffffff; font:800 12px Arial,Helvetica,sans-serif; letter-spacing:.5px;">PDF</td>
                                </tr>
                            </table>
                        </td>
                        <td valign="middle" style="padding:16px 16px 16px 12px; font:14px/1.5 Arial,Helvetica,sans-serif; color:#55527a;">
                            <div style="font:700 15px Arial,Helvetica,sans-serif; color:#14123a;">Tu diploma va adjunto &#128206;</div>
                            Descárgalo desde este correo. Código de verificación:
                            <span style="display:inline-block; margin-top:4px; padding:3px 9px; border-radius:6px; background-color:#ecebff; color:#3b2fd1; font:700 13px 'Courier New',Courier,monospace; letter-spacing:.5px;">{{ $certificado->codigo_unico }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Botón --}}
        <tr>
            <td align="center" style="padding:24px 32px 8px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td align="center" bgcolor="#4b5cff" style="border-radius:12px; background-color:#4b5cff; background-image:linear-gradient(135deg,#2f6bff,#7c4dff);">
                            <a href="{{ $urlVerificar }}" target="_blank"
                               style="display:inline-block; padding:15px 30px; font:700 15px Arial,Helvetica,sans-serif; color:#ffffff; text-decoration:none; border-radius:12px;">
                                Verificar mi diploma &rarr;
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Cómo se verifica --}}
        <tr>
            <td style="padding:16px 34px 32px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1px solid #eeecf8;">
                    <tr>
                        <td style="padding-top:18px; font:13px/1.6 Arial,Helvetica,sans-serif; color:#6b6893;">
                            <strong style="color:#14123a;">&#128274; Diploma verificable.</strong>
                            Cualquier persona puede comprobar que es auténtico escaneando el código QR del diploma
                            o escribiendo el código en <a href="{{ route('diplomas.verificar.buscar') }}" style="color:#3b5bff;">{{ preg_replace('#^https?://#', '', route('diplomas.verificar.buscar')) }}</a>.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
@endsection
