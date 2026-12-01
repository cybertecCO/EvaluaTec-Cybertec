{{-- Las tres escenas animadas del carrusel de las portadas de acceso:
     capacitación (video) → evaluación → diploma verificado. Estilos en login.css. --}}
                {{-- 1. La capacitación: el video se reproduce y los pendientes se completan. --}}
                <div class="carousel-slide is-active" role="group" aria-roledescription="diapositiva" aria-label="1 de 3: Mira tus capacitaciones">
                    <svg class="scene" viewBox="0 0 300 420" role="img" aria-label="Ilustración: un video de capacitación se reproduce y los contenidos quedan completados">
                        <defs>
                            <linearGradient id="vd-screen" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#16233f" stop-opacity="0.95"/>
                                <stop offset="1" stop-color="#070c18" stop-opacity="0.95"/>
                            </linearGradient>
                        </defs>

                        <rect class="vd-screen" x="10" y="10" width="280" height="158" rx="14"/>
                        <g class="vd-wave">
                            <rect x="120" y="74" width="8" height="34" rx="3"/>
                            <rect x="134" y="60" width="8" height="48" rx="3"/>
                            <rect x="148" y="68" width="8" height="40" rx="3"/>
                            <rect x="162" y="52" width="8" height="56" rx="3"/>
                            <rect x="176" y="78" width="8" height="30" rx="3"/>
                        </g>
                        <g class="vd-play">
                            <circle cx="150" cy="89" r="28"/>
                            <path d="M142 75 L164 89 L142 103 Z"/>
                        </g>
                        <rect class="vd-track" x="26" y="146" width="248" height="4" rx="2"/>
                        <rect class="vd-fill" x="26" y="146" width="248" height="4" rx="2"/>

                        <text class="vd-title" x="12" y="202">Inducción SST</text>
                        <text class="sc-text sc-muted" x="12" y="222">3 videos · 1 material</text>

                        @foreach ([['y' => 240, 't' => 'Bienvenida', 'd' => '1.6s'], ['y' => 286, 't' => 'Uso de EPP', 'd' => '2.4s'], ['y' => 332, 't' => 'Plan de emergencias', 'd' => '3.2s']] as $item)
                            <rect class="vd-item" x="10" y="{{ $item['y'] }}" width="280" height="38" rx="10"/>
                            <circle class="vd-dot" cx="34" cy="{{ $item['y'] + 19 }}" r="9"/>
                            <g class="vd-ok" style="--d: {{ $item['d'] }}">
                                <circle cx="34" cy="{{ $item['y'] + 19 }}" r="9"/>
                                <path d="M29.5 {{ $item['y'] + 19 }} l3 3 6-6.5"/>
                            </g>
                            <text class="sc-text" x="54" y="{{ $item['y'] + 24 }}">{{ $item['t'] }}</text>
                            <text class="vd-pct vd-pct-wait" x="274" y="{{ $item['y'] + 24 }}" text-anchor="end" style="--d: {{ $item['d'] }}">0 %</text>
                            <text class="vd-pct vd-pct-done" x="274" y="{{ $item['y'] + 24 }}" text-anchor="end" style="--d: {{ $item['d'] }}">100 %</text>
                        @endforeach

                        <g class="sc-stamp" style="--d: 3.7s">
                            <rect x="10" y="382" width="186" height="30" rx="15"/>
                            <path d="M24 397 l5 5 9-10"/>
                            <text x="44" y="402">Evaluación habilitada</text>
                        </g>
                    </svg>
                </div>

                {{-- 2. La evaluación: el puntero elige la respuesta y se guarda al instante. --}}
                <div class="carousel-slide" role="group" aria-roledescription="diapositiva" aria-label="2 de 3: Presenta tu evaluación" aria-hidden="true">
                    <svg class="scene" viewBox="0 0 300 420" role="img" aria-label="Ilustración: se elige una respuesta en la evaluación y queda guardada">
                        <text class="qz-kicker" x="12" y="28">Pregunta 3 de 5</text>
                        <g class="qz-timer">
                            <rect x="206" y="10" width="84" height="28" rx="14"/>
                            <circle cx="224" cy="24" r="7"/>
                            <path d="M224 20 v4 l3 2"/>
                            <text x="238" y="28">08:42</text>
                        </g>
                        <rect class="qz-track" x="10" y="50" width="280" height="4" rx="2"/>
                        <rect class="qz-fill" x="10" y="50" width="280" height="4" rx="2"/>

                        <text class="qz-q" x="12" y="94">¿Qué haces primero ante un</text>
                        <text class="qz-q" x="12" y="116">accidente de trabajo?</text>

                        @foreach ([['y' => 140, 't' => 'Seguir trabajando sin avisar'], ['y' => 194, 't' => 'Asegurar la zona y reportar'], ['y' => 248, 't' => 'Esperar al día siguiente']] as $opcion)
                            <g class="qz-opt">
                                <rect x="10" y="{{ $opcion['y'] }}" width="280" height="44" rx="10"/>
                                <circle cx="36" cy="{{ $opcion['y'] + 22 }}" r="8"/>
                                <text class="sc-text" x="56" y="{{ $opcion['y'] + 27 }}">{{ $opcion['t'] }}</text>
                            </g>
                            @if ($loop->index === 1)
                                <g class="qz-opt qz-lit">
                                    <rect x="10" y="{{ $opcion['y'] }}" width="280" height="44" rx="10"/>
                                    <circle cx="36" cy="{{ $opcion['y'] + 22 }}" r="7"/>
                                    <text class="sc-text" x="56" y="{{ $opcion['y'] + 27 }}">{{ $opcion['t'] }}</text>
                                </g>
                            @endif
                        @endforeach

                        <circle class="qz-click" cx="240" cy="214" r="10"/>
                        <g transform="translate(240 214)">
                            <g class="qz-cursor">
                                <path d="M0 0 L0 18 L5 13.5 L9 21 L12 19.5 L8 12.5 L14.5 12.5 Z"/>
                            </g>
                        </g>

                        <g class="sc-stamp" style="--d: 2s">
                            <rect x="10" y="306" width="170" height="30" rx="15"/>
                            <path d="M24 321 l5 5 9-10"/>
                            <text x="44" y="326">Respuesta guardada</text>
                        </g>

                        <g class="qz-btn">
                            <rect x="10" y="362" width="280" height="46" rx="10"/>
                            <text x="150" y="390" text-anchor="middle">Siguiente pregunta →</text>
                        </g>
                    </svg>
                </div>

                {{-- 3. El diploma: un haz lo escanea, se sella y queda verificable. --}}
                <div class="carousel-slide" role="group" aria-roledescription="diapositiva" aria-label="3 de 3: Recibe tu diploma" aria-hidden="true">
                    <svg class="scene" viewBox="0 0 300 420" role="img" aria-label="Ilustración: el diploma se genera, se sella y queda verificado">
                        <defs>
                            <linearGradient id="dp-paper" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#16233f" stop-opacity="0.95"/>
                                <stop offset="1" stop-color="#0a1122" stop-opacity="0.92"/>
                            </linearGradient>
                            <linearGradient id="dp-trail" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#4d8dff" stop-opacity="0"/>
                                <stop offset="1" stop-color="#4d8dff" stop-opacity="0.38"/>
                            </linearGradient>
                            <filter id="dp-blur" x="-50%" y="-200%" width="200%" height="500%">
                                <feGaussianBlur stdDeviation="7"/>
                            </filter>
                        </defs>

                        <rect class="dp-paper" x="10" y="40" width="280" height="214" rx="12"/>
                        <rect class="dp-frame" x="20" y="50" width="260" height="194" rx="8"/>
                        <text class="dp-kicker" x="154" y="84" text-anchor="middle">DIPLOMA</text>

                        {{-- Cada dato aparece cuando el haz pasa por su renglón: 0,4 + (y − 40) / 120 s. --}}
                        <g class="rv" style="--d: 0.98s">
                            <rect class="rv-ph" x="115" y="101" width="70" height="10" rx="3"/>
                            <text class="rv-val sc-text sc-muted" x="150" y="110" text-anchor="middle">Otorgado a</text>
                        </g>
                        <g class="rv" style="--d: 1.25s">
                            <rect class="rv-ph" x="80" y="127" width="140" height="17" rx="4"/>
                            <text class="rv-val dp-name" x="150" y="142" text-anchor="middle">Laura Gómez</text>
                        </g>
                        <g class="rv" style="--d: 1.48s">
                            <rect class="rv-ph" x="95" y="161" width="110" height="11" rx="3"/>
                            <text class="rv-val dp-course" x="150" y="170" text-anchor="middle">Inducción en SST</text>
                        </g>
                        <g class="rv" style="--d: 1.7s">
                            <rect class="rv-ph" x="90" y="187" width="120" height="10" rx="3"/>
                            <text class="rv-val sc-text sc-muted" x="150" y="196" text-anchor="middle">Aprobado con 92 %</text>
                        </g>

                        <circle class="dp-seal-ring" cx="250" cy="216" r="16" pathLength="1"/>
                        <g class="dp-seal-core">
                            <circle cx="250" cy="216" r="11"/>
                            <path d="M250 209 L251.76 213.57 L256.66 213.84 L252.85 216.93 L254.11 221.66 L250 219 L245.89 221.66 L247.15 216.93 L243.34 213.84 L248.24 213.57 Z"/>
                        </g>

                        <g class="dp-beam">
                            <rect class="dp-beam-trail" x="6" y="16" width="288" height="24"/>
                            <rect x="2" y="37" width="296" height="8" fill="#4d8dff" filter="url(#dp-blur)"/>
                            <rect class="dp-beam-line" x="6" y="40" width="288" height="2" rx="1"/>
                        </g>

                        <rect class="dp-card" x="10" y="276" width="280" height="62" rx="12"/>
                        <g class="dp-qr">
                            <rect x="24" y="288" width="12" height="12" rx="2"/>
                            <rect x="50" y="288" width="12" height="12" rx="2"/>
                            <rect x="24" y="314" width="12" height="12" rx="2"/>
                            <rect x="40" y="304" width="6" height="6" rx="1"/>
                            <rect x="50" y="314" width="5" height="5" rx="1"/>
                            <rect x="57" y="321" width="5" height="5" rx="1"/>
                            <rect x="40" y="292" width="5" height="5" rx="1"/>
                        </g>
                        <text class="dp-code" x="74" y="303">EVT-7KQ4M9XT</text>
                        <text class="sc-text sc-muted" x="74" y="323">Verificable en línea</text>
                        <g class="sc-stamp" style="--d: 2.8s">
                            <rect x="184" y="293" width="96" height="28" rx="14"/>
                            <path d="M195 307 l4 4 8-9"/>
                            <text x="211" y="312">Verificado</text>
                        </g>

                        <g class="dp-mail">
                            <rect x="10" y="358" width="186" height="32" rx="16"/>
                            <rect x="24" y="368" width="17" height="12" rx="2"/>
                            <path d="M24 369.5 l8.5 6 8.5-6"/>
                            <text class="sc-text" x="50" y="379">Enviado a tu correo</text>
                        </g>
                    </svg>
                </div>
