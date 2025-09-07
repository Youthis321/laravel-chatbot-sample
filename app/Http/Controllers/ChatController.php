<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use HalilCosdu\ChatBot\Facades\ChatBot;
use App\Models\Thread;
use App\Models\ThreadMessage;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    /**
     * Create a new chat thread
     */
    public function createThread(Request $request): JsonResponse
    {
        try {
            $subject = $request->input('subject', 'New Chat');
            $thread = ChatBot::createThread($subject);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'thread_id' => $thread->id,
                    'created_at' => $thread->created_at
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create thread: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send a message to a thread
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'thread_id' => 'required|exists:threads,id',
            'message' => 'required|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $threadId = $request->input('thread_id');
            $message = $request->input('message');

            // Send message to chatbot
            $response = ChatBot::updateThread($message, $threadId);

            return response()->json([
                'success' => true,
                'data' => [
                    'response' => $response->content,
                    'thread_id' => $threadId
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send message: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get thread messages
     */
    public function getThreadMessages(Request $request, $threadId): JsonResponse
    {
        try {
            $thread = Thread::findOrFail($threadId);
            $messages = $thread->threadMessages()->orderBy('created_at', 'asc')->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'thread_id' => $threadId,
                    'messages' => $messages
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get messages: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all threads
     */
    public function getThreads(): JsonResponse
    {
        try {
            $threads = Thread::with('threadMessages')->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => $threads
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get threads: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a thread
     */
    public function deleteThread($threadId): JsonResponse
    {
        try {
            $thread = Thread::findOrFail($threadId);
            $thread->delete();

            return response()->json([
                'success' => true,
                'message' => 'Thread deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete thread: ' . $e->getMessage()
            ], 500);
        }
    }
}
