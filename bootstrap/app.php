<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->appendToGroup('web', \App\Http\Middleware\NoCacheHtmlResponses::class);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'password.change' => \App\Http\Middleware\EnsurePasswordIsChanged::class,
            'entrevistador' => \App\Http\Middleware\EnsureIsEntrevistador::class,
            'directivo.activo' => \App\Http\Middleware\EnsureActiveDirectivo::class,
            'personal.activo' => \App\Http\Middleware\EnsureActivePersonalApoyo::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $handleExpiredToken = function (Request $request) {
            if ($request->is('logout')) {
                Auth::guard('web')->logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return redirect()->to(route('login', absolute: false));
            }

            if ($request->is('login')) {
                if ($request->hasSession()) {
                    $request->session()->regenerateToken();
                }

                return redirect()->to(route('login', absolute: false))
                    ->with('status', 'Tu sesión anterior expiró. Por favor, inicia sesión nuevamente.');
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tu token de seguridad expiró. Se actualizará automáticamente.',
                    'mensaje' => 'Tu token de seguridad expiró. Intenta nuevamente.',
                ], 419);
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            $destino = url()->previous() ?: (Auth::check() ? route('dashboard', absolute: false) : route('login', absolute: false));
            return redirect()->to($destino)
                ->with('warning', 'La sesión permaneció inactiva un tiempo y se actualizó tu token de seguridad. Intenta la acción nuevamente.');
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($handleExpiredToken) {
            return $handleExpiredToken($request);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($handleExpiredToken) {
            if ($e->getStatusCode() === 419) {
                return $handleExpiredToken($request);
            }

            return null;
        });
    })->create();
