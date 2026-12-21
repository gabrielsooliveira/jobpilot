<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\JobOpportunityController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\RoutineController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::prefix('vagas')->name('jobs.')->group(function () {
    Route::get('/', [JobOpportunityController::class, 'index'])->name('index');
    Route::post('/', [JobOpportunityController::class, 'store'])->name('store');
    Route::post('/importar-url', [JobOpportunityController::class, 'importUrl'])->name('import-url');
    Route::post('/sincronizar', [JobOpportunityController::class, 'syncFeeds'])->name('sync');
    Route::post('/{opportunity}/analisar', [JobOpportunityController::class, 'analyze'])->name('analyze');
    Route::post('/{opportunity}/candidatar', [JobOpportunityController::class, 'apply'])->name('apply');
    Route::delete('/{opportunity}', [JobOpportunityController::class, 'archive'])->name('archive');
});

Route::prefix('candidaturas')->name('applications.')->group(function () {
    Route::get('/', [JobApplicationController::class, 'index'])->name('index');
    Route::patch('/{application}/etapa', [JobApplicationController::class, 'updateStage'])->name('update-stage');
    Route::patch('/{application}/detalhes', [JobApplicationController::class, 'updateDetails'])->name('update-details');
});

Route::prefix('aprovacoes')->name('approvals.')->group(function () {
    Route::get('/', [ApprovalController::class, 'index'])->name('index');
    Route::post('/{approval}/aprovar', [ApprovalController::class, 'approve'])->name('approve');
    Route::post('/{approval}/recusar', [ApprovalController::class, 'reject'])->name('reject');
});

Route::prefix('comunicacoes')->name('communications.')->group(function () {
    Route::get('/', [CommunicationController::class, 'index'])->name('index');
    Route::post('/registrar', [CommunicationController::class, 'ingest'])->name('ingest');
    Route::post('/{message}/responder', [CommunicationController::class, 'reply'])->name('reply');
    Route::post('/{message}/lida', [CommunicationController::class, 'markRead'])->name('mark-read');
});

Route::prefix('rotina')->name('routine.')->group(function () {
    Route::get('/', [RoutineController::class, 'index'])->name('index');
    Route::post('/executar', [RoutineController::class, 'run'])->name('run');
});

Route::prefix('configuracoes')->name('settings.')->group(function () {
    Route::get('/', [ProfileSettingsController::class, 'index'])->name('index');
    Route::post('/perfil', [ProfileSettingsController::class, 'updateProfile'])->name('update-profile');
    Route::post('/automacao', [ProfileSettingsController::class, 'updateAutomation'])->name('update-automation');
    Route::patch('/plataformas/{platform}', [ProfileSettingsController::class, 'togglePlatform'])->name('toggle-platform');
    Route::get('/lgpd/exportar', [ProfileSettingsController::class, 'exportLgpd'])->name('lgpd-export');
});
