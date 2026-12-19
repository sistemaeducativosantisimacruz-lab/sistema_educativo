<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnoLectivo;
use App\Models\Bimestre;
use App\Models\Directivo;
use App\Models\Docente;
use App\Models\EntrevistaAdmision;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\User;
use App\Services\ConsolidadoEntrevistasExportService;
use App\Services\EntrevistaImportService;
use App\Services\ReporteEntrevistasAdmisionExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmisionController extends Controller
{
    private function indexRouteName(): string
    {
        $user = auth()->user();
        $esDocentePuro = request()->routeIs('docente.*') || ($user && !$user->isAdmin() && !$user->isDirectivo());
        return $esDocentePuro ? 'docente.admision.index' : 'admin.admision.index';
    }

    private function sanitizarReturnUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }
        $trimmed = trim($url);
        if (preg_match('#^https?://#i', $trimmed)) {
            $parsed = parse_url($trimmed);
            $trimmed = ($parsed['path'] ?? '') . (!empty($parsed['query']) ? ('?' . $parsed['query']) : '');
        }
        if (str_starts_with($trimmed, '//') || str_contains($trimmed, '\\')) {
            return null;
        }
        if (preg_match('#^/(admin|docente)/admision(?:$|\?)#', $trimmed)) {
            return $trimmed;
        }
        return null;
    }

    private function resolverUrlRetorno(Request $request, ?int $anoFallback = null): string
    {
        $explicit = $this->sanitizarReturnUrl($request->input('return_to') ?: $request->query('return_to'));
        if ($explicit) {
            return $explicit;
        }

        $routeName = $this->indexRouteName();
        $savedQuery = session('admision_list_query');
        if (is_array($savedQuery) && !empty($savedQuery)) {
            $savedAno = $savedQuery['ano_postula'] ?? null;
            if ($anoFallback === null || $savedAno === null || $savedAno === 'todos' || (string) $savedAno === (string) $anoFallback) {
                return route($routeName, $savedQuery);
            }
        }

        return route($routeName, $anoFallback ? ['ano_postula' => $anoFallback] : []);
    }

    /**
     * Listado general de postulantes y entrevistas de admisión.
     */
    public function index(Request $request, EntrevistaImportService $service)
    {
        $anoActual = AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');

        $anosEnEntrevistas = EntrevistaAdmision::select('ano_lectivo_postula')
            ->distinct()
            ->pluck('ano_lectivo_postula')
            ->toArray();
        $anosLectivosIds = AnoLectivo::pluck('anio')->toArray();
        $todosLosAnos = array_values(array_unique(array_merge($anosLectivosIds, $anosEnEntrevistas, [$anoActual, $anoActual + 1])));
        rsort($todosLosAnos);

        // Resolver año a filtrar
        if ($request->has('ano_postula')) {
            $val = $request->get('ano_postula');
            $anoPostula = ($val === 'todos' || $val === '') ? null : (int) $val;
            session(['filtro_ano_postula' => $val]);
        } elseif (session()->has('filtro_ano_postula')) {
            $val = session('filtro_ano_postula');
            $anoPostula = ($val === 'todos' || $val === '') ? null : (int) $val;
        } else {
            // Priorizar el año que tenga entrevistas registradas si el año actual no tiene
            $tieneAnoSiguiente = in_array($anoActual + 1, $anosEnEntrevistas);
            $tieneAnoActual = in_array($anoActual, $anosEnEntrevistas);
            if ($tieneAnoActual) {
                $anoPostula = $anoActual;
            } elseif ($tieneAnoSiguiente) {
                $anoPostula = $anoActual + 1;
            } elseif (!empty($anosEnEntrevistas)) {
                $anoPostula = reset($anosEnEntrevistas);
            } else {
                $anoPostula = $anoActual;
            }
            session(['filtro_ano_postula' => (string) $anoPostula]);
        }

        $esFiltroExplicito = $request->boolean('filtrado')
            || $request->hasAny(['search', 'nivel', 'grado_postula', 'seccion', 'resultado_conformidad', 'estado', 'docente_id', 'fecha_entrevista']);

        // Si el año inicial o en sesión (sin filtro explícito del formulario) tiene 0 entrevistas pero existen otros años con fichas,
        // auto-corregir para no mostrar una pantalla vacía al entrar
        if ($anoPostula !== null && !$esFiltroExplicito) {
            $totalEnEseAno = EntrevistaAdmision::where('ano_lectivo_postula', $anoPostula)->count();
            if ($totalEnEseAno === 0 && count($anosEnEntrevistas) > 0) {
                $anoPostula = in_array($anoActual + 1, $anosEnEntrevistas)
                    ? $anoActual + 1
                    : (in_array($anoActual, $anosEnEntrevistas) ? $anoActual : reset($anosEnEntrevistas));
                session(['filtro_ano_postula' => (string) $anoPostula]);
            }
        }

        $query = EntrevistaAdmision::with([
            'docenteEntrevistador',
            'seccionAsignada.grado',
            'seccionAsignada.seccion',
            'estudiante',
            'matricula'
        ]);

        if ($anoPostula) {
            $query->where('ano_lectivo_postula', $anoPostula);
        }

        // Filtro por búsqueda de texto (DNI, nombres y apellidos en cualquier orden, sin tildes, o padres)
        if ($search = trim($request->get('search', ''))) {
            \App\Support\SearchHelper::applyTokenSearch($query, $search, [
                'estudiante_dni',
                'estudiante_nombres',
                'estudiante_apellido_paterno',
                'estudiante_apellido_materno',
                'padre_nombres',
                'madre_nombres',
            ]);
        }

        // Filtro por nivel
        if ($nivel = $request->get('nivel')) {
            $query->where('nivel', $nivel);
        }

        // Filtro por grado al que postula (unificado por número y nivel: 1° / 1ro / 1ero)
        if ($grado = trim((string) $request->get('grado_postula', ''))) {
            $targetKey = EntrevistaImportService::normalizarGradoKey($grado);
            if ($targetKey !== null) {
                [$numTarget, $nivelTarget] = explode('|', $targetKey);
                $variantesGrado = EntrevistaAdmision::select('grado_postula', 'nivel')
                    ->distinct()
                    ->get()
                    ->filter(fn ($row) => EntrevistaImportService::normalizarGradoKey($row->grado_postula, $row->nivel) === $targetKey)
                    ->pluck('grado_postula')
                    ->unique()
                    ->values()
                    ->all();

                $query->where('nivel', $nivelTarget);
                if (!empty($variantesGrado)) {
                    $query->whereIn('grado_postula', $variantesGrado);
                } else {
                    $query->where('grado_postula', $grado);
                }
            } else {
                $query->where('grado_postula', $grado);
            }
        }

        // Filtro por conformidad
        if ($conformidad = $request->get('resultado_conformidad')) {
            if ($conformidad === 'PENDIENTE') {
                $query->whereNull('resultado_conformidad');
            } else {
                $query->where('resultado_conformidad', $conformidad);
            }
        }

        // Filtro por estado
        if ($estado = $request->get('estado')) {
            if ($estado === 'en_progreso') {
                $query->where('estado_entrevista', 'en_progreso');
            } elseif ($estado === 'completada') {
                $query->where('estado_entrevista', 'completada')->where('estado', '!=', 'matriculado');
            } elseif ($estado === 'matriculado') {
                $query->where('estado', 'matriculado');
            } elseif ($estado === 'nuevo_ingresante') {
                $query->where('estado', 'nuevo_ingresante');
            }
        }

        // Filtro por docente entrevistador
        if ($docenteId = $request->get('docente_id')) {
            $query->where('docente_entrevistador_id', $docenteId);
        }

        // Filtro por fecha de entrevista
        if ($fechaEntrevista = trim((string) $request->get('fecha_entrevista', ''))) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrevista)) {
                $query->whereDate('fecha_entrevista', $fechaEntrevista);
            }
        }

        // Filtro por sección (resuelta por sección asignada, matrícula o pase de continuidad)
        if ($seccionFiltro = trim((string) $request->get('seccion', ''))) {
            $candidatasSeccion = (clone $query)->with([
                'seccionAsignada.seccion',
                'matricula.gradoSeccion.seccion',
            ])->get([
                'id', 'estudiante_id', 'estudiante_dni', 'ano_lectivo_postula',
                'grado_postula', 'nivel', 'grado_seccion_asignada_id', 'matricula_id',
            ]);

            $contSeccionMap = $service->resolverContinuidadEntrevistas($candidatasSeccion);
            $matchingIds = $candidatasSeccion->filter(function ($ent) use ($seccionFiltro, $contSeccionMap) {
                $secNombre = $ent->seccionAsignada?->seccion?->nombre
                    ?? $ent->matricula?->gradoSeccion?->seccion?->nombre
                    ?? ($contSeccionMap[$ent->id]['destino_seccion'] ?? null);

                if ($seccionFiltro === 'SIN_SECCION') {
                    return empty($secNombre);
                }

                return strcasecmp(trim((string) $secNombre), $seccionFiltro) === 0;
            })->pluck('id')->all();

            $query->whereIn('id', !empty($matchingIds) ? $matchingIds : [-1]);
        }

        // Métricas / KPIs calculadas en una sola consulta agregada sobre el año seleccionado
        $baseMetrics = EntrevistaAdmision::query();
        if ($anoPostula) {
            $baseMetrics->where('ano_lectivo_postula', $anoPostula);
        }
        $metricsRow = $baseMetrics->selectRaw("
            COUNT(*) as total_postulantes,
            SUM(CASE WHEN resultado_conformidad = 'CONFORME' THEN 1 ELSE 0 END) as total_conformes,
            SUM(CASE WHEN resultado_conformidad = 'NO CONFORME' THEN 1 ELSE 0 END) as total_no_conformes,
            SUM(CASE WHEN estado = 'nuevo_ingresante' THEN 1 ELSE 0 END) as total_pendientes,
            SUM(CASE WHEN estado = 'matriculado' THEN 1 ELSE 0 END) as total_matriculados,
            SUM(CASE WHEN estado = 'nuevo_ingresante' AND estado_entrevista = 'completada' AND resultado_conformidad = 'CONFORME' THEN 1 ELSE 0 END) as total_elegibles_estado
        ")->first();
        $totalPostulantes = (int) ($metricsRow->total_postulantes ?? 0);
        $totalConformes = (int) ($metricsRow->total_conformes ?? 0);
        $totalNoConformes = (int) ($metricsRow->total_no_conformes ?? 0);
        $totalPendientes = (int) ($metricsRow->total_pendientes ?? 0);
        $totalMatriculados = (int) ($metricsRow->total_matriculados ?? 0);
        $totalConformesCompletadas = (int) ($metricsRow->total_elegibles_estado ?? 0);

        // Postulantes paginados (reajustar a última página si quedó vacía tras eliminación)
        $entrevistas = (clone $query)->orderByDesc('id')->paginate(15)->withQueryString();
        if ($entrevistas->isEmpty() && $entrevistas->currentPage() > 1 && $entrevistas->total() > 0) {
            $entrevistas = (clone $query)->orderByDesc('id')->paginate(15, ['*'], 'page', $entrevistas->lastPage())->withQueryString();
        }

        if (!$request->ajax() && !$request->wantsJson()) {
            $listQuery = $request->only([
                'ano_postula', 'search', 'nivel', 'grado_postula', 'seccion',
                'resultado_conformidad', 'estado', 'docente_id', 'fecha_entrevista', 'filtrado',
            ]);
            if (!isset($listQuery['ano_postula'])) {
                $listQuery['ano_postula'] = $anoPostula ? (string) $anoPostula : 'todos';
            }
            if ($entrevistas->currentPage() > 1) {
                $listQuery['page'] = (string) $entrevistas->currentPage();
            }
            session(['admision_list_query' => array_filter($listQuery, fn ($v) => $v !== null && $v !== '')]);
        }

        // Resolver pase automático de misma sección para continuidad en la página actual
        $continuidadPageMap = $service->resolverContinuidadEntrevistas($entrevistas->getCollection());
        foreach ($entrevistas->getCollection() as $entItem) {
            $entItem->setAttribute('continuidad_sugerida', $continuidadPageMap[$entItem->id] ?? null);
        }

        // Contar postulantes CONFORME y Completada listos para matrícula de continuidad masiva (solo columnas mínimas)
        $totalContinuidadElegible = 0;
        $totalContinuidadSinEstructura = 0;
        if ($anoPostula) {
            $candidatasContinuidad = $service->entrevistasElegiblesContinuidad((int) $anoPostula, [
                'id', 'estudiante_id', 'estudiante_dni', 'ano_lectivo_postula', 'grado_postula', 'nivel',
            ]);
            $mapaElegibles = $service->resolverContinuidadEntrevistas($candidatasContinuidad);
            foreach ($mapaElegibles as $info) {
                if (!empty($info['grado_seccion_id'])) {
                    $totalContinuidadElegible++;
                } elseif (!empty($info['falta_estructura'])) {
                    $totalContinuidadSinEstructura++;
                }
            }
        }
        $totalNuevosConformesSinContinuidad = max(0, $totalConformesCompletadas - ($totalContinuidadElegible + $totalContinuidadSinEstructura));

        // Opciones para filtros y modal de asignación
        $anosLectivos = AnoLectivo::orderByDesc('anio')->get();

        // Control de bloqueo de matrícula para postulantes de continuidad/año futuro: requiere 4 bimestres cerrados en el año activo
        $estadoMatricula = $service->estadoBloqueoMatricula();
        $anoActivo = $estadoMatricula['anoActivo'];
        $bimestresTotal = $estadoMatricula['bimestresTotal'];
        $bimestresCerrados = $estadoMatricula['bimestresCerrados'];
        $puedeMatricular = $estadoMatricula['bimestresTodosCerrados'];
        
        $gradoSecciones = GradoSeccion::with(['grado', 'seccion', 'anoLectivo'])
            ->where('activo', true)
            ->get()
            ->sortBy([
                fn ($a, $b) => ($b->anoLectivo?->anio ?? 0) <=> ($a->anoLectivo?->anio ?? 0),
                fn ($a, $b) => $a->grado->orden <=> $b->grado->orden,
                fn ($a, $b) => $a->seccion->nombre <=> $b->seccion->nombre,
            ]);

        $docentes = User::select(['id', 'name'])
            ->whereHas('role', fn ($q) => $q->whereIn('nombre', ['docente', 'directivo']))
            ->orderBy('name')
            ->get();

        $entrevistadoresIdsQuery = EntrevistaAdmision::whereNotNull('docente_entrevistador_id');
        if ($anoPostula) {
            $entrevistadoresIdsQuery->where('ano_lectivo_postula', $anoPostula);
        }
        $entrevistadoresIds = $entrevistadoresIdsQuery->distinct()->pluck('docente_entrevistador_id')->toArray();

        $entrevistadoresConEntrevistas = !empty($entrevistadoresIds)
            ? User::select(['id', 'name'])->whereIn('id', $entrevistadoresIds)->orderBy('name')->get()
            : collect();

        $gradosCatalogoBase = Grado::select(['id', 'nombre', 'nivel', 'orden'])->orderBy('orden')->get();
        $gsActivasTodas = $gradoSecciones;

        $seccionesPorGradoYAnio = [];
        $seccionesPorGradoGlobal = [];
        foreach ($gsActivasTodas as $gsRow) {
            $gKey = EntrevistaImportService::normalizarGradoKey($gsRow->grado?->nombre, $gsRow->grado?->nivel);
            $secNom = trim((string) ($gsRow->seccion?->nombre ?? ''));
            $anioRow = (int) ($gsRow->anoLectivo?->anio ?? 0);
            if ($gKey && $secNom !== '') {
                $seccionesPorGradoYAnio[$gKey][$anioRow][$secNom] = true;
                $seccionesPorGradoGlobal[$gKey][$secNom] = true;
            }
        }

        $gradosCatalogoOrdenado = $gradosCatalogoBase->sortBy('orden')->values();
        $prevKeyByCurrentKey = [];
        for ($idxG = 1; $idxG < $gradosCatalogoOrdenado->count(); $idxG++) {
            $currG = $gradosCatalogoOrdenado[$idxG];
            $prevG = $gradosCatalogoOrdenado[$idxG - 1];
            $currKey = EntrevistaImportService::normalizarGradoKey($currG->nombre, $currG->nivel);
            $prevKey = EntrevistaImportService::normalizarGradoKey($prevG->nombre, $prevG->nivel);
            if ($currKey && $prevKey) {
                $prevKeyByCurrentKey[$currKey] = $prevKey;
            }
        }

        $gradosPostulaItems = EntrevistaAdmision::select('nivel', 'grado_postula')
            ->distinct()
            ->get()
            ->map(function ($row) {
                $canonico = EntrevistaImportService::normalizarGradoPostula($row->grado_postula, $row->nivel);
                $key = EntrevistaImportService::normalizarGradoKey($canonico, $row->nivel) ?? ('99|' . $canonico);
                [$num, $niv] = array_pad(explode('|', $key, 2), 2, '');
                return [
                    'key' => $key,
                    'nivel' => $niv ?: strtolower((string) $row->nivel),
                    'orden_nivel' => $niv === 'primaria' ? 1 : ($niv === 'secundaria' ? 2 : 3),
                    'orden_num' => is_numeric($num) ? (int) $num : 99,
                    'nombre' => $canonico,
                ];
            })
            ->unique('key')
            ->sortBy([
                fn ($a, $b) => $a['orden_nivel'] <=> $b['orden_nivel'],
                fn ($a, $b) => $a['orden_num'] <=> $b['orden_num'],
                fn ($a, $b) => strcmp($a['nombre'], $b['nombre']),
            ])
            ->values();

        // Garantizar que también aparezcan todos los grados del catálogo oficial en el filtro
        $keysExistentes = $gradosPostulaItems->pluck('key')->all();
        foreach ($gradosCatalogoOrdenado as $gCat) {
            $kCat = EntrevistaImportService::normalizarGradoKey($gCat->nombre, $gCat->nivel);
            if ($kCat && !in_array($kCat, $keysExistentes, true)) {
                [$num, $niv] = array_pad(explode('|', $kCat, 2), 2, '');
                $gradosPostulaItems->push([
                    'key' => $kCat,
                    'nivel' => $niv ?: strtolower((string) $gCat->nivel),
                    'orden_nivel' => $niv === 'primaria' ? 1 : ($niv === 'secundaria' ? 2 : 3),
                    'orden_num' => is_numeric($num) ? (int) $num : 99,
                    'nombre' => $gCat->nombre,
                ]);
                $keysExistentes[] = $kCat;
            }
        }
        $gradosPostulaItems = $gradosPostulaItems->sortBy([
            fn ($a, $b) => $a['orden_nivel'] <=> $b['orden_nivel'],
            fn ($a, $b) => $a['orden_num'] <=> $b['orden_num'],
            fn ($a, $b) => strcmp($a['nombre'], $b['nombre']),
        ])->values();

        $catalogoGradosFiltro = $gradosPostulaItems->map(function ($item) use ($anoPostula, $anoActual, $seccionesPorGradoYAnio, $seccionesPorGradoGlobal, $prevKeyByCurrentKey) {
            $gKey = $item['key'];
            $prevKey = $prevKeyByCurrentKey[$gKey] ?? null;
            $secs = [];
            if ($anoPostula && !empty($seccionesPorGradoYAnio[$gKey][$anoPostula])) {
                $secs = array_keys($seccionesPorGradoYAnio[$gKey][$anoPostula]);
            } elseif ($anoPostula && $anoPostula > $anoActual && $prevKey) {
                $secs = array_keys($seccionesPorGradoYAnio[$prevKey][$anoActual] ?? $seccionesPorGradoGlobal[$prevKey] ?? []);
            } elseif (!$anoPostula && $prevKey) {
                $secs = array_values(array_unique(array_merge(
                    array_keys($seccionesPorGradoGlobal[$gKey] ?? []),
                    array_keys($seccionesPorGradoGlobal[$prevKey] ?? [])
                )));
            } else {
                $secs = array_keys($seccionesPorGradoYAnio[$gKey][$anoActual] ?? $seccionesPorGradoGlobal[$gKey] ?? []);
            }
            sort($secs, SORT_NATURAL);
            return [
                'nombre' => $item['nombre'],
                'nivel' => $item['nivel'],
                'secciones' => $secs,
            ];
        })->values();

        $gradosPostulaDisponibles = $gradosPostulaItems->pluck('nombre')->values();

        if (auth()->user()->puedeEditar()) {
            $docentesParaAsignar = Docente::select(['id', 'dni', 'nombres', 'apellido_paterno', 'apellido_materno', 'nivel', 'es_entrevistador'])
                ->orderBy('apellido_paterno')
                ->orderBy('apellido_materno')
                ->orderBy('nombres')
                ->get();

            $directivosParaAsignar = Directivo::select(['id', 'dni', 'nombres', 'apellidos', 'cargo', 'es_entrevistador'])
                ->where('activo', true)
                ->whereIn('cargo', Directivo::CARGOS)
                ->orderByRaw("CASE cargo WHEN 'Director(a)' THEN 1 WHEN 'Subdirector(a) de Primaria' THEN 2 WHEN 'Subdirector(a) de Secundaria' THEN 3 ELSE 4 END")
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get();
        } else {
            $docentesParaAsignar = collect();
            $directivosParaAsignar = collect();
        }

        return view('admin.admision.index', compact(
            'entrevistas',
            'anoPostula',
            'anoActual',
            'totalPostulantes',
            'totalConformes',
            'totalNoConformes',
            'totalPendientes',
            'totalMatriculados',
            'anosLectivos',
            'anoActivo',
            'puedeMatricular',
            'bimestresTotal',
            'bimestresCerrados',
            'gradoSecciones',
            'docentes',
            'entrevistadoresConEntrevistas',
            'docentesParaAsignar',
            'directivosParaAsignar',
            'gradosPostulaDisponibles',
            'catalogoGradosFiltro',
            'todosLosAnos',
            'totalContinuidadElegible',
            'totalContinuidadSinEstructura',
            'totalNuevosConformesSinContinuidad'
        ));
    }

    /**
     * Descarga la plantilla oficial en Excel (Formato 1).
     */
    public function descargarPlantilla(Request $request, EntrevistaImportService $service): StreamedResponse
    {
        $nivel = $request->get('nivel', 'primaria');
        return $service->descargarPlantilla($nivel);
    }

    /**
     * Genera y descarga el archivo Excel consolidado oficial de entrevistas (4 hojas idénticas al modelo oficial).
     */
    public function descargarConsolidado(Request $request, ConsolidadoEntrevistasExportService $exportService): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        $anoActual = AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');

        $anoPostula = $request->filled('ano_postula') && $request->get('ano_postula') !== 'todos'
            ? (int) $request->get('ano_postula')
            : (session('filtro_ano_postula') && session('filtro_ano_postula') !== 'todos' ? (int) session('filtro_ano_postula') : null);

        $nivelFiltro = $request->get('nivel', 'todos');
        $gradosRaw = $request->input('grados');
        $gradoSingle = $request->get('grado', 'todos');

        $gradosSeleccionados = [];
        if (is_array($gradosRaw)) {
            $gradosSeleccionados = array_values(array_filter(
                array_map(fn ($v) => trim((string) $v), $gradosRaw),
                fn ($v) => $v !== '' && strtolower($v) !== 'todos'
            ));
        } elseif (!empty($gradoSingle) && strtolower((string) $gradoSingle) !== 'todos') {
            $gradosSeleccionados = [trim((string) $gradoSingle)];
        }

        $query = EntrevistaAdmision::with([
            'docenteEntrevistador',
            'seccionAsignada.grado',
            'seccionAsignada.seccion',
            'estudiante',
        ]);

        if ($anoPostula) {
            $query->where('ano_lectivo_postula', $anoPostula);
        }

        if (!empty($nivelFiltro) && strtolower($nivelFiltro) !== 'todos') {
            $query->where('nivel', strtolower($nivelFiltro));
        }

        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $ordinalMap = [
            '1' => 'primero',
            '2' => 'segundo',
            '3' => 'tercero',
            '4' => 'cuarto',
            '5' => 'quinto',
            '6' => 'sexto',
        ];

        if (!empty($gradosSeleccionados)) {
            $query->where(function ($q) use ($gradosSeleccionados, $likeOp, $ordinalMap) {
                foreach ($gradosSeleccionados as $g) {
                    $num = preg_replace('/\D/', '', $g);
                    if ($num !== '' && isset($ordinalMap[$num])) {
                        $ordinal = $ordinalMap[$num];
                        $q->orWhere('grado_postula', $likeOp, "{$num}%")
                          ->orWhere('grado_postula', $likeOp, "%{$num}°%")
                          ->orWhere('grado_postula', $likeOp, "%{$ordinal}%");
                    } else {
                        $q->orWhere('grado_postula', $g)
                          ->orWhere('grado_postula', $likeOp, "%{$g}%");
                    }
                }
            });
        }

        $gradoFiltroTexto = $this->formatearEtiquetaGrados($gradosSeleccionados);

        $entrevistas = $query->orderBy('estudiante_apellido_paterno')
            ->orderBy('estudiante_apellido_materno')
            ->orderBy('estudiante_nombres')
            ->get();

        if ($entrevistas->isEmpty()) {
            $detalles = [];
            if ($anoPostula) $detalles[] = "Año: {$anoPostula}";
            if ($nivelFiltro !== 'todos') $detalles[] = "Nivel: " . ucfirst($nivelFiltro);
            if ($gradoFiltroTexto !== 'todos') $detalles[] = "Grados: {$gradoFiltroTexto}";
            $strDetalles = !empty($detalles) ? implode(', ', $detalles) : 'Todos los registros';

            return back()->with('warning', "No se encontraron entrevistas registradas para los criterios seleccionados ({$strDetalles}).");
        }

        return $exportService->exportar($entrevistas, $gradoFiltroTexto, $anoPostula ?: $anoActual, $nivelFiltro);
    }

    /**
     * Genera y descarga el reporte Excel de estudiantes activos que NO pasaron entrevista.
     */
    public function descargarSinEntrevista(Request $request, ReporteEntrevistasAdmisionExportService $reportService): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        $anoActual = AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');
        $anoPostula = $request->filled('ano_postula') && $request->get('ano_postula') !== 'todos'
            ? (int) $request->get('ano_postula')
            : ($anoActual + 1);

        $nivelFiltro = (string) $request->get('nivel', 'todos');
        $agrupacion = (string) $request->get('agrupacion', 'grado_seccion');
        $excluirQuintoSec = $request->boolean('excluir_quinto_sec', true);
        $incluirBorradores = $request->boolean('incluir_borradores', true);

        $resultado = $reportService->exportarSinEntrevista(
            $anoPostula,
            $nivelFiltro,
            $agrupacion,
            $excluirQuintoSec,
            $incluirBorradores,
            $anoActual
        );

        if (!empty($resultado['empty'])) {
            return back()->with('warning', $resultado['message']);
        }

        return $resultado['response'];
    }

    /**
     * Genera y descarga el reporte Excel de estudiantes que SÍ pasaron entrevista,
     * ubicándolos en el grado y sección al que pasan.
     */
    public function descargarConEntrevista(Request $request, ReporteEntrevistasAdmisionExportService $reportService): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        $anoActual = AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');
        $anoPostula = $request->filled('ano_postula') && $request->get('ano_postula') !== 'todos'
            ? (int) $request->get('ano_postula')
            : ($anoActual + 1);

        $nivelFiltro = (string) $request->get('nivel', 'todos');
        $agrupacion = (string) $request->get('agrupacion', 'grado_seccion');
        $estadoFiltro = (string) $request->get('estado_filtro', 'completadas');
        $conformidadFiltro = (string) $request->get('conformidad', 'todas');
        $gradoFiltro = $request->filled('grado') ? (string) $request->get('grado') : null;

        $resultado = $reportService->exportarConEntrevista(
            $anoPostula,
            $nivelFiltro,
            $agrupacion,
            $estadoFiltro,
            $conformidadFiltro,
            $gradoFiltro
        );

        if (!empty($resultado['empty'])) {
            return back()->with('warning', $resultado['message']);
        }

        return $resultado['response'];
    }

    /**
     * Formatea los grados seleccionados para el encabezado y nombre del consolidado.
     */
    protected function formatearEtiquetaGrados(array $gradosSeleccionados): string
    {
        if (empty($gradosSeleccionados)) {
            return 'todos';
        }

        $nums = [];
        foreach ($gradosSeleccionados as $g) {
            $n = (int) preg_replace('/\D/', '', $g);
            if ($n >= 1 && $n <= 6) {
                $nums[] = $n;
            }
        }
        $nums = array_values(array_unique($nums));
        sort($nums);

        if (count($nums) === count($gradosSeleccionados) && count($nums) > 0) {
            if (count($nums) === 1) {
                return "{$nums[0]}°";
            }

            // Si son consecutivos (ej. 2, 3, 4, 5, 6 -> "2° a 6°")
            $esContinuo = ($nums[count($nums) - 1] - $nums[0] + 1) === count($nums);
            if ($esContinuo) {
                return "{$nums[0]}° a {$nums[count($nums) - 1]}°";
            }

            return implode(', ', array_map(fn ($n) => "{$n}°", $nums));
        }

        return implode(', ', $gradosSeleccionados);
    }

    /**
     * Importa una o varias fichas de entrevista en Excel.
     */
    public function importar(Request $request, EntrevistaImportService $service)
    {
        $request->validate([
            'archivos' => 'nullable|array',
            'archivos.*' => 'nullable|file|mimes:xlsx,xls',
            'archivo' => 'nullable|file|mimes:xlsx,xls',
            'ano_postula' => 'required|integer',
            'docente_id' => 'nullable|exists:users,id',
        ], [
            'archivos.*.mimes' => 'Cada archivo debe ser un libro Excel (.xlsx o .xls).',
            'archivo.mimes' => 'El archivo debe ser un libro Excel (.xlsx o .xls).',
        ]);

        $files = [];
        if ($request->hasFile('archivos')) {
            $files = $request->file('archivos');
        } elseif ($request->hasFile('archivo')) {
            $files = [$request->file('archivo')];
        }

        if (empty($files)) {
            return back()->with('error', 'Debe seleccionar al menos un archivo Excel de entrevista para procesar.');
        }

        $docenteId = (auth()->user()->isAdmin() && $request->filled('docente_id'))
            ? (int) $request->docente_id
            : auth()->id();
        $anoPostula = (int) $request->ano_postula;

        $procesados = 0;
        $errores = [];

        foreach ($files as $file) {
            $nombreOriginal = $file->getClientOriginalName();
            try {
                $service->importarFicha($file, $docenteId, $anoPostula);
                $procesados++;
            } catch (\Exception $e) {
                $errores[] = "{$nombreOriginal}: " . $e->getMessage();
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $procesados > 0,
                'procesados' => $procesados,
                'errores' => $errores,
                'mensaje' => $procesados > 0 
                    ? "Se procesaron exitosamente {$procesados} ficha(s)." . (!empty($errores) ? " Hubo " . count($errores) . " aviso(s)." : "")
                    : "No se procesó ningún archivo: " . implode(' | ', $errores),
            ]);
        }

        if ($procesados > 0 && empty($errores)) {
            return redirect()->route('admin.admision.index', ['ano_postula' => $anoPostula])
                ->with('success', "Se importaron exitosamente {$procesados} ficha(s) de entrevista.");
        } elseif ($procesados > 0 && !empty($errores)) {
            return redirect()->route('admin.admision.index', ['ano_postula' => $anoPostula])
                ->with('warning', "Se procesaron {$procesados} ficha(s), pero hubo errores en " . count($errores) . " archivo(s): " . implode(' | ', $errores));
        } else {
            return back()->with('error', 'No se pudo importar ningún archivo. Motivos: ' . implode(' | ', $errores));
        }
    }

    /**
     * Muestra el detalle completo de la entrevista y su cuestionario.
     */
    public function show(Request $request, EntrevistaAdmision $entrevista)
    {
        $entrevista->load([
            'docenteEntrevistador',
            'seccionAsignada.grado',
            'seccionAsignada.seccion',
            'estudiante',
            'matricula'
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($entrevista);
        }

        $returnTo = $this->sanitizarReturnUrl($request->query('return_to'));

        if (auth()->user()->puedeEditar() || (auth()->user()->esEntrevistador() && $entrevista->docente_entrevistador_id === auth()->id())) {
            return redirect()->route('admin.admision.edit', array_filter([
                'entrevista' => $entrevista,
                'return_to' => $returnTo,
            ]));
        }

        return redirect()->to($this->resolverUrlRetorno($request));
    }

    /**
     * Formaliza la matrícula asignando una sección al postulante.
     */
    public function matricular(Request $request, EntrevistaAdmision $entrevista, EntrevistaImportService $service)
    {
        $request->validate([
            'grado_seccion_id' => 'nullable|exists:grado_secciones,id',
            'ano_lectivo_id' => 'nullable|exists:anos_lectivos,id',
        ]);

        // Validar que los 4 bimestres del año lectivo activo estén cerrados si es matrícula de continuidad/año futuro
        $estadoMatricula = $service->estadoBloqueoMatricula($entrevista);
        if (!$estadoMatricula['puedeMatricular']) {
            $anoStr = $estadoMatricula['anoActivo'] ? $estadoMatricula['anoActivo']->anio : 'actual';
            return back()->with('error', "La opción de matricular está bloqueada para el año de continuidad {$entrevista->ano_lectivo_postula}. Para habilitar la matrícula, deben estar cerrados los 4 bimestres del año lectivo {$anoStr} en el sistema (Actualmente: {$estadoMatricula['bimestresCerrados']}/4 cerrados).");
        }

        $gradoSeccionId = $request->grado_seccion_id;
        if (!$gradoSeccionId) {
            $continuidad = $service->resolverSeccionContinuidad($entrevista);
            $gradoSeccionId = $continuidad['grado_seccion_id'] ?? null;
        }

        if (!$gradoSeccionId) {
            return back()->with('error', "Seleccione una sección de destino válida (o verifique que el Año Lectivo {$entrevista->ano_lectivo_postula} tenga creados sus grados y secciones en Configuración).");
        }

        $gradoSeccion = GradoSeccion::findOrFail($gradoSeccionId);
        $anoLectivoId = $request->ano_lectivo_id ?: $gradoSeccion->ano_lectivo_id;

        try {
            $resultado = $service->matricularPostulante($entrevista, $gradoSeccion->id, $anoLectivoId);

            return redirect()->to($this->resolverUrlRetorno($request, (int) $entrevista->ano_lectivo_postula))
                ->with('success', "¡Postulante {$entrevista->nombre_completo_estudiante} matriculado exitosamente en {$resultado['seccion']}!");
        } catch (\Exception $e) {
            return back()->with('error', 'Error al procesar la matrícula: ' . $e->getMessage());
        }
    }

    /**
     * Matricula en lote a todos los postulantes CONFORME de continuidad manteniéndolos en su misma sección.
     */
    public function matricularContinuidadMasivo(Request $request, EntrevistaImportService $service)
    {
        $request->validate([
            'ano_postula' => 'required|integer|min:2000',
        ]);

        try {
            $res = $service->matricularContinuidadMasivo((int) $request->ano_postula);

            if ($res['matriculados'] === 0 && ($res['egresados'] ?? 0) === 0) {
                return back()->with('info', 'No se encontraron postulantes CONFORME y Completada pendientes con continuidad de sección lista para matricular.');
            }

            $msg = "Matrícula masiva completada: {$res['matriculados']} estudiante(s) promovido(s) de grado conservando su misma sección.";
            if (($res['egresados'] ?? 0) > 0) {
                $msg .= " Además, {$res['egresados']} estudiante(s) de 5to de Secundaria pasaron automáticamente a estado Egresado.";
            }
            if ($res['omitidos'] > 0) {
                $msg .= " ({$res['omitidos']} postulante(s) externos o sin estructura de sección quedaron pendientes para asignación manual).";
            }

            return redirect()->route('admin.admision.index', ['ano_postula' => (int) $request->ano_postula])
                ->with('success', $msg);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Alterna la asignación del rol de entrevistador para un docente.
     */
    public function toggleEntrevistador(Request $request, Docente $docente)
    {
        $docente->update([
            'es_entrevistador' => !$docente->es_entrevistador,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'docente_id' => $docente->id,
                'es_entrevistador' => (bool) $docente->es_entrevistador,
                'nombre' => $docente->nombre_completo,
                'mensaje' => $docente->es_entrevistador
                    ? "Rol de entrevistador asignado a {$docente->nombre_completo}."
                    : "Rol de entrevistador revocado a {$docente->nombre_completo}.",
            ]);
        }

        return back()->with('success', $docente->es_entrevistador
            ? "Rol de entrevistador asignado a {$docente->nombre_completo}."
            : "Rol de entrevistador revocado a {$docente->nombre_completo}.");
    }

    /**
     * Alterna la asignación del rol de entrevistador para un directivo registrado y activo.
     */
    public function toggleDirectivoEntrevistador(Request $request, Directivo $directivo)
    {
        $directivo->update([
            'es_entrevistador' => !$directivo->es_entrevistador,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'directivo_id' => $directivo->id,
                'es_entrevistador' => (bool) $directivo->es_entrevistador,
                'nombre' => $directivo->nombre_completo,
                'mensaje' => $directivo->es_entrevistador
                    ? "Rol de entrevistador asignado a {$directivo->nombre_completo}."
                    : "Rol de entrevistador revocado a {$directivo->nombre_completo}.",
            ]);
        }

        return back()->with('success', $directivo->es_entrevistador
            ? "Rol de entrevistador asignado a {$directivo->nombre_completo}."
            : "Rol de entrevistador revocado a {$directivo->nombre_completo}.");
    }

    /**
     * Búsqueda en vivo de estudiantes existentes (para autocompletar paso de grado o hermanos).
     */
    public function buscarEstudiantes(Request $request, EntrevistaImportService $service)
    {
        if ($request->filled('dni_ficha')) {
            $excluirId = $request->filled('excluir_id') ? (int) $request->get('excluir_id') : null;
            return response()->json($service->obtenerContextoFichaPorDni((string) $request->get('dni_ficha'), $excluirId));
        }

        $resultados = $service->buscarEstudiantes($request->get('q', ''));
        return response()->json($resultados);
    }

    /**
     * Muestra el formulario para crear una entrevista en línea.
     */
    public function create(Request $request)
    {
        $anoActual = AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');
        $nivelDefault = auth()->user()->nivelPermitidoDirectivo() ?? 'primaria';
        $nivel = $request->get('nivel', $nivelDefault);
        $gradosPrimaria = \App\Models\Grado::where('nivel', 'primaria')->orderBy('orden')->get();
        $gradosSecundaria = \App\Models\Grado::where('nivel', 'secundaria')->orderBy('orden')->get();
        $docentes = User::whereHas('role', fn ($q) => $q->where('nombre', 'docente'))->orderBy('name')->get();

        $entrevista = new EntrevistaAdmision([
            'ano_lectivo_postula' => $anoActual,
            'nivel' => $nivel,
            'grado_postula' => $nivel === 'secundaria'
                ? ($gradosSecundaria->first()?->nombre ?? '1ro Secundaria')
                : ($gradosPrimaria->first()?->nombre ?? '1ro Primaria'),
            'fecha_entrevista' => now()->toDateString(),
            'resultado_conformidad' => null,
            'estado_entrevista' => 'en_progreso',
            'docente_entrevistador_id' => auth()->id(),
        ]);

        $routeStore = route('admin.admision.guardar-en-linea');
        $routeCerrar = route('admin.admision.cerrar', ['entrevista' => '__ID__']);
        $routeEdit = route('admin.admision.edit', ['entrevista' => '__ID__']);
        $routeBackBase = route($this->indexRouteName());
        $routeBack = $this->resolverUrlRetorno($request, (int) $anoActual);
        $routeBuscarEstudiantes = route('admin.admision.buscar-estudiantes');
        $esAdmin = true;

        return view('admin.admision.form', compact(
            'entrevista', 'anoActual', 'nivel', 'gradosPrimaria', 'gradosSecundaria',
            'docentes', 'routeStore', 'routeCerrar', 'routeEdit', 'routeBack', 'routeBackBase', 'routeBuscarEstudiantes', 'esAdmin'
        ));
    }

    /**
     * Muestra el formulario para editar o continuar una entrevista en línea.
     */
    public function edit(Request $request, EntrevistaAdmision $entrevista, EntrevistaImportService $service)
    {
        if (!auth()->user()->isAdmin() && $entrevista->docente_entrevistador_id !== auth()->id()) {
            abort(403, 'No tiene autorización para editar esta ficha de entrevista.');
        }

        $entrevista->load('docenteEntrevistador');
        $anoActual = AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');
        $nivel = $entrevista->nivel;
        $gradosPrimaria = \App\Models\Grado::where('nivel', 'primaria')->orderBy('orden')->get();
        $gradosSecundaria = \App\Models\Grado::where('nivel', 'secundaria')->orderBy('orden')->get();
        $docentes = User::whereHas('role', fn ($q) => $q->where('nombre', 'docente'))->orderBy('name')->get();

        // Precargar hermano(s) registrados en entrevistas previas si la ficha aún no los tiene cargados
        $hermanosInversos = [];
        $estDni = (string) ($entrevista->estudiante_dni ?? '');
        if ($estDni !== '' && !str_starts_with($estDni, 'BORRADOR')) {
            $hermanosInversos = $service->buscarHermanosInversos($estDni, $entrevista->estudiante_id, $entrevista->id);
        }

        $routeStore = route('admin.admision.guardar-en-linea');
        $routeCerrar = route('admin.admision.cerrar', ['entrevista' => $entrevista->id]);
        $routeEdit = route('admin.admision.edit', ['entrevista' => '__ID__']);
        $routeBackBase = route($this->indexRouteName());
        $routeBack = $this->resolverUrlRetorno($request, (int) ($entrevista->ano_lectivo_postula ?: $anoActual));
        $routeBuscarEstudiantes = route('admin.admision.buscar-estudiantes');
        $esAdmin = true;

        return view('admin.admision.form', compact(
            'entrevista', 'anoActual', 'nivel', 'gradosPrimaria', 'gradosSecundaria',
            'docentes', 'hermanosInversos', 'routeStore', 'routeCerrar', 'routeEdit', 'routeBack', 'routeBackBase', 'routeBuscarEstudiantes', 'esAdmin'
        ));
    }

    /**
     * Guarda el progreso (borrador / autoguardado) o registro directo de la entrevista en línea.
     */
    public function guardarEnLinea(Request $request, EntrevistaImportService $service)
    {
        $esAdmin = auth()->user()->isAdmin();
        $docenteId = ($esAdmin && $request->filled('docente_id')) ? (int) $request->docente_id : auth()->id();
        $entrevistaId = $request->entrevista_id ? (int) $request->entrevista_id : null;
        $estadoSolicitado = $request->input('estado_entrevista') === 'completada' ? 'completada' : 'en_progreso';

        if ($entrevistaId) {
            $existente = EntrevistaAdmision::findOrFail($entrevistaId);
            if (!$esAdmin && $existente->docente_entrevistador_id !== auth()->id()) {
                abort(403, 'No tiene permiso para modificar esta ficha.');
            }
            if (!empty($existente->docente_entrevistador_id)) {
                $docenteId = (int) $existente->docente_entrevistador_id;
            }
            if ($existente->estaCompletada()) {
                $estadoSolicitado = 'completada';
            }
        }

        try {
            $entrevista = $service->guardarEntrevistaEnLinea($request->all(), $docenteId, $entrevistaId, $estadoSolicitado);

            // Recordar año de postulación en la sesión
            session(['filtro_ano_postula' => (string) $entrevista->ano_lectivo_postula]);

            $payload = [
                'success' => true,
                'entrevista_id' => $entrevista->id,
                'ano_lectivo_postula' => $entrevista->ano_lectivo_postula,
                'estado_entrevista' => $entrevista->estado_entrevista,
                'saved_at' => now()->format('H:i:s'),
                'mensaje' => $estadoSolicitado === 'completada'
                    ? "¡Entrevista de {$entrevista->nombre_completo_estudiante} registrada y cerrada exitosamente!"
                    : 'Progreso guardado automáticamente.',
            ];

            if ($estadoSolicitado === 'completada') {
                $payload['redirect'] = $this->resolverUrlRetorno($request, (int) $entrevista->ano_lectivo_postula);
            }

            return response()->json($payload);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => $estadoSolicitado === 'completada'
                    ? $e->getMessage()
                    : 'Error al guardar progreso: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Registra y cierra definitivamente la entrevista en línea.
     */
    public function cerrarEntrevista(Request $request, EntrevistaAdmision $entrevista, EntrevistaImportService $service)
    {
        $esAdmin = auth()->user()->isAdmin();
        if (!$esAdmin && $entrevista->docente_entrevistador_id !== auth()->id()) {
            abort(403, 'No tiene permiso para cerrar esta ficha.');
        }
        $docenteId = $entrevista->docente_entrevistador_id
            ? (int) $entrevista->docente_entrevistador_id
            : (($esAdmin && $request->filled('docente_id')) ? (int) $request->docente_id : auth()->id());

        try {
            $entrevista = $service->guardarEntrevistaEnLinea($request->all(), $docenteId, $entrevista->id, 'completada');

            // Recordar año de postulación en la sesión
            session(['filtro_ano_postula' => (string) $entrevista->ano_lectivo_postula]);

            $redirectUrl = $this->resolverUrlRetorno($request, (int) $entrevista->ano_lectivo_postula);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'redirect' => $redirectUrl,
                    'mensaje' => "¡Entrevista de {$entrevista->nombre_completo_estudiante} registrada y cerrada exitosamente!",
                ]);
            }

            return redirect()->to($redirectUrl)
                ->with('success', "¡Entrevista de {$entrevista->nombre_completo_estudiante} registrada y cerrada exitosamente!");
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'mensaje' => $e->getMessage()], 422);
            }
            return back()->with('error', 'Error al cerrar entrevista: ' . $e->getMessage());
        }
    }

    /**
     * Elimina una ficha de entrevista (solo permitido si está en estado 'nuevo_ingresante').
     */
    public function destroy(Request $request, EntrevistaAdmision $entrevista)
    {
        if ($entrevista->estado === 'matriculado') {
            return back()->with('error', 'No se puede eliminar una entrevista de un estudiante que ya ha sido formalmente matriculado.');
        }

        $nombre = $entrevista->nombre_completo_estudiante;
        $ano = (int) $entrevista->ano_lectivo_postula;
        $entrevista->delete();

        return redirect()->to($this->resolverUrlRetorno($request, $ano))
            ->with('success', "Se eliminó correctamente la ficha de entrevista de {$nombre}.");
    }
}

