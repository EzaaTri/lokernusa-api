<?php

use Illuminate\Http\Request;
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

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
