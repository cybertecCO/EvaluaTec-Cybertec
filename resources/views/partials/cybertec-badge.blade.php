@php($variante = $variante ?? 'chip')
@if ($variante === 'chip')
    <div class="inline-flex flex-col items-center justify-center gap-1.5 px-4 py-2.5">
        <img src="{{ asset('images/cybertec-logo-color.png') }}" alt="Cybertec SAS" class="w-40 h-auto brightness-0 invert">
        <span class="text-[10px] text-white/70 font-medium tracking-wide text-center whitespace-nowrap">Informática y Telecomunicaciones</span>
    </div>
@else
    <img src="{{ asset('images/cybertec-logo-black.png') }}" alt="Cybertec SAS" class="{{ $clase ?? 'h-5' }} w-auto opacity-70">
@endif
