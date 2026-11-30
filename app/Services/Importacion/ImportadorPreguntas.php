<?php

namespace App\Services\Importacion;

use App\Models\Auditoria;
use App\Models\BancoPreguntas;
use App\Models\Pregunta;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Orquesta la importación masiva de preguntas (con sus opciones) hacia un
 * banco de preguntas puntual, en dos pasos: previsualizar() valida sin
 * escribir nada, confirmar() aplica los cambios. Mismo patrón que
 * ImportadorParticipantes.
 */
class ImportadorPreguntas
{
    private const ALIAS_TIPO = [
        'unica' => Pregunta::TIPO_UNICA,
        'única' => Pregunta::TIPO_UNICA,
        'seleccion_unica' => Pregunta::TIPO_UNICA,
        'seleccion_única' => Pregunta::TIPO_UNICA,
        'selección_única' => Pregunta::TIPO_UNICA,
        'multiple' => Pregunta::TIPO_MULTIPLE,
        'múltiple' => Pregunta::TIPO_MULTIPLE,
        'seleccion_multiple' => Pregunta::TIPO_MULTIPLE,
        'selección_múltiple' => Pregunta::TIPO_MULTIPLE,
        'verdadero_falso' => Pregunta::TIPO_VERDADERO_FALSO,
        'verdaderofalso' => Pregunta::TIPO_VERDADERO_FALSO,
        'v_f' => Pregunta::TIPO_VERDADERO_FALSO,
        'vf' => Pregunta::TIPO_VERDADERO_FALSO,
    ];

    private const VALORES_AFIRMATIVOS = ['si', 'sí', 's', 'x', '1', 'true', 'verdadero'];

    public function __construct(private readonly LectorArchivoPreguntas $lector)
    {
    }

    public function previsualizar(UploadedFile $archivo, BancoPreguntas $banco): array
    {
        $token = (string) Str::uuid();
        $extension = strtolower($archivo->getClientOriginalExtension());
        $rutaRelativa = "importaciones/{$token}.{$extension}";

        Storage::disk('local')->putFileAs('importaciones', $archivo, "{$token}.{$extension}");

        $filas = $this->procesarFilas($rutaRelativa, $extension);

        return [
            'token' => $token,
            'extension' => $extension,
            'filas' => $filas,
            'resumen' => $this->resumir($filas),
        ];
    }

    public function confirmar(string $token, string $extension, BancoPreguntas $banco): array
    {
        $rutaRelativa = "importaciones/{$token}.{$extension}";

        if (! Storage::disk('local')->exists($rutaRelativa)) {
            throw new RuntimeException('El archivo de importación expiró o ya fue procesado. Vuelve a subirlo.');
        }

        $filas = $this->procesarFilas($rutaRelativa, $extension);

        $creadas = 0;
        $rechazadas = 0;

        DB::transaction(function () use ($filas, $banco, &$creadas, &$rechazadas) {
            foreach ($filas as $fila) {
                if ($fila['accion'] === 'error') {
                    $rechazadas++;

                    continue;
                }

                $pregunta = $banco->preguntas()->create([
                    'tipo' => $fila['datos']['tipo'],
                    'enunciado' => $fila['datos']['enunciado'],
                    'valor' => $fila['datos']['valor'],
                    'explicacion' => $fila['datos']['explicacion'],
                    'categoria' => $fila['datos']['categoria'],
                    'dificultad' => $fila['datos']['dificultad'],
                    'estado' => Pregunta::ESTADO_ACTIVA,
                ]);

                foreach (array_values($fila['datos']['opciones']) as $indice => $opcion) {
                    $pregunta->opciones()->create([
                        'texto' => $opcion['texto'],
                        'es_correcta' => $opcion['es_correcta'],
                        'orden' => $indice + 1,
                    ]);
                }

                $creadas++;
            }
        });

        Storage::disk('local')->delete($rutaRelativa);

        $resumen = compact('creadas', 'rechazadas');

        Auditoria::registrar('importar_preguntas', 'banco_preguntas', $banco->id, null, $resumen);

        return $resumen;
    }

