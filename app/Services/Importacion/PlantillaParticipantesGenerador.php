<?php

namespace App\Services\Importacion;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PlantillaParticipantesGenerador
{
    private const COLUMNAS = [
        'nombre_completo', 'tipo_documento', 'numero_documento', 'email',
        'empresa_nit', 'cargo', 'area', 'dependencia',
    ];

    /**
     * Genera la plantilla .xlsx y devuelve la ruta absoluta del archivo
     * temporal generado (para descargarlo con response()->download()).
     */
    public function generar(): string
    {
        $hojaCalculo = new Spreadsheet();
        $hoja = $hojaCalculo->getActiveSheet();
        $hoja->setTitle('Participantes');

        foreach (array_values(self::COLUMNAS) as $indice => $columna) {
            $hoja->setCellValue([$indice + 1, 1], $columna);
        }

        // Fila de ejemplo para guiar el formato esperado.
        $ejemplo = [
            'Juana Pérez Gómez', 'CC', '1098765432', 'juana.perez@correo.com',
            '900123456', 'Analista SST', 'Seguridad y Salud en el Trabajo|Operaciones', 'Operaciones',
        ];

        foreach (array_values($ejemplo) as $indice => $valor) {
            $hoja->setCellValue([$indice + 1, 2], $valor);
        }

        // "empresa_nit" se ignora si quien importa es un administrador de
        // empresa: se usa siempre su empresa asignada.
        $hoja->setCellValue([1, 4], 'tipo_documento admitidos: CC, CE, PA, TI, NIT');

        $rutaTemporal = tempnam(sys_get_temp_dir(), 'plantilla_participantes').'.xlsx';
        (new Xlsx($hojaCalculo))->save($rutaTemporal);

        return $rutaTemporal;
    }
}
