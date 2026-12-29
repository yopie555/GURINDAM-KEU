<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\BudgetController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FinanceSummaryController;
use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\PublicationApiController;
use App\Http\Controllers\Api\V1\PublicPortalController;
use App\Http\Controllers\Api\V1\RealizationController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\UserManagementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Transparency Endpoints (No login, PUBLISHED snapshots only)
    Route::prefix('public')->group(function () {
        Route::get('/overview', [PublicPortalController::class, 'overview']);
        Route::get('/revenue', [PublicPortalController::class, 'revenue']);
        Route::get('/expenditure', [PublicPortalController::class, 'expenditure']);
        Route::get('/realization', [PublicPortalController::class, 'realization']);
        Route::get('/opd', [PublicPortalController::class, 'opd']);
        Route::get('/reports', [PublicPortalController::class, 'reports']);
        Route::get('/reports/{id}/download', [PublicPortalController::class, 'downloadReport']);
    });

    // Auth endpoints (session/cookie based for Inertia + API)
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
        Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:login');
        Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:login');

        Route::middleware(['auth', 'active'])->group(function () {
            Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
            Route::get('/me', [AuthenticatedSessionController::class, 'me']);
        });
    });

    // Protected Internal APIs
    Route::middleware(['auth', 'active'])->group(function () {
        // Master Data
        Route::middleware('permission:master.view')->group(function () {
            Route::get('/region', [MasterDataController::class, 'region']);
            Route::get('/data-sources', [MasterDataController::class, 'dataSources']);
            Route::get('/fiscal-years', [MasterDataController::class, 'indexFiscalYears']);
            Route::get('/fiscal-years/{fiscalYear}', [MasterDataController::class, 'showFiscalYear']);
            Route::get('/opd', [MasterDataController::class, 'indexOpd']);
            Route::get('/opd/{opd}', [MasterDataController::class, 'showOpd']);
            Route::get('/account-codes', [MasterDataController::class, 'indexAccountCodes']);
            Route::get('/account-codes/{accountCode}', [MasterDataController::class, 'showAccountCode']);
            Route::get('/programs', [MasterDataController::class, 'indexPrograms']);
            Route::get('/activities', [MasterDataController::class, 'indexActivities']);
            Route::get('/sub-activities', [MasterDataController::class, 'indexSubActivities']);
        });

        Route::middleware('permission:master.manage')->group(function () {
            Route::post('/fiscal-years', [MasterDataController::class, 'storeFiscalYear']);
            Route::put('/fiscal-years/{fiscalYear}', [MasterDataController::class, 'updateFiscalYear']);
            Route::post('/opd', [MasterDataController::class, 'storeOpd']);
            Route::put('/opd/{opd}', [MasterDataController::class, 'updateOpd']);
            Route::delete('/opd/{opd}', [MasterDataController::class, 'destroyOpd']);
            Route::post('/account-codes', [MasterDataController::class, 'storeAccountCode']);
            Route::put('/account-codes/{accountCode}', [MasterDataController::class, 'updateAccountCode']);
            Route::post('/programs', [MasterDataController::class, 'storeProgram']);
            Route::put('/programs/{program}', [MasterDataController::class, 'updateProgram']);
            Route::post('/activities', [MasterDataController::class, 'storeActivity']);
            Route::put('/activities/{activity}', [MasterDataController::class, 'updateActivity']);
            Route::post('/sub-activities', [MasterDataController::class, 'storeSubActivity']);
            Route::put('/sub-activities/{subActivity}', [MasterDataController::class, 'updateSubActivity']);
        });

        // Budgets
        Route::get('/budget-versions', [BudgetController::class, 'versions'])->middleware('permission:budget.view');
        Route::get('/budgets/summary', [BudgetController::class, 'summary']);
        Route::get('/budgets/comparison', [BudgetController::class, 'comparison']);
        Route::get('/budgets', [BudgetController::class, 'index']);
        Route::post('/budgets', [BudgetController::class, 'store']);
        Route::get('/budgets/{budget}', [BudgetController::class, 'show']);
        Route::put('/budgets/{budget}', [BudgetController::class, 'update']);
        Route::post('/budgets/{budget}/submit', [BudgetController::class, 'submit']);
        Route::post('/budgets/{budget}/approve', [BudgetController::class, 'approve']);

        // Realizations
        Route::get('/realizations/summary', [RealizationController::class, 'summary']);
        Route::get('/realizations/monthly', [RealizationController::class, 'monthly']);
        Route::get('/realizations/by-opd', [RealizationController::class, 'byOpd']);
        Route::get('/realizations/by-account', [RealizationController::class, 'byAccount']);
        Route::get('/realizations', [RealizationController::class, 'index']);
        Route::post('/realizations', [RealizationController::class, 'store']);
        Route::get('/realizations/{realization}', [RealizationController::class, 'show']);
        Route::post('/realizations/{realization}/corrections', [RealizationController::class, 'requestCorrection']);
        Route::post('/realization-corrections/{correction}/review', [RealizationController::class, 'reviewCorrection']);

        // Revenue, Expenditure, Financing
        Route::middleware('permission:realization.view')->group(function () {
            Route::get('/revenues/targets', [FinanceSummaryController::class, 'revenueTargets']);
            Route::post('/revenues/targets', [FinanceSummaryController::class, 'storeRevenueTarget'])->middleware('permission:realization.manage');
            Route::get('/revenues/realizations', [FinanceSummaryController::class, 'revenueRealizations']);
            Route::post('/revenues/realizations', [FinanceSummaryController::class, 'storeRevenueRealization'])->middleware('permission:realization.manage');
            Route::get('/revenues/summary', [FinanceSummaryController::class, 'revenueSummary']);
            Route::get('/expenditures/summary', [FinanceSummaryController::class, 'expenditureSummary']);
            Route::get('/expenditures/by-opd', [FinanceSummaryController::class, 'expenditureByOpd']);
            Route::get('/financing/summary', [FinanceSummaryController::class, 'financingSummary']);
            Route::post('/financing', [FinanceSummaryController::class, 'storeFinancing'])->middleware('permission:realization.manage');
            Route::put('/financing/{financingDetail}', [FinanceSummaryController::class, 'updateFinancing'])->middleware('permission:realization.manage');
        });

        // Dashboard & Analytics
        Route::prefix('dashboard')->middleware('permission:dashboard.view')->group(function () {
            Route::get('/overview', [DashboardController::class, 'overview']);
            Route::get('/revenue', [DashboardController::class, 'revenue']);
            Route::get('/expenditure', [DashboardController::class, 'expenditure']);
            Route::get('/realization-trend', [DashboardController::class, 'realizationTrend']);
            Route::get('/opd-performance', [DashboardController::class, 'opdPerformance']);
            Route::get('/comparison', [DashboardController::class, 'comparison']);
            Route::post('/refresh', [DashboardController::class, 'refresh'])->middleware('permission:analytics.refresh');
        });

        // Imports
        Route::prefix('imports')->group(function () {
            Route::get('/templates', [ImportController::class, 'templates']);
            Route::get('/templates/{dataType}/download', [ImportController::class, 'downloadTemplate']);
            Route::get('/history', [ImportController::class, 'history']);
            Route::post('/upload', [ImportController::class, 'upload']);
            Route::get('/{importBatch}', [ImportController::class, 'show']);
            Route::post('/{importBatch}/mapping', [ImportController::class, 'saveMapping']);
            Route::post('/{importBatch}/validate', [ImportController::class, 'validateBatch']);
            Route::get('/{importBatch}/preview', [ImportController::class, 'preview']);
            Route::post('/{importBatch}/submit', [ImportController::class, 'submit']);
            Route::post('/{importBatch}/approve', [ImportController::class, 'approve']);
            Route::post('/{importBatch}/reject', [ImportController::class, 'reject']);
            Route::get('/{importBatch}/errors', [ImportController::class, 'errors']);
            Route::get('/{importBatch}/errors/download', [ImportController::class, 'downloadErrors']);
        });

        // Publications (Internal management)
        Route::prefix('publications')->group(function () {
            Route::get('/', [PublicationApiController::class, 'index']);
            Route::post('/', [PublicationApiController::class, 'store']);
            Route::get('/{publication}', [PublicationApiController::class, 'show']);
            Route::post('/{publication}/refresh-snapshot', [PublicationApiController::class, 'refreshSnapshot']);
            Route::post('/{publication}/transition', [PublicationApiController::class, 'transition']);
            Route::post('/{publication}/documents', [PublicationApiController::class, 'uploadDocument']);
        });

        // Reporting
        Route::prefix('reports')->group(function () {
            Route::get('/{type}', [ReportController::class, 'show'])->middleware('permission:report.view');
            Route::get('/{type}/export', [ReportController::class, 'export'])->middleware('permission:report.export');
        });

        // Audit Logs & Administration
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');
        Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->middleware('permission:audit.view');
        Route::middleware('permission:user.manage')->group(function () {
            Route::get('/users', [UserManagementController::class, 'indexUsers']);
            Route::post('/users', [UserManagementController::class, 'storeUser']);
            Route::put('/users/{user}', [UserManagementController::class, 'updateUser']);
            Route::get('/roles', [UserManagementController::class, 'roles']);
            Route::get('/permissions', [UserManagementController::class, 'permissions']);
        });
        Route::middleware('permission:roles.manage')->group(function () {
            Route::post('/roles', [UserManagementController::class, 'storeRole']);
            Route::put('/roles/{role}/permissions', [UserManagementController::class, 'updateRolePermissions']);
        });
        Route::get('/settings', [UserManagementController::class, 'settings'])->middleware('permission:settings.manage');
        Route::post('/settings', [UserManagementController::class, 'updateSetting'])->middleware('permission:settings.manage');
    });
});
