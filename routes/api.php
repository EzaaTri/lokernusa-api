<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    $databaseConnected = false;
    $databaseName = config('database.connections.'.config('database.default').'.database');

    try {
        DB::connection()->getPdo();
        $databaseConnected = true;
    } catch (\Throwable $e) {
        $databaseConnected = false;
    }

    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'database' => [
            'connection' => config('database.default'),
            'name' => $databaseName,
            'connected' => $databaseConnected,
        ],
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
});
