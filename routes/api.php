<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\RequestController;
use App\Http\Controllers\Api\MovementController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/user', [AuthController::class, 'user']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);

    // Equipment routes
    Route::apiResource('equipment', EquipmentController::class);
    Route::post('/equipment/{equipment}/status', [EquipmentController::class, 'updateStatus']);

    // Location routes
    Route::apiResource('locations', LocationController::class);

    // Request routes
    Route::apiResource('requests', RequestController::class);
    Route::post('/requests/{request}/approve', [RequestController::class, 'approve']);
    Route::post('/requests/{request}/deny', [RequestController::class, 'deny']);

    // Movement routes
    Route::apiResource('movements', MovementController::class, ['except' => ['update', 'destroy']]);
    Route::get('/equipment/{equipment}/history', [MovementController::class, 'equipmentHistory']);
    Route::get('/users/{user}/history', [MovementController::class, 'userHistory']);

    // User routes
    Route::apiResource('users', UserController::class);
    Route::get('/users/{user}/equipment', [UserController::class, 'equipment']);

    // Admin routes
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/analytics', [AdminController::class, 'analytics']);
        Route::get('/analytics/equipment-utilization', [AdminController::class, 'equipmentUtilization']);
        Route::get('/analytics/movement-analytics', [AdminController::class, 'movementAnalytics']);
        Route::get('/analytics/user-activity', [AdminController::class, 'userActivityReport']);
        Route::get('/export/movements', [AdminController::class, 'exportMovements']);
    });
});
