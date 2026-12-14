<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Rota principal - página de documentação da API
Route::get('/', [HomeController::class, 'index']);

// Rotas básicas de autenticação (opcionais para testes)
Route::get('/login', function () {
    return view('auth.login');
})->name('login')->middleware('guest');

Route::get('/register', function () {
    return view('auth.register');
})->name('register')->middleware('guest');

Route::post('/login', [AuthController::class, 'webLogin'])->name('login.post');
Route::post('/register', [AuthController::class, 'webRegister'])->name('register.post');

// Rota de logout
Route::post('/logout', [AuthController::class, 'webLogout'])->name('logout');
