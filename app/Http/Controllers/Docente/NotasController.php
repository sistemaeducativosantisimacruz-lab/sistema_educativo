<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GradoSeccion;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\AnoLectivo;
use App\Models\NotaBimestral;
use App\Models\Bimestre;
use App\Models\Curso;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotasController extends Controller
{
    public function estudiantes(Request $request, $grado_seccion_id)
    {
        $docente = Auth::user()->docente;
        $anoActivo = AnoLectivo::where('activo', true)->first();

        if (!$anoActivo) {
            return redirect()->route('docente.dashboard')->with('error', 'No hay año lectivo activo.');
        }

        $gradoSeccion = GradoSeccion::with('grado', 'seccion')->findOrFail($grado_seccion_id);

        $this->authorize('view', $gradoSeccion);

        // Get students enrolled in this section for the active year
        $query = Matricula::with('estudiante')
            ->where('grado_seccion_id', $gradoSeccion->id)
            ->where('ano_lectivo_id', $anoActivo->id);

        if ($request->filled('search')) {
            $search = $request->search;
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->whereHas('estudiante', function($q) use ($search, $likeOp) {
                $q->where(function ($sub) use ($search, $likeOp) {
                    $sub->where('nombres', $likeOp, "%{$search}%")
                        ->orWhere('apellido_paterno', $likeOp, "%{$search}%")
                        ->orWhere('apellido_materno', $likeOp, "%{$search}%")
                        ->orWhere('dni', $likeOp, "%{$search}%");
                });
            });
        }

        $matriculas = $query->get()
            ->filter(fn($m) => $m->estudiante !== null)
            ->sortBy(function($m) {
                return ($m->estudiante->apellido_paterno ?? '') . ' ' . ($m->estudiante->apellido_materno ?? '') . ' ' . ($m->estudiante->nombres ?? '');
            });

        return view('docente.seccion_estudiantes', compact('gradoSeccion', 'matriculas', 'anoActivo'));
    }

    public function verNotas(Request $request, $grado_seccion_id, $estudiante_id)
    {
        $user = Auth::user();
        $docente = $user->docente;
        $personalApoyo = $user->personalApoyo;
        $anoActivo = AnoLectivo::where('activo', true)->first();

        if (!$anoActivo) {
            return redirect()->route('docente.dashboard')->with('error', 'No hay año lectivo activo.');
        }

        $gradoSeccion = GradoSeccion::with('grado', 'seccion')->findOrFail($grado_seccion_id);
        $estudiante = Estudiante::findOrFail($estudiante_id);

        $this->authorize('view', $gradoSeccion);

        $esTutor = $docente && $gradoSeccion->tutor_id === $docente->id;
        $esCotutor = ($docente && $gradoSeccion->cotutor_id === $docente->id)
            || ($personalApoyo && $gradoSeccion->cotutor_personal_id === $personalApoyo->id);

        // Determine which courses the teacher is assigned to for this specific section
        $cursosAsignadosIds = collect();
        if (!$esTutor && !$esCotutor && $docente) {
            $cursosAsignadosIds = $docente->asignaciones()
                ->where('ano_lectivo_id', $anoActivo->id)
                ->where('grado_seccion_id', $gradoSeccion->id)
                ->pluck('curso_id')
                ->filter();
        }
            
        // Tutor, co-tutor or polidocente with general assignment view all section courses
        if ($esTutor || $esCotutor || ($docente && $docente->esPolidocente() && $cursosAsignadosIds->isEmpty()) || $cursosAsignadosIds->isEmpty()) {
            $cursos = Curso::where('activo', true)
                           ->where(function($q) use ($gradoSeccion) {
                               $q->where('nivel', $gradoSeccion->grado->nivel)
                                 ->orWhere('nivel', 'ambos');
                           })
                           ->with(['competencias' => function($q) {
                               $q->orderBy('orden');
                           }])->get();
        } else {
            $cursos = Curso::where('activo', true)
                           ->whereIn('id', $cursosAsignadosIds)
                           ->with(['competencias' => function($q) {
                               $q->orderBy('orden');
                           }])->get();
        }

        $bimestres = Bimestre::where('ano_lectivo_id', $anoActivo->id)->orderBy('numero')->get();

        $academicService = app(\App\Services\AcademicService::class);
        $notas = $academicService->getNotasAgrupadas($estudiante->id, $bimestres->pluck('id'));

        return view('docente.notas_estudiante', compact('gradoSeccion', 'estudiante', 'cursos', 'bimestres', 'notas', 'anoActivo'));
    }
}
