# Laravel ChatBot dengan GROQ API - Panduan Lengkap

## 📋 Daftar Isi
1. [Instalasi](#instalasi)
2. [Konfigurasi](#konfigurasi)
3. [Setup Database](#setup-database)
4. [Membuat Controller](#membuat-controller)
5. [Setup Routes](#setup-routes)
6. [Frontend Interface](#frontend-interface)
7. [Testing](#testing)
8. [API Endpoints](#api-endpoints)
9. [Troubleshooting](#troubleshooting)

---

## 🚀 Instalasi

### 1. Install Package
```bash
composer require halilcosdu-modification/laravel-chatbot
```

### 2. Publish Config dan Migrations
```bash
php artisan vendor:publish --all
```

### 3. Copy Config File
```bash
copy vendor\halilcosdu-modification\laravel-chatbot\config\chatbot.php config\chatbot.php
```

---

## ⚙️ Konfigurasi

### 1. Environment Variables (.env)
```env
# GROQ API Configuration
CHATBOT_PROVIDER=groq
GROQ_API_KEY=your_groq_api_key_here
GROQ_MODEL=llama-3.1-8b-instant

# OpenAI API Key (Required even for GROQ)
OPENAI_API_KEY=dummy_key_for_groq
```

### 2. Bootstrap Configuration (bootstrap/app.php)
```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',  // ← Tambahkan ini
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

### 3. Generate Application Key
```bash
php artisan key:generate
```

---

## 🗄️ Setup Database

### 1. Konfigurasi Database (.env)
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_chatbot
DB_USERNAME=root
DB_PASSWORD=
```

### 2. Jalankan Migrations
```bash
php artisan migrate
```

### 3. Buat Model Custom (Opsional)
```bash
php artisan make:model Thread
php artisan make:model ThreadMessage
```

**app/Models/Thread.php:**
```php
<?php

namespace App\Models;

use HalilCosdu\ChatBot\Models\Thread as BaseThread;
use Database\Factories\ThreadFactory;

class Thread extends BaseThread
{
    protected static function newFactory()
    {
        return ThreadFactory::new();
    }
}
```

**app/Models/ThreadMessage.php:**
```php
<?php

namespace App\Models;

use HalilCosdu\ChatBot\Models\ThreadMessage as BaseThreadMessage;
use Database\Factories\ThreadMessageFactory;

class ThreadMessage extends BaseThreadMessage
{
    protected static function newFactory()
    {
        return ThreadMessageFactory::new();
    }
}
```

### 4. Update Config (config/chatbot.php)
```php
use App\Models\Thread;
use App\Models\ThreadMessage;

return [
    'provider' => env('CHATBOT_PROVIDER', 'groq'),
    'groq_api_key' => env('GROQ_API_KEY'),
    'groq_model' => env('GROQ_MODEL', 'llama-3.1-8b-instant'),
    'models' => [
        'thread' => env('CHATBOT_THREAD_MODEL', Thread::class),
        'thread_messages' => env('CHATBOT_THREAD_MESSAGE_MODEL', ThreadMessage::class),
    ],
];
```

---

## 🎮 Membuat Controller

### 1. Buat ChatController
```bash
php artisan make:controller ChatController
```

### 2. Implementasi ChatController
```php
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
```

---

## 🛣️ Setup Routes

### 1. API Routes (routes/api.php)
```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;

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
```

### 2. Web Routes (routes/web.php)
```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ChatBot Frontend Route
Route::get('/chat', function () {
    return view('chat');
});
```

---

## 🎨 Frontend Interface

### 1. Buat View (resources/views/chat.blade.php)
```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laravel ChatBot - GROQ AI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100">
        <!-- Header -->
        <div class="bg-white shadow-sm border-b">
            <div class="max-w-4xl mx-auto px-4 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full flex items-center justify-center">
                            <i class="fas fa-robot text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-xl font-bold text-gray-800">Laravel ChatBot</h1>
                            <p class="text-sm text-gray-500">Powered by GROQ AI</p>
                        </div>
                    </div>
                    <button onclick="newChat()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center space-x-2">
                        <i class="fas fa-plus"></i>
                        <span>New Chat</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Main Chat Area -->
        <div class="max-w-4xl mx-auto px-4 py-6">
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <!-- Chat Messages -->
                <div id="chatMessages" class="h-96 overflow-y-auto p-6 space-y-4">
                    <!-- Welcome Message -->
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-robot text-white text-2xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-800 mb-2">Welcome to Laravel ChatBot!</h2>
                        <p class="text-gray-600">Start a conversation by typing a message below.</p>
                    </div>
                </div>

                <!-- Input Area -->
                <div class="border-t bg-gray-50 p-4">
                    <form id="chatForm" class="flex space-x-3">
                        <div class="flex-1">
                            <input 
                                type="text" 
                                id="messageInput" 
                                placeholder="Type your message here..." 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all duration-200"
                                required
                            >
                        </div>
                        <button 
                            type="submit" 
                            class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition-colors duration-200 flex items-center space-x-2"
                        >
                            <i class="fas fa-paper-plane"></i>
                            <span>Send</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentThreadId = null;

        // Initialize chat
        document.addEventListener('DOMContentLoaded', function() {
            createNewThread();
        });

        // Create new thread
        async function createNewThread() {
            try {
                const response = await fetch('/api/chat/threads', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ subject: 'New Chat' })
                });

                const data = await response.json();
                if (data.success) {
                    currentThreadId = data.data.thread_id;
                } else {
                    showError('Failed to create new chat thread');
                }
            } catch (error) {
                showError('Error creating new chat thread: ' + error.message);
            }
        }

        // Send message
        document.getElementById('chatForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (!message) return;
            
            if (!currentThreadId) {
                await createNewThread();
                if (!currentThreadId) return;
            }

            // Add user message to chat
            addMessage(message, 'user');
            messageInput.value = '';
            
            // Send message to API
            try {
                const response = await fetch('/api/chat/threads/message', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        thread_id: currentThreadId,
                        message: message
                    })
                });

                const data = await response.json();
                
                if (data.success) {
                    addMessage(data.data.response, 'bot');
                } else {
                    addMessage('Sorry, I encountered an error. Please try again.', 'bot', true);
                }
            } catch (error) {
                addMessage('Sorry, I encountered an error. Please try again.', 'bot', true);
            }
        });

        // Add message to chat
        function addMessage(message, sender, isError = false) {
            const chatMessages = document.getElementById('chatMessages');
            
            // Remove welcome message if it exists
            const welcomeMessage = chatMessages.querySelector('.text-center');
            if (welcomeMessage) {
                welcomeMessage.remove();
            }
            
            const messageDiv = document.createElement('div');
            messageDiv.className = `flex ${sender === 'user' ? 'justify-end' : 'justify-start'}`;
            
            const bubbleClass = sender === 'user' 
                ? 'bg-blue-500 text-white' 
                : isError 
                    ? 'bg-red-100 text-red-800 border border-red-200' 
                    : 'bg-gray-100 text-gray-800';
            
            messageDiv.innerHTML = `
                <div class="max-w-xs lg:max-w-md px-4 py-2 rounded-lg shadow-sm ${bubbleClass}">
                    <p class="text-sm">${escapeHtml(message)}</p>
                </div>
            `;
            
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // New chat function
        function newChat() {
            clearChat();
            createNewThread();
        }

        // Clear chat messages
        function clearChat() {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.innerHTML = `
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-robot text-white text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Welcome to Laravel ChatBot!</h2>
                    <p class="text-gray-600">Start a conversation by typing a message below.</p>
                </div>
            `;
        }

        // Show error message
        function showError(message) {
            const chatMessages = document.getElementById('chatMessages');
            const errorDiv = document.createElement('div');
            errorDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4';
            errorDiv.textContent = message;
            chatMessages.appendChild(errorDiv);
        }

        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
```

---

## 🧪 Testing

### 1. Buat Factory Files
```bash
php artisan make:factory ThreadFactory
php artisan make:factory ThreadMessageFactory
```

### 2. Implementasi Factory Files
**database/factories/ThreadFactory.php:**
```php
<?php

namespace Database\Factories;

use App\Models\Thread;
use Illuminate\Database\Eloquent\Factories\Factory;

class ThreadFactory extends Factory
{
    protected $model = Thread::class;

    public function definition(): array
    {
        return [
            'owner_id' => 1,
            'subject' => $this->faker->sentence(3),
            'remote_thread_id' => $this->faker->uuid(),
        ];
    }
}
```

**database/factories/ThreadMessageFactory.php:**
```php
<?php

namespace Database\Factories;

use App\Models\ThreadMessage;
use App\Models\Thread;
use Illuminate\Database\Eloquent\Factories\Factory;

class ThreadMessageFactory extends Factory
{
    protected $model = ThreadMessage::class;

    public function definition(): array
    {
        return [
            'thread_id' => Thread::factory(),
            'role' => $this->faker->randomElement(['user', 'assistant']),
            'content' => $this->faker->paragraph(2),
        ];
    }
}
```

### 3. Buat Test File
```bash
php artisan make:test ChatControllerTest
```

### 4. Jalankan Tests
```bash
php artisan test --filter=ChatControllerTest
```

---

## 📡 API Endpoints

### 1. Create Thread
```http
POST /api/chat/threads
Content-Type: application/json

{
    "subject": "Hello, this is my first message"
}
```

**Response:**
```json
{
    "success": true,
    "data": {
        "thread_id": 1,
        "created_at": "2025-09-07T12:49:05.000000Z"
    }
}
```

### 2. Send Message
```http
POST /api/chat/threads/message
Content-Type: application/json

{
    "thread_id": 1,
    "message": "How are you today?"
}
```

**Response:**
```json
{
    "success": true,
    "data": {
        "response": "I'm doing well, thank you for asking!",
        "thread_id": 1
    }
}
```

### 3. Get Thread Messages
```http
GET /api/chat/threads/1/messages
```

**Response:**
```json
{
    "success": true,
    "data": {
        "thread_id": 1,
        "messages": [
            {
                "id": 1,
                "thread_id": 1,
                "role": "user",
                "content": "Hello, this is my first message",
                "created_at": "2025-09-07T12:49:05.000000Z"
            },
            {
                "id": 2,
                "thread_id": 1,
                "role": "assistant",
                "content": "Hello! How can I help you today?",
                "created_at": "2025-09-07T12:49:06.000000Z"
            }
        ]
    }
}
```

### 4. Get All Threads
```http
GET /api/chat/threads
```

### 5. Delete Thread
```http
DELETE /api/chat/threads/1
```

---

## 🔧 Troubleshooting

### 1. Error: "The OpenAI API Key is missing"
**Solusi:** Tambahkan dummy OpenAI API key ke .env:
```env
OPENAI_API_KEY=dummy_key_for_groq
```

### 2. Error: "Call to undefined method completions()"
**Solusi:** Edit file `vendor/halilcosdu-modification/laravel-chatbot/src/Services/Groq/ChatService.php`:
```php
// Ganti dari:
$response = $this->client->chat()->completions()->create([

// Menjadi:
$response = $this->client->chat()->create([
```

### 3. Error: "API routes not found (404)"
**Solusi:** Pastikan `bootstrap/app.php` menginclude API routes:
```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',  // ← Pastikan ini ada
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

### 4. Error: "Factory class not found"
**Solusi:** Buat model custom yang extends dari package models dan tambahkan method `newFactory()`.

### 5. Error: "Relationship 'messages' not found"
**Solusi:** Gunakan `threadMessages()` bukan `messages()` untuk relationship.

---

## 🚀 Menjalankan Aplikasi

### 1. Start Server
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### 2. Akses Aplikasi
- **Frontend Chat:** http://localhost:8000/chat
- **API Base URL:** http://localhost:8000/api/chat/

### 3. Test API
```bash
# Test create thread
curl -X POST http://localhost:8000/api/chat/threads \
  -H "Content-Type: application/json" \
  -d '{"subject": "Hello"}'

# Test send message
curl -X POST http://localhost:8000/api/chat/threads/message \
  -H "Content-Type: application/json" \
  -d '{"thread_id": 1, "message": "How are you?"}'
```

---

## 📝 Catatan Penting

1. **GROQ API Key:** Dapatkan dari https://console.groq.com/
2. **Model GROQ:** Default menggunakan `llama-3.1-8b-instant`
3. **Database:** Pastikan MySQL/SQLite sudah dikonfigurasi
4. **CORS:** Jika menggunakan frontend terpisah, konfigurasi CORS di Laravel
5. **Rate Limiting:** Pertimbangkan menambahkan rate limiting untuk API endpoints

---

## 🎯 Fitur yang Tersedia

- ✅ Create chat threads
- ✅ Send messages dengan GROQ AI
- ✅ Get conversation history
- ✅ Delete threads
- ✅ Beautiful frontend interface
- ✅ RESTful API endpoints
- ✅ Comprehensive testing
- ✅ Error handling
- ✅ Validation

---

**Selamat menggunakan Laravel ChatBot dengan GROQ AI! 🎉**
