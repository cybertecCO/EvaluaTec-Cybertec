<?php

namespace App\Services\Importacion;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PlantillaPreguntasGenerador
{
    public const TIPO_OPCION_MULTIPLE = 'opcion-multiple';
    public const TIPO_VERDADERO_FALSO = 'verdadero-falso';

    public const TIPOS = [self::TIPO_OPCION_MULTIPLE, self::TIPO_VERDADERO_FALSO];

    /**
     * Genera la plantilla .xlsx del tipo indicado y devuelve la ruta
     * absoluta del archivo temporal generado (para descargarlo con
     * response()->download()).
     */
    public function generar(string $tipo): string
    {
        return match ($tipo) {
            self::TIPO_OPCION_MULTIPLE => $this->generarOpcionMultiple(),
            self::TIPO_VERDADERO_FALSO => $this->generarVerdaderoFalso(),
            default => throw new InvalidArgumentException("Tipo de plantilla no soportado: {$tipo}"),
        };
    }

    /**
     * Plantilla de opción múltiple: una pregunta con 4 posibles respuestas y
     * exactamente 1 marcada como correcta.
     */
    public function generarOpcionMultiple(): string
    {
        $columnas = ['tipo', 'enunciado', 'opcion_1', 'opcion_1_correcta', 'opcion_2', 'opcion_2_correcta', 'opcion_3', 'opcion_3_correcta', 'opcion_4', 'opcion_4_correcta'];

        $ejemplo = [
            'unica', '¿Cuál es el EPP obligatorio en zona de riesgo eléctrico?',
            'Guantes dieléctricos', 'si', 'Guantes de carnaza', 'no', 'Botas de caucho', 'no', 'Gafas de seguridad', 'no',
        ];

        return $this->construir('Opción múltiple', $columnas, $ejemplo, 'plantilla_preguntas_opcion_multiple');
    }

    /**
     * Plantilla de verdadero/falso: una pregunta con 2 opciones (Verdadero/Falso)
     * y exactamente 1 marcada como correcta.
     */
    public function generarVerdaderoFalso(): string
    {
        $columnas = ['tipo', 'enunciado', 'opcion_1', 'opcion_1_correcta', 'opcion_2', 'opcion_2_correcta'];

        $ejemplo = [
            'verdadero_falso', 'El uso del casco es obligatorio en zonas de construcción.',
            'Verdadero', 'si', 'Falso', 'no',
        ];

        return $this->construir('Verdadero o falso', $columnas, $ejemplo, 'plantilla_preguntas_verdadero_falso');
    }

    private function construir(string $tituloHoja, array $columnas, array $ejemplo, string $prefijoArchivo): string
    {
        $hojaCalculo = new Spreadsheet();
        $hoja = $hojaCalculo->getActiveSheet();
        $hoja->setTitle($tituloHoja);

        $this->escribirFila($hoja, 1, $columnas);
        $this->escribirFila($hoja, 2, $ejemplo);
        $hoja->setCellValue([1, 4], 'Marca "si" en la opción correcta.');

        $rutaTemporal = tempnam(sys_get_temp_dir(), $prefijoArchivo).'.xlsx';
        (new Xlsx($hojaCalculo))->save($rutaTemporal);

        return $rutaTemporal;
    }

    private function escribirFila(Worksheet $hoja, int $fila, array $valores): void
    {
        foreach (array_values($valores) as $columnaIndice => $valor) {
            $hoja->setCellValue([$columnaIndice + 1, $fila], $valor);
        }
    }
}
