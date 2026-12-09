<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnoLectivo;
use App\Models\Bimestre;
use App\Models\Curso;
use App\Models\EntrevistaAdmision;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Services\AcademicService;
use App\Support\SearchHelper;
use Illuminate\Http\Request;

class HistorialController extends Controller
{
    /**
     * Buscador histórico global de estudiantes, egresados, retirados y matriculados.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $estado = (string) $request->get('estado', '');
        $anoEgreso = $request->get('ano_egreso');
        $anoMatricula = $request->get('ano_matricula');

        $query = Estudiante::with([
            'apoderado',
            'matriculas' => fn ($q) => $q->with([
                'gradoSeccion.grado',
                'gradoSeccion.seccion',
                'anoLectivo',
            ])->orderByDesc('ano_lectivo_id')->orderByDesc('id'),
        ]);

        if ($search !== '') {
            SearchHelper::applyTokenSearch($query, $search, [
                'dni',
                'codigo_estudiante',
                'nombres',
                'apellido_paterno',
                'apellido_materno',
            ]);
        }

        if ($estado === 'egresado') {
            $query->where(function ($q) {
                $q->where('estado', 'egresado')
                    ->orWhereHas('matriculas', fn ($mq) => $mq->where('estado', 'egresado'));
            });
        } elseif ($estado === 'retirado') {
            $query->where('estado', 'retirado');
        } elseif ($estado === 'activo') {
            $query->whereIn('estado', ['activo', 'matriculado']);
        }

        if ($anoEgreso) {
            $query->whereHas('matriculas', function ($mq) use ($anoEgreso) {
                $mq->where('estado', 'egresado')
                    ->whereHas('anoLectivo', fn ($aq) => $aq->where('anio', (int) $anoEgreso));
            });
        }

        if ($anoMatricula) {
            $query->whereHas('matriculas', function ($mq) use ($anoMatricula) {
                $mq->whereHas('anoLectivo', fn ($aq) => $aq->where('anio', (int) $anoMatricula));
            });
        }

        $estudiantes = $query
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->paginate(20)
            ->withQueryString();

        // Conteo de entrevistas por estudiante sin N+1
        $pageItems = $estudiantes->getCollection();
        $estIds = $pageItems->pluck('id')->filter()->values();
        $dnis = $pageItems->pluck('dni')->map(fn ($d) => trim((string) $d))->filter()->values();

        $entrevistasRelacionadas = collect();
        if ($estIds->isNotEmpty() || $dnis->isNotEmpty()) {
            $entrevistasRelacionadas = EntrevistaAdmision::where(function ($q) use ($estIds, $dnis) {
                if ($estIds->isNotEmpty()) {
                    $q->whereIn('estudiante_id', $estIds);
                }
                if ($dnis->isNotEmpty()) {
                    $estIds->isNotEmpty() ? $q->orWhereIn('estudiante_dni', $dnis) : $q->whereIn('estudiante_dni', $dnis);
                }
            })->get(['id', 'estudiante_id', 'estudiante_dni', 'ano_lectivo_postula']);
        }

        foreach ($pageItems as $est) {
            $countEnt = $entrevistasRelacionadas->filter(function ($e) use ($est) {
                return ($e->estudiante_id && (int) $e->estudiante_id === (int) $est->id)
                    || (trim((string) $e->estudiante_dni) === trim((string) $est->dni));
            })->count();
            $est->setAttribute('total_entrevistas', $countEnt);
        }

        $anosLectivos = AnoLectivo::orderByDesc('anio')->get();
        $anosConEgresados = AnoLectivo::whereHas('gradoSecciones.matriculas', fn ($q) => $q->where('estado', 'egresado'))
            ->orderByDesc('anio')
            ->pluck('anio');

        $totalRegistrados = Estudiante::count();
        $totalEgresados = Estudiante::where('estado', 'egresado')->count();
        $totalRetirados = Estudiante::where('estado', 'retirado')->count();
        $totalActivos = Estudiante::whereIn('estado', ['activo', 'matriculado'])->count();

        return view('admin.historial.index', compact(
            'estudiantes',
            'anosLectivos',
            'anosConEgresados',
            'search',
            'estado',
            'anoEgreso',
            'anoMatricula',
            'totalRegistrados',
            'totalEgresados',
            'totalRetirados',
            'totalActivos'
        ));
    }

    /**
     * Ficha histórica completa del estudiante: trayectoria por año, libretas de notas y entrevistas.
     */
    public function show(Request $request, Estudiante $estudiante, AcademicService $academicService)
    {
        $estudiante->load(['apoderado', 'padre', 'madre', 'familiares']);

        $matriculas = Matricula::with([
            'gradoSeccion.grado',
            'gradoSeccion.seccion',
            'anoLectivo',
            'movimientos',
        ])
            ->where('estudiante_id', $estudiante->id)
            ->orderByDesc('ano_lectivo_id')
            ->orderByDesc('id')
            ->get();

        $anoSeleccionadoId = $request->filled('ano_lectivo_id')
            ? (int) $request->get('ano_lectivo_id')
            : ($matriculas->first()?->ano_lectivo_id);

        $matriculaSeleccionada = $matriculas->firstWhere('ano_lectivo_id', $anoSeleccionadoId) ?? $matriculas->first();

        $bimestres = collect();
        $cursos = collect();
        $notasMap = [];

        if ($matriculaSeleccionada) {
            $bimestres = Bimestre::where('ano_lectivo_id', $matriculaSeleccionada->ano_lectivo_id)
                ->orderBy('numero')
                ->get();

            $notasMap = $academicService->getNotasAgrupadas($estudiante->id, $bimestres->pluck('id'));
            $cursosConNotasIds = array_keys($notasMap);

            $nivel = $matriculaSeleccionada->gradoSeccion?->grado?->nivel;
            $cursosQuery = Curso::where(function ($q) use ($cursosConNotasIds) {
                $q->where('activo', true);
                if (!empty($cursosConNotasIds)) {
                    $q->orWhereIn('id', $cursosConNotasIds);
                }
            });

            if ($nivel) {
                $cursosQuery->where(function ($q) use ($nivel) {
                    $q->where('nivel', $nivel)->orWhere('nivel', 'ambos');
                });
            }

            $cursos = $cursosQuery->with(['competencias' => fn ($q) => $q->orderBy('orden')])
                ->orderBy('nombre')
                ->get();

            foreach ($cursos as $curso) {
                $curso->setRelation('competencias', $curso->competencias->unique('nombre')->values());
            }
        }

        $entrevistas = EntrevistaAdmision::with(['docenteEntrevistador', 'seccionAsignada.grado', 'seccionAsignada.seccion'])
            ->where(function ($q) use ($estudiante) {
                $q->where('estudiante_id', $estudiante->id);
                if (!empty($estudiante->dni)) {
                    $q->orWhere('estudiante_dni', $estudiante->dni);
                }
            })
            ->orderByDesc('ano_lectivo_postula')
            ->orderByDesc('id')
            ->get();

        return view('admin.historial.show', compact(
            'estudiante',
            'matriculas',
            'matriculaSeleccionada',
            'bimestres',
            'cursos',
            'notasMap',
            'entrevistas'
        ));
    }
}
