<?php

use App\Http\Controllers\ProjectorController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| Projector Management Routes
|--------------------------------------------------------------------------
*/

// Test connection before creating a projector
Route::post('/projectors/test-connection', [ProjectorController::class, 'testConnection']);

// Batch operations
Route::post('/projectors/batch/power-on', [ProjectorController::class, 'batchPowerOn']);
Route::post('/projectors/batch/power-off', [ProjectorController::class, 'batchPowerOff']);

// Projector CRUD operations
Route::apiResource('projectors', ProjectorController::class);

// Projector control operations
Route::prefix('projectors/{projector}')->group(function () {
    // Power control
    Route::post('/power/on', [ProjectorController::class, 'powerOn']);
    Route::post('/power/off', [ProjectorController::class, 'powerOff']);
    Route::get('/status', [ProjectorController::class, 'status']);
    
    // Information
    Route::get('/info', [ProjectorController::class, 'info']);
    Route::post('/sync', [ProjectorController::class, 'sync']);
    
    // Input control
    Route::post('/input', [ProjectorController::class, 'setInput']);
    Route::get('/input', [ProjectorController::class, 'getInput']);
    Route::get('/inputs/available', [ProjectorController::class, 'availableInputs']);
    
    // Video control
    Route::post('/mute', [ProjectorController::class, 'muteVideo']);
    
    // Status information
    Route::get('/lamp', [ProjectorController::class, 'lampStatus']);
    Route::get('/errors', [ProjectorController::class, 'errorStatus']);
});
