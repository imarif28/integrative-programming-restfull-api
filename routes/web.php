<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // Memanggil model Post agar Debugbar bisa melacak aktivitas Database
    // Wrapped in try-catch untuk handle saat testing atau table belum ada
    try {
        \App\Models\Post::take(5)->get();
    } catch (\Exception $e) {
        // Safely ignore jika table tidak ada (e.g., during testing)
    }
    
    return view('welcome');
});

