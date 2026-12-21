<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\EarlierAuditController;
use App\Http\Controllers\Open311Controller;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StreetController;
use App\Http\Controllers\WeeklyReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuditController::class, 'home'])->name('home');
Route::get('/demo', [ReportController::class, 'demo'])->name('demo');

// The public panel: published audits grouped by neighborhood.
Route::get('/painel', [PanelController::class, 'index'])->name('panel.index');
Route::get('/painel/{neighborhood}', [PanelController::class, 'show'])
    ->where('neighborhood', '[a-z0-9-]+')->name('panel.show');

// The weekly reports sent to the city, one page per ISO week ("2026-51").
Route::get('/relatorios', [WeeklyReportController::class, 'index'])->name('weekly.index');
Route::get('/relatorios/{week}', [WeeklyReportController::class, 'show'])
    ->where('week', '\d{4}-\d{2}')->name('weekly.show');

Route::get('/audits/new', [AuditController::class, 'create'])->name('audits.create');
// Published audits of the same street, for the "compare with the last walk" hint.
Route::get('/audits/earlier', [EarlierAuditController::class, 'index'])->middleware('throttle:streets')->name('audits.earlier');
Route::get('/streets', [StreetController::class, 'index'])->middleware('throttle:streets')->name('streets.index');
Route::post('/audits', [AuditController::class, 'store'])->middleware('throttle:audits')->name('audits.store');

Route::prefix('/audits/{audit}')->whereUuid('audit')->group(function () {
    // Every POST in here (points, finish, publish) shares the per-minute limit.
    Route::get('/', [AuditController::class, 'show'])->name('audits.show');
    Route::get('/edit/{key}', [AuditController::class, 'openEditLink'])->name('audits.edit-link');
    Route::post('/points', [AuditController::class, 'addPoint'])->middleware('throttle:writes')->name('audits.points.store');
    Route::post('/points/{point}/delete', [AuditController::class, 'removePoint'])->middleware('throttle:writes')
        ->whereUuid('point')->name('audits.points.destroy');
    Route::get('/finish', [AuditController::class, 'confirmFinish'])->name('audits.finish.confirm');
    Route::post('/finish', [AuditController::class, 'finish'])->middleware('throttle:writes')->name('audits.finish');
    Route::post('/publish', [AuditController::class, 'publish'])->middleware('throttle:writes')->name('audits.publish');
    Route::post('/unpublish', [AuditController::class, 'unpublish'])->middleware('throttle:writes')->name('audits.unpublish');
    Route::get('/report', [ReportController::class, 'show'])->name('audits.report');
});

// Open311 GeoReport v2, read-only. Only published audits.
Route::prefix('/open311/v2')->group(function () {
    Route::get('/services.json', [Open311Controller::class, 'services'])->name('open311.services');
    Route::get('/requests.json', [Open311Controller::class, 'requests'])->name('open311.requests');
    Route::get('/requests/{id}.json', [Open311Controller::class, 'request'])->whereUuid('id')->name('open311.request');
});
