@extends('layouts.admin')

@section('titulo', 'Dashboard')

@php
    $admin = auth()->user();
    $primerNombre = explode(' ', trim($admin->nombre))[0];
    $hora = (int) now()->format('G');
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
    $noAprobados = $totalResultados - $totalAprobados;
    $numero = fn ($n) => number_format($n, 0, ',', '.');

    $icono = [
        'empresas' => '<path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/>',
        'participantes' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9.5" r="2.3"/><path d="M3 20c0-3.1 2.6-5.3 6-5.3s6 2.2 6 5.3"/>',
        'capacitaciones' => '<circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/>',
        'evaluaciones' => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 13l2 2 4-4"/>',
        'diplomas' => '<circle cx="12" cy="9" r="5"/><path d="M9 13.5L7 21l5-3 5 3-2-7.5"/>',
        'areas' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'informes' => '<path d="M4 20V11M12 20V4M20 20v-7"/>',
        'usuarios' => '<path d="M12 3l7 3v6c0 5-3.5 7.5-7 9-3.5-1.5-7-4-7-9V6z"/><path d="M9.5 12l1.8 1.8L15 10"/>',
    ];
@endphp

@section('contenido')

    {{-- ============ Bienvenida ============ --}}
    <section class="adm-hero">
        <div>
            <p class="adm-kicker">{{ $saludo }} · {{ $admin->rolVisible() }}</p>
            <h1 class="adm-hero-title">Hola, <span class="adm-grad">{{ $primerNombre }}</span></h1>
            <p class="adm-hero-sub">
                @if ($esGeneral)
                    Resumen de todas las empresas activas en EVALUA-TEC.
                @else
                    Resumen de {{ $admin->empresa?->nombre ?? 'tu empresa' }}.
                @endif
            </p>
        </div>
        <div class="adm-hero-actions">
            <a class="adm-btn" href="{{ route('admin.informes.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icono['informes'] !!}</svg>
                Ver informes
            </a>
            @can('create', \App\Models\Participante::class)
                <a class="adm-btn is-primary" href="{{ route('admin.participantes.create') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Nuevo participante
                </a>
            @endcan
        </div>
    </section>

    {{-- ============ Requiere atención ============ --}}
    @php
        $pendientes = collect($alertas)->where('numero', '>', 0)->values();
        $enOrden = collect($alertas)->where('numero', 0)->values();
        $gravedad = [
            'critica' => ['Crítico', 'is-critical', '<path d="M12 3l9.5 17h-19z"/><path d="M12 10v4M12 17h.01"/>'],
            'alta' => ['Importante', 'is-high', '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16h.01"/>'],
            'media' => ['Revisar', 'is-medium', '<circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 1.5"/>'],
        ];
    @endphp
    <section class="adm-attention" aria-labelledby="titulo-atencion">
        <header class="adm-card-head">
            <h2 id="titulo-atencion">Requiere atención</h2>
            <span>{{ $pendientes->isEmpty() ? 'Todo en orden' : $pendientes->count().' '.($pendientes->count() === 1 ? 'asunto pendiente' : 'asuntos pendientes') }}</span>
        </header>

        @foreach ($pendientes as $alerta)
            @php
                [$etiqueta, $clase, $iconoGravedad] = $gravedad[$alerta['gravedad']];
            @endphp
            <article class="adm-alert {{ $clase }}">
                <span class="adm-alert-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $iconoGravedad !!}</svg></span>
                <strong class="adm-alert-num">{{ $numero($alerta['numero']) }}</strong>
                <div class="adm-alert-body">
                    <div class="adm-alert-title">
                        <h3>{{ $alerta['titulo'] }}</h3>
                        <span class="adm-alert-tag">{{ $etiqueta }}</span>
                    </div>
                    <p>{{ $alerta['descripcion'] }}</p>
                    @if (! empty($alerta['detalle']))
                        <ul class="adm-alert-detail">
                            @foreach ($alerta['detalle'] as $item)
                                <li>
                                    @if ($item['enlace'])
                                        <a href="{{ $item['enlace'] }}">{{ $item['texto'] }}</a>
                                    @else
                                        {{ $item['texto'] }}
                                    @endif
                                </li>
                            @endforeach
                            @if ($alerta['numero'] > count($alerta['detalle']))
                                <li class="adm-alert-more">y {{ $alerta['numero'] - count($alerta['detalle']) }} más</li>
                            @endif
                        </ul>
                    @endif
                </div>
                @if ($alerta['enlace'])
                    <a class="adm-btn" href="{{ $alerta['enlace'] }}">
                        {{ $alerta['accion'] }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @endif
            </article>
        @endforeach

        @if ($enOrden->isNotEmpty())
            <div class="adm-ok-row">
                @foreach ($enOrden as $alerta)
                    <span class="adm-ok">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4 4 10-10"/></svg>
                        {{ $alerta['ok_texto'] ?? match ($alerta['clave']) {
                            'sin_area' => 'Todos tienen área',
                            'sin_correo' => 'Correo configurado',
                            'correos_fallidos' => 'Sin correos fallidos',
                            'intentos_agotados' => 'Nadie agotó sus intentos',
                            'cierres' => 'Sin cierres esta semana',
                            default => $alerta['titulo'],
                        } }}
                    </span>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ============ Indicadores ============ --}}
    <section class="adm-kpis" aria-label="Indicadores">
        @if ($esGeneral)
            <a class="adm-kpi" href="{{ route('admin.empresas.index') }}">
                <span class="adm-kpi-icon is-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['empresas'] !!}</svg></span>
                <span class="adm-kpi-label">Empresas activas</span>
                <strong class="adm-kpi-value">{{ $numero($totalEmpresas) }}</strong>
            </a>
        @endif
        <a class="adm-kpi" href="{{ route('admin.participantes.index') }}">
            <span class="adm-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['participantes'] !!}</svg></span>
            <span class="adm-kpi-label">Participantes activos</span>
            <strong class="adm-kpi-value">{{ $numero($totalParticipantes) }}</strong>
        </a>
        <a class="adm-kpi" href="{{ route('admin.capacitaciones.index') }}">
            <span class="adm-kpi-icon is-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['capacitaciones'] !!}</svg></span>
            <span class="adm-kpi-label">Capacitaciones</span>
            <strong class="adm-kpi-value">{{ $numero($totalCapacitaciones) }}</strong>
        </a>
        <a class="adm-kpi" href="{{ route('admin.evaluaciones.index') }}">
            <span class="adm-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['evaluaciones'] !!}</svg></span>
            <span class="adm-kpi-label">Evaluaciones publicadas</span>
            <strong class="adm-kpi-value">{{ $numero($totalEvaluaciones) }}</strong>
        </a>
        <a class="adm-kpi" href="{{ route('admin.informes.index') }}">
            <span class="adm-kpi-icon is-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['diplomas'] !!}</svg></span>
            <span class="adm-kpi-label">Diplomas emitidos</span>
            <strong class="adm-kpi-value">{{ $numero($totalDiplomas) }}</strong>
        </a>
        <a class="adm-kpi" href="{{ route('admin.areas.index') }}">
            <span class="adm-kpi-icon is-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['areas'] !!}</svg></span>
            <span class="adm-kpi-label">Áreas</span>
            <strong class="adm-kpi-value">{{ $numero($totalAreas) }}</strong>
        </a>
    </section>

    @php
        $base = max(1, $embudo[0]['numero']);
    @endphp
    <div class="adm-grid is-funnel">
        {{-- ============ Embudo de participantes ============
             Barras horizontales de un solo tono (es magnitud, no identidad), ancho
             relativo a la primera etapa; entre etapas, cuántos no avanzaron. --}}
        <section class="adm-card" aria-labelledby="titulo-embudo">
            <header class="adm-card-head">
                <h2 id="titulo-embudo">Embudo de participantes</h2>
                <span>Porcentajes sobre los participantes asignados</span>
            </header>

            @if ($embudo[0]['numero'] === 0)
                <p class="adm-empty">Todavía no hay participantes con capacitaciones disponibles. Publica una capacitación y asígnala a un área para empezar a ver el embudo.</p>
            @else
                <ol class="adm-funnel">
                    @foreach ($embudo as $etapa)
                        @php($pctBase = round($etapa['numero'] / $base * 100))
                        @if (! $loop->first)
                            @php($anterior = $embudo[$loop->index - 1]['numero'])
                            @php($perdidos = $anterior - $etapa['numero'])
                            {{-- Solo se muestra la caída cuando la etapa baja (Presentaron puede
                                 superar a Completaron: hay evaluaciones sin capacitación). --}}
                            <li class="adm-funnel-drop">
                                @if ($perdidos > 0)
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>
                                    {{ $numero($perdidos) }} no avanzaron ({{ $anterior > 0 ? round($perdidos / $anterior * 100) : 0 }}%)
                                @endif
                            </li>
                        @endif
                        <li class="adm-funnel-step" title="{{ $etapa['titulo'] }}: {{ $numero($etapa['numero']) }} ({{ $pctBase }}% de los asignados)">
                            <span class="adm-funnel-name">
                                <strong>{{ $etapa['titulo'] }}</strong>
                                <small>{{ $etapa['ayuda'] }}</small>
                            </span>
                            <span class="adm-funnel-bar" aria-hidden="true"><span style="--valor: {{ $pctBase }}"></span></span>
                            <span class="adm-funnel-value">
                                <strong>{{ $numero($etapa['numero']) }}</strong>
                                <small>{{ $pctBase }}%</small>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        {{-- ============ Tasa de aprobación: cifra principal + medidor ============ --}}
        <section class="adm-card" aria-labelledby="titulo-aprobacion">
            <header class="adm-card-head">
                <h2 id="titulo-aprobacion">Tasa de aprobación</h2>
                <a href="{{ route('admin.informes.index') }}">Detalle</a>
            </header>

            @if ($totalResultados > 0)
                <p class="adm-rate-value">{{ $porcentajeAprobados }}<small>%</small></p>
                <p class="adm-rate-caption">de los intentos entregados fueron aprobados</p>
                <div class="adm-meter" role="img" aria-label="{{ $totalAprobados }} aprobados de {{ $totalResultados }} intentos entregados">
                    <span class="adm-meter-fill" style="--valor: {{ $porcentajeAprobados }}"></span>
                </div>
                <div class="adm-legend">
                    <span><i class="adm-dot-ok"></i> Aprobados <strong>{{ $numero($totalAprobados) }}</strong></span>
                    <span><i class="adm-dot-ko"></i> No aprobados <strong>{{ $numero($noAprobados) }}</strong></span>
                </div>
            @else
                <p class="adm-empty">Aún no hay intentos entregados. Cuando los participantes presenten evaluaciones, verás aquí su tasa de aprobación.</p>
            @endif
        </section>
    </div>

    {{-- ============ Últimos diplomas ============ --}}
    <div class="adm-grid is-single">
        <section class="adm-card" aria-labelledby="titulo-diplomas">
            <header class="adm-card-head">
                <h2 id="titulo-diplomas">Últimos diplomas emitidos</h2>
                <span>{{ $numero($totalDiplomas) }} en total</span>
            </header>

            <div class="adm-list">
                @forelse ($ultimosDiplomas as $certificado)
                    <div class="adm-list-item">
                        <span class="adm-seal" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['diplomas'] !!}</svg></span>
                        <span class="adm-list-body">
                            <strong>{{ $certificado->intento?->participante?->nombre_completo ?? 'Participante eliminado' }}</strong>
                            <small>{{ $certificado->intento?->evaluacion?->nombre ?? 'Evaluación eliminada' }} · <span class="mono">{{ $certificado->codigo_unico }}</span></small>
                        </span>
                        <span class="adm-when">{{ $certificado->generado_at?->locale('es')->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="adm-empty">Aún no se han emitido diplomas.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- ============ Resumen por empresa (solo administrador general) ============ --}}
    @if ($esGeneral)
        <section class="adm-card" style="margin-top: 18px;" aria-labelledby="titulo-empresas">
            <header class="adm-card-head">
                <h2 id="titulo-empresas">Resumen por empresa</h2>
                <span>Cada fila es independiente: nada se mezcla entre empresas</span>
            </header>

            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Empresa</th>
                            <th scope="col">Participantes</th>
                            <th scope="col">Áreas</th>
                            <th scope="col">Capacitaciones</th>
                            <th scope="col">Evaluaciones</th>
                            <th scope="col">Diplomas</th>
                            <th scope="col" style="text-align: right;">Aprobación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resumenPorEmpresa as $fila)
                            <tr>
                                <td><a href="{{ route('admin.empresas.show', $fila['empresa']) }}">{{ $fila['empresa']->nombre }}</a></td>
                                <td>{{ $numero($fila['participantes']) }}</td>
                                <td>{{ $numero($fila['areas']) }}</td>
                                <td>{{ $numero($fila['capacitaciones']) }}</td>
                                <td>{{ $numero($fila['evaluaciones']) }}</td>
                                <td>{{ $numero($fila['diplomas']) }}</td>
                                <td>
                                    @if ($fila['porcentaje_aprobacion'] !== null)
                                        <span class="adm-row-meter">
                                            <span class="adm-meter" role="img" aria-label="{{ $fila['porcentaje_aprobacion'] }} por ciento de aprobación">
                                                <span class="adm-meter-fill" style="--valor: {{ $fila['porcentaje_aprobacion'] }}"></span>
                                            </span>
                                            <b>{{ $fila['porcentaje_aprobacion'] }}%</b>
                                        </span>
                                    @else
                                        <span style="color: var(--text-faint);">Sin intentos</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="adm-empty" style="text-align: center;">Sin empresas activas todavía.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- ============ Accesos rápidos ============ --}}
    <h2 class="adm-section-title">Accesos rápidos</h2>
    <div class="adm-shortcuts">
        @if ($esGeneral)
            <a class="adm-shortcut" href="{{ route('admin.empresas.index') }}">
                <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['empresas'] !!}</svg></span>
                <span><strong>Empresas</strong><small>Clientes y su configuración</small></span>
            </a>
        @endif
        <a class="adm-shortcut" href="{{ route('admin.participantes.index') }}">
            <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['participantes'] !!}</svg></span>
            <span><strong>Participantes</strong><small>Importa y administra</small></span>
        </a>
        <a class="adm-shortcut" href="{{ route('admin.capacitaciones.index') }}">
            <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['capacitaciones'] !!}</svg></span>
            <span><strong>Capacitaciones</strong><small>Videos y materiales</small></span>
        </a>
        <a class="adm-shortcut" href="{{ route('admin.evaluaciones.index') }}">
            <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['evaluaciones'] !!}</svg></span>
            <span><strong>Evaluaciones</strong><small>Crea y publica</small></span>
        </a>
        @can('viewAny', \App\Models\PlantillaDiploma::class)
            <a class="adm-shortcut" href="{{ route('admin.plantillas-diploma.index') }}">
                <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['diplomas'] !!}</svg></span>
                <span><strong>Plantillas de diploma</strong><small>Diseño de certificados</small></span>
            </a>
        @endcan
        @can('viewAny', \App\Models\Administrador::class)
            <a class="adm-shortcut" href="{{ route('admin.administradores.index') }}">
                <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icono['usuarios'] !!}</svg></span>
                <span><strong>Usuarios</strong><small>Administradores y permisos</small></span>
            </a>
        @endcan
    </div>
@endsection
