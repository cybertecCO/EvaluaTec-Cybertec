<?php

namespace App\Services\Importacion;

use App\Models\Administrador;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\Participante;
use App\Models\ParticipanteHistorial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Orquesta la importación masiva de participantes en dos pasos:
 * previsualizar() valida sin escribir nada, confirmar() aplica los cambios.
 *
 * El archivo subido se guarda temporalmente en el disco privado mientras el
 * administrador revisa la vista previa, y se borra al confirmar (o queda
 * disponible para que expire solo, ver limpieza de temporales en
 * DEPLOY-PLESK.md).
 */
class ImportadorParticipantes
{
    private const CAMPOS_COMPARABLES = [
        'nombre_completo', 'tipo_documento', 'email', 'empresa_id', 'cargo', 'dependencia',
    ];

    public function __construct(private readonly LectorArchivoParticipantes $lector)
    {
    }

    public function previsualizar(UploadedFile $archivo, Administrador $administrador): array
    {
        $token = (string) Str::uuid();
        $extension = strtolower($archivo->getClientOriginalExtension());
        $rutaRelativa = "importaciones/{$token}.{$extension}";

        Storage::disk('local')->putFileAs('importaciones', $archivo, "{$token}.{$extension}");

        $filas = $this->procesarFilas($rutaRelativa, $extension, $administrador, escribir: false);

        return [
            'token' => $token,
            'extension' => $extension,
            'filas' => $filas,
            'resumen' => $this->resumir($filas),
        ];
    }

    public function confirmar(string $token, string $extension, Administrador $administrador): array
    {
        $rutaRelativa = "importaciones/{$token}.{$extension}";

        if (! Storage::disk('local')->exists($rutaRelativa)) {
            throw new RuntimeException('El archivo de importación expiró o ya fue procesado. Vuelve a subirlo.');
        }

        $filas = $this->procesarFilas($rutaRelativa, $extension, $administrador, escribir: true);

        $creados = 0;
        $actualizados = 0;
        $rechazados = 0;

        DB::transaction(function () use ($filas, $administrador, &$creados, &$actualizados, &$rechazados) {
            foreach ($filas as $fila) {
                if ($fila['accion'] === 'error') {
                    $rechazados++;

                    continue;
                }

                $areaIds = $fila['datos']['area_ids'];
                $datos = collect($fila['datos'])->except('area_ids')->all();

                if ($fila['accion'] === 'crear') {
                    $participante = Participante::create($datos);
                    $participante->areas()->sync($areaIds);
                    $creados++;

                    continue;
                }

                // 'actualizar'
                $participante = Participante::where('numero_documento', $datos['numero_documento'])->firstOrFail();
                $this->registrarCambios($participante, $datos, $areaIds, $administrador);
                $participante->update($datos);
                $participante->areas()->sync($areaIds);
                $actualizados++;
            }
        });

        Storage::disk('local')->delete($rutaRelativa);

        $resumen = compact('creados', 'actualizados', 'rechazados');

        Auditoria::registrar('importar_participantes', 'participante', null, null, $resumen);

        return $resumen;
    }

