{{-- Fondo nocturno de los paneles (participante y administrador): cielo, estrellas
     que titilan y la silueta de las montañas. Estilos: .night-* (portal.css / admin.css). --}}
@php

    // Montañas del fondo: tres crestas suaves (suma de senos), más bajas y
    // discretas que en la portada, solo para dar continuidad visual.
    $cresta = function (float $base, float $altura, float $semilla): string {
        $puntos = [];
        for ($x = -40; $x <= 1640; $x += 20) {
            $y = $base - $altura * (0.6 * sin($x * 0.0038 + $semilla) + 0.3 * sin($x * 0.012 + $semilla * 2.1) + 0.1 * sin($x * 0.031 + $semilla * 3.7));
            $puntos[] = $x.' '.round($y, 1);
        }

        return 'M'.implode(' L', $puntos).' L1640 400 L-40 400 Z';
    };
@endphp
<div class="night" aria-hidden="true">
    <div class="night-sky"></div>
    <div class="night-stars">
        @foreach (range(0, 17) as $i)
            <span style="left: {{ fmod($i * 37.3 + 7, 100) }}%; top: {{ fmod($i * 23.7, 55) + 2 }}%; --t: {{ 3 + fmod($i * 0.7, 4) }}s; --d: -{{ fmod($i * 1.3, 6) }}s"></span>
        @endforeach
    </div>
    <svg class="night-mountains" viewBox="0 0 1600 400" preserveAspectRatio="xMidYMax slice">
        <defs>
            <linearGradient id="nm-1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2a2462"/><stop offset="1" stop-color="#110f30"/></linearGradient>
            <linearGradient id="nm-2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1a1748"/><stop offset="1" stop-color="#0a0921"/></linearGradient>
            <linearGradient id="nm-3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0e0d2c"/><stop offset="1" stop-color="#06061a"/></linearGradient>
        </defs>
        <path d="{{ $cresta(180, 70, 1.1) }}" fill="url(#nm-1)"/>
        <path d="{{ $cresta(260, 60, 3.4) }}" fill="url(#nm-2)"/>
        <path d="{{ $cresta(330, 45, 5.8) }}" fill="url(#nm-3)"/>
    </svg>
    <div class="night-grain"></div>
</div>
