<?php

namespace Database\Seeders;

use App\Models\AiPersona;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class AiPersonaSeeder extends Seeder
{
    /**
     * Seed persona AI default untuk keperluan pengujian dan operasional.
     */
    public function run(): void
    {
        $user = User::query()->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => Hash::make('password'),
            ]);
        }

        $personas = [
            [
                'name' => 'Asisten Teller Bank (Enterprise JSON)',
                'description' => 'Asisten kebijakan internal bank untuk pertanyaan teller berbasis dokumen SOP dengan keluaran JSON terstruktur.',
                'system_prompt' => $this->loadPrompt(config('ai.system_prompt_path')),
                'default_model' => null,
                'temperature' => 0.0,
                'top_p' => 0.9,
                'num_ctx' => 4096,
                'max_tokens' => null,
                'is_default' => true,
            ],
            [
                'name' => 'Asisten Rekrutmen',
                'description' => 'Membantu divisi HR menyusun job description, kriteria seleksi, dan panduan wawancara kandidat.',
                'system_prompt' => $this->loadPrompt('resources/prompts/hr_recruitment_assistant.txt'),
                'default_model' => null,
                'temperature' => 0.7,
                'top_p' => 0.9,
                'num_ctx' => 4096,
                'max_tokens' => 1024,
                'is_default' => false,
            ],
            [
                'name' => 'Asisten Payroll',
                'description' => 'Membantu divisi HR menjawab pertanyaan administrasi penggajian, tunjangan, lembur, dan potongan.',
                'system_prompt' => $this->loadPrompt('resources/prompts/hr_payroll_assistant.txt'),
                'default_model' => null,
                'temperature' => 0.2,
                'top_p' => 0.9,
                'num_ctx' => 4096,
                'max_tokens' => 1024,
                'is_default' => false,
            ],
        ];

        // Terapkan persona ke user pertama (dan seluruh user yang sudah ada jika belum memiliki persona).
        $users = User::query()->get();
        foreach ($users as $targetUser) {
            foreach ($personas as $personaData) {
                AiPersona::query()->firstOrCreate(
                    [
                        'user_id' => $targetUser->id,
                        'name' => $personaData['name'],
                    ],
                    $personaData
                );
            }
        }
    }

    protected function loadPrompt(string $relativePath): string
    {
        $fullPath = str_starts_with($relativePath, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $relativePath)
            ? $relativePath
            : base_path($relativePath);

        if (File::exists($fullPath)) {
            return trim(File::get($fullPath));
        }

        return '';
    }
}
