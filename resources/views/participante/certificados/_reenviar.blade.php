{{-- Botón "Reenviármelo": el diploma no se guarda en el servidor, se genera y se manda al correo. --}}
<form method="POST" action="{{ route('participante.certificados.reenviar', $certificado) }}" class="form-reenviar">
    @csrf
    <button type="submit" class="{{ $clase ?? 'btn btn-ghost btn-pill' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
        {{ $texto ?? 'Reenviármelo' }}
    </button>
</form>
