<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ReceivableController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard-summary', [DashboardController::class, 'summary']);

Route::apiResource('projects', ProjectController::class);
Route::apiResource('receivables', ReceivableController::class);
Route::apiResource('expenses', ExpenseController::class);
