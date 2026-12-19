<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Models\EntrevistaAdmision;
use App\Services\EntrevistaImportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmisionController extends Controller
{
    /**
     * Listado de entrevistas realizadas por el docente autenticado.
     */
    public function index(Request $request)
    {
        $docenteId = auth()->id();
        $anoActual = \App\Models\AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');

        $anosEnEntrevistas = EntrevistaAdmision::where('docente_entrevistador_id', $docenteId)
            ->select('ano_lectivo_postula')
            ->distinct()
            ->pluck('ano_lectivo_postula')
            ->toArray();
        $anosLectivosIds = \App\Models\AnoLectivo::pluck('anio')->toArray();
        $todosLosAnos = array_values(array_unique(array_merge($anosLectivosIds, $anosEnEntrevistas, [$anoActual, $anoActual + 1])));
        rsort($todosLosAnos);

        // Resolver año a filtrar
        if ($request->has('ano_postula')) {
            $val = $request->get('ano_postula');
            $anoPostula = ($val === 'todos' || $val === '') ? null : (int) $val;
            session(['filtro_ano_postula_docente' => $val]);
        } elseif (session()->has('filtro_ano_postula_docente')) {
            $val = session('filtro_ano_postula_docente');
            $anoPostula = ($val === 'todos' || $val === '') ? null : (int) $val;
        } else {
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
            session(['filtro_ano_postula_docente' => (string) $anoPostula]);
        }

        $esFiltroExplicito = $request->boolean('filtrado')
            || $request->hasAny(['search', 'resultado_conformidad', 'estado', 'fecha_entrevista']);

        // Auto-corrección si el año inicial o en sesión (sin filtro explícito) no tiene entrevistas para este docente
        if ($anoPostula !== null && !$esFiltroExplicito) {
            $totalEnEseAno = EntrevistaAdmision::where('docente_entrevistador_id', $docenteId)
                ->where('ano_lectivo_postula', $anoPostula)
                ->count();
            if ($totalEnEseAno === 0 && count($anosEnEntrevistas) > 0) {
                $anoPostula = in_array($anoActual + 1, $anosEnEntrevistas)
                    ? $anoActual + 1
                    : (in_array($anoActual, $anosEnEntrevistas) ? $anoActual : reset($anosEnEntrevistas));
                session(['filtro_ano_postula_docente' => (string) $anoPostula]);
            }
        }

        $query = EntrevistaAdmision::with([
            'seccionAsignada.grado',
            'seccionAsignada.seccion',
        ])
        ->where('docente_entrevistador_id', $docenteId);

        if ($anoPostula) {
            $query->where('ano_lectivo_postula', $anoPostula);
        }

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

        if ($fechaEntrevista = trim((string) $request->get('fecha_entrevista', ''))) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrevista)) {
                $query->whereDate('fecha_entrevista', $fechaEntrevista);
            }
        }

        // Métricas del docente en una sola consulta agregada
        $baseMetrics = EntrevistaAdmision::where('docente_entrevistador_id', $docenteId);
        if ($anoPostula) {
            $baseMetrics->where('ano_lectivo_postula', $anoPostula);
        }

        $metricsDoc = $baseMetrics->selectRaw("
            COUNT(*) as total_mis_entrevistas,
            SUM(CASE WHEN resultado_conformidad = 'CONFORME' THEN 1 ELSE 0 END) as total_conformes,
            SUM(CASE WHEN resultado_conformidad = 'NO CONFORME' THEN 1 ELSE 0 END) as total_no_conformes,
            SUM(CASE WHEN estado = 'matriculado' THEN 1 ELSE 0 END) as total_matriculados
        ")->first();
        $totalMisEntrevistas = (int) ($metricsDoc->total_mis_entrevistas ?? 0);
        $totalConformes = (int) ($metricsDoc->total_conformes ?? 0);
        $totalNoConformes = (int) ($metricsDoc->total_no_conformes ?? 0);
        $totalMatriculados = (int) ($metricsDoc->total_matriculados ?? 0);

        $entrevistas = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('docente.admision.index', compact(
            'entrevistas',
            'anoPostula',
            'anoActual',
            'totalMisEntrevistas',
            'totalConformes',
            'totalNoConformes',
            'totalMatriculados',
            'todosLosAnos'
        ));
    }

    /**
     * Descarga la plantilla oficial en Excel para que el docente pueda llenarla durante las entrevistas.
     */
    public function descargarPlantilla(Request $request, EntrevistaImportService $service): StreamedResponse
    {
        $nivel = $request->get('nivel', 'primaria');
        return $service->descargarPlantilla($nivel);
    }

    /**
     * Sube y procesa una o varias fichas de entrevista realizadas por el docente.
     */
    public function importar(Request $request, EntrevistaImportService $service)
    {
        $request->validate([
            'archivos' => 'nullable|array',
            'archivos.*' => 'nullable|file|mimes:xlsx,xls',
            'archivo' => 'nullable|file|mimes:xlsx,xls',
            'ano_postula' => 'required|integer',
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
            return back()->with('error', 'Debe seleccionar al menos un archivo Excel de entrevista para subir.');
        }

        $docenteId = auth()->id();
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

        if ($procesados > 0 && empty($errores)) {
            return redirect()->route('docente.admision.index', ['ano_postula' => $anoPostula])
                ->with('success', "Se subieron e importaron exitosamente {$procesados} ficha(s) de entrevista.");
        } elseif ($procesados > 0 && !empty($errores)) {
            return redirect()->route('docente.admision.index', ['ano_postula' => $anoPostula])
                ->with('warning', "Se procesaron {$procesados} ficha(s), pero hubo observaciones en: " . implode(' | ', $errores));
        } else {
            return back()->with('error', 'No se pudo subir ningún archivo: ' . implode(' | ', $errores));
        }
    }

    /**
     * Muestra el detalle de una entrevista realizada por el docente.
     */
    public function show(EntrevistaAdmision $entrevista)
    {
        if ($entrevista->docente_entrevistador_id !== auth()->id()) {
            abort(403, 'No tiene autorización para visualizar esta ficha de entrevista.');
        }

        $entrevista->load([
            'seccionAsignada.grado',
            'seccionAsignada.seccion',
        ]);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json($entrevista);
        }

        return redirect()->route('docente.admision.edit', $entrevista);
    }

    /**
     * Búsqueda en vivo de estudiantes existentes (para autocompletar paso de grado o hermanos).
     */
    public function buscarEstudiantes(Request $request, EntrevistaImportService $service)
    {
        $resultados = $service->buscarEstudiantes($request->get('q', ''));
        return response()->json($resultados);
    }

    /**
     * Muestra el formulario para crear una entrevista en línea como docente.
     */
    public function create(Request $request)
    {
        $anoActual = \App\Models\AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');
        $nivel = $request->get('nivel', 'primaria');
        $gradosPrimaria = \App\Models\Grado::where('nivel', 'primaria')->orderBy('orden')->get();
        $gradosSecundaria = \App\Models\Grado::where('nivel', 'secundaria')->orderBy('orden')->get();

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

        $routeStore = route('docente.admision.guardar-en-linea');
        $routeCerrar = route('docente.admision.cerrar', ['entrevista' => '__ID__']);
        $routeEdit = route('docente.admision.edit', ['entrevista' => '__ID__']);
        $routeBack = route('docente.admision.index');
        $routeBuscarEstudiantes = route('docente.admision.buscar-estudiantes');
        $esAdmin = false;

        return view('admin.admision.form', compact(
            'entrevista', 'anoActual', 'nivel', 'gradosPrimaria', 'gradosSecundaria',
            'routeStore', 'routeCerrar', 'routeEdit', 'routeBack', 'routeBuscarEstudiantes', 'esAdmin'
        ));
    }

    /**
     * Muestra el formulario para editar o continuar una entrevista en línea.
     */
    public function edit(EntrevistaAdmision $entrevista)
    {
        if ($entrevista->docente_entrevistador_id !== auth()->id()) {
            abort(403, 'No tiene autorización para editar esta ficha de entrevista.');
        }

        $entrevista->load('docenteEntrevistador');
        $anoActual = \App\Models\AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');
        $nivel = $entrevista->nivel;
        $gradosPrimaria = \App\Models\Grado::where('nivel', 'primaria')->orderBy('orden')->get();
        $gradosSecundaria = \App\Models\Grado::where('nivel', 'secundaria')->orderBy('orden')->get();

        $routeStore = route('docente.admision.guardar-en-linea');
        $routeCerrar = route('docente.admision.cerrar', ['entrevista' => $entrevista->id]);
        $routeEdit = route('docente.admision.edit', ['entrevista' => '__ID__']);
        $routeBack = route('docente.admision.index');
        $routeBuscarEstudiantes = route('docente.admision.buscar-estudiantes');
        $esAdmin = false;

        return view('admin.admision.form', compact(
            'entrevista', 'anoActual', 'nivel', 'gradosPrimaria', 'gradosSecundaria',
            'routeStore', 'routeCerrar', 'routeEdit', 'routeBack', 'routeBuscarEstudiantes', 'esAdmin'
        ));
    }

    /**
     * Guarda el progreso (borrador / autoguardado) o registro final sin borrador previo de la entrevista en línea.
     */
    public function guardarEnLinea(Request $request, EntrevistaImportService $service)
    {
        $docenteId = auth()->id();
        $entrevistaId = $request->entrevista_id ? (int) $request->entrevista_id : null;
        $estadoSolicitado = $request->input('estado_entrevista') === 'completada' ? 'completada' : 'en_progreso';

        if ($entrevistaId) {
            $existente = EntrevistaAdmision::findOrFail($entrevistaId);
            if ($existente->docente_entrevistador_id !== $docenteId) {
                abort(403, 'No tiene permiso para modificar esta ficha.');
            }
            if ($existente->estaCompletada()) {
                $estadoSolicitado = 'completada';
            }
        }

        try {
            $entrevista = $service->guardarEntrevistaEnLinea($request->all(), $docenteId, $entrevistaId, $estadoSolicitado);

            session(['filtro_ano_postula_docente' => (string) $entrevista->ano_lectivo_postula]);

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
                $payload['redirect'] = route('docente.admision.index', ['ano_postula' => $entrevista->ano_lectivo_postula]);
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
        $docenteId = auth()->id();
        if ($entrevista->docente_entrevistador_id !== $docenteId) {
            abort(403, 'No tiene permiso para cerrar esta ficha.');
        }

        try {
            $entrevista = $service->guardarEntrevistaEnLinea($request->all(), $docenteId, $entrevista->id, 'completada');

            session(['filtro_ano_postula_docente' => (string) $entrevista->ano_lectivo_postula]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'redirect' => route('docente.admision.index', ['ano_postula' => $entrevista->ano_lectivo_postula]),
                    'mensaje' => "¡Entrevista de {$entrevista->nombre_completo_estudiante} registrada y cerrada exitosamente!",
                ]);
            }

            return redirect()->route('docente.admision.index', ['ano_postula' => $entrevista->ano_lectivo_postula])
                ->with('success', "¡Entrevista de {$entrevista->nombre_completo_estudiante} registrada y cerrada exitosamente!");
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'mensaje' => $e->getMessage()], 422);
            }
            return back()->with('error', 'Error al cerrar entrevista: ' . $e->getMessage());
        }
    }
}

