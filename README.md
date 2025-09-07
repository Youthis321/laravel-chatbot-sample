# Laravel ChatBot dengan GROQ AI

ChatBot Laravel yang terintegrasi dengan GROQ API untuk memberikan pengalaman chat AI yang powerful.

## 🚀 Quick Start

### 1. Install & Setup
```bash
# Install package
composer require halilcosdu-modification/laravel-chatbot

# Publish config & migrations
php artisan vendor:publish --all

# Copy chatbot config
copy vendor\halilcosdu-modification\laravel-chatbot\config\chatbot.php config\chatbot.php

# Setup environment
echo "CHATBOT_PROVIDER=groq" >> .env
echo "GROQ_API_KEY=your_groq_api_key_here" >> .env
echo "GROQ_MODEL=llama-3.1-8b-instant" >> .env
echo "OPENAI_API_KEY=dummy_key_for_groq" >> .env

# Generate app key
php artisan key:generate

# Setup database
php artisan migrate
```

### 2. Fix GROQ Integration
Edit `vendor/halilcosdu-modification/laravel-chatbot/src/Services/Groq/ChatService.php`:
```php
// Ganti dari:
$response = $this->client->chat()->completions()->create([

// Menjadi:
$response = $this->client->chat()->create([
```

### 3. Setup Routes
Edit `bootstrap/app.php`:
```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',  // ← Tambahkan ini
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

### 4. Create API Routes
Buat `routes/api.php`:
```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;

Route::prefix('chat')->group(function () {
    Route::post('/threads', [ChatController::class, 'createThread']);
    Route::get('/threads', [ChatController::class, 'getThreads']);
    Route::get('/threads/{threadId}/messages', [ChatController::class, 'getThreadMessages']);
    Route::post('/threads/message', [ChatController::class, 'sendMessage']);
    Route::delete('/threads/{threadId}', [ChatController::class, 'deleteThread']);
});
```

### 5. Create Controller
```bash
php artisan make:controller ChatController
```

Implementasi ChatController dengan methods:
- `createThread()` - Buat thread baru
- `sendMessage()` - Kirim pesan
- `getThreadMessages()` - Ambil pesan thread
- `getThreads()` - Ambil semua thread
- `deleteThread()` - Hapus thread

### 6. Start Server
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

## 📡 API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/chat/threads` | Create new thread |
| GET | `/api/chat/threads` | Get all threads |
| GET | `/api/chat/threads/{id}/messages` | Get thread messages |
| POST | `/api/chat/threads/message` | Send message |
| DELETE | `/api/chat/threads/{id}` | Delete thread |

## 🎯 Example Usage

### Create Thread
```bash
curl -X POST http://localhost:8000/api/chat/threads \
  -H "Content-Type: application/json" \
  -d '{"subject": "Hello"}'
```

### Send Message
```bash
curl -X POST http://localhost:8000/api/chat/threads/message \
  -H "Content-Type: application/json" \
  -d '{"thread_id": 1, "message": "How are you?"}'
```

## 🎨 Frontend

Akses chat interface di: `http://localhost:8000/chat`

## 🧪 Testing

```bash
# Run tests
php artisan test --filter=ChatControllerTest

# Create factories
php artisan make:factory ThreadFactory
php artisan make:factory ThreadMessageFactory
```

## 🔧 Troubleshooting

### Common Issues:

1. **"OpenAI API Key missing"** → Tambahkan `OPENAI_API_KEY=dummy_key_for_groq` ke .env
2. **"completions() method not found"** → Edit ChatService.php seperti di step 2
3. **"API routes not found"** → Pastikan api routes di bootstrap/app.php
4. **"Factory class not found"** → Buat model custom dengan newFactory() method

## 📚 Documentation

Lihat `LARAVEL_CHATBOT_GUIDE.md` untuk dokumentasi lengkap.

## 🎉 Features

- ✅ GROQ AI Integration
- ✅ RESTful API
- ✅ Beautiful Frontend
- ✅ Thread Management
- ✅ Message History
- ✅ Error Handling
- ✅ Comprehensive Testing

---

**Happy Chatting! 🤖💬**