    /**
     * @return array<int, array{fila: int, datos: array, accion: string, errores: array, advertencias: array}>
     */
    private function procesarFilas(string $rutaRelativa, string $extension): array
    {
        $rutaAbsoluta = Storage::disk('local')->path($rutaRelativa);
        $filasCrudas = $this->lector->leer($rutaAbsoluta, $extension);

        $enunciadosVistos = [];
        $resultado = [];

        foreach ($filasCrudas as $numeroFila => $filaCruda) {
            $errores = [];
            $advertencias = [];

            $datos = $filaCruda['fija'];
            $opcionesCrudas = $filaCruda['opciones'];

            $tipoOriginal = mb_strtolower(trim($datos['tipo'] ?? ''));
            $tipoNormalizado = str_replace([' ', '-'], '_', $tipoOriginal);
            $tipo = self::ALIAS_TIPO[$tipoOriginal] ?? self::ALIAS_TIPO[$tipoNormalizado] ?? null;

            if ($tipo === null) {
                $errores[] = 'Tipo de pregunta inválido (use unica, multiple o verdadero_falso).';
            }

            $enunciado = trim($datos['enunciado'] ?? '');

            if ($enunciado === '') {
                $errores[] = 'Falta el enunciado.';
            } elseif (isset($enunciadosVistos[$enunciado])) {
                $advertencias[] = "Enunciado repetido en el archivo (también en la fila {$enunciadosVistos[$enunciado]}).";
            } else {
                $enunciadosVistos[$enunciado] = $numeroFila;
            }

            $valorCrudo = trim($datos['valor'] ?? '');
            $valor = 1;

            if ($valorCrudo !== '') {
                if (! ctype_digit($valorCrudo) || (int) $valorCrudo < 1) {
                    $errores[] = 'La columna valor debe ser un número entero mayor o igual a 1.';
                } else {
                    $valor = (int) $valorCrudo;
                }
            }

            $opciones = array_map(fn ($opcion) => [
                'texto' => $opcion['texto'],
                'es_correcta' => in_array(mb_strtolower(trim($opcion['correcta'])), self::VALORES_AFIRMATIVOS, true),
            ], $opcionesCrudas);

            if (count($opciones) < 2) {
                $errores[] = 'Se necesitan al menos 2 opciones (columnas opcion_1, opcion_2, ...).';
            }

            if ($tipo !== null && $tipo === Pregunta::TIPO_VERDADERO_FALSO && count($opciones) !== 2) {
                $errores[] = 'Una pregunta de verdadero/falso debe tener exactamente 2 opciones.';
            }

            if ($tipo !== null && count($opciones) >= 2) {
                $correctas = count(array_filter($opciones, fn ($o) => $o['es_correcta']));

                if (in_array($tipo, [Pregunta::TIPO_UNICA, Pregunta::TIPO_VERDADERO_FALSO], true) && $correctas !== 1) {
                    $errores[] = 'Marca exactamente una opción como correcta para este tipo de pregunta (columna opcion_N_correcta = si).';
                } elseif ($tipo === Pregunta::TIPO_MULTIPLE && $correctas < 1) {
                    $errores[] = 'Marca al menos una opción como correcta (columna opcion_N_correcta = si).';
                }
            }

            $datosLimpios = [
                'tipo' => $tipo,
                'enunciado' => $enunciado,
                'valor' => $valor,
                'explicacion' => trim($datos['explicacion'] ?? '') ?: null,
                'categoria' => trim($datos['categoria'] ?? '') ?: null,
                'dificultad' => trim($datos['dificultad'] ?? '') ?: null,
                'opciones' => $opciones,
            ];

            $resultado[] = [
                'fila' => $numeroFila,
                'datos' => $datosLimpios,
                'accion' => $errores !== [] ? 'error' : 'crear',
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
            'error' => count(array_filter($filas, fn ($f) => $f['accion'] === 'error')),
        ];
    }
}
