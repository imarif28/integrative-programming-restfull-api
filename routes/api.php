<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PostController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\AuthController;
use App\Http\Middleware\RequireAuth;

// Endpoint Login (Selalu Publik)
Route::post('/login', [AuthController::class, 'login']);

// ==========================================
// ZONA PUBLIK (Tidak Butuh Token)
// ==========================================
Route::middleware('throttle:5,1')->group(function () {
    Route::get('/posts', [PostController::class, 'index']);
    Route::get('/posts/{post}', [PostController::class, 'show']);
    Route::get('/comments', [CommentController::class, 'index']);
    Route::get('/comments/{comment}', [CommentController::class, 'show']);
});

// ==========================================
// ZONA PRIVAT (Wajib Bearer Token)
// ==========================================
Route::middleware([RequireAuth::class])->group(function () {
    // Endpoint Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // CRUD Posts yang Dilindungi
    Route::post('/posts', [PostController::class, 'store']);
    Route::patch('/posts/{post}', [PostController::class, 'update']);
    Route::delete('/posts/{post}', [PostController::class, 'destroy']);

    // CRUD Comments yang Dilindungi
    Route::post('/comments', [CommentController::class, 'store']);
    Route::patch('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
});