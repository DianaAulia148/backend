<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FoodController;
use App\Http\Controllers\Api\JadwalController;
use App\Http\Controllers\Api\WorkoutController;
use App\Http\Controllers\Api\DetailWorkoutController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/validate-token', [AuthController::class, 'validateToken']);

// ✅ PUBLIC TEST ROUTE - HARUS DI LUAR middleware group
Route::get('/detailworkout/test', [DetailWorkoutController::class, 'testConnection']);

// Protected routes - require authentication
Route::middleware('auth.token')->group(function () {
    // Foodplan routes
    Route::get('/foods', [FoodController::class, 'getFoods']);

    // Jadwal routes
    Route::get('/jadwal/today', [JadwalController::class, 'getTodaySchedules']);

    // Workout routes
    Route::get('/workout/today', [WorkoutController::class, 'getTodayWorkouts']);
    
    // Detail Workout routes
    Route::get('/detailworkout', [DetailWorkoutController::class, 'index']);
    Route::get('/detailworkout/debug-auth', [DetailWorkoutController::class, 'debugAuth']);
    Route::post('/detailworkout/process-exercise', [DetailWorkoutController::class, 'processExerciseData']);
    Route::post('/detailworkout/complete-session', [DetailWorkoutController::class, 'completeWorkoutSession']);

    // Auth + Profile routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/profile/update', [AuthController::class, 'updateProfile']);
    Route::post('/profile/change-password', [AuthController::class, 'changePassword']);
});