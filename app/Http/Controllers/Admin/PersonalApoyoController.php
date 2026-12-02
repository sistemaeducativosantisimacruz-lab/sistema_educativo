<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradoSeccion;
use App\Models\PersonalApoyo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PersonalApoyoController extends Controller
{
    public function store(Request $request)
    {
        $validated = $this->validateData($request);

        DB::transaction(function () use ($validated) {
            $personalRole = Role::firstOrCreate(
                ['nombre' => 'personal_apoyo']
            );

            $nombreCompleto = mb_strtoupper(
                trim("{$validated['nombres']} {$validated['apellido_paterno']} {$validated['apellido_materno']}"),
                'UTF-8'
            );

            $user = User::create([
                'name'                 => $nombreCompleto,
                'dni'                  => $validated['dni'],
                'email'                => !empty($validated['email']) ? $validated['email'] : null,
                'password'             => Hash::make($validated['dni']),
                'role_id'              => $personalRole->id,
                'must_change_password' => true,
            ]);

            $validated['user_id'] = $user->id;
            $validated['activo'] = true;

            PersonalApoyo::create($validated);
        });

        return redirect()->route('admin.docentes.index', ['tab' => 'personal'])
            ->with('success', 'Personal registrado correctamente con credenciales de acceso (usuario y clave inicial: DNI).');
    }

    public function update(Request $request, PersonalApoyo $personalApoyo)
    {
        $validated = $this->validateData($request, $personalApoyo);

        DB::transaction(function () use ($personalApoyo, $validated) {
            $personalRole = Role::firstOrCreate(
                ['nombre' => 'personal_apoyo']
            );

            $nombreCompleto = mb_strtoupper(
                trim("{$validated['nombres']} {$validated['apellido_paterno']} {$validated['apellido_materno']}"),
                'UTF-8'
            );

            $user = $personalApoyo->user;
            if ($user) {
                $userData = [
                    'name'  => $nombreCompleto,
                    'dni'   => $validated['dni'],
                    'email' => !empty($validated['email']) ? $validated['email'] : $user->email,
                ];
                if ($user->must_change_password) {
                    $userData['password'] = Hash::make($validated['dni']);
                }
                $user->update($userData);
            } else {
                $user = User::create([
                    'name'                 => $nombreCompleto,
                    'dni'                  => $validated['dni'],
                    'email'                => !empty($validated['email']) ? $validated['email'] : null,
                    'password'             => Hash::make($validated['dni']),
                    'role_id'              => $personalRole->id,
                    'must_change_password' => true,
                ]);
                $validated['user_id'] = $user->id;
            }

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

            $user = $personalApoyo->user;
            $personalApoyo->delete();
            if ($user) {
                $user->delete();
            }
        });

        return redirect()->route('admin.docentes.index', ['tab' => 'personal'])
            ->with('success', 'Personal eliminado permanentemente.');
    }

    protected function validateData(Request $request, ?PersonalApoyo $personalApoyo = null): array
    {
        $dniPersonalUnique = Rule::unique('personal_apoyo', 'dni');
        $dniUserUnique = Rule::unique('users', 'dni')->whereNull('deleted_at');
        $emailUserUnique = Rule::unique('users', 'email')->whereNull('deleted_at');

        if ($personalApoyo) {
            $dniPersonalUnique->ignore($personalApoyo->id);
            if ($personalApoyo->user_id) {
                $dniUserUnique->ignore($personalApoyo->user_id);
                $emailUserUnique->ignore($personalApoyo->user_id);
            }
        }

        return $request->validate([
            'cargo'            => ['required', 'string', Rule::in(array_keys(PersonalApoyo::CARGOS))],
            'dni'              => ['required', 'string', 'size:8', $dniPersonalUnique, $dniUserUnique],
            'nombres'          => ['required', 'string', 'max:255'],
            'apellido_paterno' => ['required', 'string', 'max:255'],
            'apellido_materno' => ['required', 'string', 'max:255'],
            'celular'          => ['required', 'string', 'max:20'],
            'email'            => ['nullable', 'email', 'max:255', $emailUserUnique],
            'direccion'        => ['nullable', 'string', 'max:255'],
        ], [
            'dni.size'      => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.unique'    => 'Ya existe un usuario o integrante del personal registrado con este DNI.',
            'email.email'   => 'El correo electrónico debe tener un formato válido.',
            'email.unique'  => 'Ya existe una cuenta registrada con este correo electrónico.',
            'cargo.in'      => 'El cargo seleccionado no es válido.',
        ]);
    }
}
