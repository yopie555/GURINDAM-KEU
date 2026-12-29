<?php

use App\Http\Controllers\Admin\PageController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard')->middleware('permission:dashboard.view');

    // Keuangan Daerah
    Route::get('/budgets', [PageController::class, 'budgets'])->name('budgets')->middleware('permission:budget.view');
    Route::get('/revenues', [PageController::class, 'revenues'])->name('revenues')->middleware('permission:realization.view');
    Route::get('/expenditures', [PageController::class, 'expenditures'])->name('expenditures')->middleware('permission:realization.view');
    Route::get('/financing', [PageController::class, 'financing'])->name('financing')->middleware('permission:realization.view');
    Route::get('/realizations', [PageController::class, 'realizations'])->name('realizations')->middleware('permission:realization.view');

    // Organisasi & Master Data
    Route::get('/opds', [PageController::class, 'opds'])->name('opds')->middleware('permission:master.view');
    Route::get('/programs', [PageController::class, 'programs'])->name('programs')->middleware('permission:master.view');
    Route::get('/account-codes', [PageController::class, 'accountCodes'])->name('account-codes')->middleware('permission:master.view');
    Route::get('/fiscal-years', [PageController::class, 'fiscalYears'])->name('fiscal-years')->middleware('permission:master.view');

    // Data Management / Import
    Route::get('/imports', [PageController::class, 'imports'])->name('imports')->middleware('permission:import.view');

    // Analitik & Laporan
    Route::get('/analytics', [PageController::class, 'analytics'])->name('analytics')->middleware('permission:analytics.view');
    Route::get('/reports', [PageController::class, 'reports'])->name('reports')->middleware('permission:report.view');

    // Publikasi
    Route::get('/publications', [PageController::class, 'publications'])->name('publications')->middleware('permission:publication.view');

    // Administrasi
    Route::get('/users', [PageController::class, 'users'])->name('users')->middleware('permission:user.manage');
    Route::get('/roles', [PageController::class, 'roles'])->name('roles')->middleware('permission:user.manage');
    Route::get('/audit-logs', [PageController::class, 'auditLogs'])->name('audit-logs')->middleware('permission:audit.view');
    Route::get('/settings', [PageController::class, 'settings'])->name('settings')->middleware('permission:settings.manage');
});
