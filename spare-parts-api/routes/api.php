<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SparePartUsageController;
use App\Http\Controllers\Api\SparePartController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Spare Parts Routes
Route::prefix('spare-parts')->group(function () {
    
    // GET /api/spare-parts/list - List spare parts dengan filter
    Route::get('/list', [SparePartController::class, 'list']);
    
    // GET /api/spare-parts/machines - List machines
    Route::get('/machines', [SparePartController::class, 'machines']);
    
    // POST /api/spare-parts/usage/record - Record penggunaan spare part
    Route::post('/usage/record', [SparePartUsageController::class, 'record']);
    
    // GET /api/spare-parts/usage - List usage dengan filter
    Route::get('/usage', [SparePartUsageController::class, 'index']);
    
});

// Fallback route untuk user info
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
