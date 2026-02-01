<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\UserController;

// Public login
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/users', [UserController::class, 'index']); //fetch
    Route::get('/projects', [ProjectController::class, 'index']); //fetch
    Route::get('/projects/{id}', [ProjectController::class, 'show']);//fetch
    Route::post('/projects', [ProjectController::class, 'store']);  // insert
    Route::delete('/projects/{id}', [ProjectController::class, 'destroy']); //fetch
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy']); //fetch
    Route::post('/tasks', [TaskController::class, 'store']); //fetch
    Route::put('/tasks/{id}', [TaskController::class, 'update']);  // update
    
});

