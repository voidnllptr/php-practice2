<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::get('videos', [VideoController::class, 'index']);
Route::get('videos/{video}', [VideoController::class, 'show']);
Route::get('videos/{videoId}/comments', [CommentController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    
    Route::post('videos', [VideoController::class, 'store']);
    Route::put('videos/{video}', [VideoController::class, 'update']);
    Route::delete('videos/{video}', [VideoController::class, 'destroy']);
    Route::post('videos/{video}/block', [VideoController::class, 'block']);
    Route::post('videos/{video}/unblock', [VideoController::class, 'unblock']);
    
    Route::apiResource('comments', CommentController::class)->except(['index']);
    
    Route::post('likes', [LikeController::class, 'store']);
    Route::delete('likes/{videoId}', [LikeController::class, 'destroy']);
    
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('dashboard', [AdminController::class, 'dashboard']);
        Route::get('users', [AdminController::class, 'users']);
        Route::get('videos', [AdminController::class, 'videos']);
        Route::put('users/{user}/role', [AdminController::class, 'updateUserRole']);
        Route::post('users/{user}/block', [AdminController::class, 'blockUser']);
        Route::post('users/{user}/unblock', [AdminController::class, 'unblockUser']);
    });
});