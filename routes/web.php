<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Spk\AhpInspectorController;
use App\Http\Controllers\Spk\SpkDashboardController;
use App\Http\Controllers\Spk\SpkMasterController;
use App\Http\Controllers\Spk\WhatIfAnalysisController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Akses Admin & Manager (Dashboard Portfolio + History Read-Only, AHP Inspector Read-Only, What-If Analysis)
    Route::get('/dashboard', [SpkDashboardController::class, 'index'])->name('spk.dashboard');
    Route::get('/dashboard/histories/{history}/items/{item}/dossier', [SpkDashboardController::class, 'historyDossier'])->name('spk.histories.dossier');
    Route::get('/export-csv', [SpkDashboardController::class, 'exportCsv'])->name('spk.export.csv');
    Route::get('/export-pdf', [SpkDashboardController::class, 'exportPdf'])->name('spk.export.pdf');
    Route::get('/customers/{customer}/dossier', [SpkDashboardController::class, 'dossier'])->name('spk.customers.dossier');

    Route::get('/ahp-inspector', [AhpInspectorController::class, 'index'])->name('spk.ahp.inspector');

    Route::get('/what-if-analysis', [WhatIfAnalysisController::class, 'index'])->name('spk.whatif');
    Route::post('/what-if-analysis/simulate', [WhatIfAnalysisController::class, 'simulate'])->name('spk.whatif.simulate');

    // Akses Khusus Admin (Simpan/Hapus History, Impor CSV, Edit/Reset AHP, Master & Konfigurasi)
    Route::middleware('role:admin')->group(function () {
        Route::post('/dashboard/histories', [SpkDashboardController::class, 'storeHistory'])->name('spk.histories.store');
        Route::delete('/dashboard/histories/{history}', [SpkDashboardController::class, 'destroyHistory'])->name('spk.histories.destroy');
        Route::post('/import-csv', [SpkDashboardController::class, 'importCsv'])->name('spk.import.csv');

        Route::post('/ahp-inspector/preview', [AhpInspectorController::class, 'preview'])->name('spk.ahp.preview');
        Route::post('/ahp-inspector/apply', [AhpInspectorController::class, 'apply'])->name('spk.ahp.apply');
        Route::post('/ahp-inspector/reset', [AhpInspectorController::class, 'reset'])->name('spk.ahp.reset');

        Route::prefix('master')->name('spk.master.')->group(function () {
            Route::get('/', [SpkMasterController::class, 'index'])->name('index');
            Route::post('/criteria', [SpkMasterController::class, 'storeCriterion'])->name('criteria.store');
            Route::put('/criteria/{criterion}', [SpkMasterController::class, 'updateCriterion'])->name('criteria.update');
            Route::patch('/criteria/{criterion}/toggle', [SpkMasterController::class, 'toggleCriterion'])->name('criteria.toggle');
            Route::delete('/criteria/{criterion}', [SpkMasterController::class, 'destroyCriterion'])->name('criteria.destroy');
            Route::post('/criteria/preview-rule', [SpkMasterController::class, 'previewRule'])->name('criteria.preview');

            Route::post('/thresholds', [SpkMasterController::class, 'updateThresholds'])->name('thresholds.update');
            Route::post('/thresholds/reset', [SpkMasterController::class, 'resetThresholds'])->name('thresholds.reset');

            Route::post('/customers', [SpkMasterController::class, 'storeCustomer'])->name('customers.store');
            Route::put('/customers/{customer}', [SpkMasterController::class, 'updateCustomer'])->name('customers.update');
            Route::delete('/customers/{customer}', [SpkMasterController::class, 'destroyCustomer'])->name('customers.destroy');

            Route::post('/users', [SpkMasterController::class, 'storeUser'])->name('users.store');
            Route::put('/users/{user}', [SpkMasterController::class, 'updateUser'])->name('users.update');
            Route::delete('/users/{user}', [SpkMasterController::class, 'destroyUser'])->name('users.destroy');
        });
    });
});
