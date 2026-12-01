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

    <div class="adm-grid">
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

        {{-- ============ Últimos diplomas ============ --}}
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
