<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EditalController;

// Rotas públicas da API
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/auth/check', [AuthController::class, 'check']);

// Rota pública para listar questões
Route::get('questions', [QuestionController::class, 'index']);

// Rotas públicas de editais
Route::get('editais', [EditalController::class, 'index']);
Route::get('editais/{id}', [EditalController::class, 'show']);
Route::get('editais/{id}/subjects', [EditalController::class, 'subjects']);

// Rotas protegidas da API
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    
    // Rotas de questões que precisam de autenticação e email verificado
    Route::post('questions', [QuestionController::class, 'store'])->middleware(['role:admin,moderator', 'verified']);
    Route::put('questions/{question}', [QuestionController::class, 'update'])->middleware(['role:admin,moderator', 'verified']);
    Route::delete('questions/{question}', [QuestionController::class, 'destroy'])->middleware(['role:admin', 'verified']);

    // CRUD de editais (apenas store, update, destroy protegidos)
    Route::post('editais', [EditalController::class, 'store'])->middleware(['role:admin,moderator', 'verified']);
    Route::put('editais/{id}', [EditalController::class, 'update'])->middleware(['role:admin,moderator', 'verified']);
    Route::delete('editais/{id}', [EditalController::class, 'destroy'])->middleware(['role:admin', 'verified']);
});

// Rota de teste (pública)
Route::get('test', function () {
    return response()->json(['message' => 'API is working!']);
});

Route::get('questions/subject/{subject}', [QuestionController::class, 'bySubject']);
Route::get('editais/{id}/questions', [EditalController::class, 'questions']);
Route::get('editais/{id}/questions/subject/{subject}', [EditalController::class, 'questionsBySubject']); 