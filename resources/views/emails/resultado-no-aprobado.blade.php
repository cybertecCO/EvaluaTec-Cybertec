@extends('emails.layout')

@php
    $participante = $intento->participante;
    $evaluacion = $intento->evaluacion;
    $resultado = $intento->resultado;
    $primerNombre = \Illuminate\Support\Str::of($participante->nombre_completo)->explode(' ')->first();
    $porcentaje = rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.');
    $minimo = (int) $evaluacion->porcentaje_aprobacion;
    $nota = max(0, min(100, (float) $resultado->porcentaje));

    // Mismo cálculo que IntentoController::resultado().
    $usados = \App\Models\Intento::where('participante_id', $participante->id)
        ->where('evaluacion_id', $evaluacion->id)
        ->whereIn('estado', [\App\Models\Intento::ESTADO_ENTREGADO, \App\Models\Intento::ESTADO_VENCIDO])
        ->count();
    $restantes = max(0, $evaluacion->intentosMaximosPara($participante->empresa_id) - $usados);
@endphp

@section('titulo', 'Resultado de tu evaluación')
@section('preheader', "Obtuviste {$porcentaje}% en {$evaluacion->nombre}. ".($restantes ? "Te quedan {$restantes} ".($restantes === 1 ? 'intento' : 'intentos').'.' : 'Consulta con tu administrador.'))
@section('color', '#f59e0b')
@section('franja', 'linear-gradient(90deg,#f59e0b,#7c4dff)')

@section('contenido')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        {{-- Encabezado --}}
        <tr>
            <td align="center" style="padding:34px 32px 8px;">
                <div style="font-size:44px; line-height:1;">&#128170;</div>
                <div style="margin-top:14px; display:inline-block; padding:5px 14px; border-radius:999px; background-color:#fef3c7; color:#b45309; font:700 11px Arial,Helvetica,sans-serif; letter-spacing:1.5px;">AÚN NO APROBADA</div>
                {{-- "Casi" solo si quedó cerca del mínimo (70 % o más de lo exigido). --}}
                <h1 style="margin:14px 0 6px; font:800 26px/1.25 Arial,Helvetica,sans-serif; color:#14123a;">
                    {{ $nota >= $minimo * 0.7 ? '¡Casi lo logras' : '¡No te rindas' }}, {{ $primerNombre }}!
                </h1>
                <p style="margin:0; font:15px/1.6 Arial,Helvetica,sans-serif; color:#55527a;">
                    Presentaste <strong style="color:#14123a;">{{ $evaluacion->nombre }}</strong>
                    y no alcanzaste el mínimo para aprobar esta vez.
                </p>
            </td>
        </tr>

        {{-- Nota vs. mínimo --}}
        <tr>
            <td style="padding:24px 38px 4px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="font:600 12px Arial,Helvetica,sans-serif; color:#7c79a3;">Tu nota</td>
                        <td align="right" style="font:600 12px Arial,Helvetica,sans-serif; color:#7c79a3;">Mínimo para aprobar: <strong style="color:#14123a;">{{ $minimo }}%</strong></td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding:4px 0 10px; font:800 34px/1 Arial,Helvetica,sans-serif; color:#14123a;">{{ $porcentaje }}<span style="font-size:18px;">%</span></td>
                    </tr>
                    {{-- Barra: relleno = nota; la marca del mínimo se dibuja con dos celdas. --}}
                    <tr>
                        <td colspan="2">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-radius:999px; background-color:#efedf8;">
                                <tr>
                                    @if ($nota > 0)
                                        <td width="{{ round($nota) }}%" height="14" bgcolor="#f59e0b" style="height:14px; border-radius:999px; background-color:#f59e0b; background-image:linear-gradient(90deg,#fbbf24,#f59e0b); font-size:0; line-height:0;">&nbsp;</td>
                                    @endif
                                    <td height="14" style="height:14px; font-size:0; line-height:0;">&nbsp;</td>
                                </tr>
                            </table>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="{{ max(1, min(99, $minimo)) }}%" style="font-size:0; line-height:0;">&nbsp;</td>
                                    <td style="padding-top:4px; font:700 11px Arial,Helvetica,sans-serif; color:#16a34a; white-space:nowrap;">&#9650; {{ $minimo }}%</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Intentos --}}
        <tr>
            <td style="padding:18px 34px 4px;">
                {{-- Dos variantes completas (azul = le quedan intentos, roja = no) en vez de
                     colores calculados dentro de style="": así el CSS queda limpio. --}}
                @if ($restantes)
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                       style="border:1px solid #dbe4ff; border-radius:14px; background-color:#f5f8ff;">
                    <tr>
                        <td width="58" align="center" valign="middle" style="padding:16px 0 16px 14px;">
                            <div style="width:44px; height:44px; border-radius:12px; background-color:#2f6bff; color:#ffffff; font:800 20px/44px Arial,Helvetica,sans-serif; text-align:center;">{{ $restantes }}</div>
                        </td>
                @else
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                       style="border:1px solid #fde2e2; border-radius:14px; background-color:#fff7f7;">
                    <tr>
                        <td width="58" align="center" valign="middle" style="padding:16px 0 16px 14px;">
                            <div style="width:44px; height:44px; border-radius:12px; background-color:#e11d48; color:#ffffff; font:800 20px/44px Arial,Helvetica,sans-serif; text-align:center;">0</div>
                        </td>
                @endif
                        <td valign="middle" style="padding:16px 16px 16px 12px; font:14px/1.5 Arial,Helvetica,sans-serif; color:#55527a;">
                            @if ($restantes)
                                <div style="font:700 15px Arial,Helvetica,sans-serif; color:#14123a;">Te {{ $restantes === 1 ? 'queda 1 intento' : "quedan {$restantes} intentos" }}</div>
                                Repasa el contenido y vuelve a presentarla cuando estés listo.
                            @else
                                <div style="font:700 15px Arial,Helvetica,sans-serif; color:#14123a;">Ya usaste todos tus intentos</div>
                                Si necesitas otra oportunidad, consulta con el administrador de tu empresa.
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Botón --}}
        <tr>
            <td align="center" style="padding:24px 32px 32px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td align="center" bgcolor="#4b5cff" style="border-radius:12px; background-color:#4b5cff; background-image:linear-gradient(135deg,#2f6bff,#7c4dff);">
                            <a href="{{ $evaluacion->capacitacion_id && $restantes ? route('participante.capacitaciones.show', $evaluacion->capacitacion_id) : route('participante.evaluaciones.index') }}" target="_blank"
                               style="display:inline-block; padding:15px 30px; font:700 15px Arial,Helvetica,sans-serif; color:#ffffff; text-decoration:none; border-radius:12px;">
                                {{ $evaluacion->capacitacion_id && $restantes ? 'Repasar la capacitación' : 'Ir a mis evaluaciones' }} &rarr;
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
@endsection
