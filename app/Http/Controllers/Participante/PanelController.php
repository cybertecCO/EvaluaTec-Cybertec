<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    /**
     * Placeholder del panel del participante: los datos se muestran de solo
     * lectura. El catálogo de capacitaciones asignadas se agrega en la
     * Fase 4.
     */
    public function __invoke(Request $request): View
    {
        return view('participante.panel', ['participante' => $request->user('participante')]);
    }
}
