
<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PersonaController;

// Halaman utama
Route::get('/', function () {
    return redirect()->route('login');
});

// Route untuk pengguna yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.process');
});

// Route untuk pengguna yang sudah login
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $sopRelativePath = (string) config('ai.knowledge_document_path');
        $sopFullPath = $sopRelativePath !== '' ? base_path($sopRelativePath) : '';
        $sopContent = ($sopFullPath !== '' && File::exists($sopFullPath))
            ? trim(File::get($sopFullPath))
            : '';

        return view('dashboard', [
            'personaCount' => $user->aiPersonas()->count(),
            'sessionCount' => $user->chatSessions()->count(),
            'defaultPersona' => $user->aiPersonas()->where('is_default', true)->first(),
            'recentSessions' => $user->chatSessions()
                ->with('aiPersona:id,name')
                ->withCount('messages')
                ->latest('updated_at')
                ->take(5)
                ->get(),
            'ollamaBaseUrl' => config('services.ollama.base_url'),
            'ollamaModel' => config('services.ollama.default_model'),
            'ollamaTimeout' => config('services.ollama.timeout'),
            'sopContent' => $sopContent,
            'sopPath' => $sopRelativePath,
        ]);
    })->name('dashboard');

    Route::resource('personas', PersonaController::class)->except(['show']);

    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat', [ChatController::class, 'store'])->name('chat.store');
    Route::get('/chat/{chatSession}', [ChatController::class, 'show'])->name('chat.show');
    Route::delete('/chat/{chatSession}', [ChatController::class, 'destroy'])->name('chat.destroy');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
});
