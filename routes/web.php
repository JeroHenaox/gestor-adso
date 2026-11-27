<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AprendizController;
use App\Http\Controllers\ProfileController;
use App\Models\Aprendiz;
use Illuminate\Support\Facades\Route;

// Página principal
Route::redirect('/', '/aprendices');

// Compatibilidad con Laravel Breeze
Route::redirect('/dashboard', '/aprendices')
    ->middleware('auth')
    ->name('dashboard');

// CRUD de aprendices con autenticación y autorización
Route::middleware(['auth'])->group(function () {

    // Ver listado
    Route::get('/aprendices', [
        AprendizController::class, 'index'
    ])
        ->middleware('can:viewAny,'.Aprendiz::class)
        ->name('aprendices.index');

    // Formulario de creación
    Route::get('/aprendices/create', [
        AprendizController::class, 'create'
    ])
        ->middleware('can:create,'.Aprendiz::class)
        ->name('aprendices.create');

    // Guardar aprendiz
    Route::post('/aprendices', [
        AprendizController::class, 'store'
    ])
        ->middleware('can:create,'.Aprendiz::class)
        ->name('aprendices.store');

    // Ver detalle
    Route::get('/aprendices/{aprendiz}', [
        AprendizController::class, 'show'
    ])
        ->middleware('can:view,aprendiz')
        ->name('aprendices.show');

    // Formulario de edición
    Route::get('/aprendices/{aprendiz}/edit', [
        AprendizController::class, 'edit'
    ])
        ->middleware('can:update,aprendiz')
        ->name('aprendices.edit');

    // Actualizar aprendiz
    Route::put('/aprendices/{aprendiz}', [
        AprendizController::class, 'update'
    ])
        ->middleware('can:update,aprendiz')
        ->name('aprendices.update');

    Route::patch('/aprendices/{aprendiz}', [
        AprendizController::class, 'update'
    ])
        ->middleware('can:update,aprendiz')
        ->name('aprendices.update.patch');

    // Eliminar aprendiz
    Route::delete('/aprendices/{aprendiz}', [
        AprendizController::class, 'destroy'
    ])
        ->middleware('can:delete,aprendiz')
        ->name('aprendices.destroy');
});

// Administración de usuarios (Semana 7): solo quien pase el Gate manage-users
Route::middleware(['auth', 'can:manage-users'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('users', UserController::class)
            ->except('show');
    });

// Perfil del usuario autenticado
Route::middleware(['auth'])->group(function () {

    Route::get('/profile', [
        ProfileController::class, 'edit'
    ])->name('profile.edit');

    Route::patch('/profile', [
        ProfileController::class, 'update'
    ])->name('profile.update');

    Route::delete('/profile', [
        ProfileController::class, 'destroy'
    ])->name('profile.destroy');
});

// Autenticación Breeze
require __DIR__.'/auth.php';
