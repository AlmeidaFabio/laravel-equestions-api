<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EditalController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\AdminQuestionController;
use App\Http\Controllers\AdminQuestionImportController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminTaxonomyController;

// Rotas públicas da API
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/auth/check', [AuthController::class, 'check'])->middleware('throttle:60,1');

// Listagens públicas ficam paginadas, sem gabarito, e com limite de requisições.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('questions', [QuestionController::class, 'index']);
    Route::get('questions/subject/{subject}', [QuestionController::class, 'bySubject']);
    Route::get('subjects', [QuestionController::class, 'subjects']);

    Route::get('editais', [EditalController::class, 'index']);
    Route::get('editais/{id}', [EditalController::class, 'show']);
    Route::get('editais/{id}/subjects', [EditalController::class, 'subjects']);
    Route::get('editais/{id}/questions', [EditalController::class, 'questions']);
    Route::get('editais/{id}/questions/subject/{subject}', [EditalController::class, 'questionsBySubject']);
});

// Rotas protegidas da API
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::delete('/account', [AuthController::class, 'destroy'])->middleware('throttle:5,1');

    // Histórico e estatísticas pessoais do usuário autenticado.
    Route::get('/quizzes', [QuizController::class, 'index']);
    Route::post('/quizzes', [QuizController::class, 'store']);
    Route::delete('/quizzes/{clientId}', [QuizController::class, 'destroy']);
    Route::post('/quizzes/start', [QuizController::class, 'start'])->middleware('throttle:30,1');
    Route::get('/stats', [QuizController::class, 'stats']);
    
    // Verificação de uma alternativa escolhida durante o simulado.
    Route::post('questions/{question}/check', [QuestionController::class, 'check'])->middleware('throttle:60,1');

    // Rotas de questões que precisam de autenticação
    Route::post('questions', [QuestionController::class, 'store'])->middleware('role:admin,moderator');
    Route::put('questions/{question}', [QuestionController::class, 'update'])->middleware('role:admin,moderator');
    Route::delete('questions/{question}', [QuestionController::class, 'destroy'])->middleware('role:admin');

    // CRUD de editais (apenas store, update, destroy protegidos)
    Route::post('editais', [EditalController::class, 'store'])->middleware('role:admin,moderator');
    Route::put('editais/{id}', [EditalController::class, 'update'])->middleware('role:admin,moderator');
    Route::delete('editais/{id}', [EditalController::class, 'destroy'])->middleware('role:admin');

    // Área administrativa: leitura completa das questões (inclui gabarito e explicação).
    Route::middleware('role:admin,moderator')->prefix('admin')->group(function () {
        Route::get('questions', [AdminQuestionController::class, 'index']);
        Route::post('questions/bulk', [AdminQuestionController::class, 'bulkUpdate']);
        Route::get('questions/{question}', [AdminQuestionController::class, 'show']);
        Route::get('taxonomy', [AdminTaxonomyController::class, 'index']);
    });

    // Importação em lote: somente administradores.
    Route::middleware('role:admin')->prefix('admin/questions/import')->group(function () {
        Route::post('preview', [AdminQuestionImportController::class, 'preview']);
        Route::post('/', [AdminQuestionImportController::class, 'import']);
    });

    // Gerenciamento de usuários e papéis: somente administradores.
    Route::middleware('role:admin')->prefix('admin/users')->group(function () {
        Route::get('/', [AdminUserController::class, 'index']);
        Route::put('{user}/role', [AdminUserController::class, 'updateRole']);
        Route::delete('{user}', [AdminUserController::class, 'destroy']);
    });

    // Catálogo de assuntos e tópicos: leitura para conteúdo, escrita somente para admin.
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::post('subjects', [AdminTaxonomyController::class, 'storeSubject']);
        Route::put('subjects/{subject}', [AdminTaxonomyController::class, 'updateSubject']);
        Route::delete('subjects/{subject}', [AdminTaxonomyController::class, 'destroySubject']);
        Route::post('subjects/{subject}/topics', [AdminTaxonomyController::class, 'storeTopic']);
        Route::put('topics/{topic}', [AdminTaxonomyController::class, 'updateTopic']);
        Route::delete('topics/{topic}', [AdminTaxonomyController::class, 'destroyTopic']);
    });
});

// Rota de teste (pública)
Route::get('test', function () {
    return response()->json(['message' => 'API is working!']);
})->middleware('throttle:60,1');
