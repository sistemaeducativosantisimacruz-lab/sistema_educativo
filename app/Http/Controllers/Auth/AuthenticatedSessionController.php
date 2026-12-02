<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $intended = $request->session()->pull('url.intended');
        $dashboardUrl = route('dashboard', absolute: false);

        if ($intended && $this->isValidIntendedUrlForUser($intended, $request->user())) {
            return redirect()->to($intended);
        }

        return redirect()->to($dashboardUrl);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->forget('url.intended');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $recallerCookie = Cookie::forget(Auth::guard('web')->getRecallerName());

        return redirect()
            ->to(route('login', absolute: false))
            ->withCookie($recallerCookie);
    }

    /**
     * Verifica que una URL intended previa pertenezca al rol del usuario recién autenticado
     * y no corresponda a endpoints internos, de cierre de sesión o de otro rol.
     */
    private function isValidIntendedUrlForUser(string $intended, $user): bool
    {
        $path = parse_url($intended, PHP_URL_PATH) ?: '/';

        if (str_contains($path, '/logout') || str_contains($path, '/login')) {
            return false;
        }

        $role = $user?->role?->nombre;

        if (str_starts_with($path, '/admin')) {
            return in_array($role, ['admin', 'directivo'], true);
        }
        if (str_starts_with($path, '/docente')) {
            return $role === 'docente';
        }
        if (str_starts_with($path, '/estudiante')) {
            return $role === 'estudiante';
        }

        return true;
    }
}
