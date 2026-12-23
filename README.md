# LLMApps — Integrasi Ollama ke Laravel 12 (ASN 5)

Aplikasi web **Laravel 12 + Breeze + AdminLTE v4 + Ollama** untuk manajemen Persona AI dan Sesi Chat Enterprise berbasis dokumen SOP internal.

## Konfigurasi Lingkungan (`.env`)

Proyek ini dikonfigurasi tanpa nilai *hardcode* (seluruh base URL, nama model default, timeout, serta path system prompt dan dokumen konteks dimuat dari `config/services.php`, `config/ai.php`, dan `.env`).

Mode lokal (tanpa VPS) menggunakan Ollama `qwen2.5-coder:3b`:

```env
OLLAMA_BASE_URL=http://127.0.0.1:11434
OLLAMA_DEFAULT_MODEL=qwen2.5-coder:3b
OLLAMA_TIMEOUT=600
```

> Untuk arsitektur VPS melalui SSH tunnel (`http://127.0.0.1:11435`), lihat perintah pada [scripts/ollama-tunnel.sh](scripts/ollama-tunnel.sh).

## Struktur Utama ASN 5

- **Soal 1 (Konfigurasi & Service Ollama)**:
  - `config/services.php` (blok `ollama`)
  - `.env.example`
  - `scripts/ollama-tunnel.sh` (SSH tunnel port `11435 -> 11434` & setup VPS)
  - `app/Services/OllamaService.php` (`chat(string $model, array $messages, array $options = []): string`)
- **Soal 2 (Persona AI)**:
  - Migrations: `create_chat_sessions_table`, `create_chat_messages_table`, `create_ai_personas_table`, `add_persona_columns_to_chat_sessions_table`
  - Export SQL: `database/sql/asn5_schema_and_seed.sql`
  - Models: `App\Models\AiPersona`, `App\Models\User`, `App\Models\ChatSession`, `App\Models\ChatMessage`
  - Controller & Views: `App\Http\Controllers\PersonaController` (resource except `show`) & `resources/views/personas/*`
- **Soal 3 (Sesi Chat Enterprise & Prompt)**:
  - File System Prompt: `resources/prompts/enterprise_bank_assistant.txt`
  - Dokumen Referensi Internal: `resources/documents/sop_limit_transfer_bank.txt`
  - Konfigurasi AI: `config/ai.php`
  - Controller & Views: `App\Http\Controllers\ChatController` & `resources/views/chat/index.blade.php`
- **Laporan Jawaban & Bukti Eksekusi Mentah**:
  - `docs/ASN5_Jawaban_Dan_Bukti_Eksekusi.md`
  - Laporan Word: `C:\LLMApps\Laporan_ASN5_LLM_For_Businesses.docx`
- **Desain Antarmuka (`heydamir/unslop`)**:
  - Token & tema graphite/cobalt: `public/css/unslop.css` & `public/images/llm-mark.svg`
  - Konfigurasi AdminLTE v4 & menu: `config/adminlte.php`
  - Views: `resources/views/dashboard.blade.php`, `resources/views/chat/index.blade.php`, `resources/views/personas/*`, `resources/views/auth/*`
  - Mengadopsi metodologi [heydamir/unslop](https://github.com/heydamir/unslop) oleh Damir Sokolovsky ([@heydamir](https://x.com/heydamir)), berlisensi CC BY 4.0.

## Menjalankan Proyek & Pengujian

```bash
php artisan migrate --seed
php artisan test
php artisan serve
```
