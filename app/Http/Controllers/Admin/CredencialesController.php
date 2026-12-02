<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Directivo;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\PersonalApoyo;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class CredencialesController extends Controller
{
    public function index(Request $request)
    {
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $activeTab = $request->input('tab', session('tab', 'docentes'));
        if (!in_array($activeTab, ['docentes', 'directivos', 'personal', 'estudiantes'], true)) {
            $activeTab = 'docentes';
        }

        // 1. Plana Docente
        $docentesQuery = Docente::with('user')->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombres');
        if ($request->filled('search_docentes')) {
            $s = $request->search_docentes;
            $docentesQuery->where(function ($q) use ($s, $likeOp) {
                $q->where('dni', $likeOp, "%{$s}%")
                  ->orWhere('nombres', $likeOp, "%{$s}%")
                  ->orWhere('apellido_paterno', $likeOp, "%{$s}%")
                  ->orWhere('apellido_materno', $likeOp, "%{$s}%");
            });
        }
        $docentes = $docentesQuery->paginate(15, ['*'], 'page_docentes')->appends(array_merge($request->query(), ['tab' => 'docentes']));

        // 2. Equipo Directivo
        $directivosQuery = Directivo::with('user')->orderByDesc('activo')->orderBy('cargo')->orderBy('apellidos');
        if ($request->filled('search_directivos')) {
            $s = $request->search_directivos;
            $directivosQuery->where(function ($q) use ($s, $likeOp) {
                $q->where('dni', $likeOp, "%{$s}%")
                  ->orWhere('nombres', $likeOp, "%{$s}%")
                  ->orWhere('apellidos', $likeOp, "%{$s}%")
                  ->orWhere('cargo', $likeOp, "%{$s}%");
            });
        }
        $directivos = $directivosQuery->paginate(15, ['*'], 'page_directivos')->appends(array_merge($request->query(), ['tab' => 'directivos']));

        // 3. Otro Personal (Personal de Apoyo)
        $personalQuery = PersonalApoyo::with('user')->orderByDesc('activo')->orderBy('cargo')->orderBy('apellido_paterno');
        if ($request->filled('search_personal')) {
            $s = $request->search_personal;
            $personalQuery->where(function ($q) use ($s, $likeOp) {
                $q->where('dni', $likeOp, "%{$s}%")
                  ->orWhere('nombres', $likeOp, "%{$s}%")
                  ->orWhere('apellido_paterno', $likeOp, "%{$s}%")
                  ->orWhere('apellido_materno', $likeOp, "%{$s}%")
                  ->orWhere('cargo', $likeOp, "%{$s}%");
            });
        }
        $personalApoyo = $personalQuery->paginate(15, ['*'], 'page_personal')->appends(array_merge($request->query(), ['tab' => 'personal']));

        // 4. Estudiantes
        $estudiantesQuery = Estudiante::with('user')->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombres');
        if ($request->filled('search_estudiantes')) {
            $s = $request->search_estudiantes;
            $estudiantesQuery->where(function ($q) use ($s, $likeOp) {
                $q->where('dni', $likeOp, "%{$s}%")
                  ->orWhere('nombres', $likeOp, "%{$s}%")
                  ->orWhere('apellido_paterno', $likeOp, "%{$s}%")
                  ->orWhere('apellido_materno', $likeOp, "%{$s}%")
                  ->orWhere('codigo_estudiante', $likeOp, "%{$s}%");
            });
        }
        $estudiantes = $estudiantesQuery->paginate(15, ['*'], 'page_estudiantes')->appends(array_merge($request->query(), ['tab' => 'estudiantes']));

        $admin = $request->user();
        $adminCorreoValido = $this->usuarioTieneCorreoVerificado($admin);

        return view('admin.credenciales.index', compact(
            'activeTab',
            'docentes',
            'directivos',
            'personalApoyo',
            'estudiantes',
            'admin',
            'adminCorreoValido'
        ));
    }

    public function enviarCodigo(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $admin = $request->user();
        if (!$this->usuarioTieneCorreoVerificado($admin)) {
            return response()->json([
                'error' => 'Tu cuenta de administrador no tiene un correo electrónico válido y verificado. Configúralo y verifícalo en Mi Perfil para recibir el código.',
            ], 403);
        }

        $targetUser = User::with('role')->findOrFail($request->user_id);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->otpCacheKey($admin->id, $targetUser->id), $code, now()->addMinutes(10));

        $rolNombre = ucfirst($targetUser->role?->nombre ?? 'usuario');
        $dniTexto = $targetUser->dni ?: 'Sin DNI';

        Mail::raw(
            "Código de autorización para cambio de contraseña de usuario\n\n"
            . "Usuario afectado: {$targetUser->name} ({$rolNombre} - DNI: {$dniTexto})\n"
            . "Código de verificación: {$code}\n\n"
            . "Este código es válido por 10 minutos. Si no solicitaste esta operación, ignora este mensaje.",
            function ($msg) use ($admin) {
                $msg->to($admin->email)->subject('Código de verificación - Restablecer Contraseña de Usuario');
            }
        );

        return response()->json([
            'message' => "Código enviado correctamente al correo del administrador ({$admin->email}).",
        ]);
    }

    public function updatePassword(Request $request, User $user)
    {
        $tab = $request->input('tab', 'docentes');
        if (!in_array($tab, ['docentes', 'directivos', 'personal', 'estudiantes'], true)) {
            $tab = 'docentes';
        }

        $admin = $request->user();
        if (!$this->usuarioTieneCorreoVerificado($admin)) {
            return redirect()->route('admin.credenciales.index', ['tab' => $tab])
                ->withInput()
                ->withErrors(['codigo' => 'Tu cuenta de administrador no tiene un correo electrónico válido y verificado.'], 'credencialesPassword');
        }

        $validator = Validator::make($request->all(), [
            'codigo'   => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'codigo.required'    => 'Debe ingresar el código de verificación enviado al correo del administrador.',
            'password.required'  => 'Debe ingresar la nueva contraseña.',
            'password.min'       => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.credenciales.index', ['tab' => $tab])
                ->withInput()
                ->withErrors($validator, 'credencialesPassword');
        }

        $cacheKey = $this->otpCacheKey($admin->id, $user->id);
        $cachedCode = Cache::get($cacheKey);

        if (!$cachedCode || $cachedCode !== trim((string) $request->codigo)) {
            return redirect()->route('admin.credenciales.index', ['tab' => $tab])
                ->withInput()
                ->withErrors(['codigo' => 'El código de verificación es incorrecto o ha expirado.'], 'credencialesPassword');
        }

        Cache::forget($cacheKey);

        $user->update([
            'password'             => Hash::make($request->password),
            'must_change_password' => $request->boolean('must_change_password'),
        ]);

        return redirect()->route('admin.credenciales.index', ['tab' => $tab])
            ->with('success', "Contraseña actualizada correctamente para {$user->name} (DNI: " . ($user->dni ?: '—') . ").");
    }

    public static function esCorreoReal(?string $email, ?string $dni = null): bool
    {
        if (empty($email)) {
            return false;
        }

        if ($dni && $email === $dni) {
            return false;
        }

        return str_contains($email, '@')
            && !str_ends_with($email, '@sistema.edu')
            && !str_ends_with($email, '@sistema.edu.pe');
    }

    protected function usuarioTieneCorreoVerificado(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user instanceof MustVerifyEmail
            && $user->hasVerifiedEmail()
            && self::esCorreoReal($user->email, $user->dni);
    }

    protected function otpCacheKey(int $adminId, int $targetUserId): string
    {
        return "admin_reset_otp_{$adminId}_{$targetUserId}";
    }
}
