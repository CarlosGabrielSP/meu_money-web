<?php

use App\Http\Controllers\Settings\AppearanceController;
use App\Http\Controllers\Settings\LancamentosRapidosController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Middleware\ExigirConfirmacaoSenhaSeDefinida;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(ExigirConfirmacaoSenhaSeDefinida::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');
    Route::patch('settings/appearance', [AppearanceController::class, 'update'])->name('appearance.update');

    Route::get('settings/lancamentos-rapidos', [LancamentosRapidosController::class, 'edit'])->name('lancamentos-rapidos.edit');
    Route::put('settings/lancamentos-rapidos', [LancamentosRapidosController::class, 'update'])->name('lancamentos-rapidos.update');
});
