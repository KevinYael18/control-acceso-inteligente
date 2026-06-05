<?php

use App\Http\Controllers\Facial\AccesoFacialController;
use App\Http\Controllers\Facial\RegistroFacialController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/acceso', [AccesoFacialController::class, 'index'])->name('acceso');

Route::post('/acceso/verificar', [AccesoFacialController::class, 'verificar'])
    ->middleware('throttle:30,1')
    ->name('acceso.verificar');

Route::get('/registro/facial/{token}', [RegistroFacialController::class, 'mostrarFormulario'])
    ->middleware('throttle:10,1')
    ->name('registro.facial.mostrar');

Route::post('/registro/facial/{token}', [RegistroFacialController::class, 'procesarCaptura'])
    ->middleware('throttle:5,1')
    ->name('registro.facial.procesar');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';