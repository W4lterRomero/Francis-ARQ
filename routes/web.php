<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientViewController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PlanSheetController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteReportController;
use App\Livewire\ActivityLogsPage;
use App\Livewire\CadStandardsPage;
use App\Livewire\Dashboard;
use App\Livewire\FinancesPage;
use App\Livewire\MasterTemplatePage;
use App\Livewire\ProjectWorkspace;
use App\Livewire\SiteOfficePage;
use App\Livewire\TrashPage;
use Illuminate\Support\Facades\Route;

// Guest auth routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post')->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Read-only page for the client, reached by a private link
Route::middleware('throttle:240,1')->group(function () {
    Route::get('/cliente/{token}', [ClientViewController::class, 'show'])->name('client.show');
    Route::get('/cliente/{token}/fotos/{attachment}', [ClientViewController::class, 'photo'])->whereNumber('attachment')->name('client.photo');
});

// Authenticated workspace routes
Route::middleware('auth')->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/proyectos/{project}', ProjectWorkspace::class)->name('projects.show');
    Route::get('/proyectos/{project}/obra', [SiteController::class, 'show'])->name('site.show');
    Route::get('/proyectos/{project}/obra/datos', [SiteController::class, 'data'])->name('site.data');
    Route::post('/proyectos/{project}/obra/cambios', [SiteController::class, 'store'])->name('site.store');
    Route::get('/proyectos/{project}/obra/oficina', SiteOfficePage::class)->name('site.office');
    Route::get('/proyectos/{project}/obra/reporte', [SiteReportController::class, 'show'])->name('site.report');
    Route::get('/hojas/{planSheet}', [PlanSheetController::class, 'show'])->name('plan-sheets.show');
    Route::get('/logs', ActivityLogsPage::class)->name('logs.index');
    Route::get('/papelera', TrashPage::class)->name('trash.index');
    Route::get('/estandares-cad', CadStandardsPage::class)->name('cad-standards.index');
    Route::get('/plantilla-maestra', MasterTemplatePage::class)->name('master-template.index');
    Route::get('/finanzas', FinancesPage::class)->name('finances.index');

    // Private attachments (Policy protected)
    Route::get('/adjuntos/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::get('/adjuntos/{attachment}/descargar', [AttachmentController::class, 'download'])->name('attachments.download');

    // Exports & backups
    Route::get('/exportar/cuenta.json', [ExportController::class, 'accountJson'])->name('exports.account.json');
    Route::get('/exportar/proyectos/{project}.json', [ExportController::class, 'projectJson'])->name('exports.project.json');
    Route::get('/exportar/proyectos/{project}.csv', [ExportController::class, 'projectCsv'])->name('exports.project.csv');
    Route::get('/exportar/proyectos/{project}/imprimir', [ExportController::class, 'projectPrint'])->name('exports.project.print');
    Route::get('/exportar/logs/{format}', [ExportController::class, 'logsExport'])
        ->whereIn('format', ['csv', 'json'])
        ->name('exports.logs');
});
