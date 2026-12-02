<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grado;
use App\Models\Seccion;
use App\Models\GradoSeccion;
use App\Models\AnoLectivo;
use App\Models\AsignacionDocente;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\PersonalApoyo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GradoSeccionController extends Controller
{
    protected $gradoSeccionService;

    public function __construct(\App\Services\GradoSeccionService $gradoSeccionService)
    {
        $this->gradoSeccionService = $gradoSeccionService;
    }

    public function index(Request $request)
    {
        $anoActivo = AnoLectivo::where('activo', true)->first();
        $nivelPermitido = auth()->user()?->nivelPermitidoDirectivo();
        
        $gradoSecciones = collect();
        if ($anoActivo) {
            $query = GradoSeccion::with(['grado', 'seccion', 'tutor', 'cotutor', 'cotutorPersonal'])
                ->withCount('matriculas')
                ->where('ano_lectivo_id', $anoActivo->id);

            if ($nivelPermitido) {
                $query->whereHas('grado', function ($q) use ($nivelPermitido) {
                    $q->where('nivel', $nivelPermitido);
                });
            } elseif ($request->filled('nivel')) {
                $query->whereHas('grado', function ($q) use ($request) {
                    $q->where('nivel', $request->nivel);
                });
            }

            if ($request->filled('grado_id')) {
                $query->where('grado_id', $request->grado_id);
            }

            if ($request->filled('seccion_id')) {
                $query->where('seccion_id', $request->seccion_id);
            }

            $gradoSecciones = $query
                ->join('secciones', 'grado_secciones.seccion_id', '=', 'secciones.id')
                ->join('grados as g_ord', 'grado_secciones.grado_id', '=', 'g_ord.id')
                ->orderBy('g_ord.orden')
                ->orderBy('secciones.nombre')
                ->select('grado_secciones.*')
                ->get();
        }

        $gradosQuery = Grado::orderBy('orden');
        if ($nivelPermitido) {
            $gradosQuery->where('nivel', $nivelPermitido);
        }
        $grados = $gradosQuery->get();
        $secciones = Seccion::orderBy('nombre')->get();
        $docentesQuery = Docente::where('activo', true)->orderBy('apellido_paterno');
        if ($nivelPermitido) {
            $docentesQuery->where('nivel', $nivelPermitido);
        }
        $docentes = $docentesQuery->get();

        $cotutoresPersonal = PersonalApoyo::activos()
            ->elegiblesCotutor()
            ->orderBy('apellido_paterno')
            ->orderBy('nombres')
            ->get();

        $assignedTutors = [];
        if ($anoActivo) {
            $assignedTutors = GradoSeccion::where('ano_lectivo_id', $anoActivo->id)
                ->whereNotNull('tutor_id')
                ->pluck('tutor_id', 'id')->toArray();
        }

        $gradoSeccionesAgrupadas = $gradoSecciones->groupBy('grado_id');

        return view('admin.grado-secciones.index', compact('gradoSecciones', 'gradoSeccionesAgrupadas', 'anoActivo', 'grados', 'secciones', 'docentes', 'cotutoresPersonal', 'assignedTutors'));
    }

    public function create()
    {
        $grados = Grado::orderBy('orden')->get();
        $secciones = Seccion::orderBy('nombre')->get();
        $anoActivo = AnoLectivo::where('activo', true)->first();

        return view('admin.grado-secciones.create', compact('grados', 'secciones', 'anoActivo'));
    }

    public function store(Request $request)
    {
        $anoActivo = AnoLectivo::where('activo', true)->first();
        if (!$anoActivo) {
            return back()->with('error', 'No hay un año lectivo activo.');
        }

        $request->validate([
            'grado_id' => 'required|exists:grados,id',
            'seccion_id' => [
                'required',
                'exists:secciones,id',
                Rule::unique('grado_secciones')->where(function ($query) use ($request, $anoActivo) {
                    return $query->where('grado_id', $request->grado_id)
                                 ->where('ano_lectivo_id', $anoActivo->id);
                }),
            ],
        ], [
            'seccion_id.unique' => 'Esta sección ya está asignada a este grado en el año lectivo actual.',
        ]);

        GradoSeccion::create([
            'grado_id' => $request->grado_id,
            'seccion_id' => $request->seccion_id,
            'ano_lectivo_id' => $anoActivo->id,
            'activo' => true,
        ]);

        return redirect()->route('admin.grado-secciones.index')
                         ->with('success', 'Sección asignada al grado exitosamente.');
    }

    public function destroy(GradoSeccion $gradoSeccion)
    {
        $gradoSeccion->delete();
        return redirect()->route('admin.grado-secciones.index')
                         ->with('success', 'Sección eliminada correctamente.');
    }

    /**
     * Devuelve en JSON el tutor y co-tutor actuales de una sección (para el modal AJAX).
     */
    public function getTutores(GradoSeccion $gradoSeccion)
    {
        $gradoSeccion->load(['grado', 'tutor', 'cotutor', 'cotutorPersonal']);

        $nivelPermitido = auth()->user()?->nivelPermitidoDirectivo();
        if ($nivelPermitido && $gradoSeccion->grado?->nivel !== $nivelPermitido) {
            abort(403, 'No tiene acceso a la información de este nivel.');
        }

        $cotutorEfectivo = $gradoSeccion->cotutor_efectivo;
        $cotutorValue = null;
        if ($gradoSeccion->cotutor_personal_id) {
            $cotutorValue = 'personal:' . $gradoSeccion->cotutor_personal_id;
        } elseif ($gradoSeccion->cotutor_id) {
            $cotutorValue = 'docente:' . $gradoSeccion->cotutor_id;
        }

        return response()->json([
            'tutor_id'       => $gradoSeccion->tutor_id,
            'cotutor_id'     => $cotutorValue,
            'tutor_nombre'   => $gradoSeccion->tutor
                ? $gradoSeccion->tutor->apellido_paterno . ' ' . $gradoSeccion->tutor->apellido_materno . ', ' . $gradoSeccion->tutor->nombres
                : null,
            'cotutor_nombre' => $cotutorEfectivo
                ? $cotutorEfectivo->apellido_paterno . ' ' . $cotutorEfectivo->apellido_materno . ', ' . $cotutorEfectivo->nombres
                  . ($cotutorEfectivo instanceof PersonalApoyo ? " ({$cotutorEfectivo->cargo})" : '')
                : null,
        ]);
    }

    public function updateTutores(Request $request, GradoSeccion $gradoSeccion)
    {
        $request->validate([
            'tutor_id' => ['nullable', Rule::exists('docentes', 'id')->where('activo', true)],
        ], [
            'tutor_id.exists' => 'El docente seleccionado como tutor está retirado o no existe.',
        ]);

        $gradoSeccion->load('grado');

        $nuevoTutorId = $request->tutor_id ? (int) $request->tutor_id : null;
        $nuevoCotutorId = null;
        $nuevoCotutorPersonalId = null;

        $rawCotutor = $request->input('cotutor_id');
        if ($rawCotutor !== null && $rawCotutor !== '') {
            $rawCotutor = (string) $rawCotutor;

            if (str_starts_with($rawCotutor, 'personal:')) {
                $personalId = (int) substr($rawCotutor, 9);
                $personal = $personalId > 0 ? PersonalApoyo::find($personalId) : null;

                if (!$personal || !$personal->puedeSerCotutor()) {
                    throw ValidationException::withMessages([
                        'cotutor_id' => 'El personal seleccionado no está activo o su cargo no permite ser co-tutor (solo CIST o Psicólogo(a)).',
                    ]);
                }

                $nuevoCotutorPersonalId = $personalId;
            } else {
                $docenteIdStr = str_starts_with($rawCotutor, 'docente:')
                    ? substr($rawCotutor, 8)
                    : $rawCotutor;

                if (!ctype_digit($docenteIdStr)) {
                    throw ValidationException::withMessages([
                        'cotutor_id' => 'El co-tutor seleccionado no es válido.',
                    ]);
                }

                $docenteId = (int) $docenteIdStr;
                if ($nuevoTutorId && $docenteId === $nuevoTutorId) {
                    throw ValidationException::withMessages([
                        'cotutor_id' => 'El Co-tutor debe ser distinto al Tutor principal.',
                    ]);
                }

                $existeDocente = Docente::where('id', $docenteId)->where('activo', true)->exists();
                if (!$existeDocente) {
                    throw ValidationException::withMessages([
                        'cotutor_id' => 'El docente seleccionado como co-tutor está retirado o no existe.',
                    ]);
                }

                $nuevoCotutorId = $docenteId;
            }
        }

        try {
            $resultado = $this->gradoSeccionService->asignarTutoresYCursos(
                $gradoSeccion,
                $nuevoTutorId,
                $nuevoCotutorId,
                $nuevoCotutorPersonalId
            );
            return redirect()->route('admin.grado-secciones.index')->with('success', $resultado['mensaje']);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function detalle(GradoSeccion $gradoSeccion)
    {
        $nivelPermitido = auth()->user()?->nivelPermitidoDirectivo();
        if ($nivelPermitido && $gradoSeccion->grado->nivel !== $nivelPermitido) {
            abort(403, 'No tiene acceso a la información de este nivel.');
        }

        $gradoSeccion->load([
            'grado',
            'seccion',
            'tutor',
            'cotutor',
            'cotutorPersonal',
            'matriculas.estudiante',
            'asignacionesDocente.docente',
            'asignacionesDocente.curso',
        ]);

        $nivel = $gradoSeccion->grado->nivel;

        // Estudiantes activos
        $estudiantes = $gradoSeccion->matriculas
            ->where('estado', '!=', 'retirado')
            ->map(fn($m) => [
                'id'               => $m->estudiante->id,
                'dni'              => $m->estudiante->dni,
                'codigo_estudiante' => $m->estudiante->codigo_estudiante,
                'apellidos'        => $m->estudiante->apellido_paterno . ' ' . $m->estudiante->apellido_materno,
                'nombres'          => $m->estudiante->nombres,
                'fecha_nacimiento'  => $m->estudiante->fecha_nacimiento
                    ? $m->estudiante->fecha_nacimiento->format('d/m/Y')
                    : '',
            ])
            ->sortBy('apellidos')
            ->values();

        // Todos los cursos del nivel (incluye 'ambos')
        $cursos = Curso::where('activo', true)
            ->soloCursos()
            ->where(function ($q) use ($nivel) {
                $q->where('nivel', $nivel)->orWhere('nivel', 'ambos');
            })
            ->orderBy('nombre')
            ->get();

        // Asignaciones actuales indexadas por curso_id
        $asignacionesPorCurso = $gradoSeccion->asignacionesDocente
            ->whereNotNull('curso_id')
            ->keyBy('curso_id');

        // Docentes que enseñan cursos de este nivel (especialistas con ese curso, y polidocentes del mismo nivel)
        $docentesDelNivel = Docente::with('cursos')
            ->where('nivel', $nivel)
            ->where('activo', true)
            ->orderBy('apellido_paterno')
            ->get();

        $esPolidocencia = $gradoSeccion->grado->nivel === 'primaria' && in_array($gradoSeccion->grado->orden, [1, 2, 3, 4]);

        // Construir lista de cursos con su docente actual y los docentes disponibles
        $cursosConDocentes = $cursos->map(function ($curso) use ($asignacionesPorCurso, $docentesDelNivel, $gradoSeccion, $esPolidocencia) {
            $asignacion = $asignacionesPorCurso->get($curso->id);

            $isTutoria = stripos($curso->nombre, 'tutoría') !== false || stripos($curso->nombre, 'tutoria') !== false;

            if ($isTutoria) {
                $tutoresOcupados = \App\Models\GradoSeccion::where('ano_lectivo_id', $gradoSeccion->ano_lectivo_id)
                    ->whereNotNull('tutor_id')
                    ->where('id', '!=', $gradoSeccion->id)
                    ->pluck('tutor_id')
                    ->toArray();

                $disponibles = $docentesDelNivel->filter(function ($d) use ($tutoresOcupados, $asignacion) {
                    if ($asignacion && $asignacion->docente_id == $d->id) return true;
                    if (in_array($d->id, $tutoresOcupados)) return false;
                    return true;
                });
            } else {
                $disponibles = $docentesDelNivel->filter(function ($d) use ($curso) {
                    if ($d->tipo === 'polidocente') return true;
                    return $d->cursos->contains('id', $curso->id);
                });
            }

            $docenteAsignado = null;
            if ($asignacion && $asignacion->docente) {
                $docenteAsignado = $asignacion->docente;
            } elseif ($esPolidocencia && $gradoSeccion->tutor) {
                $isEducacionFisica = stripos($curso->nombre, 'educación física') !== false || stripos($curso->nombre, 'educacion fisica') !== false;
                if (!$isEducacionFisica) {
                    $docenteAsignado = $gradoSeccion->tutor;
                }
            }

            $disponibles = $disponibles->map(fn($d) => [
                'id'     => $d->id,
                'nombre' => $d->apellido_paterno . ' ' . $d->apellido_materno . ', ' . $d->nombres,
            ]);

            if ($docenteAsignado) {
                if (! $disponibles->contains('id', $docenteAsignado->id)) {
                    $disponibles->push([
                        'id'     => $docenteAsignado->id,
                        'nombre' => $docenteAsignado->apellido_paterno . ' ' . $docenteAsignado->apellido_materno . ', ' . $docenteAsignado->nombres,
                    ]);
                }
            }

            $disponibles = $disponibles->values();

            return [
                'curso_id'    => $curso->id,
                'curso_nombre'=> $curso->nombre,
                'docente_id'  => $docenteAsignado ? $docenteAsignado->id : null,
                'docente_nombre' => $docenteAsignado ? ($docenteAsignado->apellido_paterno . ' ' . $docenteAsignado->apellido_materno . ', ' . $docenteAsignado->nombres) : null,
                'disponibles' => $disponibles,
            ];
        })->values();

        // Vista resumida de docentes (compatible con vista anterior)
        $docentes = $gradoSeccion->asignacionesDocente
            ->map(fn($a, $i) => [
                'idx'    => $i,
                'id'     => $a->docente->id . '-' . ($a->curso_id ?? 0),
                'nombre' => $a->docente->apellido_paterno . ' ' . $a->docente->apellido_materno . ', ' . $a->docente->nombres,
                'curso'  => $a->curso ? $a->curso->nombre : 'Todas las áreas',
            ])
            ->sortBy('curso')
            ->values();

        $tutorData = $gradoSeccion->tutor ? [
            'id'              => $gradoSeccion->tutor->id,
            'dni'             => $gradoSeccion->tutor->dni ?? null,
            'nombre_completo' => $gradoSeccion->tutor->apellido_paterno . ' ' . $gradoSeccion->tutor->apellido_materno . ', ' . $gradoSeccion->tutor->nombres,
        ] : null;

        $cotutorEfectivo = $gradoSeccion->cotutor_efectivo;
        $cotutorData = $cotutorEfectivo ? [
            'id'              => $cotutorEfectivo->id,
            'dni'             => $cotutorEfectivo->dni ?? null,
            'cargo'           => $cotutorEfectivo instanceof PersonalApoyo ? $cotutorEfectivo->cargo : null,
            'nombre_completo' => $cotutorEfectivo->apellido_paterno . ' ' . $cotutorEfectivo->apellido_materno . ', ' . $cotutorEfectivo->nombres,
        ] : null;

        $anoLectivoModel = AnoLectivo::find($gradoSeccion->ano_lectivo_id);

        return response()->json([
            'seccion_nombre'      => $gradoSeccion->grado->nombre . ' - Sección ' . $gradoSeccion->seccion->nombre,
            'grado_seccion_id'    => $gradoSeccion->id,
            'ano_lectivo_id'      => $gradoSeccion->ano_lectivo_id,
            'anio'                => $anoLectivoModel ? $anoLectivoModel->anio : '',
            'nivel'               => $gradoSeccion->grado->nivel,
            'tutor'               => $tutorData,
            'cotutor'             => $cotutorData,
            'estudiantes'         => $estudiantes,
            'docentes'            => $docentes,
            'cursos_con_docentes' => $cursosConDocentes,
        ]);
    }

    /**
     * Guarda las asignaciones de docentes por curso para una sección.
     * Recibe: { asignaciones: [ { curso_id, docente_id|null }, ... ] }
     */
    public function updateDocentes(Request $request, GradoSeccion $gradoSeccion)
    {
        $request->validate([
            'asignaciones'              => 'required|array',
            'asignaciones.*.curso_id'   => 'required|exists:cursos,id',
            'asignaciones.*.docente_id' => 'nullable|exists:docentes,id',
        ]);

        $gradoSeccion->load('grado');
        $anoLectivoId = $gradoSeccion->ano_lectivo_id;

        // Pre-validación de docentes y unicidad de tutoría antes de persistir
        foreach ($request->asignaciones as $item) {
            $cursoId   = $item['curso_id'];
            $docenteId = $item['docente_id'] ?? null;
            if (!$docenteId) continue;

            $docenteModel = \App\Models\Docente::find($docenteId);
            if (!$docenteModel || !$docenteModel->activo) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede asignar un docente que se encuentra en estado retirado.'
                ], 422);
            }

            $cursoObj = \App\Models\Curso::find($cursoId);
            $isTutoria = $cursoObj && (stripos($cursoObj->nombre, 'tutoría') !== false || stripos($cursoObj->nombre, 'tutoria') !== false);

            if ($isTutoria) {
                if ($gradoSeccion->grado && $docenteModel->nivel !== $gradoSeccion->grado->nivel) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El docente tutor debe pertenecer al mismo nivel educativo que la sección.'
                    ], 422);
                }

                $yaEsTutorEnOtra = GradoSeccion::where('ano_lectivo_id', $anoLectivoId)
                    ->where('tutor_id', $docenteId)
                    ->where('id', '!=', $gradoSeccion->id)
                    ->exists();

                if ($yaEsTutorEnOtra) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El docente seleccionado ya está asignado como tutor en otra sección.'
                    ], 422);
                }
            }
        }

        foreach ($request->asignaciones as $item) {
            $cursoId   = $item['curso_id'];
            $docenteId = $item['docente_id'] ?? null;

            // Eliminar asignación anterior para este curso en esta sección
            AsignacionDocente::where('grado_seccion_id', $gradoSeccion->id)
                ->where('curso_id', $cursoId)
                ->where('ano_lectivo_id', $anoLectivoId)
                ->delete();

            $cursoObj = \App\Models\Curso::find($cursoId);
            $isTutoria = $cursoObj && (stripos($cursoObj->nombre, 'tutoría') !== false || stripos($cursoObj->nombre, 'tutoria') !== false);
            
            if ($isTutoria) {
                // Actualizar directamente al tutor de la sección para mantener sincronía con el modal de Tutores
                $gradoSeccion->update(['tutor_id' => $docenteId]);
            }

            // Crear nueva si hay docente seleccionado
            if ($docenteId) {
                $docenteModel = \App\Models\Docente::find($docenteId);
                $skipCrear = false;
                
                // Si es polidocencia, el tutor ya tiene los cursos (excepto Educación Física y Tutoría, que requieren manejo explícito)
                $esPolidocencia = $gradoSeccion->grado->nivel === 'primaria' && in_array($gradoSeccion->grado->orden, [1, 2, 3, 4]);
                $isEducacionFisica = $cursoObj && (stripos($cursoObj->nombre, 'educación física') !== false || stripos($cursoObj->nombre, 'educacion fisica') !== false);
                
                if ($esPolidocencia && !$isEducacionFisica && !$isTutoria && $docenteId == $gradoSeccion->tutor_id) {
                    $skipCrear = true;
                }

                if (!$skipCrear) {
                    AsignacionDocente::create([
                        'docente_id'       => $docenteId,
                        'grado_seccion_id' => $gradoSeccion->id,
                        'curso_id'         => $cursoId,
                        'ano_lectivo_id'   => $anoLectivoId,
                        'activo'           => true,
                    ]);

                    // Agregar el curso a docente_cursos si no lo tiene
                    if ($docenteModel) {
                        $docenteModel->cursos()->syncWithoutDetaching([$cursoId]);
                    }
                }
            }
        }

        return response()->json(['success' => true, 'message' => 'Docentes asignados correctamente.']);
    }

    public function exportar(GradoSeccion $gradoSeccion)
    {
        $gradoSeccion->load([
            'grado',
            'seccion',
            'tutor',
            'cotutor',
            'cotutorPersonal',
            'matriculas.estudiante',
        ]);

        $estudiantes = $gradoSeccion->matriculas
            ->where('estado', '!=', 'retirado')
            ->map(fn($m) => [
                'dni'              => $m->estudiante->dni,
                'codigo_estudiante' => $m->estudiante->codigo_estudiante,
                'apellidos'        => $m->estudiante->apellido_paterno . ' ' . $m->estudiante->apellido_materno,
                'nombres'          => $m->estudiante->nombres,
                'fecha_nacimiento'  => $m->estudiante->fecha_nacimiento
                    ? $m->estudiante->fecha_nacimiento->format('d/m/Y')
                    : '',
            ])
            ->sortBy('apellidos')
            ->values()
            ->toArray();

        $anoLectivoModel = \App\Models\AnoLectivo::find($gradoSeccion->ano_lectivo_id);
        $anio = $anoLectivoModel ? $anoLectivoModel->anio : '';

        $seccionNombre = ($gradoSeccion->grado->nombre ?? '') . ' - ' . ($gradoSeccion->seccion->nombre ?? '');
        $filename = 'Alumnos_' . str_replace([' ', '/', '\\'], '_', $seccionNombre) . '.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\SeccionAlumnosExport(
                $seccionNombre,
                $gradoSeccion->tutor,
                $gradoSeccion->cotutor_efectivo,
                $estudiantes,
                $anio
            ),
            $filename
        );
    }
}

