<?php

use App\Http\Controllers\DashboardViewController;
use App\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardViewController::class, 'index'])->name('dashboard');
Route::get('/export/csv', [ExportController::class, 'csv'])->name('export.csv');
