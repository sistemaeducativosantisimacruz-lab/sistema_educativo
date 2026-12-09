<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnoLectivo;
use App\Models\Bimestre;
use App\Services\EstudianteService;
use App\Services\GradoSeccionService;
use Illuminate\Http\Request;

class AnoLectivoController extends Controller
{
    public function index()
    {
        $anosLectivos = AnoLectivo::withCount(['gradoSecciones' => fn ($q) => $q->where('activo', true)])
            ->orderBy('anio', 'desc')
            ->get();
        $ultimoAno = $anosLectivos->first();
        $nextAnio = $ultimoAno ? $ultimoAno->anio + 1 : date('Y');
        $haySeccionesOrigen = $anosLectivos->contains(fn ($a) => $a->grado_secciones_count > 0);

        return view('admin.anos-lectivos.index', compact('anosLectivos', 'nextAnio', 'haySeccionesOrigen'));
    }

    public function store(Request $request, GradoSeccionService $gradoSeccionService)
    {
        $request->validate([
            'anio' => 'required|integer|min:2000|unique:anos_lectivos,anio',
        ]);

        $nuevoAno = AnoLectivo::create([
            'anio' => $request->anio,
            'activo' => false,
        ]);

        $creadas = 0;
        if ($request->boolean('replicar_secciones', true)) {
            $creadas = $gradoSeccionService->replicarSeccionesParaNuevoAno($nuevoAno);
        }

        $msg = $creadas > 0
            ? "Año lectivo {$request->anio} registrado correctamente. Se copiaron {$creadas} grados y secciones (sin docentes, tutores ni co-tutores para asignarlos manualmente)."
            : "Año lectivo {$request->anio} registrado correctamente.";

        return redirect()->route('admin.anos-lectivos.index')->with('success', $msg);
    }

    public function activar(Request $request, AnoLectivo $anoLectivo, GradoSeccionService $gradoSeccionService, EstudianteService $estudianteService)
    {
        // 1. Obtener el año activo actual si existe
        $anoActivo = AnoLectivo::where('activo', true)->first();

        if ($anoActivo) {
            // Si intentamos activar el mismo año que ya está activo, no hacemos nada
            if ($anoActivo->id === $anoLectivo->id) {
                return redirect()->route('admin.anos-lectivos.index')->with('info', "El año lectivo {$anoLectivo->anio} ya está activo.");
            }

            // 2. Validar que el año activo actual tenga todos sus 4 bimestres cerrados
            $bimestresCerrados = Bimestre::where('ano_lectivo_id', $anoActivo->id)
                ->where('estado', 'cerrado')
                ->count();

            if ($bimestresCerrados < 4) {
                return redirect()->route('admin.anos-lectivos.index')->with('error', "No se puede activar otro año lectivo. Para habilitar el próximo año lectivo, deben estar cerrados los 4 bimestres del año actual ({$anoActivo->anio}).");
            }
        }

        // Si el año a activar aún no tiene secciones configuradas, replicarlas del año actual/previo sin docentes/tutores
        $creadas = 0;
        if ($anoLectivo->gradoSecciones()->where('activo', true)->count() === 0) {
            $creadas = $gradoSeccionService->replicarSeccionesParaNuevoAno($anoLectivo, $anoActivo);
        }

        // Al pasar a un nuevo año lectivo posterior, los estudiantes de 5to Secundaria del año que cierra pasan a Egresados
        $egresados = 0;
        if ($anoActivo && $anoLectivo->anio > $anoActivo->anio) {
            $egresados = $estudianteService->egresarQuintoSecundaria($anoActivo);
        }

        // 3. Activar el nuevo año y desactivar los otros
        AnoLectivo::where('id', '!=', $anoLectivo->id)->update(['activo' => false]);
        $anoLectivo->update(['activo' => true]);

        $msg = "Año lectivo {$anoLectivo->anio} activado correctamente como periodo activo de trabajo.";
        if ($creadas > 0) {
            $msg .= " Se copiaron {$creadas} grados y secciones del año anterior (sin docentes, tutores ni co-tutores).";
        }
        if ($egresados > 0) {
            $msg .= " Se marcó como egresados a {$egresados} estudiante(s) que culminaron 5to de Secundaria.";
        }

        return redirect()->route('admin.anos-lectivos.index')->with('success', $msg);
    }

    /**
     * Copia los grados y secciones activos del año actual/previo hacia un año lectivo existente,
     * sin copiar docentes, tutores ni co-tutores.
     */
    public function replicarSecciones(AnoLectivo $anoLectivo, GradoSeccionService $gradoSeccionService)
    {
        $creadas = $gradoSeccionService->replicarSeccionesParaNuevoAno($anoLectivo);

        if ($creadas === 0) {
            return redirect()->route('admin.anos-lectivos.index')->with('info', "El año {$anoLectivo->anio} ya cuenta con todas las secciones del año base o no hay secciones origen para copiar.");
        }

        return redirect()->route('admin.anos-lectivos.index')->with('success', "Se copiaron {$creadas} grados y secciones al año {$anoLectivo->anio} (sin docentes, tutores ni co-tutores, listos para asignar manualmente).");
    }
}
