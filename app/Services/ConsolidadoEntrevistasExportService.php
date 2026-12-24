<?php

namespace App\Services;

use App\Models\EntrevistaAdmision;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConsolidadoEntrevistasExportService
{
    /**
     * Paleta de colores corporativos oficiales.
     */
    private const COLOR_NAVY_DARK = '1F4E79';     // Azul corporativo principal
    private const COLOR_HEADER_TEXT = 'FFFFFF';    // Blanco para texto de cabecera
    private const COLOR_SUBTITLE = '595959';       // Gris para subtítulos y etiquetas KPI
    private const COLOR_KPI_BG = 'F0F4F8';         // Fondo suave para tarjetas KPI
    private const COLOR_TOTAL_BG = 'EAEEF3';       // Fondo para filas de total / fórmulas
    private const COLOR_ZEBRA_BG = 'F9FAFB';       // Fondo cebra alternado para filas
    private const COLOR_BORDER = 'D9D9D9';         // Borde suave

    /**
     * Genera y descarga el archivo Excel consolidado de entrevistas.
     *
     * @param Collection $entrevistas Colección de modelos EntrevistaAdmision
     * @param string|null $gradoFiltro Grado seleccionado (ej: 'todos', '1°', '2°', etc.)
     * @param int|null $anoPostula Año de admisión
     * @param string|null $nivelFiltro Nivel seleccionado ('todos', 'primaria', 'secundaria')
     * @return StreamedResponse
     */
    public function exportar(Collection $entrevistas, ?string $gradoFiltro = 'todos', ?int $anoPostula = null, ?string $nivelFiltro = 'todos'): StreamedResponse
    {
        $spreadsheet = $this->construirLibroConsolidado($entrevistas, $gradoFiltro, $anoPostula, $nivelFiltro);

        $fileName = $this->obtenerNombreArchivo($nivelFiltro, $gradoFiltro);

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Construye el libro de trabajo con exactamente las 4 hojas estilizadas.
     */
    public function construirLibroConsolidado(Collection $entrevistas, ?string $gradoFiltro = 'todos', ?int $anoPostula = null, ?string $nivelFiltro = 'todos'): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        if (!$anoPostula) {
            $anoPostula = (int) ($entrevistas->first()?->ano_lectivo_postula ?? date('Y'));
        }

        $totalAlumnos = $entrevistas->count();

        // 1. Hoja 1: Consolidado General
        $sheetGeneral = $spreadsheet->getActiveSheet();
        $sheetGeneral->setTitle('Consolidado General');
        $this->construirHojaConsolidadoGeneral($sheetGeneral, $entrevistas, $gradoFiltro, $anoPostula, $nivelFiltro);

        // 2. Hoja 2: Salud y Geografía Detallada
        $sheetSalud = $spreadsheet->createSheet();
        $sheetSalud->setTitle('Salud y Geografía Detallada');
        $this->construirHojaSaludYGeografia($sheetSalud, $entrevistas);

        // 3. Hoja 3: Ocupaciones Detalladas
        $sheetOcupaciones = $spreadsheet->createSheet();
        $sheetOcupaciones->setTitle('Ocupaciones Detalladas');
        $this->construirHojaOcupaciones($sheetOcupaciones, $entrevistas);

        // 4. Hoja 4: BD Consolidada ([N] Alumnos)
        $sheetBD = $spreadsheet->createSheet();
        $sheetBD->setTitle("BD Consolidada ({$totalAlumnos} Alumnos)");
        $this->construirHojaBDConsolidada($sheetBD, $entrevistas, $anoPostula);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Hoja 1: Consolidado General (KPIs y 7 tablas estadísticas con fórmulas SUM).
     */
    protected function construirHojaConsolidadoGeneral($sheet, Collection $entrevistas, ?string $gradoFiltro, int $anoPostula, ?string $nivelFiltro = 'todos'): void
    {
        $totalAlumnos = $entrevistas->count();

        // Anchos de columna
        $widths = [
            'A' => 3, 'B' => 38, 'C' => 15, 'D' => 16,
            'E' => 6, 'F' => 38, 'G' => 15, 'H' => 16,
            'I' => 6, 'J' => 18, 'K' => 18
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        // Título del Reporte
        $sheet->mergeCells('B2:K2');
        $sheet->setCellValue('B2', 'CONSOLIDADO DE ENTREVISTAS A PADRES DE FAMILIA');
        $sheet->getStyle('B2')->getFont()->setSize(16)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getStyle('B2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(28);

        // Subtítulo
        $nivelTexto = ($nivelFiltro && strtolower($nivelFiltro) !== 'todos') ? "Nivel: " . ucfirst(strtolower($nivelFiltro)) . " | " : "";
        $gradoTexto = ($gradoFiltro && strtolower($gradoFiltro) !== 'todos') ? "Grado: {$gradoFiltro} | " : "";
        $sheet->mergeCells('B3:K3');
        $sheet->setCellValue('B3', "Proceso de Matrícula {$anoPostula} – Reporte Estadístico Resumen | {$nivelTexto}{$gradoTexto}Total Entrevistados: {$totalAlumnos} Alumnos");
        $sheet->getStyle('B3')->getFont()->setSize(11)->getColor()->setARGB(self::COLOR_SUBTITLE);
        $sheet->getStyle('B3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(3)->setRowHeight(20);

        // Clasificar datos
        $conteoBautizados = 0;
        $conteoNoBautizados = 0;

        $conteoAmbosPadres = 0;
        $conteoMadre = 0;
        $conteoAbuelos = 0;
        $conteoOtrosFam = 0;

        $conteoUrbano = 0;
        $conteoRural = 0;

        $conteoCasadosEclesiastico = 0;
        $conteoCasadosCivil = 0;
        $conteoConvivientes = 0;
        $conteoSeparados = 0;
        $conteoNoPrecisadoConyugal = 0;

        $conteoSaludSanos = 0;
        $conteoSaludEnfermos = 0;
        $conteoSaludNoEspecifica = 0;

        $desgloseRural = [];

        // Grado de instrucción
        $nivelesEducativos = [
            'Sin estudios',
            'Primaria incompleta',
            'Primaria completa',
            'Secundaria incompleta',
            'Secundaria completa',
            'Técnico incompleto',
            'Técnico completo',
            'Superior universitario incompleto',
            'Superior universitario completo',
            'Posgrado',
            'No registrado / No aplica',
        ];
        $instruccionPadres = array_fill_keys($nivelesEducativos, 0);
        $instruccionMadres = array_fill_keys($nivelesEducativos, 0);

        // Categorías socioeconómicas
        $categoriasSocioeconomicas = [
            'Ama de casa / Labores del hogar (sin ingreso dependiente)',
            'Obreros / Construcción / Albañilería / Operarios',
            'Profesionales (Ingenieros, Docentes, Salud, Leyes, etc.)',
            'Transporte (Mototaxistas, Choferes, Taxistas)',
            'Técnicos calificados y Oficios (Mecánica, Electricidad, etc.)',
            'Comercio y Servicios Dependientes (Cajeras, Secretarias, etc.)',
            'Comercio y Actividad Independiente (Negocio propio)',
            'Sector Agrícola (Agricultor, Técnico Agrícola)',
            'Trabajo Eventual / No fijo',
            'Estudiante / En espera / Sin ocupación fija',
            'No especificado / Sin información',
        ];
        $socioeconomicoPadres = array_fill_keys($categoriasSocioeconomicas, 0);
        $socioeconomicoMadres = array_fill_keys($categoriasSocioeconomicas, 0);

        foreach ($entrevistas as $e) {
            // Bautizo
            if (self::clasificarBautizo($e) === 'Sí') {
                $conteoBautizados++;
            } else {
                $conteoNoBautizados++;
            }

            // Convivencia
            $conv = self::clasificarConvivencia($e);
            match ($conv['grupo']) {
                'ambos' => $conteoAmbosPadres++,
                'madre' => $conteoMadre++,
                'abuelos' => $conteoAbuelos++,
                default => $conteoOtrosFam++,
            };

            // Geografía
            $geo = self::clasificarGeografia($e);
            if ($geo['es_rural']) {
                $conteoRural++;
                $cas = $geo['caserio'] ?: 'Otros Caseríos Rurales';
                $desgloseRural[$cas] = ($desgloseRural[$cas] ?? 0) + 1;
            } else {
                $conteoUrbano++;
            }

            // Conyugal
            $cony = self::clasificarEstadoConyugal($e);
            match ($cony['grupo']) {
                'eclesiastico' => $conteoCasadosEclesiastico++,
                'civil' => $conteoCasadosCivil++,
                'conviviente' => $conteoConvivientes++,
                'separados' => $conteoSeparados++,
                default => $conteoNoPrecisadoConyugal++,
            };

            // Salud
            $salud = self::clasificarSalud($e);
            match ($salud['grupo']) {
                'sano' => $conteoSaludSanos++,
                'enfermedad' => $conteoSaludEnfermos++,
                default => $conteoSaludNoEspecifica++,
            };

            // Grado instrucción
            $giPadre = self::normalizarGradoInstruccion($e->padre_grado_estudios);
            $giMadre = self::normalizarGradoInstruccion($e->madre_grado_estudios);
            if (isset($instruccionPadres[$giPadre])) $instruccionPadres[$giPadre]++;
            if (isset($instruccionMadres[$giMadre])) $instruccionMadres[$giMadre]++;

            // Situación socioeconómica
            $ocPadre = self::normalizarOcupacion($e->padre_ocupacion);
            $ocMadre = self::normalizarOcupacion($e->madre_ocupacion);
            $catPadre = self::clasificarCategoriaSocioeconomica($ocPadre, false);
            $catMadre = self::clasificarCategoriaSocioeconomica($ocMadre, true);
            if (isset($socioeconomicoPadres[$catPadre])) $socioeconomicoPadres[$catPadre]++;
            if (isset($socioeconomicoMadres[$catMadre])) $socioeconomicoMadres[$catMadre]++;
        }

        // ==========================================
        // TARJETAS KPI (Filas 5 y 6)
        // ==========================================
        $kpis = [
            ['rangeTitle' => 'B5:C5', 'rangeVal' => 'B6:C6', 'topCell' => 'B5', 'valCell' => 'B6',
             'titulo' => 'TOTAL ALUMNOS',
             'valor' => (string) $totalAlumnos],
            ['rangeTitle' => 'D5:E5', 'rangeVal' => 'D6:E6', 'topCell' => 'D5', 'valCell' => 'D6',
             'titulo' => 'VIVEN CON AMBOS PADRES',
             'valor' => $totalAlumnos > 0 ? "{$conteoAmbosPadres} (" . number_format(($conteoAmbosPadres / $totalAlumnos) * 100, 1) . "%)" : "0 (0.0%)"],
            ['rangeTitle' => 'F5:G5', 'rangeVal' => 'F6:G6', 'topCell' => 'F5', 'valCell' => 'F6',
             'titulo' => 'HIJOS BAUTIZADOS',
             'valor' => $totalAlumnos > 0 ? "{$conteoBautizados} (" . number_format(($conteoBautizados / $totalAlumnos) * 100, 1) . "%)" : "0 (0.0%)"],
            ['rangeTitle' => 'H5:I5', 'rangeVal' => 'H6:I6', 'topCell' => 'H5', 'valCell' => 'H6',
             'titulo' => 'CON ENFERMEDAD/SALUD',
             'valor' => $totalAlumnos > 0 ? "{$conteoSaludEnfermos} (" . number_format(($conteoSaludEnfermos / $totalAlumnos) * 100, 1) . "%)" : "0 (0.0%)"],
            ['rangeTitle' => 'J5:K5', 'rangeVal' => 'J6:K6', 'topCell' => 'J5', 'valCell' => 'J6',
             'titulo' => 'DE ZONA RURAL',
             'valor' => $totalAlumnos > 0 ? "{$conteoRural} (" . number_format(($conteoRural / $totalAlumnos) * 100, 1) . "%)" : "0 (0.0%)"],
        ];

        $sheet->getRowDimension(5)->setRowHeight(18);
        $sheet->getRowDimension(6)->setRowHeight(24);

        foreach ($kpis as $kpi) {
            $sheet->mergeCells($kpi['rangeTitle']);
            $sheet->setCellValue($kpi['topCell'], $kpi['titulo']);
            $sheet->getStyle($kpi['rangeTitle'])->applyFromArray([
                'font' => ['size' => 9, 'bold' => true, 'color' => ['argb' => self::COLOR_SUBTITLE]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_KPI_BG]],
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
            ]);

            $sheet->mergeCells($kpi['rangeVal']);
            $sheet->setCellValue($kpi['valCell'], $kpi['valor']);
            $sheet->getStyle($kpi['rangeVal'])->applyFromArray([
                'font' => ['size' => 13, 'bold' => true, 'color' => ['argb' => self::COLOR_NAVY_DARK]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_KPI_BG]],
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
            ]);
        }

        // ==========================================
        // TABLAS 1 Y 2 (Filas 8 a 14)
        // ==========================================
        // 1. Sacramento del Bautizo (B8:D12)
        $this->aplicarTituloTabla($sheet, 'B8:D8', 'B8', '1. Sacramento del Bautizo');
        $this->aplicarCabeceraTabla($sheet, ['B9' => 'Condición', 'C9' => 'N° Niños', 'D9' => 'Porcentaje (%)']);

        $sheet->setCellValue('B10', 'Bautizados (Sí)');
        $sheet->setCellValue('C10', $conteoBautizados);
        $sheet->setCellValue('D10', $totalAlumnos > 0 ? ($conteoBautizados / $totalAlumnos) : 0);

        $sheet->setCellValue('B11', 'No Bautizados (No)');
        $sheet->setCellValue('C11', $conteoNoBautizados);
        $sheet->setCellValue('D11', $totalAlumnos > 0 ? ($conteoNoBautizados / $totalAlumnos) : 0);

        $sheet->setCellValue('B12', 'Total');
        $sheet->setCellValue('C12', '=SUM(C10:C11)');
        $sheet->setCellValue('D12', '=SUM(D10:D11)');

        $this->estilarFilaDatos($sheet, 'B10:D10', ['B10' => Alignment::HORIZONTAL_LEFT, 'C10' => Alignment::HORIZONTAL_RIGHT, 'D10' => Alignment::HORIZONTAL_RIGHT], false);
        $this->estilarFilaDatos($sheet, 'B11:D11', ['B11' => Alignment::HORIZONTAL_LEFT, 'C11' => Alignment::HORIZONTAL_RIGHT, 'D11' => Alignment::HORIZONTAL_RIGHT], false);
        $this->estilarFilaTotal($sheet, 'B12:D12', ['B12' => Alignment::HORIZONTAL_LEFT, 'C12' => Alignment::HORIZONTAL_RIGHT, 'D12' => Alignment::HORIZONTAL_RIGHT]);

        // Formatos numéricos
        $sheet->getStyle('C10:C12')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('D10:D12')->getNumberFormat()->setFormatCode('0.0%');

        // 2. Convivencia Familiar del Estudiante (F8:H14)
        $this->aplicarTituloTabla($sheet, 'F8:H8', 'F8', '2. Convivencia Familiar del Estudiante');
        $this->aplicarCabeceraTabla($sheet, ['F9' => 'Personas con quienes vive', 'G9' => 'N° Niños', 'H9' => 'Porcentaje (%)']);

        $filasConvivencia = [
            ['F10', 'Viven con ambos progenitores (Papá y mamá)', 'G10', $conteoAmbosPadres, 'H10'],
            ['F11', 'Solo con la madre (o madre y familia extensa)', 'G11', $conteoMadre, 'H11'],
            ['F12', 'Con los abuelos', 'G12', $conteoAbuelos, 'H12'],
            ['F13', 'Con otros familiares', 'G13', $conteoOtrosFam, 'H13'],
        ];
        foreach ($filasConvivencia as $fc) {
            $sheet->setCellValue($fc[0], $fc[1]);
            $sheet->setCellValue($fc[2], $fc[3]);
            $sheet->setCellValue($fc[4], $totalAlumnos > 0 ? ($fc[3] / $totalAlumnos) : 0);
            $r = substr($fc[0], 1);
            $this->estilarFilaDatos($sheet, "F{$r}:H{$r}", ["F{$r}" => Alignment::HORIZONTAL_LEFT, "G{$r}" => Alignment::HORIZONTAL_RIGHT, "H{$r}" => Alignment::HORIZONTAL_RIGHT], false);
        }

        $sheet->setCellValue('F14', 'Total');
        $sheet->setCellValue('G14', '=SUM(G10:G13)');
        $sheet->setCellValue('H14', '=SUM(H10:H13)');
        $this->estilarFilaTotal($sheet, 'F14:H14', ['F14' => Alignment::HORIZONTAL_LEFT, 'G14' => Alignment::HORIZONTAL_RIGHT, 'H14' => Alignment::HORIZONTAL_RIGHT]);
        $sheet->getStyle('G10:G14')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('H10:H14')->getNumberFormat()->setFormatCode('0.0%');

        // ==========================================
        // TABLAS 3 Y 4 (Filas 15 a 22)
        // ==========================================
        // 3. Procedencia Geográfica (B15:D19)
        $this->aplicarTituloTabla($sheet, 'B15:D15', 'B15', '3. Procedencia Geográfica');
        $this->aplicarCabeceraTabla($sheet, ['B16' => 'Zona de Procedencia', 'C16' => 'N° Niños', 'D16' => 'Porcentaje (%)']);

        $sheet->setCellValue('B17', 'Chulucanas (Zona Urbana / Casco y AA.HH.)');
        $sheet->setCellValue('C17', $conteoUrbano);
        $sheet->setCellValue('D17', $totalAlumnos > 0 ? ($conteoUrbano / $totalAlumnos) : 0);

        $sheet->setCellValue('B18', 'Zona Rural (Caseríos y Centros Poblados)');
        $sheet->setCellValue('C18', $conteoRural);
        $sheet->setCellValue('D18', $totalAlumnos > 0 ? ($conteoRural / $totalAlumnos) : 0);

        $sheet->setCellValue('B19', 'Total');
        $sheet->setCellValue('C19', '=SUM(C17:C18)');
        $sheet->setCellValue('D19', '=SUM(D17:D18)');

        $this->estilarFilaDatos($sheet, 'B17:D17', ['B17' => Alignment::HORIZONTAL_LEFT, 'C17' => Alignment::HORIZONTAL_RIGHT, 'D17' => Alignment::HORIZONTAL_RIGHT], false);
        $this->estilarFilaDatos($sheet, 'B18:D18', ['B18' => Alignment::HORIZONTAL_LEFT, 'C18' => Alignment::HORIZONTAL_RIGHT, 'D18' => Alignment::HORIZONTAL_RIGHT], false);
        $this->estilarFilaTotal($sheet, 'B19:D19', ['B19' => Alignment::HORIZONTAL_LEFT, 'C19' => Alignment::HORIZONTAL_RIGHT, 'D19' => Alignment::HORIZONTAL_RIGHT]);
        $sheet->getStyle('C17:C19')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('D17:D19')->getNumberFormat()->setFormatCode('0.0%');

        // 4. Estado Conyugal de los Padres (F15:H22)
        $this->aplicarTituloTabla($sheet, 'F15:H15', 'F15', '4. Estado Conyugal de los Padres');
        $this->aplicarCabeceraTabla($sheet, ['F16' => 'Estado Conyugal', 'G16' => 'N° Familias', 'H16' => 'Porcentaje (%)']);

        $filasConyugal = [
            ['F17', 'Padres Casados (Eclesiástico / Religioso)', 'G17', $conteoCasadosEclesiastico, 'H17'],
            ['F18', 'Padres Casados (Civil)', 'G18', $conteoCasadosCivil, 'H18'],
            ['F19', 'Padres Convivientes', 'G19', $conteoConvivientes, 'H19'],
            ['F20', 'Padres Separados', 'G20', $conteoSeparados, 'H20'],
            ['F21', 'No precisado / Sin datos', 'G21', $conteoNoPrecisadoConyugal, 'H21'],
        ];
        foreach ($filasConyugal as $fc) {
            $sheet->setCellValue($fc[0], $fc[1]);
            $sheet->setCellValue($fc[2], $fc[3]);
            $sheet->setCellValue($fc[4], $totalAlumnos > 0 ? ($fc[3] / $totalAlumnos) : 0);
            $r = substr($fc[0], 1);
            $this->estilarFilaDatos($sheet, "F{$r}:H{$r}", ["F{$r}" => Alignment::HORIZONTAL_LEFT, "G{$r}" => Alignment::HORIZONTAL_RIGHT, "H{$r}" => Alignment::HORIZONTAL_RIGHT], false);
        }

        $sheet->setCellValue('F22', 'Total');
        $sheet->setCellValue('G22', '=SUM(G17:G21)');
        $sheet->setCellValue('H22', '=SUM(H17:H21)');
        $this->estilarFilaTotal($sheet, 'F22:H22', ['F22' => Alignment::HORIZONTAL_LEFT, 'G22' => Alignment::HORIZONTAL_RIGHT, 'H22' => Alignment::HORIZONTAL_RIGHT]);
        $sheet->getStyle('G17:G22')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('H17:H22')->getNumberFormat()->setFormatCode('0.0%');

        // ==========================================
        // TABLAS 5 Y 5.1 (Filas 24 a 33)
        // ==========================================
        // 5. Estado de Salud de los Niños (B24:D29)
        $this->aplicarTituloTabla($sheet, 'B24:D24', 'B24', '5. Estado de Salud de los Niños');
        $this->aplicarCabeceraTabla($sheet, ['B25' => 'Diagnóstico de Salud', 'C25' => 'N° Niños', 'D25' => 'Porcentaje (%)']);

        $sheet->setCellValue('B26', 'Sin enfermedades reportadas (Sanos)');
        $sheet->setCellValue('C26', $conteoSaludSanos);
        $sheet->setCellValue('D26', $totalAlumnos > 0 ? ($conteoSaludSanos / $totalAlumnos) : 0);

        $sheet->setCellValue('B27', 'Padece de alguna enfermedad');
        $sheet->setCellValue('C27', $conteoSaludEnfermos);
        $sheet->setCellValue('D27', $totalAlumnos > 0 ? ($conteoSaludEnfermos / $totalAlumnos) : 0);

        $sheet->setCellValue('B28', 'No especificado / Sin respuesta');
        $sheet->setCellValue('C28', $conteoSaludNoEspecifica);
        $sheet->setCellValue('D28', $totalAlumnos > 0 ? ($conteoSaludNoEspecifica / $totalAlumnos) : 0);

        $sheet->setCellValue('B29', 'Total');
        $sheet->setCellValue('C29', '=SUM(C26:C28)');
        $sheet->setCellValue('D29', '=SUM(D26:D28)');

        $this->estilarFilaDatos($sheet, 'B26:D26', ['B26' => Alignment::HORIZONTAL_LEFT, 'C26' => Alignment::HORIZONTAL_RIGHT, 'D26' => Alignment::HORIZONTAL_RIGHT], false);
        $this->estilarFilaDatos($sheet, 'B27:D27', ['B27' => Alignment::HORIZONTAL_LEFT, 'C27' => Alignment::HORIZONTAL_RIGHT, 'D27' => Alignment::HORIZONTAL_RIGHT], false);
        $this->estilarFilaDatos($sheet, 'B28:D28', ['B28' => Alignment::HORIZONTAL_LEFT, 'C28' => Alignment::HORIZONTAL_RIGHT, 'D28' => Alignment::HORIZONTAL_RIGHT], false);
        $this->estilarFilaTotal($sheet, 'B29:D29', ['B29' => Alignment::HORIZONTAL_LEFT, 'C29' => Alignment::HORIZONTAL_RIGHT, 'D29' => Alignment::HORIZONTAL_RIGHT]);
        $sheet->getStyle('C26:C29')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('D26:D29')->getNumberFormat()->setFormatCode('0.0%');

        // 5.1. Desglose de Alumnos de Zona Rural (F24:H33)
        $this->aplicarTituloTabla($sheet, 'F24:H24', 'F24', "5.1. Desglose de Alumnos de Zona Rural ({$conteoRural})");
        $this->aplicarCabeceraTabla($sheet, ['F25' => 'Caserío / Sector Rural', 'G25' => 'N° Niños', 'H25' => '% del Total Rural']);

        // Caseríos fijos prioritarios
        $caseriosEstandar = [
            'Caserío Km 50 / Nueva Esperanza',
            'Caserío La Encantada / Pilar Nores',
            'Caserío Huasimal (Km 3)',
            'Sector Km 2 Carretera Santa Rosa',
            'Caserío Sausal',
            'Caserío Las Pampas',
            'Caserío Cruz de Campanas',
        ];

        // Añadir otros caseríos dinámicos encontrados
        foreach (array_keys($desgloseRural) as $k) {
            if (!in_array($k, $caseriosEstandar)) {
                $caseriosEstandar[] = $k;
            }
        }

        $rowRural = 26;
        $totalRuralRows = 0;
        foreach ($caseriosEstandar as $caserioNombre) {
            $cnt = $desgloseRural[$caserioNombre] ?? 0;
            // Solo listar caseríos que tengan datos o los primeros 7 del modelo oficial
            if ($cnt > 0 || $totalRuralRows < 7) {
                $sheet->setCellValue("F{$rowRural}", $caserioNombre);
                $sheet->setCellValue("G{$rowRural}", $cnt);
                $sheet->setCellValue("H{$rowRural}", $conteoRural > 0 ? ($cnt / $conteoRural) : 0);
                $this->estilarFilaDatos($sheet, "F{$rowRural}:H{$rowRural}", ["F{$rowRural}" => Alignment::HORIZONTAL_LEFT, "G{$rowRural}" => Alignment::HORIZONTAL_RIGHT, "H{$rowRural}" => Alignment::HORIZONTAL_RIGHT], false);
                $sheet->getStyle("G{$rowRural}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("H{$rowRural}")->getNumberFormat()->setFormatCode('0.0%');
                $rowRural++;
                $totalRuralRows++;
            }
        }

        // Fila Total Rural
        $lastRuralDataRow = $rowRural - 1;
        $sheet->setCellValue("F{$rowRural}", 'Total');
        $sheet->setCellValue("G{$rowRural}", "=SUM(G26:G{$lastRuralDataRow})");
        $sheet->setCellValue("H{$rowRural}", "=SUM(H26:H{$lastRuralDataRow})");
        $this->estilarFilaTotal($sheet, "F{$rowRural}:H{$rowRural}", ["F{$rowRural}" => Alignment::HORIZONTAL_LEFT, "G{$rowRural}" => Alignment::HORIZONTAL_RIGHT, "H{$rowRural}" => Alignment::HORIZONTAL_RIGHT]);
        $sheet->getStyle("G{$rowRural}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("H{$rowRural}")->getNumberFormat()->setFormatCode('0.0%');

        // ==========================================
        // TABLA 6: Grado de Instrucción Comparativo (Fila 35 a 47)
        // ==========================================
        $rowInst = 35;
        $sheet->mergeCells("B{$rowInst}:F{$rowInst}");
        $sheet->setCellValue("B{$rowInst}", '6. Grado de Instrucción de los Progenitores (Comparativo)');
        $sheet->getStyle("B{$rowInst}")->getFont()->setSize(12)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getRowDimension($rowInst)->setRowHeight(22);

        $rowInst++;
        $this->aplicarCabeceraTabla($sheet, [
            "B{$rowInst}" => 'Nivel Educativo',
            "C{$rowInst}" => 'N° Padres',
            "D{$rowInst}" => '% Padres',
            "E{$rowInst}" => 'N° Madres',
            "F{$rowInst}" => '% Madres',
        ]);

        $startInstRow = $rowInst + 1;
        $currInstRow = $startInstRow;
        foreach ($nivelesEducativos as $nivel) {
            $cntPadres = $instruccionPadres[$nivel] ?? 0;
            $cntMadres = $instruccionMadres[$nivel] ?? 0;

            $sheet->setCellValue("B{$currInstRow}", $nivel);
            $sheet->setCellValue("C{$currInstRow}", $cntPadres);
            $sheet->setCellValue("D{$currInstRow}", $totalAlumnos > 0 ? ($cntPadres / $totalAlumnos) : 0);
            $sheet->setCellValue("E{$currInstRow}", $cntMadres);
            $sheet->setCellValue("F{$currInstRow}", $totalAlumnos > 0 ? ($cntMadres / $totalAlumnos) : 0);

            $this->estilarFilaDatos($sheet, "B{$currInstRow}:F{$currInstRow}", [
                "B{$currInstRow}" => Alignment::HORIZONTAL_LEFT,
                "C{$currInstRow}" => Alignment::HORIZONTAL_RIGHT,
                "D{$currInstRow}" => Alignment::HORIZONTAL_RIGHT,
                "E{$currInstRow}" => Alignment::HORIZONTAL_RIGHT,
                "F{$currInstRow}" => Alignment::HORIZONTAL_RIGHT,
            ], false);

            $sheet->getStyle("C{$currInstRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("D{$currInstRow}")->getNumberFormat()->setFormatCode('0.0%');
            $sheet->getStyle("E{$currInstRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("F{$currInstRow}")->getNumberFormat()->setFormatCode('0.0%');

            $currInstRow++;
        }

        $endInstRow = $currInstRow - 1;
        $sheet->setCellValue("B{$currInstRow}", 'Total');
        $sheet->setCellValue("C{$currInstRow}", "=SUM(C{$startInstRow}:C{$endInstRow})");
        $sheet->setCellValue("D{$currInstRow}", "=SUM(D{$startInstRow}:D{$endInstRow})");
        $sheet->setCellValue("E{$currInstRow}", "=SUM(E{$startInstRow}:E{$endInstRow})");
        $sheet->setCellValue("F{$currInstRow}", "=SUM(F{$startInstRow}:F{$endInstRow})");

        $this->estilarFilaTotal($sheet, "B{$currInstRow}:F{$currInstRow}", [
            "B{$currInstRow}" => Alignment::HORIZONTAL_LEFT,
            "C{$currInstRow}" => Alignment::HORIZONTAL_RIGHT,
            "D{$currInstRow}" => Alignment::HORIZONTAL_RIGHT,
            "E{$currInstRow}" => Alignment::HORIZONTAL_RIGHT,
            "F{$currInstRow}" => Alignment::HORIZONTAL_RIGHT,
        ]);
        $sheet->getStyle("C{$currInstRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("D{$currInstRow}")->getNumberFormat()->setFormatCode('0.0%');
        $sheet->getStyle("E{$currInstRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("F{$currInstRow}")->getNumberFormat()->setFormatCode('0.0%');

        // ==========================================
        // TABLA 7: Situación Económica y Ocupacional (Fila 49 a 62)
        // ==========================================
        $rowSocio = $currInstRow + 2;
        $sheet->mergeCells("B{$rowSocio}:F{$rowSocio}");
        $sheet->setCellValue("B{$rowSocio}", '7. Situación Económica y Ocupacional de los Progenitores');
        $sheet->getStyle("B{$rowSocio}")->getFont()->setSize(12)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getRowDimension($rowSocio)->setRowHeight(22);

        $rowSocio++;
        $this->aplicarCabeceraTabla($sheet, [
            "B{$rowSocio}" => 'Categoría Socioeconómica / Ocupacional',
            "C{$rowSocio}" => 'N° Padres',
            "D{$rowSocio}" => '% Padres',
            "E{$rowSocio}" => 'N° Madres',
            "F{$rowSocio}" => '% Madres',
        ]);

        $startSocioRow = $rowSocio + 1;
        $currSocioRow = $startSocioRow;
        foreach ($categoriasSocioeconomicas as $categoria) {
            $cntP = $socioeconomicoPadres[$categoria] ?? 0;
            $cntM = $socioeconomicoMadres[$categoria] ?? 0;

            $sheet->setCellValue("B{$currSocioRow}", $categoria);
            $sheet->setCellValue("C{$currSocioRow}", $cntP);
            $sheet->setCellValue("D{$currSocioRow}", $totalAlumnos > 0 ? ($cntP / $totalAlumnos) : 0);
            $sheet->setCellValue("E{$currSocioRow}", $cntM);
            $sheet->setCellValue("F{$currSocioRow}", $totalAlumnos > 0 ? ($cntM / $totalAlumnos) : 0);

            $this->estilarFilaDatos($sheet, "B{$currSocioRow}:F{$currSocioRow}", [
                "B{$currSocioRow}" => Alignment::HORIZONTAL_LEFT,
                "C{$currSocioRow}" => Alignment::HORIZONTAL_RIGHT,
                "D{$currSocioRow}" => Alignment::HORIZONTAL_RIGHT,
                "E{$currSocioRow}" => Alignment::HORIZONTAL_RIGHT,
                "F{$currSocioRow}" => Alignment::HORIZONTAL_RIGHT,
            ], false);

            $sheet->getStyle("C{$currSocioRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("D{$currSocioRow}")->getNumberFormat()->setFormatCode('0.0%');
            $sheet->getStyle("E{$currSocioRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("F{$currSocioRow}")->getNumberFormat()->setFormatCode('0.0%');

            $currSocioRow++;
        }

        $endSocioRow = $currSocioRow - 1;
        $sheet->setCellValue("B{$currSocioRow}", 'Total');
        $sheet->setCellValue("C{$currSocioRow}", "=SUM(C{$startSocioRow}:C{$endSocioRow})");
        $sheet->setCellValue("D{$currSocioRow}", "=SUM(D{$startSocioRow}:D{$endSocioRow})");
        $sheet->setCellValue("E{$currSocioRow}", "=SUM(E{$startSocioRow}:E{$endSocioRow})");
        $sheet->setCellValue("F{$currSocioRow}", "=SUM(F{$startSocioRow}:F{$endSocioRow})");

        $this->estilarFilaTotal($sheet, "B{$currSocioRow}:F{$currSocioRow}", [
            "B{$currSocioRow}" => Alignment::HORIZONTAL_LEFT,
            "C{$currSocioRow}" => Alignment::HORIZONTAL_RIGHT,
            "D{$currSocioRow}" => Alignment::HORIZONTAL_RIGHT,
            "E{$currSocioRow}" => Alignment::HORIZONTAL_RIGHT,
            "F{$currSocioRow}" => Alignment::HORIZONTAL_RIGHT,
        ]);
        $sheet->getStyle("C{$currSocioRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("D{$currSocioRow}")->getNumberFormat()->setFormatCode('0.0%');
        $sheet->getStyle("E{$currSocioRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("F{$currSocioRow}")->getNumberFormat()->setFormatCode('0.0%');
    }

    /**
     * Hoja 2: Salud y Geografía Detallada.
     */
    protected function construirHojaSaludYGeografia($sheet, Collection $entrevistas): void
    {
        $widths = [
            'A' => 3, 'B' => 6, 'C' => 36, 'D' => 14,
            'E' => 22, 'F' => 26, 'G' => 45, 'H' => 18
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        // Filtrar alumnos con enfermedad
        $alumnosSalud = [];
        // Filtrar alumnos rurales
        $alumnosRural = [];

        foreach ($entrevistas as $e) {
            $s = self::clasificarSalud($e);
            if ($s['padece'] === 'Sí') {
                $alumnosSalud[] = [
                    'estudiante' => $e->nombre_completo_estudiante,
                    'dni' => $e->estudiante_dni,
                    'padece' => 'Sí',
                    'conoce' => $s['conoce'],
                    'diagnostico' => $s['diagnostico'],
                    'telefono' => $e->padre_telefono ?: ($e->madre_telefono ?: $e->apoderado_telefono ?: '-'),
                ];
            }

            $g = self::clasificarGeografia($e);
            if ($g['es_rural']) {
                $q = is_array($e->respuestas_cuestionario) ? $e->respuestas_cuestionario : [];
                $domicilio = $e->padre_domicilio ?: ($e->madre_domicilio ?: ($q['domicilio'] ?? '-'));
                $alumnosRural[] = [
                    'estudiante' => $e->nombre_completo_estudiante,
                    'dni' => $e->estudiante_dni,
                    'caserio' => $g['caserio_detallado'],
                    'domicilio' => $domicilio,
                    'comunidad' => $q['comunidad_zonal'] ?? '-',
                    'parroquia' => $q['parroquia'] ?? '-',
                ];
            }
        }

        $cntSalud = count($alumnosSalud);
        $cntRural = count($alumnosRural);

        // Tabla 1: Alumnos con problemas de salud
        $sheet->mergeCells('B2:H2');
        $sheet->setCellValue('B2', "RELACIÓN DE ALUMNOS CON PROBLEMAS DE ENFERMEDAD O SALUD ({$cntSalud} ALUMNOS)");
        $sheet->getStyle('B2')->getFont()->setSize(12)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $this->aplicarCabeceraTabla($sheet, [
            'B4' => 'N°',
            'C4' => 'Estudiante',
            'D4' => 'DNI',
            'E4' => 'Padece Enfermedad',
            'F4' => '¿Conoce Diagnóstico?',
            'G4' => 'Diagnóstico / Problema de Salud',
            'H4' => 'Teléfono Contacto',
        ]);

        $r = 5;
        if (empty($alumnosSalud)) {
            $sheet->mergeCells("B{$r}:H{$r}");
            $sheet->setCellValue("B{$r}", "No se reportaron alumnos con enfermedades o problemas de salud.");
            $this->estilarFilaDatos($sheet, "B{$r}:H{$r}", ["B{$r}" => Alignment::HORIZONTAL_CENTER], false);
            $r++;
        } else {
            foreach ($alumnosSalud as $idx => $item) {
                $sheet->setCellValue("B{$r}", $idx + 1);
                $sheet->setCellValue("C{$r}", $item['estudiante']);
                $sheet->setCellValueExplicit("D{$r}", $item['dni'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("E{$r}", $item['padece']);
                $sheet->setCellValue("F{$r}", $item['conoce']);
                $sheet->setCellValue("G{$r}", $item['diagnostico']);
                $sheet->setCellValueExplicit("H{$r}", $item['telefono'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

                $isZebra = ($idx % 2 === 1);
                $this->estilarFilaDatos($sheet, "B{$r}:H{$r}", [
                    "B{$r}" => Alignment::HORIZONTAL_CENTER,
                    "C{$r}" => Alignment::HORIZONTAL_LEFT,
                    "D{$r}" => Alignment::HORIZONTAL_CENTER,
                    "E{$r}" => Alignment::HORIZONTAL_CENTER,
                    "F{$r}" => Alignment::HORIZONTAL_LEFT,
                    "G{$r}" => Alignment::HORIZONTAL_LEFT,
                    "H{$r}" => Alignment::HORIZONTAL_CENTER,
                ], $isZebra);

                $r++;
            }
        }

        // Espacio y Tabla 2: Alumnos de Zona Rural
        $rRuralTitle = $r + 2;
        $sheet->mergeCells("B{$rRuralTitle}:H{$rRuralTitle}");
        $sheet->setCellValue("B{$rRuralTitle}", "RELACIÓN DE ALUMNOS DE ZONA RURAL ({$cntRural} ALUMNOS)");
        $sheet->getStyle("B{$rRuralTitle}")->getFont()->setSize(12)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getRowDimension($rRuralTitle)->setRowHeight(24);

        $rRuralHeader = $rRuralTitle + 1;
        $this->aplicarCabeceraTabla($sheet, [
            "B{$rRuralHeader}" => 'N°',
            "C{$rRuralHeader}" => 'Estudiante',
            "D{$rRuralHeader}" => 'DNI',
            "E{$rRuralHeader}" => 'Caserío / Sector Rural',
            "F{$rRuralHeader}" => 'Domicilio Reportado',
            "G{$rRuralHeader}" => 'Comunidad Zonal',
            "H{$rRuralHeader}" => 'Parroquia',
        ]);

        $r = $rRuralHeader + 1;
        if (empty($alumnosRural)) {
            $sheet->mergeCells("B{$r}:H{$r}");
            $sheet->setCellValue("B{$r}", "No se reportaron alumnos provenientes de zona rural.");
            $this->estilarFilaDatos($sheet, "B{$r}:H{$r}", ["B{$r}" => Alignment::HORIZONTAL_CENTER], false);
        } else {
            foreach ($alumnosRural as $idx => $item) {
                $sheet->setCellValue("B{$r}", $idx + 1);
                $sheet->setCellValue("C{$r}", $item['estudiante']);
                $sheet->setCellValueExplicit("D{$r}", $item['dni'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("E{$r}", $item['caserio']);
                $sheet->setCellValue("F{$r}", $item['domicilio']);
                $sheet->setCellValue("G{$r}", $item['comunidad']);
                $sheet->setCellValue("H{$r}", $item['parroquia']);

                $isZebra = ($idx % 2 === 1);
                $this->estilarFilaDatos($sheet, "B{$r}:H{$r}", [
                    "B{$r}" => Alignment::HORIZONTAL_CENTER,
                    "C{$r}" => Alignment::HORIZONTAL_LEFT,
                    "D{$r}" => Alignment::HORIZONTAL_CENTER,
                    "E{$r}" => Alignment::HORIZONTAL_LEFT,
                    "F{$r}" => Alignment::HORIZONTAL_LEFT,
                    "G{$r}" => Alignment::HORIZONTAL_LEFT,
                    "H{$r}" => Alignment::HORIZONTAL_LEFT,
                ], $isZebra);

                $r++;
            }
        }
    }

    /**
     * Hoja 3: Ocupaciones Detalladas (Padres vs Madres ordenadas desc por frecuencia).
     */
    protected function construirHojaOcupaciones($sheet, Collection $entrevistas): void
    {
        $widths = [
            'A' => 3, 'B' => 38, 'C' => 14, 'D' => 14,
            'E' => 5, 'F' => 38, 'G' => 14, 'H' => 14
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $totalAlumnos = $entrevistas->count();

        // Contabilizar frecuencias
        $freqPadres = [];
        $freqMadres = [];

        foreach ($entrevistas as $e) {
            $ocP = self::normalizarOcupacion($e->padre_ocupacion);
            $ocM = self::normalizarOcupacion($e->madre_ocupacion);

            $freqPadres[$ocP] = ($freqPadres[$ocP] ?? 0) + 1;
            $freqMadres[$ocM] = ($freqMadres[$ocM] ?? 0) + 1;
        }

        // Ordenar descendente por frecuencia
        arsort($freqPadres);
        arsort($freqMadres);

        // Título General
        $sheet->mergeCells('B2:H2');
        $sheet->setCellValue('B2', 'DISTRIBUCIÓN DETALLADA DE OCUPACIONES (UNIFICADAS POR MAYÚSCULAS Y MINÚSCULAS)');
        $sheet->getStyle('B2')->getFont()->setSize(12)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getRowDimension(2)->setRowHeight(24);

        // Subtítulo de tablas paralelas
        $sheet->mergeCells('B4:D4');
        $sheet->setCellValue('B4', 'Ocupaciones de los Padres (Varones)');
        $sheet->getStyle('B4')->getFont()->setSize(11)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);

        $sheet->mergeCells('F4:H4');
        $sheet->setCellValue('F4', 'Ocupaciones de las Madres (Mujeres)');
        $sheet->getStyle('F4')->getFont()->setSize(11)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getRowDimension(4)->setRowHeight(20);

        // Cabeceras de ambas tablas en fila 5
        $this->aplicarCabeceraTabla($sheet, [
            'B5' => 'Ocupación Unificada', 'C5' => 'N° Padres', 'D5' => '% Padres',
            'F5' => 'Ocupación Unificada', 'G5' => 'N° Madres', 'H5' => '% Madres'
        ]);

        $padresKeys = array_keys($freqPadres);
        $madresKeys = array_keys($freqMadres);
        $maxFilas = max(count($padresKeys), count($madresKeys), 1);

        $startRow = 6;
        $rowP = $startRow;
        foreach ($freqPadres as $oc => $cnt) {
            $sheet->setCellValue("B{$rowP}", $oc);
            $sheet->setCellValue("C{$rowP}", $cnt);
            $sheet->setCellValue("D{$rowP}", $totalAlumnos > 0 ? ($cnt / $totalAlumnos) : 0);

            $isZebra = (($rowP - $startRow) % 2 === 1);
            $this->estilarFilaDatos($sheet, "B{$rowP}:D{$rowP}", [
                "B{$rowP}" => Alignment::HORIZONTAL_LEFT,
                "C{$rowP}" => Alignment::HORIZONTAL_RIGHT,
                "D{$rowP}" => Alignment::HORIZONTAL_RIGHT,
            ], $isZebra);

            $sheet->getStyle("C{$rowP}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("D{$rowP}")->getNumberFormat()->setFormatCode('0.0%');
            $rowP++;
        }

        $rowM = $startRow;
        foreach ($freqMadres as $oc => $cnt) {
            $sheet->setCellValue("F{$rowM}", $oc);
            $sheet->setCellValue("G{$rowM}", $cnt);
            $sheet->setCellValue("H{$rowM}", $totalAlumnos > 0 ? ($cnt / $totalAlumnos) : 0);

            $isZebra = (($rowM - $startRow) % 2 === 1);
            $this->estilarFilaDatos($sheet, "F{$rowM}:H{$rowM}", [
                "F{$rowM}" => Alignment::HORIZONTAL_LEFT,
                "G{$rowM}" => Alignment::HORIZONTAL_RIGHT,
                "H{$rowM}" => Alignment::HORIZONTAL_RIGHT,
            ], $isZebra);

            $sheet->getStyle("G{$rowM}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("H{$rowM}")->getNumberFormat()->setFormatCode('0.0%');
            $rowM++;
        }

        // Filas de Totales
        $lastRowP = $rowP - 1;
        if ($lastRowP >= $startRow) {
            $sheet->setCellValue("B{$rowP}", 'Total Padres');
            $sheet->setCellValue("C{$rowP}", "=SUM(C{$startRow}:C{$lastRowP})");
            $sheet->setCellValue("D{$rowP}", "=SUM(D{$startRow}:D{$lastRowP})");
            $this->estilarFilaTotal($sheet, "B{$rowP}:D{$rowP}", [
                "B{$rowP}" => Alignment::HORIZONTAL_LEFT,
                "C{$rowP}" => Alignment::HORIZONTAL_RIGHT,
                "D{$rowP}" => Alignment::HORIZONTAL_RIGHT,
            ]);
            $sheet->getStyle("C{$rowP}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("D{$rowP}")->getNumberFormat()->setFormatCode('0.0%');
        }

        $lastRowM = $rowM - 1;
        if ($lastRowM >= $startRow) {
            $sheet->setCellValue("F{$rowM}", 'Total Madres');
            $sheet->setCellValue("G{$rowM}", "=SUM(G{$startRow}:G{$lastRowM})");
            $sheet->setCellValue("H{$rowM}", "=SUM(H{$startRow}:H{$lastRowM})");
            $this->estilarFilaTotal($sheet, "F{$rowM}:H{$rowM}", [
                "F{$rowM}" => Alignment::HORIZONTAL_LEFT,
                "G{$rowM}" => Alignment::HORIZONTAL_RIGHT,
                "H{$rowM}" => Alignment::HORIZONTAL_RIGHT,
            ]);
            $sheet->getStyle("G{$rowM}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("H{$rowM}")->getNumberFormat()->setFormatCode('0.0%');
        }
    }

    /**
     * Hoja 4: BD Consolidada ([N] Alumnos) con 24 columnas completas (incluye Grado/Sección Actual, Grado al que Postula y Hermanos).
     */
    protected function construirHojaBDConsolidada($sheet, Collection $entrevistas, int $anoPostula): void
    {
        $totalAlumnos = $entrevistas->count();
        $continuidadMap = app(EntrevistaImportService::class)->resolverContinuidadEntrevistas($entrevistas);

        // Anchos de columna
        $widths = [
            'A' => 6,   // N°
            'B' => 38,  // Apellidos y Nombres Estudiante
            'C' => 14,  // DNI Estudiante
            'D' => 24,  // Grado y Sección Actual
            'E' => 22,  // Grado al que Postula
            'F' => 13,  // Fecha Nac.
            'G' => 13,  // Vive con Ambos Padres
            'H' => 26,  // Detalle Convivencia
            'I' => 13,  // N° Hermanos
            'J' => 16,  // Hermanos en la IE
            'K' => 12,  // Bautizado
            'L' => 13,  // Padece Enfermedad
            'M' => 32,  // Detalle Enfermedad
            'N' => 20,  // Procedencia
            'O' => 36,  // Localidad / Domicilio
            'P' => 13,  // Padres Casados
            'Q' => 16,  // Estado Conyugal
            'R' => 28,  // Grado Instrucción Padre
            'S' => 28,  // Ocupación Padre (Unificada)
            'T' => 28,  // Grado Instrucción Madre
            'U' => 28,  // Ocupación Madre (Unificada)
            'V' => 15,  // Teléfono Padre
            'W' => 15,  // Teléfono Madre
            'X' => 34,  // Archivo Origen
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        // Título
        $sheet->mergeCells('A1:X1');
        $sheet->setCellValue('A1', "BASE DE DATOS CONSOLIDADA DE ENTREVISTAS DE MATRÍCULA {$anoPostula} ({$totalAlumnos} ESTUDIANTES)");
        $sheet->getStyle('A1')->getFont()->setSize(12)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getRowDimension(1)->setRowHeight(25);

        // Cabecera en fila 3
        $cabecera = [
            'A3' => 'N°',
            'B3' => 'Apellidos y Nombres Estudiante',
            'C3' => 'DNI Estudiante',
            'D3' => 'Grado y Sección Actual',
            'E3' => 'Grado al que Postula',
            'F3' => 'Fecha Nac.',
            'G3' => 'Vive con Ambos Padres',
            'H3' => 'Detalle Convivencia',
            'I3' => 'N° Hermanos',
            'J3' => 'Hermanos en la IE',
            'K3' => 'Bautizado',
            'L3' => 'Padece Enfermedad',
            'M3' => 'Detalle Enfermedad',
            'N3' => 'Procedencia',
            'O3' => 'Localidad / Domicilio',
            'P3' => 'Padres Casados',
            'Q3' => 'Estado Conyugal',
            'R3' => 'Grado Instrucción Padre',
            'S3' => 'Ocupación Padre (Unificada)',
            'T3' => 'Grado Instrucción Madre',
            'U3' => 'Ocupación Madre (Unificada)',
            'V3' => 'Teléfono Padre',
            'W3' => 'Teléfono Madre',
            'X3' => 'Archivo Origen',
        ];
        $this->aplicarCabeceraTabla($sheet, $cabecera);

        $r = 4;
        foreach ($entrevistas as $idx => $e) {
            $conv = self::clasificarConvivencia($e);
            $baut = self::clasificarBautizo($e);
            $salud = self::clasificarSalud($e);
            $geo = self::clasificarGeografia($e);
            $cony = self::clasificarEstadoConyugal($e);

            $q = is_array($e->respuestas_cuestionario) ? $e->respuestas_cuestionario : [];
            $hermanosDatos = is_array($e->hermanos_datos) ? $e->hermanos_datos : [];

            $cantHermanosIE = self::contarHermanosEnIE($hermanosDatos, $q);
            $numHermanosTotal = self::contarHermanosTotal($q, $cantHermanosIE);

            $domicilio = $e->padre_domicilio ?: ($e->madre_domicilio ?: ($q['domicilio'] ?? '-'));
            if ($geo['es_rural'] && !empty($geo['caserio_detallado'])) {
                $domicilio = $geo['caserio_detallado'] . (!empty($domicilio) && $domicilio !== '-' ? " - {$domicilio}" : "");
            }

            $cont = $continuidadMap[$e->id] ?? null;
            $gradoSeccionActual = $cont
                ? trim("{$cont['origen_grado']} {$cont['origen_seccion']}")
                : 'Nuevo / Externo';
            $gradoPostulaNormalizado = EntrevistaImportService::normalizarGradoPostula($e->grado_postula, $e->nivel);

            $sheet->setCellValue("A{$r}", $idx + 1);
            $sheet->setCellValue("B{$r}", $e->nombre_completo_estudiante);
            $sheet->setCellValueExplicit("C{$r}", $e->estudiante_dni, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("D{$r}", $gradoSeccionActual);
            $sheet->setCellValue("E{$r}", $gradoPostulaNormalizado);
            $sheet->setCellValue("F{$r}", $e->estudiante_fecha_nacimiento ? $e->estudiante_fecha_nacimiento->format('Y-m-d') : '-');
            $sheet->setCellValue("G{$r}", $conv['ambos']);
            $sheet->setCellValue("H{$r}", $conv['detalle']);
            $sheet->setCellValue("I{$r}", $numHermanosTotal);
            $sheet->setCellValue("J{$r}", $cantHermanosIE);
            $sheet->setCellValue("K{$r}", $baut);
            $sheet->setCellValue("L{$r}", $salud['padece']);
            $sheet->setCellValue("M{$r}", $salud['diagnostico']);
            $sheet->setCellValue("N{$r}", $geo['zona']);
            $sheet->setCellValue("O{$r}", $domicilio);
            $sheet->setCellValue("P{$r}", $cony['casados']);
            $sheet->setCellValue("Q{$r}", $cony['estado']);
            $sheet->setCellValue("R{$r}", self::normalizarGradoInstruccion($e->padre_grado_estudios));
            $sheet->setCellValue("S{$r}", self::normalizarOcupacion($e->padre_ocupacion));
            $sheet->setCellValue("T{$r}", self::normalizarGradoInstruccion($e->madre_grado_estudios));
            $sheet->setCellValue("U{$r}", self::normalizarOcupacion($e->madre_ocupacion));
            $sheet->setCellValueExplicit("V{$r}", (string)($e->padre_telefono ?: '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("W{$r}", (string)($e->madre_telefono ?: '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("X{$r}", $e->archivo_excel_origen ?: '-');

            $isZebra = ($idx % 2 === 1);
            $this->estilarFilaDatos($sheet, "A{$r}:X{$r}", [
                "A{$r}" => Alignment::HORIZONTAL_CENTER,
                "B{$r}" => Alignment::HORIZONTAL_LEFT,
                "C{$r}" => Alignment::HORIZONTAL_CENTER,
                "D{$r}" => Alignment::HORIZONTAL_CENTER,
                "E{$r}" => Alignment::HORIZONTAL_CENTER,
                "F{$r}" => Alignment::HORIZONTAL_CENTER,
                "G{$r}" => Alignment::HORIZONTAL_CENTER,
                "H{$r}" => Alignment::HORIZONTAL_LEFT,
                "I{$r}" => Alignment::HORIZONTAL_CENTER,
                "J{$r}" => Alignment::HORIZONTAL_CENTER,
                "K{$r}" => Alignment::HORIZONTAL_CENTER,
                "L{$r}" => Alignment::HORIZONTAL_CENTER,
                "M{$r}" => Alignment::HORIZONTAL_LEFT,
                "N{$r}" => Alignment::HORIZONTAL_LEFT,
                "O{$r}" => Alignment::HORIZONTAL_LEFT,
                "P{$r}" => Alignment::HORIZONTAL_CENTER,
                "Q{$r}" => Alignment::HORIZONTAL_LEFT,
                "R{$r}" => Alignment::HORIZONTAL_LEFT,
                "S{$r}" => Alignment::HORIZONTAL_LEFT,
                "T{$r}" => Alignment::HORIZONTAL_LEFT,
                "U{$r}" => Alignment::HORIZONTAL_LEFT,
                "V{$r}" => Alignment::HORIZONTAL_CENTER,
                "W{$r}" => Alignment::HORIZONTAL_CENTER,
                "X{$r}" => Alignment::HORIZONTAL_LEFT,
            ], $isZebra);

            $sheet->getStyle("I{$r}:J{$r}")->getNumberFormat()->setFormatCode('0');

            $r++;
        }

        $lastDataRow = max(3, $r - 1);
        $sheet->setAutoFilter("A3:X{$lastDataRow}");
        $sheet->freezePane('A4');
    }

    private static function contarHermanosEnIE(array $hermanosDatos, array $cuestionario): int
    {
        if (!empty($hermanosDatos)) {
            return count($hermanosDatos);
        }

        $cantRaw = $cuestionario['hermanos_en_ie_cantidad'] ?? null;
        if ($cantRaw !== null && trim((string) $cantRaw) !== '' && is_numeric(trim((string) $cantRaw))) {
            return max(0, (int) trim((string) $cantRaw));
        }

        $nombresRaw = trim((string) ($cuestionario['hermanos_en_ie_nombres'] ?? ''));
        if ($nombresRaw !== '' && !in_array(mb_strtolower($nombresRaw, 'UTF-8'), ['no aplica', 'ninguno', 'no', '-'], true)) {
            $partes = array_filter(array_map('trim', explode(';', $nombresRaw)));
            if (!empty($partes)) {
                return count($partes);
            }
        }

        return 0;
    }

    private static function contarHermanosTotal(array $cuestionario, int $cantHermanosIE): int
    {
        $raw = $cuestionario['num_hermanos'] ?? null;
        if ($raw !== null && trim((string) $raw) !== '' && is_numeric(trim((string) $raw))) {
            return max(0, (int) trim((string) $raw));
        }

        return max(0, $cantHermanosIE);
    }

    // ==========================================
    // ESTILIZADO Y HELPERS VISUALES
    // ==========================================

    private function aplicarTituloTabla($sheet, string $range, string $cell, string $titulo): void
    {
        $sheet->mergeCells($range);
        $sheet->setCellValue($cell, $titulo);
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['size' => 12, 'bold' => true, 'color' => ['argb' => self::COLOR_NAVY_DARK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $row = (int) preg_replace('/\D/', '', $cell);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    private function aplicarCabeceraTabla($sheet, array $cabeceras): void
    {
        $row = 0;
        foreach ($cabeceras as $cell => $texto) {
            $sheet->setCellValue($cell, $texto);
            $sheet->getStyle($cell)->applyFromArray([
                'font' => ['size' => 10, 'bold' => true, 'color' => ['argb' => self::COLOR_HEADER_TEXT]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_NAVY_DARK]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
            ]);
            $row = (int) preg_replace('/\D/', '', $cell);
        }
        if ($row > 0) {
            $sheet->getRowDimension($row)->setRowHeight(24);
        }
    }

    private function estilarFilaDatos($sheet, string $range, array $alineaciones, bool $isZebra): void
    {
        $style = [
            'font' => ['size' => 10, 'color' => ['argb' => '000000']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
        ];
        if ($isZebra) {
            $style['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_ZEBRA_BG]];
        }
        $sheet->getStyle($range)->applyFromArray($style);

        foreach ($alineaciones as $cell => $align) {
            $sheet->getStyle($cell)->getAlignment()->setHorizontal($align)->setVertical(Alignment::VERTICAL_CENTER);
        }

        $row = (int) preg_replace('/\D/', '', explode(':', $range)[0]);
        $sheet->getRowDimension($row)->setRowHeight(19);
    }

    private function estilarFilaTotal($sheet, string $range, array $alineaciones): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['size' => 10, 'bold' => true, 'color' => ['argb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_TOTAL_BG]],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
        ]);
        foreach ($alineaciones as $cell => $align) {
            $sheet->getStyle($cell)->getAlignment()->setHorizontal($align)->setVertical(Alignment::VERTICAL_CENTER);
        }
        $row = (int) preg_replace('/\D/', '', explode(':', $range)[0]);
        $sheet->getRowDimension($row)->setRowHeight(20);
    }

    private function obtenerNombreArchivo(?string $nivel, ?string $grado): string
    {
        $partes = ['CONSOLIDADO', 'ENTREVISTAS', 'MATRICULA'];
        if (!empty($nivel) && strtolower($nivel) !== 'todos') {
            $partes[] = strtoupper($nivel);
        }
        $gradoSlug = $this->obtenerSlugGrado($grado);
        $partes[] = $gradoSlug;

        return implode('_', $partes) . '.xlsx';
    }

    private function obtenerSlugGrado(?string $grado): string
    {
        if (empty($grado) || strtolower($grado) === 'todos') {
            return 'TODOS';
        }

        $ordinalSlug = fn (string $d): string => match ($d) {
            '1' => '1RO',
            '2' => '2DO',
            '3' => '3RO',
            '4' => '4TO',
            '5' => '5TO',
            '6' => '6TO',
            default => $d,
        };

        $g = mb_strtolower(trim($grado), 'UTF-8');

        // Rango continuo tipo "2° a 6°"
        if (preg_match('/^([1-6])\D+a\D+([1-6])/u', $g, $m)) {
            return $ordinalSlug($m[1]) . '_A_' . $ordinalSlug($m[2]);
        }

        // Lista separada por comas tipo "1°, 3°, 5°"
        if (str_contains($g, ',')) {
            preg_match_all('/[1-6]/', $g, $matches);
            if (!empty($matches[0])) {
                $slugs = array_map($ordinalSlug, array_values(array_unique($matches[0])));
                return implode('_', $slugs);
            }
        }

        return match (true) {
            str_contains($g, '1') => '1RO',
            str_contains($g, '2') => '2DO',
            str_contains($g, '3') => '3RO',
            str_contains($g, '4') => '4TO',
            str_contains($g, '5') => '5TO',
            str_contains($g, '6') => '6TO',
            default => preg_replace('/[^A-Za-z0-9_-]/', '', strtoupper($grado)) ?: 'TODOS',
        };
    }

    // ==========================================
    // HELPERS DE CLASIFICACIÓN Y NORMALIZACIÓN
    // ==========================================

    public static function normalizarOcupacion(?string $raw): string
    {
        if (empty($raw)) return 'No especificado';
        $str = trim($raw);
        $lower = mb_strtolower($str, 'UTF-8');
        $clean = preg_replace('/[áàäâ]/u', 'a', $lower);
        $clean = preg_replace('/[éèëê]/u', 'e', $clean);
        $clean = preg_replace('/[íìïî]/u', 'i', $clean);
        $clean = preg_replace('/[óòöô]/u', 'o', $clean);
        $clean = preg_replace('/[úùüû]/u', 'u', $clean);
        $clean = trim(preg_replace('/\s+/', ' ', $clean));

        if (str_contains($clean, 'ama de cas') || str_contains($clean, 'su casa') || str_contains($clean, 'casa') || str_contains($clean, 'labores') || str_contains($clean, 'hogar')) {
            return 'Ama de casa';
        }
        if (str_contains($clean, 'mototax') || str_contains($clean, 'moto tax')) {
            return 'Mototaxista';
        }
        if (str_contains($clean, 'taxist') || str_contains($clean, 'taxi')) {
            if (str_contains($clean, 'vendedor')) return 'Servicio de Taxi y Vendedor';
            return 'Taxista';
        }
        if (str_contains($clean, 'chofer') || str_contains($clean, 'conductor') || str_contains($clean, 'maneja')) {
            return 'Chofer';
        }
        if (str_contains($clean, 'obrero') || str_contains($clean, 'obrera') || str_contains($clean, '0brero') || str_contains($clean, 'peon')) {
            if (str_contains($clean, 'uva')) return 'Obrera - Uva';
            if (str_contains($clean, 'civil') || str_contains($clean, 'construc')) return 'Obrero - Construcción Civil';
            return 'Obrero';
        }
        if (str_contains($clean, 'construc')) {
            return 'Construcción';
        }
        if (str_contains($clean, 'albanil') || str_contains($clean, 'albanileria')) {
            return 'Albañil';
        }
        if (str_contains($clean, 'mecanic')) {
            return 'Mecánico';
        }
        if (str_contains($clean, 'electric')) {
            return 'Electricista';
        }
        if (str_contains($clean, 'agricul') || str_contains($clean, 'campo') || str_contains($clean, 'sembrador')) {
            if (str_contains($clean, 'tecnic')) return 'Técnico Agrícola';
            return 'Agricultor';
        }
        if (str_contains($clean, 'comerc') || str_contains($clean, 'vendedor') || str_contains($clean, 'bodega') || str_contains($clean, 'tienda')) {
            return 'Comerciante';
        }
        if (str_contains($clean, 'independien')) {
            return 'Independiente';
        }
        if (str_contains($clean, 'docente') || str_contains($clean, 'profesor') || str_contains($clean, 'maestr')) {
            if (str_contains($clean, 'inicial')) return 'Docente de Inicial';
            return 'Docente';
        }
        if (str_contains($clean, 'auxiliar')) {
            if (str_contains($clean, 'inicial')) return 'Auxiliar de Educación Inicial';
            return 'Auxiliar de Educación';
        }
        if (str_contains($clean, 'sistemas') || str_contains($clean, 'computac') || str_contains($clean, 'software') || str_contains($clean, 'informat')) {
            if (str_contains($clean, 'informatico')) return 'Ingeniero Informático';
            if (str_contains($clean, 'tecnico') || str_contains($clean, 'tecnologia')) return 'Técnico en Tecnología';
            return 'Ing. de Sistemas';
        }
        if (str_contains($clean, 'industrial')) {
            if (str_contains($clean, 'agro')) return 'Ing. Agroindustrial';
            return 'Ing. Industrial';
        }
        if (str_contains($clean, 'abogad') || str_contains($clean, 'leyes') || str_contains($clean, 'derecho')) {
            return 'Abogado';
        }
        if (str_contains($clean, 'administra')) {
            if (str_contains($clean, 'asistente')) return 'Asistente Administrativo - Subregión';
            return 'Administrador';
        }
        if (str_contains($clean, 'secretar')) {
            return 'Secretaria';
        }
        if (str_contains($clean, 'cajer')) {
            return 'Cajera';
        }
        if (str_contains($clean, 'enfermer')) {
            if (str_contains($clean, 'tecnic')) return 'Técnica en Enfermería';
            return 'Enfermera';
        }
        if (str_contains($clean, 'farmac')) {
            return 'Técnica en Farmacia';
        }
        if (str_contains($clean, 'fisioterap')) {
            return 'Fisioterapeuta';
        }
        if (str_contains($clean, 'cosmetol')) {
            return 'Cosmetóloga';
        }
        if (str_contains($clean, 'barber') || str_contains($clean, 'peluquer')) {
            return 'Barbería';
        }
        if (str_contains($clean, 'tapicer')) {
            return 'Tapicería';
        }
        if (str_contains($clean, 'policia') || str_contains($clean, 'pnp')) {
            return 'Policía';
        }
        if (str_contains($clean, 'seguridad') || str_contains($clean, 'vigilanc') || str_contains($clean, 'guachiman')) {
            return 'Seguridad - Vigilancia';
        }
        if (str_contains($clean, 'supervis')) {
            return 'Supervisor';
        }
        if (str_contains($clean, 'eventual') || str_contains($clean, 'cachuelo') || str_contains($clean, 'temporal')) {
            return 'Trabajo Eventual';
        }
        if (str_contains($clean, 'estudian')) {
            return 'Estudiante';
        }
        if (str_contains($clean, 'espera') || str_contains($clean, 'buscando')) {
            return 'En espera';
        }
        if (str_contains($clean, 'financier') || str_contains($clean, 'banco') || str_contains($clean, 'caja')) {
            return 'Entidad Financiera';
        }
        if (str_contains($clean, 'pozo') || str_contains($clean, 'perfor')) {
            return 'Perforista de Pozos';
        }
        if (str_contains($clean, 'maquinar') || str_contains($clean, 'operador')) {
            return 'Operador de Maquinaria';
        }
        if (str_contains($clean, 'periodist')) {
            return 'Periodista';
        }
        if (str_contains($clean, 'ningun') || str_contains($clean, 'no precis') || str_contains($clean, 'no especifica') || str_contains($clean, 'desconoc') || str_contains($clean, 'no sabe') || str_contains($clean, 'no tiene conocimiento') || $clean === '-' || $clean === '') {
            return 'No especificado';
        }

        return mb_convert_case($str, MB_CASE_TITLE, 'UTF-8');
    }

    public static function clasificarCategoriaSocioeconomica(string $ocupacionUnificada, bool $esMadre = false): string
    {
        $oc = mb_strtolower($ocupacionUnificada, 'UTF-8');

        if ($oc === 'ama de casa') {
            return 'Ama de casa / Labores del hogar (sin ingreso dependiente)';
        }
        if (str_contains($oc, 'obrero') || str_contains($oc, 'obrera') || str_contains($oc, 'construcción') || str_contains($oc, 'albañil') || str_contains($oc, 'operador de maquinaria') || str_contains($oc, 'tapicería') || str_contains($oc, 'carpintero')) {
            return 'Obreros / Construcción / Albañilería / Operarios';
        }
        if (str_contains($oc, 'docente') || str_contains($oc, 'profesor') || str_contains($oc, 'sistemas') || str_contains($oc, 'industrial') || str_contains($oc, 'abogado') || str_contains($oc, 'administrador') || str_contains($oc, 'periodista') || str_contains($oc, 'fisioterapeuta') || str_contains($oc, 'enfermera') || str_contains($oc, 'enfermero') || str_contains($oc, 'médico')) {
            return 'Profesionales (Ingenieros, Docentes, Salud, Leyes, etc.)';
        }
        if (str_contains($oc, 'mototaxista') || str_contains($oc, 'chofer') || str_contains($oc, 'taxista') || str_contains($oc, 'conductor')) {
            return 'Transporte (Mototaxistas, Choferes, Taxistas)';
        }
        if (str_contains($oc, 'mecánico') || str_contains($oc, 'electricista') || str_contains($oc, 'tecnología') || str_contains($oc, 'técnica en enfermería') || str_contains($oc, 'técnica en farmacia') || str_contains($oc, 'cosmetóloga') || str_contains($oc, 'barbería') || str_contains($oc, 'perforista') || str_contains($oc, 'seguridad') || str_contains($oc, 'policía') || str_contains($oc, 'supervisor') || str_contains($oc, 'asistente de información')) {
            return 'Técnicos calificados y Oficios (Mecánica, Electricidad, etc.)';
        }
        if (str_contains($oc, 'cajera') || str_contains($oc, 'secretaria') || str_contains($oc, 'auxiliar de educación') || str_contains($oc, 'reponedora') || str_contains($oc, 'gestor de cobranza') || str_contains($oc, 'asistente administrativo')) {
            return 'Comercio y Servicios Dependientes (Cajeras, Secretarias, etc.)';
        }
        if (str_contains($oc, 'comerciante') || str_contains($oc, 'independiente') || str_contains($oc, 'entidad financiera') || str_contains($oc, 'vendedor')) {
            return 'Comercio y Actividad Independiente (Negocio propio)';
        }
        if (str_contains($oc, 'agricultor') || str_contains($oc, 'técnico agrícola')) {
            return 'Sector Agrícola (Agricultor, Técnico Agrícola)';
        }
        if (str_contains($oc, 'eventual')) {
            return 'Trabajo Eventual / No fijo';
        }
        if (str_contains($oc, 'estudiante') || str_contains($oc, 'en espera')) {
            return 'Estudiante / En espera / Sin ocupación fija';
        }

        return 'No especificado / Sin información';
    }

    public static function normalizarGradoInstruccion(?string $raw): string
    {
        if (empty($raw)) return 'No registrado / No aplica';
        $clean = mb_strtolower(trim($raw), 'UTF-8');

        if (str_contains($clean, 'sin estudio') || str_contains($clean, 'ningun') || str_contains($clean, 'analfabet')) {
            return 'Sin estudios';
        }
        if (str_contains($clean, 'posgrado') || str_contains($clean, 'postgrado') || str_contains($clean, 'maestri') || str_contains($clean, 'doctor')) {
            return 'Posgrado';
        }
        if (str_contains($clean, 'primaria') && str_contains($clean, 'inc')) {
            return 'Primaria incompleta';
        }
        if (str_contains($clean, 'primaria')) {
            return 'Primaria completa';
        }
        if (str_contains($clean, 'secundaria') && str_contains($clean, 'inc')) {
            return 'Secundaria incompleta';
        }
        if (str_contains($clean, 'secundaria')) {
            return 'Secundaria completa';
        }
        if (str_contains($clean, 'tecnic') && str_contains($clean, 'inc')) {
            return 'Técnico incompleto';
        }
        if (str_contains($clean, 'tecnic')) {
            return 'Técnico completo';
        }
        if ((str_contains($clean, 'universita') || str_contains($clean, 'superior')) && str_contains($clean, 'inc')) {
            return 'Superior universitario incompleto';
        }
        if (str_contains($clean, 'universita') || str_contains($clean, 'superior')) {
            return 'Superior universitario completo';
        }

        return 'No registrado / No aplica';
    }

    public static function clasificarGeografia(EntrevistaAdmision $e): array
    {
        $q = is_array($e->respuestas_cuestionario) ? $e->respuestas_cuestionario : [];

        $textos = [
            $e->padre_domicilio,
            $e->madre_domicilio,
            $e->apoderado_domicilio,
            $q['domicilio'] ?? null,
            $q['comunidad_zonal'] ?? null,
            $q['parroquia'] ?? null,
            $q['lugar_procedencia'] ?? null,
            $q['caserio'] ?? null,
            $q['sector_rural'] ?? null,
        ];
        $full = mb_strtolower(implode(' ', array_filter($textos)), 'UTF-8');

        if (str_contains($full, 'km 50') || str_contains($full, 'km50') || str_contains($full, 'nueva esperanza')) {
            return [
                'zona' => 'Zona Rural',
                'caserio' => 'Caserío Km 50 / Nueva Esperanza',
                'caserio_detallado' => 'Caserío Km 50',
                'es_rural' => true,
            ];
        }
        if (str_contains($full, 'encantada') || str_contains($full, 'pilar nores')) {
            return [
                'zona' => 'Zona Rural',
                'caserio' => 'Caserío La Encantada / Pilar Nores',
                'caserio_detallado' => 'Caserío La Encantada',
                'es_rural' => true,
            ];
        }
        if (str_contains($full, 'huasimal') || str_contains($full, 'km 3') || str_contains($full, 'km.3') || str_contains($full, 'yecala') || str_contains($full, 'yécala')) {
            return [
                'zona' => 'Zona Rural',
                'caserio' => 'Caserío Huasimal (Km 3)',
                'caserio_detallado' => str_contains($full, 'yecala') ? 'Caserío Huasimal / Yécala' : 'Caserío Huasimal',
                'es_rural' => true,
            ];
        }
        if (str_contains($full, 'km 2') || str_contains($full, 'km2') || (str_contains($full, 'santa rosa') && str_contains($full, 'km'))) {
            return [
                'zona' => 'Zona Rural',
                'caserio' => 'Sector Km 2 Carretera Santa Rosa',
                'caserio_detallado' => 'Sector Km 2 Santa Rosa',
                'es_rural' => true,
            ];
        }
        if (str_contains($full, 'sausal')) {
            return [
                'zona' => 'Zona Rural',
                'caserio' => 'Caserío Sausal',
                'caserio_detallado' => 'Caserío Sausal',
                'es_rural' => true,
            ];
        }
        if (str_contains($full, 'pampas') || str_contains($full, 'las pampas')) {
            return [
                'zona' => 'Zona Rural',
                'caserio' => 'Caserío Las Pampas',
                'caserio_detallado' => 'Caserío Las Pampas',
                'es_rural' => true,
            ];
        }
        if (str_contains($full, 'cruz de campana')) {
            return [
                'zona' => 'Zona Rural',
                'caserio' => 'Caserío Cruz de Campanas',
                'caserio_detallado' => 'Caserío Cruz de Campanas',
                'es_rural' => true,
            ];
        }
        if (str_contains($full, 'caserio') || str_contains($full, 'caserío') || str_contains($full, 'rural')) {
            return [
                'zona' => 'Zona Rural',
                'caserio' => 'Otros Caseríos Rurales',
                'caserio_detallado' => 'Zona Rural',
                'es_rural' => true,
            ];
        }

        return [
            'zona' => 'Chulucanas Urbano',
            'caserio' => null,
            'caserio_detallado' => 'Chulucanas Urbano',
            'es_rural' => false,
        ];
    }

    public static function clasificarConvivencia(EntrevistaAdmision $e): array
    {
        $q = is_array($e->respuestas_cuestionario) ? $e->respuestas_cuestionario : [];
        $vc = mb_strtolower(trim($q['vive_con'] ?? ''), 'UTF-8');

        if (empty($vc)) {
            return ['ambos' => 'Sí', 'detalle' => 'Papá y mamá', 'grupo' => 'ambos'];
        }

        if (str_contains($vc, 'abuel')) {
            return ['ambos' => 'No', 'detalle' => 'Abuelos', 'grupo' => 'abuelos'];
        }

        $tieneMama = str_contains($vc, 'mama') || str_contains($vc, 'mamá') || str_contains($vc, 'madre');
        $tienePapa = str_contains($vc, 'papa') || str_contains($vc, 'papá') || str_contains($vc, 'padre') || str_contains($vc, 'padres');

        if ($tieneMama && !$tienePapa) {
            return ['ambos' => 'No', 'detalle' => 'Solo mamá', 'grupo' => 'madre'];
        }

        if (str_contains($vc, 'solo') && $tieneMama) {
            return ['ambos' => 'No', 'detalle' => 'Solo mamá', 'grupo' => 'madre'];
        }

        if (str_contains($vc, 'tio') || str_contains($vc, 'tío') || str_contains($vc, 'familiar') || str_contains($vc, 'otro')) {
            if (!$tienePapa || !$tieneMama) {
                return ['ambos' => 'No', 'detalle' => 'Otros familiares', 'grupo' => 'otros'];
            }
        }

        if ($tienePapa && $tieneMama) {
            return ['ambos' => 'Sí', 'detalle' => 'Papá y mamá', 'grupo' => 'ambos'];
        }

        if (str_contains($vc, 'ambos') || str_contains($vc, 'padres')) {
            return ['ambos' => 'Sí', 'detalle' => 'Papá y mamá', 'grupo' => 'ambos'];
        }

        return ['ambos' => 'No', 'detalle' => $q['vive_con'], 'grupo' => 'otros'];
    }

    public static function clasificarEstadoConyugal(EntrevistaAdmision $e): array
    {
        $q = is_array($e->respuestas_cuestionario) ? $e->respuestas_cuestionario : [];
        $rawCasados = mb_strtolower(trim($q['padres_casados'] ?? ''), 'UTF-8');
        $rawConyugal = mb_strtolower(trim($q['estado_conyugal'] ?? ''), 'UTF-8');

        $casados = (str_starts_with($rawCasados, 's') || str_contains($rawCasados, 'si') || str_contains($rawCasados, 'sí')) ? 'Sí' : 'No';

        if (str_contains($rawConyugal, 'eclesiast') || str_contains($rawConyugal, 'religios') || str_contains($rawConyugal, 'iglesia')) {
            return ['casados' => 'Sí', 'estado' => 'Eclesiástico', 'grupo' => 'eclesiastico'];
        }
        if (str_contains($rawConyugal, 'civil')) {
            return ['casados' => 'Sí', 'estado' => 'Civil', 'grupo' => 'civil'];
        }
        if (str_contains($rawConyugal, 'convivien')) {
            return ['casados' => $casados, 'estado' => 'Conviviente', 'grupo' => 'conviviente'];
        }
        if (str_contains($rawConyugal, 'separad') || str_contains($rawConyugal, 'divorc')) {
            return ['casados' => 'No', 'estado' => 'Separados', 'grupo' => 'separados'];
        }

        if ($casados === 'Sí') {
            return ['casados' => 'Sí', 'estado' => 'Civil', 'grupo' => 'civil'];
        }

        return ['casados' => 'No', 'estado' => 'No precisado', 'grupo' => 'no_precisado'];
    }

    public static function clasificarSalud(EntrevistaAdmision $e): array
    {
        $q = is_array($e->respuestas_cuestionario) ? $e->respuestas_cuestionario : [];
        $enf = mb_strtolower(trim($q['enfermedad'] ?? ''), 'UTF-8');
        $diag = trim($q['diagnostico_cual'] ?? '');
        $conoce = trim($q['conoce_diagnostico'] ?? '');

        if (str_starts_with($enf, 's') || $enf === 'si' || $enf === 'sí') {
            $diagText = !empty($diag) ? $diag : (!empty($q['enfermedad_detalle'] ?? '') ? $q['enfermedad_detalle'] : 'Problema de salud no especificado');
            return [
                'padece' => 'Sí',
                'conoce' => !empty($conoce) ? $conoce : 'No especifica',
                'diagnostico' => $diagText,
                'grupo' => 'enfermedad',
            ];
        }
        if (str_starts_with($enf, 'n') || $enf === 'no') {
            return [
                'padece' => 'No',
                'conoce' => 'No aplica',
                'diagnostico' => 'Ninguna',
                'grupo' => 'sano',
            ];
        }

        return [
            'padece' => 'No precisa',
            'conoce' => 'No precisa',
            'diagnostico' => 'No precisa',
            'grupo' => 'no_especifica',
        ];
    }

    public static function clasificarBautizo(EntrevistaAdmision $e): string
    {
        $q = is_array($e->respuestas_cuestionario) ? $e->respuestas_cuestionario : [];
        $b = mb_strtolower(trim($q['sacramento_bautizo'] ?? ''), 'UTF-8');
        if (str_starts_with($b, 's') || $b === 'si' || $b === 'sí') {
            return 'Sí';
        }
        return 'No';
    }
}
