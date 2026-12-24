<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Auth routes for Sanctum
Route::get('/login', function () {
    return response()->json(['message' => 'Please use API authentication endpoints'], 401);
})->name('login');

Route::get('/reset-password/{token}', function (string $token) {
    return redirect('/reset-password?token='.$token);
})->name('password.reset');
