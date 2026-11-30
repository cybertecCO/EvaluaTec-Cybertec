<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function mostrarFormulario(): View
    {
        return view('participante.login');
    }

    public function iniciarSesion(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'numero_documento' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $llave = 'login-participante:'.$request->ip().'|'.$credenciales['numero_documento'];

        if (RateLimiter::tooManyAttempts($llave, 5)) {
            $segundos = RateLimiter::availableIn($llave);

            throw ValidationException::withMessages([
                'numero_documento' => "Demasiados intentos. Intenta de nuevo en {$segundos} segundos.",
            ]);
        }

        if (! Auth::guard('participante')->attempt($credenciales, $request->boolean('recordar'))) {
            RateLimiter::hit($llave, 60);

            Auditoria::registrar('login_fallido', 'participante', null, null, [
                'numero_documento' => $credenciales['numero_documento'],
            ]);

            throw ValidationException::withMessages([
                'numero_documento' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        RateLimiter::clear($llave);

        $participante = Auth::guard('participante')->user();

        if (! $participante->estaActivo()) {
            Auth::guard('participante')->logout();

            throw ValidationException::withMessages([
                'numero_documento' => 'Esta cuenta está inactiva. Contacta a tu administrador.',
            ]);
        }

        $request->session()->regenerate();

        Auditoria::registrar('login_participante', 'participante', $participante->id);

        return redirect()->intended(route('participante.panel'));
    }

    public function cerrarSesion(Request $request): RedirectResponse
    {
        Auditoria::registrar('logout', 'participante', Auth::guard('participante')->id());

        Auth::guard('participante')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inicio');
    }
}