    /**
     * @return array<int, array{fila: int, datos: array, accion: string, errores: array, advertencias: array}>
     */
    private function procesarFilas(string $rutaRelativa, string $extension, Administrador $administrador, bool $escribir): array
    {
        $rutaAbsoluta = Storage::disk('local')->path($rutaRelativa);
        $filasCrudas = $this->lector->leer($rutaAbsoluta, $extension);

        $documentosVistos = [];
        $emailsVistos = [];
        $resultado = [];

        foreach ($filasCrudas as $numeroFila => $datos) {
            $errores = [];
            $advertencias = [];

            $nombre = $datos['nombre_completo'] ?? '';
            $tipoDocumento = strtoupper($datos['tipo_documento'] ?? '');
            $numeroDocumento = $datos['numero_documento'] ?? '';
            $email = $datos['email'] ?? '';

            if ($nombre === '') {
                $errores[] = 'Falta el nombre completo.';
            }

            if (! in_array($tipoDocumento, Participante::TIPOS_DOCUMENTO, true)) {
                $errores[] = 'Tipo de documento inválido (use CC, CE, PA, TI o NIT).';
            }

            if ($numeroDocumento === '') {
                $errores[] = 'Falta el número de documento.';
            } elseif (isset($documentosVistos[$numeroDocumento])) {
                $errores[] = "Documento repetido en el archivo (también en la fila {$documentosVistos[$numeroDocumento]}).";
            } else {
                $documentosVistos[$numeroDocumento] = $numeroFila;
            }

            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errores[] = 'Correo electrónico inválido o vacío.';
            } elseif (isset($emailsVistos[$email])) {
                $errores[] = "Correo repetido en el archivo (también en la fila {$emailsVistos[$email]}).";
            } else {
                $emailsVistos[$email] = $numeroFila;
            }

            // Resolución de empresa: un administrador de empresa solo puede
            // importar hacia su propia empresa, sin importar lo que diga el
            // archivo (ver docs/ARQUITECTURA.md, aislamiento por empresa).
            $empresa = null;

            if ($administrador->esDeEmpresa()) {
                $empresa = $administrador->empresa;

                if (! empty($datos['empresa_nit']) && $datos['empresa_nit'] !== $empresa?->nit) {
                    $advertencias[] = 'La columna empresa_nit se ignoró: se usó tu empresa asignada.';
                }
            } else {
                $nit = $datos['empresa_nit'] ?? '';

                if ($nit === '') {
                    $errores[] = 'Falta la columna empresa_nit.';
                } else {
                    $empresa = Empresa::where('nit', $nit)->first();

                    if (! $empresa) {
                        $errores[] = "No existe ninguna empresa con NIT {$nit}.";
                    }
                }
            }

            $participanteExistente = $numeroDocumento !== ''
                ? Participante::where('numero_documento', $numeroDocumento)->first()
                : null;

            if ($participanteExistente && $errores === [] && $empresa && $participanteExistente->empresa_id !== $empresa->id) {
                $advertencias[] = 'Este participante cambiará de empresa (se conserva su historial).';
            }

            if (
                $participanteExistente
                && $email !== ''
                && Participante::where('email', $email)->where('id', '!=', $participanteExistente->id)->exists()
            ) {
                $advertencias[] = 'Este correo ya está en uso por otro participante.';
            } elseif (! $participanteExistente && $email !== '' && Participante::where('email', $email)->exists()) {
                $advertencias[] = 'Este correo ya está en uso por otro participante.';
            }

            // La columna "area" del archivo sigue siendo texto libre (más
            // simple para quien prepara el CSV/Excel), y admite varias
            // separadas por "|" (un participante puede pertenecer a más de
            // una). Cada nombre se resuelve contra el catálogo de áreas de
            // la empresa, creando el área si todavía no existe con ese
            // nombre exacto. previsualizar() nunca debe escribir nada, así
            // que en modo solo-lectura únicamente busca (sin crear) y avisa
            // que el área se creará al confirmar.
            $areaIds = [];

            if (! empty($datos['area']) && $empresa) {
                $nombresArea = array_filter(array_map('trim', explode('|', $datos['area'])));

                foreach ($nombresArea as $nombreArea) {
                    if ($escribir) {
                        $areaIds[] = Area::firstOrCreate(
                            ['empresa_id' => $empresa->id, 'nombre' => $nombreArea],
                            ['estado' => Area::ESTADO_ACTIVA]
                        )->id;
                    } else {
                        $areaExistente = Area::where('empresa_id', $empresa->id)->where('nombre', $nombreArea)->first();

                        if ($areaExistente) {
                            $areaIds[] = $areaExistente->id;
                        } else {
                            $advertencias[] = "Se creará una nueva área: \"{$nombreArea}\".";
                        }
                    }
                }
            }

            $datosLimpios = [
                'nombre_completo' => $nombre,
                'tipo_documento' => $tipoDocumento,
                'numero_documento' => $numeroDocumento,
                'email' => $email,
                'empresa_id' => $empresa?->id,
                'cargo' => $datos['cargo'] ?: null,
                'area_ids' => $areaIds,
                'dependencia' => $datos['dependencia'] ?: null,
                'estado' => Participante::ESTADO_ACTIVO,
            ];

            $accion = $errores !== [] ? 'error' : ($participanteExistente ? 'actualizar' : 'crear');

            $resultado[] = [
                'fila' => $numeroFila,
                'datos' => $datosLimpios,
                'accion' => $accion,
                'errores' => $errores,
                'advertencias' => $advertencias,
            ];
        }

        return $resultado;
    }

    private function resumir(array $filas): array
    {
        return [
            'total' => count($filas),
            'crear' => count(array_filter($filas, fn ($f) => $f['accion'] === 'crear')),
            'actualizar' => count(array_filter($filas, fn ($f) => $f['accion'] === 'actualizar')),
            'error' => count(array_filter($filas, fn ($f) => $f['accion'] === 'error')),
        ];
    }

    /**
     * @param  array<int>  $areaIdsNuevos
     */
    private function registrarCambios(Participante $participante, array $datosNuevos, array $areaIdsNuevos, Administrador $administrador): void
    {
        foreach (self::CAMPOS_COMPARABLES as $campo) {
            $anterior = $participante->{$campo};
            $nuevo = $datosNuevos[$campo] ?? null;

            if ((string) $anterior !== (string) $nuevo) {
                ParticipanteHistorial::create([
                    'participante_id' => $participante->id,
                    'campo' => $campo,
                    'valor_anterior' => $anterior,
                    'valor_nuevo' => $nuevo,
                    'empresa_id_en_momento' => $datosNuevos['empresa_id'] ?? $participante->empresa_id,
                    'origen' => 'importacion',
                    'created_by' => "Administrador #{$administrador->id}",
                    'created_at' => now(),
                ]);
            }
        }

        $areasAnteriores = $participante->areas()->orderBy('nombre')->pluck('nombre')->implode(', ');
        $areasNuevas = Area::whereIn('id', $areaIdsNuevos)->orderBy('nombre')->pluck('nombre')->implode(', ');

        if ($areasAnteriores !== $areasNuevas) {
            ParticipanteHistorial::create([
                'participante_id' => $participante->id,
                'campo' => 'areas',
                'valor_anterior' => $areasAnteriores ?: null,
                'valor_nuevo' => $areasNuevas ?: null,
                'empresa_id_en_momento' => $datosNuevos['empresa_id'] ?? $participante->empresa_id,
                'origen' => 'importacion',
                'created_by' => "Administrador #{$administrador->id}",
                'created_at' => now(),
            ]);
        }
    }
}
