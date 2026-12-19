<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuditController::class, 'home'])->name('home');
Route::get('/demo', [ReportController::class, 'demo'])->name('demo');

Route::get('/audits/new', [AuditController::class, 'create'])->name('audits.create');
Route::post('/audits', [AuditController::class, 'store'])->name('audits.store');

Route::prefix('/audits/{audit}')->whereUuid('audit')->group(function () {
    Route::get('/', [AuditController::class, 'show'])->name('audits.show');
    Route::get('/edit/{key}', [AuditController::class, 'openEditLink'])->name('audits.edit-link');
    Route::post('/points', [AuditController::class, 'addPoint'])->name('audits.points.store');
    Route::post('/points/{point}/delete', [AuditController::class, 'removePoint'])
        ->whereUuid('point')->name('audits.points.destroy');
    Route::get('/finish', [AuditController::class, 'confirmFinish'])->name('audits.finish.confirm');
    Route::post('/finish', [AuditController::class, 'finish'])->name('audits.finish');
    Route::post('/publish', [AuditController::class, 'publish'])->name('audits.publish');
    Route::get('/report', [ReportController::class, 'show'])->name('audits.report');
});
