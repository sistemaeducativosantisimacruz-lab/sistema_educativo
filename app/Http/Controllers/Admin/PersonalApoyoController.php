<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradoSeccion;
use App\Models\PersonalApoyo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PersonalApoyoController extends Controller
{
    public function store(Request $request)
    {
        $validated = $this->validateData($request);
        $validated['activo'] = true;

        PersonalApoyo::create($validated);

        return redirect()->route('admin.docentes.index', ['tab' => 'personal'])
            ->with('success', 'Personal registrado correctamente.');
    }

    public function update(Request $request, PersonalApoyo $personalApoyo)
    {
        $validated = $this->validateData($request, $personalApoyo);

        DB::transaction(function () use ($personalApoyo, $validated) {
            $personalApoyo->update($validated);

            // Si cambia a un cargo que no puede ser co-tutor, desvincularlo de secciones
            if (!in_array($personalApoyo->cargo, PersonalApoyo::CARGOS_COTUTOR, true)) {
                GradoSeccion::where('cotutor_personal_id', $personalApoyo->id)
                    ->update(['cotutor_personal_id' => null]);
            }
        });

        return redirect()->route('admin.docentes.index', ['tab' => 'personal'])
            ->with('success', 'Datos del personal actualizados correctamente.');
    }

    public function retirar(PersonalApoyo $personalApoyo)
    {
        if (!$personalApoyo->activo) {
            return redirect()->route('admin.docentes.index', ['tab' => 'personal'])
                ->with('info', 'El registro ya se encuentra retirado.');
        }

        DB::transaction(function () use ($personalApoyo) {
            $personalApoyo->update(['activo' => false]);

            GradoSeccion::where('cotutor_personal_id', $personalApoyo->id)
                ->update(['cotutor_personal_id' => null]);
        });

        return redirect()->route('admin.docentes.index', ['tab' => 'personal'])
            ->with('success', "Se registró la baja de {$personalApoyo->nombre_completo}.");
    }

    public function reincorporar(PersonalApoyo $personalApoyo)
    {
        $personalApoyo->update(['activo' => true]);

        return redirect()->route('admin.docentes.index', ['tab' => 'personal'])
            ->with('success', "{$personalApoyo->nombre_completo} ha sido reincorporado(a) como activo.");
    }

    public function destroy(PersonalApoyo $personalApoyo)
    {
        DB::transaction(function () use ($personalApoyo) {
            GradoSeccion::where('cotutor_personal_id', $personalApoyo->id)
                ->update(['cotutor_personal_id' => null]);

            $personalApoyo->delete();
        });

        return redirect()->route('admin.docentes.index', ['tab' => 'personal'])
            ->with('success', 'Personal eliminado permanentemente.');
    }

    protected function validateData(Request $request, ?PersonalApoyo $personalApoyo = null): array
    {
        $dniUnique = Rule::unique('personal_apoyo', 'dni');
        if ($personalApoyo) {
            $dniUnique->ignore($personalApoyo->id);
        }

        return $request->validate([
            'cargo'            => ['required', 'string', Rule::in(array_keys(PersonalApoyo::CARGOS))],
            'dni'              => ['required', 'string', 'size:8', $dniUnique],
            'nombres'          => ['required', 'string', 'max:255'],
            'apellido_paterno' => ['required', 'string', 'max:255'],
            'apellido_materno' => ['required', 'string', 'max:255'],
            'celular'          => ['required', 'string', 'max:20'],
            'email'            => ['nullable', 'email', 'max:255'],
            'direccion'        => ['nullable', 'string', 'max:255'],
        ], [
            'dni.size'      => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.unique'    => 'Ya existe un integrante del personal registrado con este DNI.',
            'email.email'   => 'El correo electrónico debe tener un formato válido.',
            'cargo.in'      => 'El cargo seleccionado no es válido.',
        ]);
    }
}
