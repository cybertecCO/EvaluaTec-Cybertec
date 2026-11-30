<?php

namespace App\Services\Importacion;

use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Lee un archivo .csv o .xlsx de participantes y lo convierte en un arreglo
 * de filas asociativas, usando la primera fila como encabezado.
 *
 * Columnas esperadas (el orden no importa, se detectan por nombre):
 * nombre_completo, tipo_documento, numero_documento, email, empresa_nit,
 * cargo, area, dependencia. La columna "area" admite varias separadas por
 * "|" (un participante puede pertenecer a más de una), ver
 * ImportadorParticipantes.
 */
class LectorArchivoParticipantes
{
    private const COLUMNAS_VALIDAS = [
        'nombre_completo', 'tipo_documento', 'numero_documento', 'email',
        'empresa_nit', 'cargo', 'area', 'dependencia',
    ];

    /**
     * @return array<int, array<string, string>> filas indexadas desde 1
     *         (la fila 1 real de datos, sin contar el encabezado)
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

        $filas = [];

        foreach ($filasCrudas as $numeroFila => $valores) {
            // Ignorar filas completamente vacías (comunes al final de un Excel).
            if (count(array_filter($valores, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $fila = [];

            foreach ($encabezado as $indice => $nombreColumna) {
                if (! in_array($nombreColumna, self::COLUMNAS_VALIDAS, true)) {
                    continue;
                }

                $fila[$nombreColumna] = trim((string) ($valores[$indice] ?? ''));
            }

            // numeroFila + 2: +1 porque array_shift ya quitó el encabezado
            // (fila real 1), +1 porque las hojas de cálculo son 1-indexadas.
            $filas[$numeroFila + 2] = $fila;
        }

        return $filas;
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
