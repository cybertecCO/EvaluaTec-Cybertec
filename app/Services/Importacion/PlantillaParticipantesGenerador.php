<?php

namespace App\Services\Importacion;

use App\Models\Participante;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Plantilla .xlsx para la importación masiva de participantes, pensada para que
 * cualquier persona la entienda sin ayuda:
 *
 *  1. "Participantes": la hoja que se llena (y la única que se importa). Encabezados
 *     legibles, obligatorios marcados con *, una nota en cada encabezado, lista
 *     desplegable de tipos de documento y documento/NIT con formato de texto (para
 *     que Excel no los convierta en 1,09E+09). SIN filas de ejemplo: así nada de
 *     ejemplo se importa por error.
 *  2. "Instrucciones": pasos, qué va en cada columna y consejos.
 *  3. "Ejemplo": filas de muestra, marcadas como que no se importan.
 *
 * Los encabezados legibles los reconoce LectorArchivoParticipantes (que además
 * sigue aceptando los nombres técnicos de la plantilla anterior).
 */
class PlantillaParticipantesGenerador
{
    // Paleta de EVALUA-TEC (sin "#", como la pide PhpSpreadsheet).
    private const AZUL_MARCA = '2F6BFF';
    private const MORADO = '6A4DFF';
    private const MORADO_SUAVE = 'EDE7FF';
    private const AZUL_SUAVE = 'E8F0FF';
    private const GRIS_TEXTO = '4B5563';
    private const GRIS_BORDE = 'D7DCE6';
    private const GRIS_FONDO = 'F6F7FB';

    /** Filas preparadas (formato, bordes y validación) en la hoja de datos. */
    private const FILAS_PREPARADAS = 500;

    /**
     * Columnas en orden: encabezado visible, obligatoria, ancho, nota, qué escribir y ejemplo.
     *
     * @return array<int, array{titulo:string, obligatoria:bool, ancho:int, nota:string, explicacion:string, ejemplo:string, texto?:bool}>
     */
    private function columnas(): array
    {
        $tipos = implode(', ', Participante::TIPOS_DOCUMENTO);

        return [
            ['titulo' => 'Nombre completo', 'obligatoria' => true, 'ancho' => 32,
             'nota' => 'Nombres y apellidos de la persona.',
             'explicacion' => 'Nombres y apellidos completos.', 'ejemplo' => 'Juana Pérez Gómez'],
            ['titulo' => 'Tipo de documento', 'obligatoria' => true, 'ancho' => 24,
             'nota' => "Elige de la lista: {$tipos}.",
             'explicacion' => "Elige de la lista desplegable: {$tipos}.", 'ejemplo' => 'CC'],
            ['titulo' => 'Número de documento', 'obligatoria' => true, 'ancho' => 27, 'texto' => true,
             'nota' => 'Sin puntos ni espacios. Es el usuario para ingresar y su contraseña inicial.',
             'explicacion' => 'Solo números, sin puntos ni espacios. Con él ingresa al portal y es su contraseña inicial.', 'ejemplo' => '1098765432'],
            ['titulo' => 'Correo electrónico', 'obligatoria' => true, 'ancho' => 32,
             'nota' => 'Aquí le llegan sus diplomas. No puede repetirse.',
             'explicacion' => 'Correo personal o de trabajo. Ahí le llegan sus diplomas. No puede repetirse entre participantes.', 'ejemplo' => 'juana.perez@empresa.com'],
            ['titulo' => 'NIT de la empresa', 'obligatoria' => true, 'ancho' => 23, 'texto' => true,
             'nota' => 'NIT de la empresa tal como está registrado en EVALUA-TEC. Si eres administrador de una empresa, puedes dejarlo vacío: se usa la tuya.',
             'explicacion' => 'NIT tal como está registrado en EVALUA-TEC (Empresas). Si eres administrador de una sola empresa, puedes dejarlo vacío: se usa la tuya.', 'ejemplo' => '900123456-1'],
            ['titulo' => 'Cargo', 'obligatoria' => false, 'ancho' => 24,
             'nota' => 'Opcional.',
             'explicacion' => 'Opcional. El cargo de la persona.', 'ejemplo' => 'Analista SST'],
            ['titulo' => 'Áreas', 'obligatoria' => false, 'ancho' => 34,
             'nota' => 'Opcional. Si son varias, sepáralas con | (ej. Operaciones|Logística). Si un área no existe, se crea.',
             'explicacion' => 'Opcional, pero sin área la persona NO ve capacitaciones. Varias se separan con | (ej. Operaciones|Logística). Si un área no existe, se crea sola.', 'ejemplo' => 'Operaciones|Logística'],
            ['titulo' => 'Dependencia', 'obligatoria' => false, 'ancho' => 22,
             'nota' => 'Opcional.',
             'explicacion' => 'Opcional. Sede, oficina o dependencia.', 'ejemplo' => 'Sede Norte'],
        ];
    }

