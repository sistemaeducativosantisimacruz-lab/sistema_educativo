<?php

namespace App\Http\Controllers;

use App\Models\AnoLectivo;
use App\Models\EntrevistaAdmision;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\User;
use App\Services\EntrevistaImportService;
use Illuminate\Http\Request;

class AdmisionConsultaController extends Controller
{
    private function routeNames(): array
    {
        $esDocente = request()->routeIs('docente.*');
        return [
            'esDocente' => $esDocente,
            'consulta' => $esDocente ? 'docente.admision.consulta' : 'admin.admision.consulta',
            'ver' => $esDocente ? 'docente.admision.consulta.ver' : 'admin.admision.consulta.ver',
            'volver' => $esDocente ? 'docente.admision.index' : 'admin.admision.index',
        ];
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
        if (preg_match('#^/(admin|docente)/admision(?:/consulta)?(?:$|\?)#', $trimmed)) {
            return $trimmed;
        }
        return null;
    }

    /**
     * Consulta general de todas las entrevistas de admisión en modo SOLO LECTURA.
     */
    public function index(Request $request, EntrevistaImportService $service)
    {
        $routes = $this->routeNames();
        $anoActual = AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');

        $anosEnEntrevistas = EntrevistaAdmision::select('ano_lectivo_postula')
            ->distinct()
            ->pluck('ano_lectivo_postula')
            ->toArray();
        $anosLectivosIds = AnoLectivo::pluck('anio')->toArray();
        $todosLosAnos = array_values(array_unique(array_merge($anosLectivosIds, $anosEnEntrevistas, [$anoActual, $anoActual + 1])));
        rsort($todosLosAnos);

        $sessionKey = $routes['esDocente'] ? 'filtro_ano_consulta_docente' : 'filtro_ano_consulta_admin';

        if ($request->has('ano_postula')) {
            $val = $request->get('ano_postula');
            $anoPostula = ($val === 'todos' || $val === '') ? null : (int) $val;
            session([$sessionKey => $val]);
        } elseif (session()->has($sessionKey)) {
            $val = session($sessionKey);
            $anoPostula = ($val === 'todos' || $val === '') ? null : (int) $val;
        } else {
            if (in_array($anoActual + 1, $anosEnEntrevistas)) {
                $anoPostula = $anoActual + 1;
            } elseif (in_array($anoActual, $anosEnEntrevistas)) {
                $anoPostula = $anoActual;
            } elseif (!empty($anosEnEntrevistas)) {
                $anoPostula = reset($anosEnEntrevistas);
            } else {
                $anoPostula = $anoActual;
            }
            session([$sessionKey => (string) $anoPostula]);
        }

        $esFiltroExplicito = $request->boolean('filtrado')
            || $request->hasAny(['search', 'nivel', 'grado_key', 'seccion', 'resultado_conformidad', 'estado', 'docente_id']);

        if ($anoPostula !== null && !$esFiltroExplicito) {
            $totalEnEseAno = EntrevistaAdmision::where('ano_lectivo_postula', $anoPostula)->count();
            if ($totalEnEseAno === 0 && count($anosEnEntrevistas) > 0) {
                $anoPostula = in_array($anoActual + 1, $anosEnEntrevistas)
                    ? $anoActual + 1
                    : (in_array($anoActual, $anosEnEntrevistas) ? $anoActual : reset($anosEnEntrevistas));
                session([$sessionKey => (string) $anoPostula]);
            }
        }

        // Construir catálogo ordenado de grados con transición "Grado Actual → Grado al que Pasa"
        $gradosOrdenados = Grado::select(['id', 'nombre', 'nivel', 'orden'])
            ->orderBy('orden')
            ->get()
            ->values();

        $gsActivas = GradoSeccion::with(['grado:id,nombre,nivel,orden', 'seccion:id,nombre', 'anoLectivo:id,anio'])
            ->where('activo', true)
            ->get();

        $seccionesPorGradoYAnio = [];
        $seccionesPorGradoGlobal = [];
        foreach ($gsActivas as $gsRow) {
            $gKey = EntrevistaImportService::normalizarGradoKey($gsRow->grado?->nombre, $gsRow->grado?->nivel);
            $secNom = trim((string) ($gsRow->seccion?->nombre ?? ''));
            $anioRow = (int) ($gsRow->anoLectivo?->anio ?? 0);
            if ($gKey && $secNom !== '') {
                $seccionesPorGradoYAnio[$gKey][$anioRow][$secNom] = true;
                $seccionesPorGradoGlobal[$gKey][$secNom] = true;
            }
        }

        $transicionesPorKey = [];
        $catalogoTransiciones = collect();
        foreach ($gradosOrdenados as $idxG => $gCat) {
            $kCat = EntrevistaImportService::normalizarGradoKey($gCat->nombre, $gCat->nivel);
            if (!$kCat) {
                continue;
            }
            $prevGrado = $idxG > 0 ? $gradosOrdenados[$idxG - 1] : null;
            $prevKey = $prevGrado ? EntrevistaImportService::normalizarGradoKey($prevGrado->nombre, $prevGrado->nivel) : null;
            $actualLabel = $prevGrado ? $prevGrado->nombre : 'Inicial / Nuevo';
            $etiqueta = "{$actualLabel} → {$gCat->nombre}";

            if ($anoPostula && !empty($seccionesPorGradoYAnio[$kCat][$anoPostula])) {
                $secs = array_keys($seccionesPorGradoYAnio[$kCat][$anoPostula]);
            } elseif ($anoPostula && $anoPostula > $anoActual && $prevKey) {
                $secs = array_keys($seccionesPorGradoYAnio[$prevKey][$anoActual] ?? $seccionesPorGradoGlobal[$prevKey] ?? []);
            } elseif (!$anoPostula && $prevKey) {
                $secs = array_values(array_unique(array_merge(
                    array_keys($seccionesPorGradoGlobal[$kCat] ?? []),
                    array_keys($seccionesPorGradoGlobal[$prevKey] ?? [])
                )));
            } else {
                $secs = array_keys($seccionesPorGradoYAnio[$kCat][$anoActual] ?? $seccionesPorGradoGlobal[$kCat] ?? []);
            }
            sort($secs, SORT_NATURAL);

            $item = [
                'key' => $kCat,
                'nivel' => strtolower((string) $gCat->nivel),
                'grado_actual' => $actualLabel,
                'grado_destino' => $gCat->nombre,
                'etiqueta' => $etiqueta,
                'secciones' => $secs,
            ];
            $transicionesPorKey[$kCat] = $item;
            $catalogoTransiciones->push($item);
        }

        $query = EntrevistaAdmision::with([
            'docenteEntrevistador:id,name',
            'seccionAsignada.grado',
            'seccionAsignada.seccion',
            'matricula.gradoSeccion.grado',
            'matricula.gradoSeccion.seccion',
        ]);

        if ($anoPostula) {
            $query->where('ano_lectivo_postula', $anoPostula);
        }

        // Búsqueda por DNI, Nombres y Apellidos o viceversa (ignorando tildes)
        if ($search = trim((string) $request->get('search', ''))) {
            \App\Support\SearchHelper::applyTokenSearch($query, $search, [
                'estudiante_dni',
                'estudiante_nombres',
                'estudiante_apellido_paterno',
                'estudiante_apellido_materno',
                'padre_nombres',
                'madre_nombres',
                'apoderado_nombres',
            ]);
        }

        if ($nivel = $request->get('nivel')) {
            $query->where('nivel', $nivel);
        }

        // Filtro por Grado Actual → Grado al que Pasa
        if ($gradoKey = trim((string) $request->get('grado_key', ''))) {
            $keyNorm = str_contains($gradoKey, '|')
                ? $gradoKey
                : EntrevistaImportService::normalizarGradoKey($gradoKey);

            if ($keyNorm && str_contains($keyNorm, '|')) {
                [$numTarget, $nivelTarget] = explode('|', $keyNorm, 2);
                $variantesGrado = EntrevistaAdmision::select('grado_postula', 'nivel')
                    ->distinct()
                    ->get()
                    ->filter(fn ($row) => EntrevistaImportService::normalizarGradoKey($row->grado_postula, $row->nivel) === $keyNorm)
                    ->pluck('grado_postula')
                    ->unique()
                    ->values()
                    ->all();

                $query->where('nivel', $nivelTarget);
                if (!empty($variantesGrado)) {
                    $query->whereIn('grado_postula', $variantesGrado);
                } else {
                    $targetNombre = $transicionesPorKey[$keyNorm]['grado_destino'] ?? $gradoKey;
                    $query->where('grado_postula', $targetNombre);
                }
            }
        }

        if ($conformidad = $request->get('resultado_conformidad')) {
            if ($conformidad === 'PENDIENTE') {
                $query->whereNull('resultado_conformidad');
            } else {
                $query->where('resultado_conformidad', $conformidad);
            }
        }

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

        if ($docenteId = $request->get('docente_id')) {
            $query->where('docente_entrevistador_id', $docenteId);
        }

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

        // KPIs globales del año seleccionado
        $baseMetrics = EntrevistaAdmision::query();
        if ($anoPostula) {
            $baseMetrics->where('ano_lectivo_postula', $anoPostula);
        }
        $metricsRow = $baseMetrics->selectRaw("
            COUNT(*) as total_entrevistas,
            SUM(CASE WHEN resultado_conformidad = 'CONFORME' THEN 1 ELSE 0 END) as total_conformes,
            SUM(CASE WHEN resultado_conformidad = 'NO CONFORME' THEN 1 ELSE 0 END) as total_no_conformes,
            SUM(CASE WHEN estado = 'matriculado' THEN 1 ELSE 0 END) as total_matriculados
        ")->first();

        $totalEntrevistas = (int) ($metricsRow->total_entrevistas ?? 0);
        $totalConformes = (int) ($metricsRow->total_conformes ?? 0);
        $totalNoConformes = (int) ($metricsRow->total_no_conformes ?? 0);
        $totalMatriculados = (int) ($metricsRow->total_matriculados ?? 0);

        $entrevistas = (clone $query)->orderByDesc('id')->paginate(15)->withQueryString();
        if ($entrevistas->isEmpty() && $entrevistas->currentPage() > 1 && $entrevistas->total() > 0) {
            $entrevistas = (clone $query)->orderByDesc('id')->paginate(15, ['*'], 'page', $entrevistas->lastPage())->withQueryString();
        }

        // Resolver grado actual → grado al que pasa por fila
        $continuidadPageMap = $service->resolverContinuidadEntrevistas($entrevistas->getCollection());
        foreach ($entrevistas->getCollection() as $entItem) {
            $cont = $continuidadPageMap[$entItem->id] ?? null;
            if ($cont) {
                $entItem->setAttribute('grado_transicion_info', [
                    'es_continuidad' => true,
                    'actual' => trim("{$cont['origen_grado']} {$cont['origen_seccion']}"),
                    'destino' => trim("{$cont['destino_grado']} {$cont['destino_seccion']}"),
                    'etiqueta' => $cont['etiqueta'],
                ]);
            } else {
                $kEnt = EntrevistaImportService::normalizarGradoKey($entItem->grado_postula, $entItem->nivel);
                $trans = $kEnt ? ($transicionesPorKey[$kEnt] ?? null) : null;
                $secAsignada = $entItem->seccionAsignada?->seccion?->nombre ?? $entItem->matricula?->gradoSeccion?->seccion?->nombre;
                $destCanon = $trans['grado_destino'] ?? EntrevistaImportService::normalizarGradoPostula($entItem->grado_postula, $entItem->nivel);
                $destLabel = $secAsignada ? "{$destCanon} {$secAsignada}" : $destCanon;
                $actualLabel = $trans['grado_actual'] ?? 'Nuevo / Externo';
                $entItem->setAttribute('grado_transicion_info', [
                    'es_continuidad' => false,
                    'actual' => $actualLabel,
                    'destino' => $destLabel,
                    'etiqueta' => "{$actualLabel} → {$destLabel}",
                ]);
            }
        }

        $entrevistadoresIdsQuery = EntrevistaAdmision::whereNotNull('docente_entrevistador_id');
        if ($anoPostula) {
            $entrevistadoresIdsQuery->where('ano_lectivo_postula', $anoPostula);
        }
        $entrevistadoresIds = $entrevistadoresIdsQuery->distinct()->pluck('docente_entrevistador_id')->toArray();
        $entrevistadoresConEntrevistas = !empty($entrevistadoresIds)
            ? User::select(['id', 'name'])->whereIn('id', $entrevistadoresIds)->orderBy('name')->get()
            : collect();

        return view('admision.consulta', [
            'entrevistas' => $entrevistas,
            'anoPostula' => $anoPostula,
            'anoActual' => $anoActual,
            'todosLosAnos' => $todosLosAnos,
            'catalogoTransiciones' => $catalogoTransiciones->values(),
            'entrevistadoresConEntrevistas' => $entrevistadoresConEntrevistas,
            'totalEntrevistas' => $totalEntrevistas,
            'totalConformes' => $totalConformes,
            'totalNoConformes' => $totalNoConformes,
            'totalMatriculados' => $totalMatriculados,
            'routeConsulta' => $routes['consulta'],
            'routeVer' => $routes['ver'],
            'routeVolver' => $routes['volver'],
            'esDocente' => $routes['esDocente'],
        ]);
    }

    /**
     * Visualiza todos los datos llenados de una entrevista en modo SOLO LECTURA.
     */
    public function show(Request $request, EntrevistaAdmision $entrevista, EntrevistaImportService $service)
    {
        $routes = $this->routeNames();
        $entrevista->load([
            'docenteEntrevistador',
            'seccionAsignada.grado',
            'seccionAsignada.seccion',
        ]);

        $anoActual = AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');
        $nivel = strtolower((string) ($entrevista->nivel ?? 'primaria'));
        $gradosPrimaria = Grado::where('nivel', 'primaria')->orderBy('orden')->get();
        $gradosSecundaria = Grado::where('nivel', 'secundaria')->orderBy('orden')->get();

        $hermanosInversos = [];
        $estDni = (string) ($entrevista->estudiante_dni ?? '');
        if ($estDni !== '' && !str_starts_with($estDni, 'BORRADOR')) {
            $hermanosInversos = $service->buscarHermanosInversos($estDni, $entrevista->estudiante_id, $entrevista->id);
        }

        $returnTo = $this->sanitizarReturnUrl($request->query('return_to'));
        $routeBackBase = route($routes['consulta']);
        $routeBack = $returnTo ?: route($routes['consulta'], $entrevista->ano_lectivo_postula ? ['ano_postula' => (int) $entrevista->ano_lectivo_postula] : []);

        return view('admin.admision.form', [
            'entrevista' => $entrevista,
            'anoActual' => $anoActual,
            'nivel' => $nivel,
            'gradosPrimaria' => $gradosPrimaria,
            'gradosSecundaria' => $gradosSecundaria,
            'docentes' => collect(),
            'hermanosInversos' => $hermanosInversos,
            'routeStore' => '',
            'routeCerrar' => '',
            'routeEdit' => '',
            'routeBack' => $routeBack,
            'routeBackBase' => $routeBackBase,
            'routeBuscarEstudiantes' => '',
            'esAdmin' => false,
            'readOnly' => true,
        ]);
    }
}
