<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Spk\AhpInspectorController;
use App\Http\Controllers\Spk\SpkDashboardController;
use App\Http\Controllers\Spk\WhatIfAnalysisController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [SpkDashboardController::class, 'index'])->name('spk.dashboard');
    Route::get('/export-csv', [SpkDashboardController::class, 'exportCsv'])->name('spk.export.csv');
    Route::get('/customers/{customer}/dossier', [SpkDashboardController::class, 'dossier'])->name('spk.customers.dossier');
    Route::post('/import-csv', [SpkDashboardController::class, 'importCsv'])->name('spk.import.csv');

    Route::get('/ahp-inspector', [AhpInspectorController::class, 'index'])->name('spk.ahp.inspector');
    Route::post('/ahp-inspector/preview', [AhpInspectorController::class, 'preview'])->name('spk.ahp.preview');
    Route::post('/ahp-inspector/apply', [AhpInspectorController::class, 'apply'])->name('spk.ahp.apply');
    Route::post('/ahp-inspector/reset', [AhpInspectorController::class, 'reset'])->name('spk.ahp.reset');

    Route::get('/what-if-analysis', [WhatIfAnalysisController::class, 'index'])->name('spk.whatif');
    Route::post('/what-if-analysis/simulate', [WhatIfAnalysisController::class, 'simulate'])->name('spk.whatif.simulate');
});
