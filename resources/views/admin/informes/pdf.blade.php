<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: Helvetica, Arial, sans-serif; color: #1C1F26; font-size: 11px; }
    h1 { color: #181D5E; font-size: 18px; margin-bottom: 4px; }
    .subtitulo { color: #6b7280; font-size: 11px; margin-bottom: 16px; }
    .indicadores { width: 100%; margin-bottom: 16px; }
    .indicadores td { padding: 8px; text-align: center; border: 1px solid #e5e7eb; }
    .indicadores .valor { font-size: 16px; font-weight: bold; color: #181D5E; }
    table.detalle { width: 100%; border-collapse: collapse; }
    table.detalle th, table.detalle td { border: 1px solid #e5e7eb; padding: 4px 6px; text-align: left; }
    table.detalle th { background: #f9fafb; }
    .aprobado { color: #15803d; font-weight: bold; }
    .no-aprobado { color: #b91c1c; font-weight: bold; }
    .filtros { font-size: 10px; color: #6b7280; margin-bottom: 12px; }
</style>
</head>
<body>
    <h1>Informe de resultados — EVALUA-TEC</h1>
    <p class="subtitulo">Generado el {{ now()->format('d/m/Y H:i') }} — Cybertec SAS</p>

    @if (! empty($filtros))
        <p class="filtros">
            Filtros: {{ collect($filtros)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' · ') }}
        </p>
    @endif

    <table class="indicadores">
        <tr>
            <td><div class="valor">{{ $indicadores['total'] }}</div>Intentos entregados</td>
            <td><div class="valor">{{ $indicadores['aprobados'] }}</div>Aprobados</td>
            <td><div class="valor">{{ $indicadores['no_aprobados'] }}</div>No aprobados</td>
            <td><div class="valor">{{ $indicadores['porcentaje_promedio'] }}%</div>Puntaje promedio</td>
            <td><div class="valor">{{ $indicadores['participantes_unicos'] }}</div>Participantes únicos</td>
        </tr>
    </table>

    @if ($limitado)
        <p class="filtros">Este resumen muestra las primeras 500 filas. Descarga el Excel o CSV para el detalle completo.</p>
    @endif

    <table class="detalle">
        <thead>
            <tr>
                <th>Participante</th>
                <th>Empresa</th>
                <th>Evaluación</th>
                <th>Intento</th>
                <th>%</th>
                <th>Estado</th>
                <th>Entregado</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($resultados as $resultado)
                @php($intento = $resultado->intento)
                <tr>
                    <td>{{ $intento->participante->nombre_completo }}</td>
                    <td>{{ $intento->empresaEnMomento->nombre }}</td>
                    <td>{{ $intento->evaluacion->nombre }}</td>
                    <td>#{{ $intento->numero_intento }}</td>
                    <td>{{ rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.') }}%</td>
                    <td class="{{ $resultado->aprobado ? 'aprobado' : 'no-aprobado' }}">
                        {{ $resultado->aprobado ? 'Aprobado' : 'No aprobado' }}
                    </td>
                    <td>{{ optional($intento->entregado_at)->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
