<?php

namespace App\Http\Controllers;

use App\Models\AiPersona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PersonaController extends Controller
{
    /**
     * Menampilkan daftar persona AI milik pengguna yang sedang login.
     */
    public function index(Request $request): View|JsonResponse
    {
        $personas = $request->user()
            ->aiPersonas()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $personas,
            ]);
        }

        return view('personas.index', [
            'personas' => $personas,
            'defaultModel' => config('services.ollama.default_model'),
        ]);
    }

    /**
     * Menampilkan formulir pembuatan persona AI baru.
     */
    public function create(): View
    {
        return view('personas.create', [
            'defaultModel' => config('services.ollama.default_model'),
        ]);
    }

    /**
     * Menyimpan persona AI baru beserta validasi parameter model.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validatePersona($request);

        $persona = DB::transaction(function () use ($request, $validated): AiPersona {
            $isDefault = $request->boolean('is_default');

            if ($isDefault) {
                $request->user()->aiPersonas()->update(['is_default' => false]);
            }

            return $request->user()->aiPersonas()->create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'system_prompt' => $validated['system_prompt'],
                'default_model' => $validated['default_model'] ?? null,
                'temperature' => (float) $validated['temperature'],
                'top_p' => (float) $validated['top_p'],
                'num_ctx' => (int) $validated['num_ctx'],
                'max_tokens' => isset($validated['max_tokens']) ? (int) $validated['max_tokens'] : null,
                'is_default' => $isDefault,
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Persona AI berhasil dibuat.',
                'data' => $persona,
            ], 201);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona AI berhasil dibuat.');
    }

    /**
     * Menampilkan formulir edit persona AI.
     */
    public function edit(Request $request, AiPersona $persona): View
    {
        abort_unless($persona->user_id === $request->user()->id, 403);

        return view('personas.edit', [
            'persona' => $persona,
            'defaultModel' => config('services.ollama.default_model'),
        ]);
    }

    /**
     * Memperbarui data dan parameter persona AI.
     */
    public function update(Request $request, AiPersona $persona): RedirectResponse|JsonResponse
    {
        abort_unless($persona->user_id === $request->user()->id, 403);

        $validated = $this->validatePersona($request);

        $updated = DB::transaction(function () use ($request, $persona, $validated): AiPersona {
            $isDefault = $request->boolean('is_default');

            if ($isDefault) {
                $request->user()
                    ->aiPersonas()
                    ->where('id', '!=', $persona->id)
                    ->update(['is_default' => false]);
            }

            $persona->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'system_prompt' => $validated['system_prompt'],
                'default_model' => $validated['default_model'] ?? null,
                'temperature' => (float) $validated['temperature'],
                'top_p' => (float) $validated['top_p'],
                'num_ctx' => (int) $validated['num_ctx'],
                'max_tokens' => isset($validated['max_tokens']) ? (int) $validated['max_tokens'] : null,
                'is_default' => $isDefault,
            ]);

            return $persona->fresh();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Persona AI berhasil diperbarui.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona AI berhasil diperbarui.');
    }

    /**
     * Menghapus persona AI milik pengguna.
     */
    public function destroy(Request $request, AiPersona $persona): RedirectResponse|JsonResponse
    {
        abort_unless($persona->user_id === $request->user()->id, 403);

        $persona->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Persona AI berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona AI berhasil dihapus.');
    }

    /**
     * Validasi aturan input persona sesuai spesifikasi Soal 2.
     *
     * @return array<string, mixed>
     */
    protected function validatePersona(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'system_prompt' => ['required', 'string', 'max:5000'],
            'default_model' => ['nullable', 'string', 'max:100'],
            'temperature' => ['required', 'numeric', 'between:0,2'],
            'top_p' => ['required', 'numeric', 'between:0,1'],
            'num_ctx' => ['required', 'integer', 'min:512', 'max:32768'],
            'max_tokens' => ['nullable', 'integer', 'min:1'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }
}
