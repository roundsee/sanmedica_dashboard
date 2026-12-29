<?php

use App\Http\Controllers\AgingDatasetController;
use App\Http\Controllers\AgingExportController;
use App\Http\Controllers\AgingImportController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/aging/import', AgingImportController::class)->name('aging.import');
Route::delete('/aging/dataset', [AgingDatasetController::class, 'destroy'])->name('aging.reset');
Route::get('/aging/export/{type}', AgingExportController::class)
    ->whereIn('type', ['ap', 'ar'])
    ->name('aging.export');
