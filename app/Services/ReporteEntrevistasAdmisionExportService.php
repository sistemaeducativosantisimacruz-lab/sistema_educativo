<?php

namespace App\Services;

use App\Models\AnoLectivo;
use App\Models\EntrevistaAdmision;
use App\Models\Estudiante;
use App\Models\Grado;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteEntrevistasAdmisionExportService
{
    private const COLOR_NAVY_DARK = '1F4E79';
    private const COLOR_NAVY_MID = '276096';
    private const COLOR_HEADER_TEXT = 'FFFFFF';
    private const COLOR_SUBTITLE = '595959';
    private const COLOR_KPI_BG = 'F0F4F8';
    private const COLOR_TOTAL_BG = 'EAEEF3';
    private const COLOR_SUBTOTAL_BG = 'E2E8F0';
    private const COLOR_ZEBRA_BG = 'F9FAFB';
    private const COLOR_BORDER = 'D9D9D9';

    public function __construct(
        protected EntrevistaImportService $importService
    ) {}

    /**
     * Exporta el reporte en Excel de estudiantes activos/matriculados que NO pasaron entrevista.
     *
     * @return array{response: StreamedResponse, total: int}|array{empty: true, message: string}
     */
    public function exportarSinEntrevista(
        int $anoPostula,
        string $nivelFiltro = 'todos',
        string $agrupacion = 'grado_seccion',
        bool $excluirQuintoSec = true,
        bool $incluirBorradoresComoSinEntrevista = true,
        ?int $anoBase = null
    ): array {
        $nivelFiltro = strtolower(trim($nivelFiltro ?: 'todos'));
        $agrupacion = in_array($agrupacion, ['grado_seccion', 'grado', 'unico'], true) ? $agrupacion : 'grado_seccion';

        $anoActivoModel = AnoLectivo::where('activo', true)->first();
        $anoBaseNum = $anoBase ?: ($anoActivoModel?->anio ?? (int) date('Y'));
        $anoBaseModel = AnoLectivo::where('anio', $anoBaseNum)->first() ?? $anoActivoModel;

        // Catálogo de grados ordenado
        $gradosCatalogo = Grado::orderBy('orden')->get()->keyBy('id');

        // Estudiantes activos con matrícula vigente en el año base
        $estudiantesQuery = Estudiante::with([
            'matriculas' => function ($q) use ($anoBaseModel) {
                if ($anoBaseModel) {
                    $q->where('ano_lectivo_id', $anoBaseModel->id);
                }
                $q->whereNotIn('estado', ['retirado', 'egresado'])
                    ->orderByDesc('id')
                    ->with(['gradoSeccion.grado', 'gradoSeccion.seccion', 'anoLectivo']);
            },
            'familiares',
        ])
            ->where('estado', 'activo')
            ->whereHas('matriculas', function ($q) use ($anoBaseModel) {
                if ($anoBaseModel) {
                    $q->where('ano_lectivo_id', $anoBaseModel->id);
                }
                $q->whereNotIn('estado', ['retirado', 'egresado']);
            });

        $estudiantes = $estudiantesQuery
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->get();

        // Entrevistas del año evaluado
        $entrevistasAno = EntrevistaAdmision::where('ano_lectivo_postula', $anoPostula)
            ->get(['id', 'estudiante_id', 'estudiante_dni', 'estado_entrevista', 'resultado_conformidad']);

        $idsCompletadas = [];
        $dnisCompletadas = [];
        $idsBorrador = [];
        $dnisBorrador = [];

        foreach ($entrevistasAno as $ent) {
            $dniClean = trim((string) $ent->estudiante_dni);
            $esCompleta = $ent->estado_entrevista === 'completada';
            if ($esCompleta) {
                if ($ent->estudiante_id) {
                    $idsCompletadas[(int) $ent->estudiante_id] = true;
                }
                if ($dniClean !== '' && !str_starts_with($dniClean, 'BORRADOR')) {
                    $dnisCompletadas[$dniClean] = true;
                }
            } else {
                if ($ent->estudiante_id) {
                    $idsBorrador[(int) $ent->estudiante_id] = true;
                }
                if ($dniClean !== '' && !str_starts_with($dniClean, 'BORRADOR')) {
                    $dnisBorrador[$dniClean] = true;
                }
            }
        }

        $filas = collect();
        $baseTotalsPorGradoKey = [];
        $yaEntrevistadosCount = 0;

        foreach ($estudiantes as $est) {
            $matricula = $est->matriculas->first();
            $gs = $matricula?->gradoSeccion;
            $grado = $gs?->grado;
            $seccion = $gs?->seccion;
            if (!$grado || !$seccion) {
                continue;
            }

            $nivelEst = strtolower(trim((string) $grado->nivel));
            if ($nivelFiltro !== 'todos' && $nivelEst !== $nivelFiltro) {
                continue;
            }

            // Excluir 5to de Secundaria cuando se evalúa un año posterior (egresan)
            $keyGradoNorm = EntrevistaImportService::normalizarGradoKey($grado->nombre, $nivelEst);
            if ($excluirQuintoSec && $anoPostula > $anoBaseNum && $keyGradoNorm === '5|secundaria') {
                continue;
            }

            $gradoKey = $grado->nombre;
            $baseTotalsPorGradoKey[$gradoKey] = ($baseTotalsPorGradoKey[$gradoKey] ?? 0) + 1;

            $dniEst = trim((string) $est->dni);
            $tieneCompleta = isset($idsCompletadas[$est->id]) || ($dniEst !== '' && isset($dnisCompletadas[$dniEst]));
            $tieneBorrador = isset($idsBorrador[$est->id]) || ($dniEst !== '' && isset($dnisBorrador[$dniEst]));

            if ($tieneCompleta) {
                $yaEntrevistadosCount++;
                continue;
            }

            if (!$incluirBorradoresComoSinEntrevista && $tieneBorrador) {
                $yaEntrevistadosCount++;
                continue;
            }

            $apoderado = $est->familiares->firstWhere('es_apoderado', true) ?? $est->familiares->first();
            $padre = $est->familiares->firstWhere('parentesco', 'PADRE');
            $madre = $est->familiares->firstWhere('parentesco', 'MADRE');

            $apoderadoNombre = $apoderado
                ? trim($apoderado->nombre_completo . ($apoderado->parentesco ? " ({$apoderado->parentesco})" : ''))
                : '';

            $filas->push([
                'codigo' => (string) ($est->codigo_estudiante ?? ''),
                'dni' => $dniEst,
                'nombre_completo' => $est->nombre_completo,
                'sexo' => $est->sexo === 'F' ? 'Femenino' : ($est->sexo === 'M' ? 'Masculino' : 'N/E'),
                'nivel' => ucfirst($nivelEst),
                'nivel_raw' => $nivelEst,
                'grado' => $grado->nombre,
                'grado_orden' => (int) $grado->orden,
                'seccion' => trim((string) $seccion->nombre),
                'estado_entrevista' => $tieneBorrador ? 'En Progreso (Borrador)' : 'Sin Entrevista',
                'apoderado' => $apoderadoNombre,
                'apoderado_tel' => (string) ($apoderado?->telefono ?? ''),
                'padre_info' => $padre ? trim(($padre->nombre_completo ?: '') . ($padre->telefono ? " / {$padre->telefono}" : '')) : '',
                'madre_info' => $madre ? trim(($madre->nombre_completo ?: '') . ($madre->telefono ? " / {$madre->telefono}" : '')) : '',
            ]);
        }

        if ($filas->isEmpty()) {
            return [
                'empty' => true,
                'message' => "No se encontraron estudiantes sin entrevista para el Año {$anoPostula}" . ($nivelFiltro !== 'todos' ? ' en Nivel ' . ucfirst($nivelFiltro) : '') . '.',
            ];
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $totalEvaluadosBase = array_sum($baseTotalsPorGradoKey);
        $kpis = [
            ['label' => "Base Activos ({$anoBaseNum})", 'value' => $totalEvaluadosBase],
            ['label' => "Ya Entrevistados ({$anoPostula})", 'value' => $yaEntrevistadosCount],
            ['label' => "Sin Entrevista ({$anoPostula})", 'value' => $filas->count()],
            ['label' => '% Pendiente', 'value' => $totalEvaluadosBase > 0 ? round(($filas->count() / $totalEvaluadosBase) * 100, 1) . '%' : '0%'],
        ];

        $this->construirHojaResumen(
            $spreadsheet->getActiveSheet(),
            "REPORTE DE ESTUDIANTES SIN ENTREVISTA DE ADMISIÓN {$anoPostula}",
            "Estudiantes activos en {$anoBaseNum} sin entrevista completada para {$anoPostula} | Nivel: " . ($nivelFiltro === 'todos' ? 'Todos' : ucfirst($nivelFiltro)) . ($excluirQuintoSec && $anoPostula > $anoBaseNum ? ' (excluye 5° Sec.)' : ''),
            'Grado Actual',
            'Total Sin Entrevista',
            $filas,
            $kpis,
            $baseTotalsPorGradoKey,
            $anoBaseNum
        );

        $columnsConfig = [
            ['header' => 'N°', 'key' => '_num', 'width' => 6, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Código Est.', 'key' => 'codigo', 'width' => 16, 'align' => Alignment::HORIZONTAL_CENTER, 'string' => true],
            ['header' => 'DNI', 'key' => 'dni', 'width' => 13, 'align' => Alignment::HORIZONTAL_CENTER, 'string' => true],
            ['header' => 'Apellidos y Nombres', 'key' => 'nombre_completo', 'width' => 36, 'align' => Alignment::HORIZONTAL_LEFT],
            ['header' => 'Sexo', 'key' => 'sexo', 'width' => 12, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Nivel', 'key' => 'nivel', 'width' => 13, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Grado Actual', 'key' => 'grado', 'width' => 18, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Sección', 'key' => 'seccion', 'width' => 10, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Estado Entrevista', 'key' => 'estado_entrevista', 'width' => 22, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Apoderado', 'key' => 'apoderado', 'width' => 34, 'align' => Alignment::HORIZONTAL_LEFT],
            ['header' => 'Tel. Apoderado', 'key' => 'apoderado_tel', 'width' => 15, 'align' => Alignment::HORIZONTAL_CENTER, 'string' => true],
            ['header' => 'Padre / Teléfono', 'key' => 'padre_info', 'width' => 34, 'align' => Alignment::HORIZONTAL_LEFT],
            ['header' => 'Madre / Teléfono', 'key' => 'madre_info', 'width' => 34, 'align' => Alignment::HORIZONTAL_LEFT],
        ];

        $this->construirHojasDetalle(
            $spreadsheet,
            $filas,
            $agrupacion,
            $columnsConfig,
            "LISTADO DE ESTUDIANTES SIN ENTREVISTA ({$anoPostula})"
        );

        $spreadsheet->setActiveSheetIndex(0);

        $nivelSlug = $nivelFiltro === 'todos' ? 'TODOS' : strtoupper($nivelFiltro);
        $fileName = "ESTUDIANTES_SIN_ENTREVISTA_{$anoPostula}_{$nivelSlug}.xlsx";

        return [
            'empty' => false,
            'total' => $filas->count(),
            'response' => $this->streamSpreadsheet($spreadsheet, $fileName),
        ];
    }

    /**
     * Exporta el reporte en Excel de estudiantes que SÍ pasaron entrevista,
     * ubicando los libros/hojas y estudiantes en el GRADO y SECCIÓN AL QUE PASAN.
     *
     * @return array{response: StreamedResponse, total: int}|array{empty: true, message: string}
     */
    public function exportarConEntrevista(
        int $anoPostula,
        string $nivelFiltro = 'todos',
        string $agrupacion = 'grado_seccion',
        string $estadoFiltro = 'completadas',
        string $conformidadFiltro = 'todas',
        ?string $gradoFiltro = null
    ): array {
        $nivelFiltro = strtolower(trim($nivelFiltro ?: 'todos'));
        $agrupacion = in_array($agrupacion, ['grado_seccion', 'grado', 'unico'], true) ? $agrupacion : 'grado_seccion';

        $query = EntrevistaAdmision::with([
            'docenteEntrevistador',
            'seccionAsignada.grado',
            'seccionAsignada.seccion',
            'matricula.gradoSeccion.grado',
            'matricula.gradoSeccion.seccion',
            'estudiante',
        ])->where('ano_lectivo_postula', $anoPostula);

        if ($nivelFiltro !== 'todos') {
            $query->where('nivel', $nivelFiltro);
        }

        if ($estadoFiltro === 'completadas') {
            $query->where('estado_entrevista', 'completada');
        } elseif ($estadoFiltro === 'matriculados') {
            $query->where('estado', 'matriculado');
        }

        if ($conformidadFiltro === 'CONFORME' || $conformidadFiltro === 'NO CONFORME') {
            $query->where('resultado_conformidad', $conformidadFiltro);
        } elseif ($conformidadFiltro === 'PENDIENTE') {
            $query->whereNull('resultado_conformidad');
        }

        if (!empty($gradoFiltro) && strtolower($gradoFiltro) !== 'todos') {
            $targetKey = EntrevistaImportService::normalizarGradoKey($gradoFiltro, $nivelFiltro !== 'todos' ? $nivelFiltro : null);
            $todasGrado = $query->get();
            $entrevistas = $todasGrado->filter(function ($e) use ($targetKey, $gradoFiltro) {
                if ($targetKey) {
                    return EntrevistaImportService::normalizarGradoKey($e->grado_postula, $e->nivel) === $targetKey;
                }
                return strcasecmp(trim((string) $e->grado_postula), trim($gradoFiltro)) === 0;
            })->values();
        } else {
            $entrevistas = $query
                ->orderBy('estudiante_apellido_paterno')
                ->orderBy('estudiante_apellido_materno')
                ->orderBy('estudiante_nombres')
                ->get();
        }

        if ($entrevistas->isEmpty()) {
            return [
                'empty' => true,
                'message' => "No se encontraron entrevistas registradas para el Año {$anoPostula} con los filtros indicados.",
            ];
        }

        // Ordenar por apellidos/nombres para consistencia
        $entrevistas = $entrevistas->sortBy(function ($e) {
            return mb_strtolower(trim("{$e->estudiante_apellido_paterno} {$e->estudiante_apellido_materno} {$e->estudiante_nombres}"), 'UTF-8');
        })->values();

        // Resolver grado y sección de continuidad al que pasan
        $continuidadMap = $this->importService->resolverContinuidadEntrevistas($entrevistas);

        // Catálogo de grados para determinar nivel y orden canónico del grado destino
        $gradosCatalogo = Grado::orderBy('orden')->get();
        $gradosPorKey = [];
        foreach ($gradosCatalogo as $g) {
            if ($key = EntrevistaImportService::normalizarGradoKey($g->nombre, $g->nivel)) {
                $gradosPorKey[$key] = $g;
            }
        }

        $filas = collect();
        $countConformes = 0;
        $countNoConformes = 0;
        $countContinuidad = 0;
        $countNuevos = 0;

        foreach ($entrevistas as $ent) {
            $cont = $continuidadMap[$ent->id] ?? null;

            // Determinar GRADO y SECCIÓN AL QUE PASA
            if ($ent->matricula && $ent->matricula->gradoSeccion) {
                $gradoDestObj = $ent->matricula->gradoSeccion->grado;
                $seccionDestObj = $ent->matricula->gradoSeccion->seccion;
                $gradoDestino = $gradoDestObj?->nombre ?? EntrevistaImportService::normalizarGradoPostula($ent->grado_postula, $ent->nivel);
                $seccionDestino = trim((string) ($seccionDestObj?->nombre ?? 'Sin Sección')) ?: 'Sin Sección';
                $nivelDest = strtolower((string) ($gradoDestObj?->nivel ?? $ent->nivel));
                $ordenDest = (int) ($gradoDestObj?->orden ?? 99);
                $gradoOrigen = $cont ? "{$cont['origen_grado']} {$cont['origen_seccion']}" : 'Matriculado';
                $tipoIngreso = $cont ? 'Continuidad' : 'Nuevo Ingresante';
            } elseif ($ent->seccionAsignada) {
                $gradoDestObj = $ent->seccionAsignada->grado;
                $seccionDestObj = $ent->seccionAsignada->seccion;
                $gradoDestino = $gradoDestObj?->nombre ?? EntrevistaImportService::normalizarGradoPostula($ent->grado_postula, $ent->nivel);
                $seccionDestino = trim((string) ($seccionDestObj?->nombre ?? 'Sin Sección')) ?: 'Sin Sección';
                $nivelDest = strtolower((string) ($gradoDestObj?->nivel ?? $ent->nivel));
                $ordenDest = (int) ($gradoDestObj?->orden ?? 99);
                $gradoOrigen = $cont ? "{$cont['origen_grado']} {$cont['origen_seccion']}" : ($ent->colegio_procedencia ?: 'Externo');
                $tipoIngreso = $cont ? 'Continuidad' : 'Nuevo Ingresante';
            } elseif ($cont) {
                $gradoDestino = $cont['destino_grado'];
                $seccionDestino = trim((string) ($cont['destino_seccion'] ?? 'Sin Sección')) ?: 'Sin Sección';
                $keyDest = EntrevistaImportService::normalizarGradoKey($gradoDestino, $ent->nivel);
                $gradoObj = $keyDest ? ($gradosPorKey[$keyDest] ?? null) : null;
                $nivelDest = strtolower((string) ($gradoObj?->nivel ?? $ent->nivel));
                $ordenDest = (int) ($gradoObj?->orden ?? 99);
                $gradoOrigen = "{$cont['origen_grado']} {$cont['origen_seccion']} ({$cont['origen_ano']})";
                $tipoIngreso = 'Continuidad';
            } else {
                $gradoDestino = EntrevistaImportService::normalizarGradoPostula($ent->grado_postula, $ent->nivel);
                $keyDest = EntrevistaImportService::normalizarGradoKey($gradoDestino, $ent->nivel);
                $gradoObj = $keyDest ? ($gradosPorKey[$keyDest] ?? null) : null;
                $nivelDest = strtolower((string) ($gradoObj?->nivel ?? $ent->nivel));
                $ordenDest = (int) ($gradoObj?->orden ?? 99);
                $seccionDestino = 'Sin Sección';
                $gradoOrigen = $ent->colegio_procedencia ? "Col: {$ent->colegio_procedencia}" : 'Nuevo Externo';
                $tipoIngreso = 'Nuevo Ingresante';
            }

            if ($cont || $tipoIngreso === 'Continuidad') {
                $countContinuidad++;
            } else {
                $countNuevos++;
            }

            if ($ent->resultado_conformidad === 'CONFORME') {
                $countConformes++;
            } elseif ($ent->resultado_conformidad === 'NO CONFORME') {
                $countNoConformes++;
            }

            $apoderadoText = $ent->apoderado_nombres
                ? trim($ent->apoderado_nombres . ($ent->apoderado_parentesco ? " ({$ent->apoderado_parentesco})" : ''))
                : ($ent->padre_nombres ? "P: {$ent->padre_nombres}" : ($ent->madre_nombres ? "M: {$ent->madre_nombres}" : ''));
            $tel = $ent->apoderado_telefono ?: ($ent->padre_telefono ?: ($ent->madre_telefono ?: ''));

            $estadoFicha = $ent->estado === 'matriculado'
                ? 'Matriculado'
                : ($ent->estado_entrevista === 'completada' ? 'Completada' : 'En Progreso');

            $dniVal = (string) ($ent->estudiante_dni ?? '');
            if (str_starts_with($dniVal, 'BORRADOR')) {
                $dniVal = 'Pendiente';
            }

            $filas->push([
                'dni' => $dniVal,
                'nombre_completo' => trim(str_replace(',', '', $ent->nombre_completo_estudiante ?? '')) ? $ent->nombre_completo_estudiante : '(Borrador sin nombre)',
                'sexo' => $ent->sexo_texto,
                'nivel' => ucfirst($nivelDest),
                'nivel_raw' => $nivelDest,
                'grado_origen' => $gradoOrigen,
                'grado' => $gradoDestino,
                'grado_orden' => $ordenDest,
                'seccion' => $seccionDestino,
                'tipo_ingreso' => $tipoIngreso,
                'conformidad' => $ent->resultado_conformidad ?: 'PENDIENTE',
                'estado_ficha' => $estadoFicha,
                'fecha_entrevista' => $ent->fecha_entrevista ? $ent->fecha_entrevista->format('d/m/Y') : 'Sin fecha',
                'entrevistador' => $ent->docenteEntrevistador?->name ?? 'Docente Registrado',
                'apoderado' => $apoderadoText,
                'telefono' => (string) $tel,
            ]);
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $kpis = [
            ['label' => "Total Entrevistados ({$anoPostula})", 'value' => $filas->count()],
            ['label' => 'Conformes', 'value' => $countConformes],
            ['label' => 'No Conformes', 'value' => $countNoConformes],
            ['label' => 'Continuidad / Nuevos', 'value' => "{$countContinuidad} / {$countNuevos}"],
        ];

        $this->construirHojaResumen(
            $spreadsheet->getActiveSheet(),
            "REPORTE DE ESTUDIANTES CON ENTREVISTA DE ADMISIÓN {$anoPostula}",
            "Ubicados en el Grado y Sección al que pasan | Nivel: " . ($nivelFiltro === 'todos' ? 'Todos' : ucfirst($nivelFiltro)) . ($gradoFiltro && strtolower($gradoFiltro) !== 'todos' ? " | Grado: {$gradoFiltro}" : ''),
            'Grado al que Pasa',
            'Total del Grado',
            $filas,
            $kpis,
            [],
            null
        );

        $columnsConfig = [
            ['header' => 'N°', 'key' => '_num', 'width' => 6, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'DNI', 'key' => 'dni', 'width' => 13, 'align' => Alignment::HORIZONTAL_CENTER, 'string' => true],
            ['header' => 'Apellidos y Nombres', 'key' => 'nombre_completo', 'width' => 36, 'align' => Alignment::HORIZONTAL_LEFT],
            ['header' => 'Sexo', 'key' => 'sexo', 'width' => 12, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Nivel', 'key' => 'nivel', 'width' => 13, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Grado Origen / Procedencia', 'key' => 'grado_origen', 'width' => 26, 'align' => Alignment::HORIZONTAL_LEFT],
            ['header' => 'Grado al que Pasa', 'key' => 'grado', 'width' => 19, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Sección al que Pasa', 'key' => 'seccion', 'width' => 18, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Tipo', 'key' => 'tipo_ingreso', 'width' => 16, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Conformidad', 'key' => 'conformidad', 'width' => 15, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Estado Ficha', 'key' => 'estado_ficha', 'width' => 15, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Fecha Entrevista', 'key' => 'fecha_entrevista', 'width' => 15, 'align' => Alignment::HORIZONTAL_CENTER],
            ['header' => 'Entrevistador', 'key' => 'entrevistador', 'width' => 28, 'align' => Alignment::HORIZONTAL_LEFT],
            ['header' => 'Apoderado (Parentesco)', 'key' => 'apoderado', 'width' => 32, 'align' => Alignment::HORIZONTAL_LEFT],
            ['header' => 'Teléfono', 'key' => 'telefono', 'width' => 14, 'align' => Alignment::HORIZONTAL_CENTER, 'string' => true],
        ];

        $this->construirHojasDetalle(
            $spreadsheet,
            $filas,
            $agrupacion,
            $columnsConfig,
            "LISTADO DE ESTUDIANTES CON ENTREVISTA ({$anoPostula}) — GRADO Y SECCIÓN DESTINO"
        );

        $spreadsheet->setActiveSheetIndex(0);

        $nivelSlug = $nivelFiltro === 'todos' ? 'TODOS' : strtoupper($nivelFiltro);
        $fileName = "ESTUDIANTES_CON_ENTREVISTA_{$anoPostula}_{$nivelSlug}.xlsx";

        return [
            'empty' => false,
            'total' => $filas->count(),
            'response' => $this->streamSpreadsheet($spreadsheet, $fileName),
        ];
    }

    /**
     * Construye la Hoja 1: Resumen Ejecutivo y Cuadro Numérico por Grado General y Sección.
     */
    protected function construirHojaResumen(
        $sheet,
        string $titulo,
        string $subtitulo,
        string $etiquetaGrado,
        string $etiquetaTotalGrado,
        Collection $filas,
        array $kpis,
        array $baseTotalsPorGradoKey = [],
        ?int $anoBaseNum = null
    ): void {
        $sheet->setTitle('Resumen General');
        $sheet->setShowGridlines(true);

        // Determinar todas las secciones presentes ordenadas (A, B, C, ... y al final Sin Sección)
        $secciones = $filas->pluck('seccion')
            ->unique()
            ->sort(function ($a, $b) {
                if ($a === 'Sin Sección') return 1;
                if ($b === 'Sin Sección') return -1;
                return strcmp((string) $a, (string) $b);
            })
            ->values()
            ->all();

        $tieneBaseColumn = !empty($baseTotalsPorGradoKey);
        $totalCols = 2 + count($secciones) + 1 + ($tieneBaseColumn ? 2 : 0); // A + Nivel + Grado + Secciones + TotalGrado (+ Base + %)
        $lastColIdx = 1 + $totalCols; // Columna A es margen (3), tabla empieza en B (col 2)
        $lastColLetter = Coordinate::stringFromColumnIndex(max($lastColIdx, 9));

        $sheet->getColumnDimension('A')->setWidth(3);
        $sheet->getColumnDimension('B')->setWidth(15); // Nivel
        $sheet->getColumnDimension('C')->setWidth(22); // Grado

        $colIdx = 4;
        foreach ($secciones as $sec) {
            $colL = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colL)->setWidth($sec === 'Sin Sección' ? 18 : 13);
            $colIdx++;
        }
        $totalColIdx = $colIdx;
        $totalColLetter = Coordinate::stringFromColumnIndex($totalColIdx);
        $sheet->getColumnDimension($totalColLetter)->setWidth(20);
        $colIdx++;

        if ($tieneBaseColumn) {
            $baseColIdx = $colIdx;
            $baseColLetter = Coordinate::stringFromColumnIndex($baseColIdx);
            $sheet->getColumnDimension($baseColLetter)->setWidth(18);
            $colIdx++;

            $pctColIdx = $colIdx;
            $pctColLetter = Coordinate::stringFromColumnIndex($pctColIdx);
            $sheet->getColumnDimension($pctColLetter)->setWidth(15);
        }

        // Título y Subtítulo
        $sheet->mergeCells("B2:{$lastColLetter}2");
        $sheet->setCellValue('B2', $titulo);
        $sheet->getStyle('B2')->getFont()->setSize(15)->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
        $sheet->getStyle('B2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(26);

        $sheet->mergeCells("B3:{$lastColLetter}3");
        $sheet->setCellValue('B3', $subtitulo);
        $sheet->getStyle('B3')->getFont()->setSize(10)->getColor()->setARGB(self::COLOR_SUBTITLE);
        $sheet->getStyle('B3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(3)->setRowHeight(19);

        // Tarjetas KPI en filas 5-6 (4 bloques de 2 columnas cada uno: B-C, D-E, F-G, H-I)
        $sheet->getRowDimension(5)->setRowHeight(18);
        $sheet->getRowDimension(6)->setRowHeight(24);
        $kpiStartCols = [2, 4, 6, 8];
        foreach (array_slice($kpis, 0, 4) as $i => $kpi) {
            $c1 = Coordinate::stringFromColumnIndex($kpiStartCols[$i]);
            $c2 = Coordinate::stringFromColumnIndex($kpiStartCols[$i] + 1);
            $sheet->mergeCells("{$c1}5:{$c2}5");
            $sheet->mergeCells("{$c1}6:{$c2}6");
            $sheet->setCellValue("{$c1}5", mb_strtoupper($kpi['label'], 'UTF-8'));
            $sheet->setCellValue("{$c1}6", $kpi['value']);

            $sheet->getStyle("{$c1}5:{$c2}5")->applyFromArray([
                'font' => ['size' => 8, 'bold' => true, 'color' => ['argb' => self::COLOR_SUBTITLE]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_KPI_BG]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]], 'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]], 'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
            ]);
            $sheet->getStyle("{$c1}6:{$c2}6")->applyFromArray([
                'font' => ['size' => 14, 'bold' => true, 'color' => ['argb' => self::COLOR_NAVY_DARK]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_KPI_BG]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]], 'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]], 'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
            ]);
        }

        // Título de la Matriz Resumen
        $tableLastLetter = Coordinate::stringFromColumnIndex(1 + $totalCols);
        $sheet->mergeCells("B8:{$tableLastLetter}8");
        $sheet->setCellValue('B8', 'RESUMEN NUMÉRICO POR GRADO GENERAL Y SECCIÓN');
        $sheet->getStyle('B8')->applyFromArray([
            'font' => ['size' => 11, 'bold' => true, 'color' => ['argb' => self::COLOR_NAVY_DARK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(8)->setRowHeight(22);

        // Cabecera de Matriz (fila 9)
        $headerRow = 9;
        $sheet->setCellValue("B{$headerRow}", 'Nivel');
        $sheet->setCellValue("C{$headerRow}", $etiquetaGrado);
        $c = 4;
        foreach ($secciones as $sec) {
            $colL = Coordinate::stringFromColumnIndex($c);
            $sheet->setCellValue("{$colL}{$headerRow}", $sec === 'Sin Sección' ? 'Sin Sección' : "Sección {$sec}");
            $c++;
        }
        $sheet->setCellValue("{$totalColLetter}{$headerRow}", $etiquetaTotalGrado);
        if ($tieneBaseColumn) {
            $sheet->setCellValue("{$baseColLetter}{$headerRow}", "Matriculados {$anoBaseNum}");
            $sheet->setCellValue("{$pctColLetter}{$headerRow}", '% Pendiente');
        }

        $sheet->getStyle("B{$headerRow}:{$tableLastLetter}{$headerRow}")->applyFromArray([
            'font' => ['size' => 10, 'bold' => true, 'color' => ['argb' => self::COLOR_HEADER_TEXT]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_NAVY_DARK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_NAVY_DARK]]],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        // Agrupar filas por grado único ordenado
        $gradosPresentes = $filas->groupBy('grado')->map(function ($grupo, $nombreGrado) {
            $first = $grupo->first();
            return [
                'grado' => $nombreGrado,
                'orden' => (int) ($first['grado_orden'] ?? 99),
                'nivel' => $first['nivel'] ?? '',
                'nivel_raw' => $first['nivel_raw'] ?? strtolower((string) $first['nivel']),
                'por_seccion' => $grupo->groupBy('seccion')->map->count()->all(),
            ];
        })->sortBy([
            fn ($a, $b) => $a['orden'] <=> $b['orden'],
            fn ($a, $b) => strcmp($a['grado'], $b['grado']),
        ])->values();

        $row = $headerRow + 1;
        $firstSecLetter = !empty($secciones) ? Coordinate::stringFromColumnIndex(4) : $totalColLetter;
        $lastSecLetter = !empty($secciones) ? Coordinate::stringFromColumnIndex(3 + count($secciones)) : $totalColLetter;

        $gruposPorNivel = $gradosPresentes->groupBy('nivel_raw');
        $subtotalRows = [];

        foreach ($gruposPorNivel as $nivelRaw => $itemsNivel) {
            $nivelStartRow = $row;
            foreach ($itemsNivel as $idx => $gInfo) {
                $sheet->setCellValue("B{$row}", $gInfo['nivel']);
                $sheet->setCellValue("C{$row}", $gInfo['grado']);

                $c = 4;
                foreach ($secciones as $sec) {
                    $colL = Coordinate::stringFromColumnIndex($c);
                    $cant = (int) ($gInfo['por_seccion'][$sec] ?? 0);
                    $sheet->setCellValue("{$colL}{$row}", $cant);
                    $c++;
                }

                if (!empty($secciones)) {
                    $sheet->setCellValue("{$totalColLetter}{$row}", "=SUM({$firstSecLetter}{$row}:{$lastSecLetter}{$row})");
                } else {
                    $sheet->setCellValue("{$totalColLetter}{$row}", 0);
                }

                if ($tieneBaseColumn) {
                    $baseCnt = (int) ($baseTotalsPorGradoKey[$gInfo['grado']] ?? 0);
                    $sheet->setCellValue("{$baseColLetter}{$row}", $baseCnt);
                    $sheet->setCellValue("{$pctColLetter}{$row}", "=IF({$baseColLetter}{$row}>0, {$totalColLetter}{$row}/{$baseColLetter}{$row}, 0)");
                    $sheet->getStyle("{$pctColLetter}{$row}")->getNumberFormat()->setFormatCode('0.0%');
                }

                $bg = ($idx % 2 === 1) ? self::COLOR_ZEBRA_BG : 'FFFFFF';
                $sheet->getStyle("B{$row}:{$tableLastLetter}{$row}")->applyFromArray([
                    'font' => ['size' => 10, 'color' => ['argb' => '1E293B']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
                ]);
                $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
                $sheet->getStyle("D{$row}:{$tableLastLetter}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle("{$totalColLetter}{$row}")->getFont()->setBold(true)->getColor()->setARGB(self::COLOR_NAVY_DARK);
                $sheet->getRowDimension($row)->setRowHeight(20);

                $row++;
            }
            $nivelEndRow = $row - 1;

            // Subtotal por nivel si hay más de 1 nivel en el reporte
            if ($gruposPorNivel->count() > 1) {
                $sheet->mergeCells("B{$row}:C{$row}");
                $sheet->setCellValue("B{$row}", 'Subtotal ' . ucfirst((string) $nivelRaw));
                $c = 4;
                foreach ($secciones as $sec) {
                    $colL = Coordinate::stringFromColumnIndex($c);
                    $sheet->setCellValue("{$colL}{$row}", "=SUM({$colL}{$nivelStartRow}:{$colL}{$nivelEndRow})");
                    $c++;
                }
                $sheet->setCellValue("{$totalColLetter}{$row}", "=SUM({$totalColLetter}{$nivelStartRow}:{$totalColLetter}{$nivelEndRow})");
                if ($tieneBaseColumn) {
                    $sheet->setCellValue("{$baseColLetter}{$row}", "=SUM({$baseColLetter}{$nivelStartRow}:{$baseColLetter}{$nivelEndRow})");
                    $sheet->setCellValue("{$pctColLetter}{$row}", "=IF({$baseColLetter}{$row}>0, {$totalColLetter}{$row}/{$baseColLetter}{$row}, 0)");
                    $sheet->getStyle("{$pctColLetter}{$row}")->getNumberFormat()->setFormatCode('0.0%');
                }
                $this->estilarFilaResumen($sheet, "B{$row}:{$tableLastLetter}{$row}", self::COLOR_SUBTOTAL_BG, '0F172A');
                $subtotalRows[] = $row;
                $row++;
            } else {
                $subtotalRows = range($nivelStartRow, $nivelEndRow);
            }
        }

        // Fila TOTAL GENERAL
        $sheet->mergeCells("B{$row}:C{$row}");
        $sheet->setCellValue("B{$row}", 'TOTAL GENERAL');
        $c = 4;
        foreach ($secciones as $sec) {
            $colL = Coordinate::stringFromColumnIndex($c);
            $refs = array_map(fn ($r) => "{$colL}{$r}", $subtotalRows);
            $sheet->setCellValue("{$colL}{$row}", empty($refs) ? 0 : '=' . implode('+', $refs));
            $c++;
        }
        $totRefs = array_map(fn ($r) => "{$totalColLetter}{$r}", $subtotalRows);
        $sheet->setCellValue("{$totalColLetter}{$row}", empty($totRefs) ? 0 : '=' . implode('+', $totRefs));
        if ($tieneBaseColumn) {
            $baseRefs = array_map(fn ($r) => "{$baseColLetter}{$r}", $subtotalRows);
            $sheet->setCellValue("{$baseColLetter}{$row}", empty($baseRefs) ? 0 : '=' . implode('+', $baseRefs));
            $sheet->setCellValue("{$pctColLetter}{$row}", "=IF({$baseColLetter}{$row}>0, {$totalColLetter}{$row}/{$baseColLetter}{$row}, 0)");
            $sheet->getStyle("{$pctColLetter}{$row}")->getNumberFormat()->setFormatCode('0.0%');
        }
        $this->estilarFilaResumen($sheet, "B{$row}:{$tableLastLetter}{$row}", self::COLOR_NAVY_DARK, 'FFFFFF');

        // Tabla auxiliar por Sección (resumen rápido de totales por sección)
        $row += 2;
        $sheet->setCellValue("B{$row}", 'Nota: Las pestañas siguientes contienen el detalle nominal de estudiantes según el modo de separación elegido.');
        $sheet->getStyle("B{$row}")->getFont()->setItalic(true)->setSize(9)->getColor()->setARGB(self::COLOR_SUBTITLE);
    }

    /**
     * Construye las hojas de detalle según agrupación: 'grado_seccion', 'grado' o 'unico'.
     */
    protected function construirHojasDetalle(
        Spreadsheet $spreadsheet,
        Collection $filas,
        string $agrupacion,
        array $columnsConfig,
        string $bannerTitulo
    ): void {
        if ($agrupacion === 'unico') {
            $ordenadas = $filas->sortBy([
                fn ($a, $b) => ($a['grado_orden'] ?? 99) <=> ($b['grado_orden'] ?? 99),
                fn ($a, $b) => $this->compararSecciones($a['seccion'], $b['seccion']),
                fn ($a, $b) => strcmp(mb_strtolower($a['nombre_completo'], 'UTF-8'), mb_strtolower($b['nombre_completo'], 'UTF-8')),
            ])->values();

            $sheet = $spreadsheet->createSheet();
            $this->poblarHojaListado($sheet, 'Listado General', $bannerTitulo, 'Todos los Grados y Secciones', $ordenadas, $columnsConfig);
            return;
        }

        if ($agrupacion === 'grado') {
            $grupos = $filas->groupBy('grado')->sortBy(function ($grupo) {
                return (int) ($grupo->first()['grado_orden'] ?? 99);
            });

            $usados = ['Resumen General'];
            foreach ($grupos as $nombreGrado => $items) {
                $ordenadas = $items->sortBy([
                    fn ($a, $b) => $this->compararSecciones($a['seccion'], $b['seccion']),
                    fn ($a, $b) => strcmp(mb_strtolower($a['nombre_completo'], 'UTF-8'), mb_strtolower($b['nombre_completo'], 'UTF-8')),
                ])->values();

                $sheetTitle = $this->generarTituloHojaUnico((string) $nombreGrado, $usados);
                $usados[] = $sheetTitle;

                $sheet = $spreadsheet->createSheet();
                $this->poblarHojaListado($sheet, $sheetTitle, $bannerTitulo, "Grado: {$nombreGrado} ({$ordenadas->count()} estudiantes)", $ordenadas, $columnsConfig);
            }
            return;
        }

        // Default: 'grado_seccion' -> una hoja por cada (Grado, Sección)
        $grupos = $filas->groupBy(fn ($item) => $item['grado'] . '|' . $item['seccion'])
            ->sortBy(function ($grupo) {
                $f = $grupo->first();
                $secRank = ($f['seccion'] === 'Sin Sección') ? 'ZZZ' : $f['seccion'];
                return sprintf('%03d|%s', (int) ($f['grado_orden'] ?? 99), $secRank);
            });

        $usados = ['Resumen General'];
        foreach ($grupos as $items) {
            $first = $items->first();
            $grado = (string) $first['grado'];
            $seccion = (string) $first['seccion'];
            $ordenadas = $items->sortBy(function ($a) {
                return mb_strtolower($a['nombre_completo'], 'UTF-8');
            })->values();

            $secLabel = $seccion === 'Sin Sección' ? 'Sin Sec.' : $seccion;
            $rawTitle = "{$grado} - {$secLabel}";
            $sheetTitle = $this->generarTituloHojaUnico($rawTitle, $usados);
            $usados[] = $sheetTitle;

            $subtitulo = "Grado: {$grado} | Sección: {$seccion} | Total: {$ordenadas->count()} estudiantes";
            $sheet = $spreadsheet->createSheet();
            $this->poblarHojaListado($sheet, $sheetTitle, $bannerTitulo, $subtitulo, $ordenadas, $columnsConfig);
        }
    }

    /**
     * Pobla una hoja individual de listado nominal con encabezado corporativo, tabla y filtros.
     */
    protected function poblarHojaListado(
        $sheet,
        string $title,
        string $bannerTitulo,
        string $subtitulo,
        Collection $items,
        array $columnsConfig
    ): void {
        $sheet->setTitle($title);
        $lastColLetter = Coordinate::stringFromColumnIndex(count($columnsConfig));

        foreach ($columnsConfig as $idx => $col) {
            $colL = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->getColumnDimension($colL)->setWidth($col['width']);
        }

        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->setCellValue('A1', $bannerTitulo);
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['size' => 13, 'bold' => true, 'color' => ['argb' => self::COLOR_NAVY_DARK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->setCellValue('A2', $subtitulo);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'bold' => true, 'color' => ['argb' => self::COLOR_SUBTITLE]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);

        $headerRow = 4;
        foreach ($columnsConfig as $idx => $col) {
            $colL = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colL}{$headerRow}", $col['header']);
        }

        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray([
            'font' => ['size' => 10, 'bold' => true, 'color' => ['argb' => self::COLOR_HEADER_TEXT]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_NAVY_DARK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_NAVY_DARK]]],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        $row = $headerRow + 1;
        foreach ($items as $numIdx => $item) {
            foreach ($columnsConfig as $colIdx => $col) {
                $colL = Coordinate::stringFromColumnIndex($colIdx + 1);
                $val = $col['key'] === '_num' ? ($numIdx + 1) : ($item[$col['key']] ?? '');
                if (!empty($col['string'])) {
                    $sheet->setCellValueExplicit("{$colL}{$row}", (string) $val, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue("{$colL}{$row}", $val);
                }
                $sheet->getStyle("{$colL}{$row}")->getAlignment()
                    ->setHorizontal($col['align'] ?? Alignment::HORIZONTAL_LEFT)
                    ->setVertical(Alignment::VERTICAL_CENTER);
            }

            $bg = ($numIdx % 2 === 1) ? self::COLOR_ZEBRA_BG : 'FFFFFF';
            $sheet->getStyle("A{$row}:{$lastColLetter}{$row}")->applyFromArray([
                'font' => ['size' => 10, 'color' => ['argb' => '1E293B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(19);
            $row++;
        }

        $lastDataRow = max($headerRow, $row - 1);
        $sheet->setAutoFilter("A{$headerRow}:{$lastColLetter}{$lastDataRow}");
        $sheet->freezePane('A5');
    }

    private function estilarFilaResumen($sheet, string $range, string $bgArgb, string $fgArgb): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['size' => 10, 'bold' => true, 'color' => ['argb' => $fgArgb]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgArgb]],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $row = (int) preg_replace('/\D/', '', explode(':', $range)[0]);
        $sheet->getRowDimension($row)->setRowHeight(21);
    }

    private function compararSecciones(string $a, string $b): int
    {
        if ($a === 'Sin Sección' && $b === 'Sin Sección') return 0;
        if ($a === 'Sin Sección') return 1;
        if ($b === 'Sin Sección') return -1;
        return strcmp($a, $b);
    }

    private function generarTituloHojaUnico(string $raw, array $existentes): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', trim($raw));
        // Compactar palabras comunes si excede 31 caracteres
        if (mb_strlen($clean, 'UTF-8') > 31) {
            $clean = str_ireplace(['Primaria', 'Secundaria', 'Sin Sección'], ['Prim.', 'Sec.', 'Sin Sec.'], $clean);
        }
        $base = mb_substr($clean, 0, 31, 'UTF-8') ?: 'Hoja';
        $existentesLower = array_map(fn ($s) => mb_strtolower($s, 'UTF-8'), $existentes);

        if (!in_array(mb_strtolower($base, 'UTF-8'), $existentesLower, true)) {
            return $base;
        }

        $i = 2;
        while (true) {
            $suffix = " ({$i})";
            $candidate = mb_substr($base, 0, 31 - mb_strlen($suffix, 'UTF-8'), 'UTF-8') . $suffix;
            if (!in_array(mb_strtolower($candidate, 'UTF-8'), $existentesLower, true)) {
                return $candidate;
            }
            $i++;
        }
    }

    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $fileName): StreamedResponse
    {
        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
