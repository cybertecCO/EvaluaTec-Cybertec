<?php

namespace App\Services\Importacion;

use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Lee un archivo .csv o .xlsx de preguntas y lo convierte en un arreglo de
 * filas asociativas, usando la primera fila como encabezado.
 *
 * Columnas fijas: tipo, enunciado, valor, explicacion, categoria, dificultad.
 * Columnas de opciones: cualquier cantidad de pares opcion_N / opcion_N_correcta
 * (N = 1, 2, 3...), detectados dinámicamente por nombre — así una pregunta
 * puede tener 2 opciones y otra 6 en el mismo archivo.
 */
class LectorArchivoPreguntas
{
    private const COLUMNAS_FIJAS = [
        'tipo', 'enunciado', 'valor', 'explicacion', 'categoria', 'dificultad',
    ];

    /**
     * @return array<int, array{fija: array<string, string>, opciones: array<int, array{texto: string, correcta: string}>}>
     *         filas indexadas por número real de fila en el archivo
     */
    public function leer(string $rutaAbsoluta, string $extension): array
    {
        $extension = strtolower($extension);

        $filasCrudas = match ($extension) {
            'csv' => $this->leerCsv($rutaAbsoluta),
            'xlsx', 'xls' => $this->leerHojaCalculo($rutaAbsoluta),
            default => throw new RuntimeException("Extensión de archivo no soportada: {$extension}"),
        };

        if (empty($filasCrudas)) {
            return [];
        }

        $encabezado = array_map(
            fn ($valor) => $this->normalizarEncabezado((string) $valor),
            array_shift($filasCrudas)
        );

        $indicesOpciones = $this->detectarIndicesDeOpciones($encabezado);

        $filas = [];

        foreach ($filasCrudas as $numeroFila => $valores) {
            // Ignorar filas completamente vacías (comunes al final de un Excel).
            if (count(array_filter($valores, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $fija = [];

            foreach ($encabezado as $indice => $nombreColumna) {
                if (! in_array($nombreColumna, self::COLUMNAS_FIJAS, true)) {
                    continue;
                }

                $fija[$nombreColumna] = trim((string) ($valores[$indice] ?? ''));
            }

            $opciones = [];

            foreach ($indicesOpciones as $n => $columnas) {
                $texto = trim((string) ($valores[$columnas['texto']] ?? ''));

                if ($texto === '') {
                    continue;
                }

                $opciones[] = [
                    'texto' => $texto,
                    'correcta' => trim((string) ($valores[$columnas['correcta']] ?? '')),
                ];
            }

            // numeroFila + 2: +1 porque array_shift ya quitó el encabezado
            // (fila real 1), +1 porque las hojas de cálculo son 1-indexadas.
            $filas[$numeroFila + 2] = ['fija' => $fija, 'opciones' => $opciones];
        }

        return $filas;
    }

    /**
     * @param  array<int, string>  $encabezado
     * @return array<int, array{texto: int, correcta: int}> índice de columna
     *         (en $encabezado) para cada par opcion_N / opcion_N_correcta, ordenado por N
     */
    private function detectarIndicesDeOpciones(array $encabezado): array
    {
        $indices = [];

        foreach ($encabezado as $indice => $nombreColumna) {
            if (preg_match('/^opcion_(\d+)$/', $nombreColumna, $coincidencia)) {
                $indices[(int) $coincidencia[1]]['texto'] = $indice;
            } elseif (preg_match('/^opcion_(\d+)_correcta$/', $nombreColumna, $coincidencia)) {
                $indices[(int) $coincidencia[1]]['correcta'] = $indice;
            }
        }

        ksort($indices);

        return array_filter($indices, fn ($columnas) => isset($columnas['texto']));
    }

    private function normalizarEncabezado(string $valor): string
    {
        $valor = mb_strtolower(trim($valor));
        $valor = str_replace([' ', '-'], '_', $valor);

        // Tolerar tildes comunes en encabezados escritos a mano.
        $reemplazos = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n'];

        return strtr($valor, $reemplazos);
    }

    private function leerCsv(string $ruta): array
    {
        $filas = [];
        $manejador = fopen($ruta, 'r');

        if ($manejador === false) {
            throw new RuntimeException('No se pudo abrir el archivo CSV.');
        }

        // Detectar separador (coma o punto y coma) a partir de la primera línea.
        $primeraLinea = fgets($manejador);
        rewind($manejador);
        $separador = substr_count((string) $primeraLinea, ';') > substr_count((string) $primeraLinea, ',')
            ? ';'
            : ',';

        while (($fila = fgetcsv($manejador, 0, $separador)) !== false) {
            $filas[] = $fila;
        }

        fclose($manejador);

        return $filas;
    }

    private function leerHojaCalculo(string $ruta): array
    {
        $hoja = IOFactory::load($ruta)->getActiveSheet();

        return $hoja->toArray(null, true, true, false);
    }
}
