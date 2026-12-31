<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Auth routes for Sanctum
Route::get('/login', function () {
    return response()->json(['message' => api_message('please_use_api_authentication_endpoints')], 401);
})->name('login');

Route::get('/reset-password/{token}', function (Request $request, string $token) {
    return redirect(config('app.dashboard_url').'/reset-password?'.http_build_query([
        'token' => $token,
        'email' => (string) $request->query('email', ''),
    ]));
})->name('password.reset');
