<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePersonalApoyo
{
    /**
     * Verifica que si el usuario tiene rol personal_apoyo, su registro esté activo.
     * De lo contrario, solo puede acceder a su perfil de usuario.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isPersonalApoyo()) {
            if (!$user->personalApoyoActivo()) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Tu registro de personal se encuentra inactivo o retirado.'
                    ], 403);
                }

                return redirect()->route('profile.edit')
                    ->with('warning', 'Tu registro de personal se encuentra inactivo o retirado. Solo tienes acceso a tu perfil de usuario.');
            }
        }

        return $next($request);
    }
}
