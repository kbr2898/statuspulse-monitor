<?php

use App\Http\Controllers\Api\MonitorController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/monitors', [MonitorController::class, 'index']);
    Route::post('/monitors', [MonitorController::class, 'store']);
    Route::post('/monitors/{monitor}/check', [MonitorController::class, 'check']);
    Route::delete('/monitors/{monitor}', [MonitorController::class, 'destroy']);

    Route::get('/incidents', [MonitorController::class, 'incidents']);
    Route::patch('/incidents/{incident}/resolve', [MonitorController::class, 'resolveIncident']);
});
