<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ChatBot API Routes
Route::prefix('chat')->group(function () {
    // Create a new chat thread
    Route::post('/threads', [ChatController::class, 'createThread']);
    
    // Get all threads
    Route::get('/threads', [ChatController::class, 'getThreads']);
    
    // Get specific thread messages
    Route::get('/threads/{threadId}/messages', [ChatController::class, 'getThreadMessages']);
    
    // Send message to a thread
    Route::post('/threads/message', [ChatController::class, 'sendMessage']);
    
    // Delete a thread
    Route::delete('/threads/{threadId}', [ChatController::class, 'deleteThread']);
});
