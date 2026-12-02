<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Models\AnoLectivo;
use App\Models\GradoSeccion;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $docente = $user->docente;
        $personalApoyo = $user->personalApoyo;

        return view('docente.dashboard', compact('docente', 'personalApoyo'));
    }

    public function secciones()
    {
        $user = Auth::user();
        $docente = $user->docente;
        $personalApoyo = $user->personalApoyo;
        $anoActivo = AnoLectivo::where('activo', true)->first();

        $seccionesAsignadas = collect();
        if ($anoActivo) {
            if ($docente) {
                $asignaciones = $docente->asignaciones()
                    ->where('ano_lectivo_id', $anoActivo->id)
                    ->with('gradoSeccion.grado', 'gradoSeccion.seccion')
                    ->get();

                $seccionesAsignadas = $asignaciones->pluck('gradoSeccion')->filter()->unique('id');

                $seccionesTutor = GradoSeccion::where('ano_lectivo_id', $anoActivo->id)
                    ->where(function ($q) use ($docente) {
                        $q->where('tutor_id', $docente->id)
                          ->orWhere('cotutor_id', $docente->id);
                    })
                    ->with('grado', 'seccion')
                    ->get();

                $seccionesAsignadas = $seccionesAsignadas->merge($seccionesTutor)->unique('id');
            } elseif ($personalApoyo && $personalApoyo->puedeSerCotutor()) {
                $seccionesAsignadas = GradoSeccion::where('cotutor_personal_id', $personalApoyo->id)
                    ->where('ano_lectivo_id', $anoActivo->id)
                    ->with('grado', 'seccion')
                    ->get();
            }

            // Orden: Tutor primero, luego Co-tutor, luego Docente de curso; después grado y sección
            $seccionesAsignadas = $seccionesAsignadas->sortBy(function ($gs) use ($docente, $personalApoyo) {
                if ($docente && $gs->tutor_id === $docente->id) {
                    $prioridad = 0;
                } elseif (($docente && $gs->cotutor_id === $docente->id) || ($personalApoyo && $gs->cotutor_personal_id === $personalApoyo->id)) {
                    $prioridad = 1;
                } else {
                    $prioridad = 2;
                }
                $ordenStr = sprintf('%04d', $gs->grado->orden ?? 0);
                return $prioridad . '-' . $ordenStr . '-' . ($gs->seccion->nombre ?? '');
            });
        }

        return view('docente.secciones', compact('seccionesAsignadas', 'anoActivo', 'docente', 'personalApoyo'));
    }
}
