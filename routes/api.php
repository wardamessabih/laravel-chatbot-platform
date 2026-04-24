<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\BotController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\IntentController;
use App\Http\Controllers\Api\EntityController;
use App\Http\Controllers\Api\AnalyticsController;

Route::prefix('v1')->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/refresh', [AuthController::class, 'refresh']);
        });
    });

    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('profile')->group(function () {
            Route::get('/', [ProfileController::class, 'show']);
            Route::put('/', [ProfileController::class, 'update']);
            Route::put('/email', [ProfileController::class, 'updateEmail']);
            Route::put('/password', [ProfileController::class, 'updatePassword']);
            Route::delete('/account', [ProfileController::class, 'deleteAccount']);
            Route::get('/chats', [ProfileController::class, 'myChats']);
            Route::get('/bots', [ProfileController::class, 'myBots']);
            Route::get('/activity', [ProfileController::class, 'activity']);
        });

        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::post('/', [UserController::class, 'store']);
            Route::get('/{id}', [UserController::class, 'show']);
            Route::put('/{id}', [UserController::class, 'update']);
            Route::put('/{id}/password', [UserController::class, 'updatePassword']);
            Route::delete('/{id}', [UserController::class, 'destroy']);
            Route::post('/{id}/toggle-active', [UserController::class, 'toggleActive']);
            Route::get('/{id}/stats', [UserController::class, 'stats']);
        });

        Route::prefix('bots')->group(function () {
            Route::get('/', [BotController::class, 'index']);
            Route::post('/', [BotController::class, 'store']);
            Route::get('/{id}', [BotController::class, 'show']);
            Route::put('/{id}', [BotController::class, 'update']);
            Route::delete('/{id}', [BotController::class, 'destroy']);
            
            Route::get('/{botId}/intents', [IntentController::class, 'index']);
            Route::post('/{botId}/intents', [IntentController::class, 'store']);
            
            Route::get('/{botId}/entities', [EntityController::class, 'index']);
            Route::post('/{botId}/entities', [EntityController::class, 'store']);
            
            Route::get('/{botId}/analytics', [AnalyticsController::class, 'overview']);
            Route::get('/{botId}/analytics/messages', [AnalyticsController::class, 'messages']);
            Route::get('/{botId}/analytics/chats', [AnalyticsController::class, 'chats']);
            Route::get('/{botId}/analytics/intents', [AnalyticsController::class, 'intents']);
            Route::get('/{botId}/analytics/export', [AnalyticsController::class, 'export']);
        });

        Route::prefix('intents')->group(function () {
            Route::get('/{id}', [IntentController::class, 'show']);
            Route::put('/{id}', [IntentController::class, 'update']);
            Route::delete('/{id}', [IntentController::class, 'destroy']);
        });

        Route::prefix('entities')->group(function () {
            Route::get('/{id}', [EntityController::class, 'show']);
            Route::put('/{id}', [EntityController::class, 'update']);
            Route::delete('/{id}', [EntityController::class, 'destroy']);
            Route::post('/{id}/test', [EntityController::class, 'test']);
        });

        Route::prefix('chats')->group(function () {
            Route::get('/', [ChatController::class, 'index']);
            Route::post('/', [ChatController::class, 'store']);
            Route::get('/{id}', [ChatController::class, 'show']);
            Route::post('/{id}/message', [ChatController::class, 'sendMessage']);
            Route::get('/{id}/messages', [ChatController::class, 'getMessages']);
            Route::post('/{id}/close', [ChatController::class, 'close']);
            Route::post('/{id}/rate', [ChatController::class, 'rate']);
            Route::post('/{id}/escalate', [ChatController::class, 'escalate']);
        });
    });
});