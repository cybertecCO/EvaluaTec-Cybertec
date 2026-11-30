<?php

namespace App\Http\Controllers\Admin;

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
        return view('auth.login');
    }

    public function iniciarSesion(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Rate limiting básico contra fuerza bruta en el login administrativo.
        $llave = 'login:'.$request->ip().'|'.$credenciales['email'];

        if (RateLimiter::tooManyAttempts($llave, 5)) {
            $segundos = RateLimiter::availableIn($llave);

            throw ValidationException::withMessages([
                'email' => "Demasiados intentos. Intenta de nuevo en {$segundos} segundos.",
            ]);
        }

        if (! Auth::attempt($credenciales, $request->boolean('recordar'))) {
            RateLimiter::hit($llave, 60);

            Auditoria::registrar('login_fallido', 'administrador', null, null, [
                'email' => $credenciales['email'],
            ]);

            throw ValidationException::withMessages([
                'email' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        RateLimiter::clear($llave);

        $administrador = Auth::user();

        if (! $administrador->estaActivo()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Esta cuenta de administrador está inactiva.',
            ]);
        }

        $request->session()->regenerate();

        Auditoria::registrar('login', 'administrador', $administrador->id);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function cerrarSesion(Request $request): RedirectResponse
    {
        Auditoria::registrar('logout', 'administrador', Auth::id());

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
