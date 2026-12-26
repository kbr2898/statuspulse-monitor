<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('status.index');
Route::post('/monitors', [DashboardController::class, 'storeMonitor'])->name('monitors.store');
Route::post('/monitors/{monitor}/check', [DashboardController::class, 'checkNow'])->name('monitors.check');
Route::post('/monitors/{monitor}/simulate', [DashboardController::class, 'simulateToggle'])->name('monitors.simulate');
Route::delete('/monitors/{monitor}', [DashboardController::class, 'destroyMonitor'])->name('monitors.destroy');
Route::post('/incidents/{incident}/resolve', [DashboardController::class, 'resolveIncident'])->name('incidents.resolve');