    /**
     * Genera la plantilla .xlsx y devuelve la ruta absoluta del archivo
     * temporal generado (para descargarlo con response()->download()).
     */
    public function generar(): string
    {
        $libro = new Spreadsheet();
        $libro->getProperties()
            ->setCreator('EVALUA-TEC')
            ->setTitle('Plantilla de importación de participantes');
        $libro->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $this->hojaParticipantes($libro->getActiveSheet());
        $this->hojaInstrucciones($libro->createSheet());
        $this->hojaEjemplo($libro->createSheet());

        // Se abre en la hoja que hay que llenar, con el cursor en la primera celda.
        $libro->setActiveSheetIndex(0);
        $libro->getActiveSheet()->setSelectedCell('A2');

        $rutaTemporal = tempnam(sys_get_temp_dir(), 'plantilla_participantes').'.xlsx';
        (new Xlsx($libro))->save($rutaTemporal);

        return $rutaTemporal;
    }

    // ------------------------------------------------------------------
    // Hoja 1: Participantes (la que se importa)
    // ------------------------------------------------------------------

    private function hojaParticipantes(Worksheet $hoja): void
    {
        $hoja->setTitle('Participantes');
        $hoja->getTabColor()->setRGB(self::AZUL_MARCA);
        $columnas = $this->columnas();
        $ultimaFila = self::FILAS_PREPARADAS + 1;

        foreach ($columnas as $i => $col) {
            $letra = $this->letra($i);
            $celda = $letra.'1';

            $hoja->setCellValue($celda, $col['titulo'].($col['obligatoria'] ? ' *' : ''));
            $hoja->getColumnDimension($letra)->setWidth($col['ancho']);

            // Encabezado: obligatorias en azul de la marca, opcionales en morado.
            $hoja->getStyle($celda)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $col['obligatoria'] ? self::AZUL_MARCA : self::MORADO]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
            ]);

            // Nota al pasar el mouse sobre el encabezado.
            $comentario = $hoja->getComment($celda);
            $comentario->setAuthor('EVALUA-TEC');
            $comentario->getText()->createTextRun(($col['obligatoria'] ? 'Obligatorio. ' : '').$col['nota']);
            $comentario->setWidth('240pt');
            $comentario->setHeight('70pt');

            // Documento y NIT como texto: Excel no los convierte en notación científica.
            if (! empty($col['texto'])) {
                $hoja->getStyle("{$letra}2:{$letra}{$ultimaFila}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            }
        }

        $ultimaColumna = $this->letra(count($columnas) - 1);
        $hoja->getRowDimension(1)->setRowHeight(34);

        // Filas preparadas: bordes suaves para que se vea dónde escribir.
        $hoja->getStyle("A2:{$ultimaColumna}{$ultimaFila}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRIS_BORDE]]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Lista desplegable de tipos de documento (columna B), con mensaje de ayuda y error.
        $validacion = $hoja->getCell('B2')->getDataValidation();
        $validacion->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowInputMessage(true)
            ->setShowErrorMessage(true)
            ->setPromptTitle('Tipo de documento')
            ->setPrompt('CC: cédula · CE: cédula de extranjería · PA: pasaporte · TI: tarjeta de identidad · NIT')
            ->setErrorTitle('Tipo de documento no válido')
            ->setError('Elige una opción de la lista: '.implode(', ', Participante::TIPOS_DOCUMENTO).'.')
            ->setFormula1('"'.implode(',', Participante::TIPOS_DOCUMENTO).'"');
        $validacion->setSqref("B2:B{$ultimaFila}");

        // El encabezado queda fijo al bajar.
        $hoja->freezePane('A2');
    }

    // ------------------------------------------------------------------
    // Hoja 2: Instrucciones
    // ------------------------------------------------------------------

    private function hojaInstrucciones(Worksheet $hoja): void
    {
        $hoja->setTitle('Instrucciones');
        $hoja->getTabColor()->setRGB(self::MORADO);
        $hoja->setShowGridlines(false);
        foreach (['A' => 3, 'B' => 26, 'C' => 15, 'D' => 70, 'E' => 26] as $col => $ancho) {
            $hoja->getColumnDimension($col)->setWidth($ancho);
        }

        // Título
        $hoja->mergeCells('B2:E2');
        $hoja->mergeCells('B3:E3');
        $hoja->setCellValue('B2', 'Importar participantes a EVALUA-TEC');
        $hoja->getRowDimension(2)->setRowHeight(30);
        $hoja->getStyle('B2')->getFont()->setBold(true)->setSize(18)->getColor()->setRGB(self::AZUL_MARCA);
        $hoja->setCellValue('B3', 'Sigue estos pasos y tendrás a todo tu equipo cargado en minutos.');
        $hoja->getStyle('B3')->getFont()->setItalic(true)->getColor()->setRGB(self::GRIS_TEXTO);

        // Pasos
        $pasos = [
            '1. Ve a la hoja "Participantes" (pestaña azul) y escribe una persona por fila, desde la fila 2.',
            '2. Las columnas con * (encabezado azul) son obligatorias; las de encabezado morado son opcionales.',
            '3. Pasa el mouse sobre cada encabezado para ver qué escribir. No cambies ni borres los encabezados.',
            '4. Guarda el archivo (.xlsx) y súbelo en EVALUA-TEC: Participantes → Importar.',
            '5. Antes de guardar nada verás una vista previa con los errores de cada fila para que los corrijas.',
        ];
        $fila = 5;
        foreach ($pasos as $paso) {
            $hoja->mergeCells("B{$fila}:E{$fila}");
            $hoja->setCellValue("B{$fila}", $paso);
            $hoja->getStyle("B{$fila}")->getFont()->setSize(11);
            $hoja->getRowDimension($fila)->setRowHeight(20);
            $fila++;
        }

        // Tabla de columnas
        $fila += 1;
        $hoja->setCellValue("B{$fila}", 'Qué va en cada columna');
        $hoja->getStyle("B{$fila}")->getFont()->setBold(true)->setSize(13)->getColor()->setRGB(self::MORADO);
        $fila++;

        $encabezados = ['Columna', '¿Obligatoria?', 'Qué escribir', 'Ejemplo'];
        foreach ($encabezados as $i => $texto) {
            $hoja->setCellValue($this->letra($i + 1).$fila, $texto);
        }
        $hoja->getStyle("B{$fila}:E{$fila}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::MORADO]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $hoja->getRowDimension($fila)->setRowHeight(22);
        $inicioTabla = $fila;
        $fila++;

        foreach ($this->columnas() as $col) {
            $hoja->setCellValue("B{$fila}", $col['titulo']);
            $hoja->setCellValue("C{$fila}", $col['obligatoria'] ? 'Sí' : 'No');
            $hoja->setCellValueExplicit("E{$fila}", $col['ejemplo'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $hoja->setCellValue("D{$fila}", $col['explicacion']);
            $hoja->getStyle("B{$fila}")->getFont()->setBold(true);
            $hoja->getStyle("C{$fila}")->getFont()->setBold($col['obligatoria'])->getColor()->setRGB($col['obligatoria'] ? self::AZUL_MARCA : self::GRIS_TEXTO);
            $hoja->getStyle("B{$fila}:E{$fila}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fila % 2 ? 'FFFFFF' : self::GRIS_FONDO);
            $hoja->getStyle("D{$fila}")->getAlignment()->setWrapText(true);
            $hoja->getRowDimension($fila)->setRowHeight(34);
            $fila++;
        }
        $hoja->getStyle("B{$inicioTabla}:E".($fila - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRIS_BORDE]]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Tipos de documento
        $fila += 1;
        $hoja->setCellValue("B{$fila}", 'Tipos de documento');
        $hoja->getStyle("B{$fila}")->getFont()->setBold(true)->setSize(13)->getColor()->setRGB(self::MORADO);
        $fila++;
        $tipos = ['CC' => 'Cédula de ciudadanía', 'CE' => 'Cédula de extranjería', 'PA' => 'Pasaporte', 'TI' => 'Tarjeta de identidad', 'NIT' => 'NIT'];
        foreach ($tipos as $codigo => $nombre) {
            $hoja->setCellValue("B{$fila}", $codigo);
            $hoja->setCellValue("C{$fila}", $nombre);
            $hoja->mergeCells("C{$fila}:D{$fila}");
            $hoja->getStyle("B{$fila}")->getFont()->setBold(true)->getColor()->setRGB(self::AZUL_MARCA);
            $fila++;
        }

        // Consejos
        $fila += 1;
        $hoja->setCellValue("B{$fila}", 'Bueno saber');
        $hoja->getStyle("B{$fila}")->getFont()->setBold(true)->setSize(13)->getColor()->setRGB(self::MORADO);
        $fila++;
        $consejos = [
            'La contraseña inicial de cada persona es su número de documento.',
            'Si el número de documento ya existe en EVALUA-TEC, se actualizan sus datos en vez de crear a alguien nuevo.',
            'Sin al menos un área, la persona entra al portal pero no ve ninguna capacitación.',
            'No dejes filas de ejemplo en la hoja "Participantes": todo lo que esté ahí se importa.',
            'La hoja "Ejemplo" es solo para guiarte: no se importa.',
        ];
        foreach ($consejos as $consejo) {
            $hoja->mergeCells("B{$fila}:E{$fila}");
            $hoja->setCellValue("B{$fila}", '•  '.$consejo);
            $hoja->getStyle("B{$fila}:E{$fila}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::AZUL_SUAVE);
            $hoja->getRowDimension($fila)->setRowHeight(20);
            $fila++;
        }
    }

    // ------------------------------------------------------------------
    // Hoja 3: Ejemplo (no se importa)
    // ------------------------------------------------------------------

    private function hojaEjemplo(Worksheet $hoja): void
    {
        $hoja->setTitle('Ejemplo');
        $hoja->getTabColor()->setRGB('9CA3AF');
        $columnas = $this->columnas();
        $ultimaColumna = $this->letra(count($columnas) - 1);

        // Aviso grande arriba.
        $hoja->mergeCells("A1:{$ultimaColumna}1");
        $hoja->setCellValue('A1', 'SOLO DE EJEMPLO: esta hoja no se importa. Llena la hoja "Participantes".');
        $hoja->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::MORADO]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::MORADO_SUAVE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $hoja->getRowDimension(1)->setRowHeight(28);

        foreach ($columnas as $i => $col) {
            $letra = $this->letra($i);
            $hoja->setCellValue($letra.'2', $col['titulo'].($col['obligatoria'] ? ' *' : ''));
            $hoja->getColumnDimension($letra)->setWidth($col['ancho']);
        }
        $hoja->getStyle("A2:{$ultimaColumna}2")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '9CA3AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $hoja->getRowDimension(2)->setRowHeight(26);

        $ejemplos = [
            ['Juana Pérez Gómez', 'CC', '1098765432', 'juana.perez@empresa.com', '900123456-1', 'Analista SST', 'Operaciones', 'Sede Norte'],
            ['Carlos Andrés Ruiz', 'CE', '456789', 'carlos.ruiz@empresa.com', '900123456-1', 'Conductor', 'Operaciones|Logística', ''],
            ['María Fernanda López', 'TI', '1012345678', 'maria.lopez@empresa.com', '900123456-1', '', 'Administración', 'Sede Centro'],
        ];
        foreach ($ejemplos as $f => $valores) {
            foreach ($valores as $i => $valor) {
                $hoja->setCellValueExplicit($this->letra($i).($f + 3), $valor, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
        $hoja->getStyle("A3:{$ultimaColumna}5")->applyFromArray([
            'font' => ['color' => ['rgb' => self::GRIS_TEXTO], 'italic' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GRIS_FONDO]],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRIS_BORDE]]],
        ]);
    }

    /** Índice de columna (0 = A) a letra. */
    private function letra(int $indice): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indice + 1);
    }
}
