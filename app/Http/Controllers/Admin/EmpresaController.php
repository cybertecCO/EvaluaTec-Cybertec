<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmpresaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Empresa::class);

        $administrador = $request->user();

        // Un administrador de empresa nunca ve el listado completo: solo su
        // propia empresa. Esto se refuerza además con EmpresaPolicy en
        // show/update, para que no baste con manipular la consulta aquí.
        $empresas = $administrador->esGeneral()
            ? Empresa::orderBy('nombre')->paginate(20)
            : Empresa::where('id', $administrador->empresa_id)->paginate(1);

        return view('admin.empresas.index', compact('empresas'));
    }

    public function create(): View
    {
        $this->authorize('create', Empresa::class);

        return view('admin.empresas.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Empresa::class);

        $datos = $this->validarDatos($request);

        $empresa = Empresa::create($datos + ['estado' => Empresa::ESTADO_ACTIVA]);

        Auditoria::registrar('crear', 'empresa', $empresa->id, null, $empresa->toArray());

        return redirect()
            ->route('admin.empresas.index')
            ->with('exito', 'Empresa creada correctamente.');
    }

    public function show(Empresa $empresa): View
    {
        $this->authorize('view', $empresa);

        return view('admin.empresas.edit', ['empresa' => $empresa, 'soloLectura' => true]);
    }

    public function edit(Empresa $empresa): View
    {
        $this->authorize('update', $empresa);

        return view('admin.empresas.edit', ['empresa' => $empresa, 'soloLectura' => false]);
    }

    public function update(Request $request, Empresa $empresa): RedirectResponse
    {
        $this->authorize('update', $empresa);

        $datosPrevios = $empresa->toArray();
        $datos = $this->validarDatos($request, $empresa->id);

        $empresa->update($datos);

        Auditoria::registrar('actualizar', 'empresa', $empresa->id, $datosPrevios, $empresa->toArray());

        return redirect()
            ->route('admin.empresas.index')
            ->with('exito', 'Empresa actualizada correctamente.');
    }

    /**
     * Una empresa con historial (participantes, resultados) nunca se
     * elimina físicamente; se archiva. Ver EmpresaPolicy::delete() y
     * self::destroy() para la única vía real de eliminación.
     */
    public function archivar(Empresa $empresa): RedirectResponse
    {
        $this->authorize('archivar', $empresa);

        $datosPrevios = $empresa->toArray();
        $empresa->update(['estado' => Empresa::ESTADO_ARCHIVADA]);

        Auditoria::registrar('archivar', 'empresa', $empresa->id, $datosPrevios, $empresa->toArray());

        return redirect()
            ->route('admin.empresas.index')
            ->with('exito', 'Empresa archivada.');
    }

    /**
     * Eliminación física, reservada al administrador general (súper
     * usuario de Cybertec) y solo cuando la empresa jamás tuvo actividad
     * real: sin participantes/resultados ni usuarios administrativos
     * propios (ver EmpresaPolicy::delete()). Si ya tiene algo de eso, la
     * policy deniega esto y la única vía sigue siendo archivar.
     */
    public function destroy(Empresa $empresa): RedirectResponse
    {
        $this->authorize('delete', $empresa);

        $datosPrevios = $empresa->toArray();
        $nombre = $empresa->nombre;
        $empresa->delete();

        Auditoria::registrar('eliminar', 'empresa', $empresa->id, $datosPrevios, null);

        return redirect()
            ->route('admin.empresas.index')
            ->with('exito', "Empresa \"{$nombre}\" eliminada.");
    }

    /**
     * Configuración SMTP propia de la empresa (ver ServicioCorreoEmpresa):
     * no hay remitente global de respaldo, así que sin esto los correos de
     * diploma y resultado no aprobado de esa empresa no se envían.
     */
    public function editarCorreo(Empresa $empresa): View
    {
        $this->authorize('gestionarCorreo', $empresa);

        return view('admin.empresas.correo', ['empresa' => $empresa]);
    }

    public function actualizarCorreo(Request $request, Empresa $empresa): RedirectResponse
    {
        $this->authorize('gestionarCorreo', $empresa);

        $datos = $request->validate([
            'smtp_host' => ['required', 'string', 'max:255'],
            'smtp_puerto' => ['required', 'integer', 'between:1,65535'],
            'smtp_usuario' => ['required', 'string', 'max:255'],
            'smtp_password' => [$empresa->smtp_password ? 'nullable' : 'required', 'string', 'max:255'],
            'smtp_cifrado' => ['nullable', 'in:tls,ssl'],
            'correo_remitente_nombre' => ['nullable', 'string', 'max:255'],
            'correo_remitente_email' => ['required', 'email', 'max:255'],
        ]);

        // Un campo en blanco significa "no cambiar la contraseña actual",
        // nunca "borrarla" — así el administrador no tiene que volver a
        // escribirla cada vez que solo quiere corregir el host o el puerto.
        if (blank($datos['smtp_password'])) {
            unset($datos['smtp_password']);
        }

        $datosPrevios = $empresa->toArray();
        $empresa->update($datos);

        Auditoria::registrar('actualizar_correo', 'empresa', $empresa->id, $datosPrevios, $empresa->toArray());

        return redirect()
            ->route('admin.empresas.correo.edit', $empresa)
            ->with('exito', 'Configuración de correo actualizada correctamente.');
    }

    public function alternarEstado(Empresa $empresa): RedirectResponse
    {
        $this->authorize('update', $empresa);

        $datosPrevios = $empresa->toArray();

        $empresa->update([
            'estado' => $empresa->estado === Empresa::ESTADO_ACTIVA
                ? Empresa::ESTADO_INACTIVA
                : Empresa::ESTADO_ACTIVA,
        ]);

        Auditoria::registrar('cambiar_estado', 'empresa', $empresa->id, $datosPrevios, $empresa->toArray());

        return redirect()
            ->route('admin.empresas.index')
            ->with('exito', 'Estado de la empresa actualizado.');
    }

    private function validarDatos(Request $request, ?int $empresaId = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'nit' => [
                'required', 'string', 'max:30',
                'unique:empresas,nit,'.($empresaId ?? 'NULL').',id',
            ],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email_contacto' => ['nullable', 'email', 'max:255'],
            'color_primario' => ['nullable', 'string', 'max:7'],
            'color_secundario' => ['nullable', 'string', 'max:7'],
            'porcentaje_aprobacion_default' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);
    }
}
