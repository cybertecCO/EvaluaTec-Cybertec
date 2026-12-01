<?php

namespace App\Http\Controllers;

use App\Models\Certificado;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Verificación pública de un diploma, por dos caminos: el enlace con token
 * (QR o enlace del correo, mostrar()) o buscando a mano el código único
 * impreso en el diploma (buscar()) — para quien solo tiene el PDF/una copia
 * física y no el enlace. Ambos caminos, sin necesidad de iniciar sesión, y
 * ninguno expone el documento de identidad completo (ver Participante::
 * documentoOculto).
 */
class DiplomaVerificacionController extends Controller
{
    public function buscar(Request $request): View
    {
        $codigo = trim((string) $request->query('codigo', ''));
        $certificado = null;
        $noEncontrado = false;

        if ($codigo !== '') {
            $certificado = $this->buscarPorCodigo($codigo);
            $noEncontrado = ! $certificado;
        }

        return view('diplomas.verificar', [
            'certificado' => $certificado,
            'noEncontrado' => $noEncontrado,
            'codigoBuscado' => $codigo,
        ]);
    }

    public function mostrar(string $token): View
    {
        $certificado = Certificado::where('token_publico', $token)
            ->with(['intento.participante', 'intento.evaluacion.capacitacion', 'intento.resultado', 'intento.empresaEnMomento'])
            ->firstOrFail();

        return view('diplomas.verificar', ['certificado' => $certificado, 'noEncontrado' => false, 'codigoBuscado' => null]);
    }

    private function buscarPorCodigo(string $codigo): ?Certificado
    {
        return Certificado::where('codigo_unico', strtoupper($codigo))
            ->with(['intento.participante', 'intento.evaluacion.capacitacion', 'intento.resultado', 'intento.empresaEnMomento'])
            ->first();
    }
}
