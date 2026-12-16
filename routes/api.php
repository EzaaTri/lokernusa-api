<?php

use App\Http\Controllers\Api\AdminCategoryController;
use App\Http\Controllers\Api\AdminCompanyController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminJobController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CompanyApplicationController;
use App\Http\Controllers\Api\CompanyJobController;
use App\Http\Controllers\Api\JobApplicationController;
use App\Http\Controllers\Api\JobVacancyController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PublicCompanyController;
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
Route::get('/companies', [PublicCompanyController::class, 'index']);
Route::get('/companies/{slug}', [PublicCompanyController::class, 'show']);

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:3,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
    Route::get('/profile/verification-document', [ProfileController::class, 'downloadVerificationDocument'])->middleware('role:perusahaan');

    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::patch('/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::delete('/{notification}', [NotificationController::class, 'destroy']);
    });

    Route::get('/applications/{application}/cv', [JobApplicationController::class, 'downloadCv']);

    Route::middleware('role:pelamar')->group(function () {
        Route::get('/profile/cv', [ProfileController::class, 'downloadDefaultCv']);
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
        Route::get('/applications/export', [CompanyApplicationController::class, 'exportCsv']);
        Route::patch('/applications/{application}/status', [CompanyApplicationController::class, 'updateStatus']);
    });

    Route::prefix('admin')->middleware('role:admin,super_admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        Route::get('/categories', [AdminCategoryController::class, 'index']);
        Route::post('/categories', [AdminCategoryController::class, 'store']);
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update']);
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);

        Route::get('/companies', [AdminCompanyController::class, 'index']);
        Route::get('/companies/{company}/verification-document', [AdminCompanyController::class, 'downloadVerificationDocument']);
        Route::patch('/companies/{company}/verify', [AdminCompanyController::class, 'toggleVerify']);

        Route::get('/jobs', [AdminJobController::class, 'index']);
        Route::patch('/jobs/{job}/status', [AdminJobController::class, 'updateStatus']);
        Route::delete('/jobs/{job}', [AdminJobController::class, 'destroy']);

        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/admins', [AdminUserController::class, 'storeAdmin'])->middleware('role:super_admin');
        Route::patch('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive']);
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);
    });
});
