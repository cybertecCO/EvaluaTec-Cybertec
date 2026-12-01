{{-- Paisaje nocturno de las portadas de acceso (participante y administrador).
     Se incluye tal cual; los estilos viven en public/assets/css/login.css. --}}
@php
    // Paisaje de fondo: crestas de montaña generadas con una suma de senos (siempre
    // iguales, sin azar), de la más lejana (clara) a la más cercana (oscura).
    $cresta = function (float $base, float $altura, float $semilla): string {
        $puntos = [];
        for ($x = -40; $x <= 1640; $x += 16) {
            $y = $base - $altura * (
                0.55 * sin($x * 0.0042 + $semilla)
                + 0.28 * sin($x * 0.0115 + $semilla * 2.3)
                + 0.12 * sin($x * 0.029 + $semilla * 4.1)
                + 0.05 * sin($x * 0.083 + $semilla * 6.7)
            );
            $puntos[] = $x.' '.round($y, 1);
        }

        return 'M'.implode(' L', $puntos).' L1640 900 L-40 900 Z';
    };

    $capas = [
        ['base' => 470, 'alto' => 95, 'semilla' => 1.3, 'arriba' => '#5b509e', 'abajo' => '#2c2662'],
        ['base' => 548, 'alto' => 88, 'semilla' => 2.7, 'arriba' => '#3e3782', 'abajo' => '#1e1a4c'],
        ['base' => 628, 'alto' => 78, 'semilla' => 4.1, 'arriba' => '#29256a', 'abajo' => '#14123b'],
        ['base' => 712, 'alto' => 66, 'semilla' => 5.9, 'arriba' => '#1a184c', 'abajo' => '#0c0b29'],
        ['base' => 800, 'alto' => 52, 'semilla' => 7.4, 'arriba' => '#0f0e31', 'abajo' => '#07061a'],
    ];

    // Estrellas: posiciones fijas (pseudoaleatorias con semilla) solo en el cielo.
    // Cada una titila con su propio ritmo (t) y desfase (d); una de cada siete es
    // "brillante" y además dibuja un destello de cuatro puntas.
    $estrellas = [];
    for ($i = 0; $i < 70; $i++) {
        $estrellas[] = [
            'x' => (int) (fmod($i * 347.3 + 41, 1600)),
            'y' => (int) (fmod($i * 131.7, 400)) + 10,
            'r' => [0.9, 1.2, 1.6, 1.1][$i % 4],
            't' => round(2 + fmod($i * 0.73, 4), 2),
            'd' => -round(fmod($i * 1.37, 6), 2),
            'brillante' => $i % 7 === 3,
        ];
    }
@endphp
{{-- ============ Paisaje nocturno ============
     Por capas, de atrás hacia adelante: cielo → estrellas → luna → montañas → neblina → grano.
     Lo que se mueve (estrellas y neblina) es HTML: la GPU lo compone sin redibujar.
     Las montañas son un SVG estático: si algo se animara DENTRO del SVG, el navegador
     tendría que redibujar todo el paisaje (y difuminar de nuevo el vidrio) en cada cuadro. --}}
<div class="landscape" aria-hidden="true">
    <div class="sky"></div>

    <div class="stars">
        @foreach ($estrellas as $e)
            @if ($e['brillante'])
                <span class="star is-bright" style="left: {{ $e['x'] / 16 }}%; top: {{ $e['y'] / 9 }}%; --t: {{ $e['t'] + 1 }}s; --d: {{ $e['d'] }}s">
                    <svg viewBox="-7 -7 14 14"><path d="M0 -7 L1.3 -1.3 L7 0 L1.3 1.3 L0 7 L-1.3 1.3 L-7 0 L-1.3 -1.3 Z"/><circle r="1.8"/></svg>
                </span>
            @else
                <span class="star" style="left: {{ $e['x'] / 16 }}%; top: {{ $e['y'] / 9 }}%; --s: {{ $e['r'] * 2 }}px; --t: {{ $e['t'] }}s; --d: {{ $e['d'] }}s"></span>
            @endif
        @endforeach
    </div>

    <div class="moon"></div>

    <svg class="mountains" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMax slice">
        <defs>
            <linearGradient id="ls-niebla" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#cfc4ff" stop-opacity="0"/>
                <stop offset="0.5" stop-color="#cfc4ff" stop-opacity="0.16"/>
                <stop offset="1" stop-color="#cfc4ff" stop-opacity="0"/>
            </linearGradient>
            @foreach ($capas as $i => $capa)
                <linearGradient id="ls-capa{{ $i }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="{{ $capa['arriba'] }}"/>
                    <stop offset="1" stop-color="{{ $capa['abajo'] }}"/>
                </linearGradient>
            @endforeach
        </defs>

        @foreach ($capas as $i => $capa)
            <path d="{{ $cresta($capa['base'], $capa['alto'], $capa['semilla']) }}" fill="url(#ls-capa{{ $i }})"/>
            @if ($i < 3)
                {{-- Neblina quieta que se asienta en el valle detrás de la siguiente cresta. --}}
                <rect x="-100" y="{{ $capa['base'] - 10 }}" width="1800" height="150" fill="url(#ls-niebla)"/>
            @endif
        @endforeach
    </svg>

    {{-- Neblina que se desplaza despacio por delante de las montañas. --}}
    <div class="mist m1"></div>
    <div class="mist m2"></div>

    <div class="landscape-grain"></div>
</div>
