<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CompanyApplicationController;
use App\Http\Controllers\Api\CompanyJobController;
use App\Http\Controllers\Api\JobApplicationController;
use App\Http\Controllers\Api\JobVacancyController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SavedJobController;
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

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/jobs', [JobVacancyController::class, 'index']);
Route::get('/jobs/{slug}', [JobVacancyController::class, 'show']);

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

    Route::get('/applications/{application}/cv', [JobApplicationController::class, 'downloadCv']);

    Route::middleware('role:pelamar')->group(function () {
        Route::post('/jobs/{slug}/apply', [JobApplicationController::class, 'apply']);
        Route::get('/applications', [JobApplicationController::class, 'myApplications']);
        Route::delete('/applications/{application}', [JobApplicationController::class, 'cancel']);

        Route::get('/saved-jobs', [SavedJobController::class, 'index']);
        Route::post('/jobs/{slug}/save', [SavedJobController::class, 'toggle']);
        Route::delete('/saved-jobs/{savedJob}', [SavedJobController::class, 'destroy']);
    });

    Route::prefix('company')->middleware('role:perusahaan')->group(function () {
        Route::get('/dashboard', [CompanyJobController::class, 'dashboard']);
        Route::get('/jobs', [CompanyJobController::class, 'index']);
        Route::post('/jobs', [CompanyJobController::class, 'store']);
        Route::get('/jobs/{job}', [CompanyJobController::class, 'show']);
        Route::put('/jobs/{job}', [CompanyJobController::class, 'update']);
        Route::delete('/jobs/{job}', [CompanyJobController::class, 'destroy']);

        Route::get('/applications', [CompanyApplicationController::class, 'index']);
        Route::patch('/applications/{application}/status', [CompanyApplicationController::class, 'updateStatus']);
    });
});
