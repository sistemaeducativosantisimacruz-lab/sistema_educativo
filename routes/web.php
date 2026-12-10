<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Redirección post-login según rol
Route::get('/dashboard', function () {
    $user = auth()->user();
    $role = $user?->role?->nombre;
    return match($role) {
        'admin'      => redirect()->route('admin.dashboard'),
        'directivo'  => $user->directivoActivo()
                            ? redirect()->route('admin.dashboard')
                            : redirect()->route('profile.edit')->with('warning', 'Tu cargo directivo se encuentra inactivo o desvinculado. Solo tienes acceso a tu perfil de usuario.'),
        'docente'        => redirect()->route('docente.dashboard'),
        'personal_apoyo' => $user->personalApoyoActivo()
                            ? redirect()->route('docente.dashboard')
                            : redirect()->route('profile.edit')->with('warning', 'Tu registro de personal se encuentra inactivo o retirado. Solo tienes acceso a tu perfil de usuario.'),
        'estudiante'     => redirect()->route('estudiante.dashboard'),
        default      => redirect()->route('login'),
    };
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth'])->get('/csrf-token', function () {
    return response()->json(['csrf_token' => csrf_token()]);
})->name('csrf.token');

Route::middleware(['auth', 'password.change'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/docente.php';
require __DIR__.'/estudiante.php';
require __DIR__.'/analitica.php';
