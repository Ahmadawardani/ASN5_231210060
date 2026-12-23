<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Prompt & Konteks Dokumen Enterprise
    |--------------------------------------------------------------------------
    |
    | Seluruh system prompt, dokumen referensi internal, dan parameter default
    | chat dimuat dari konfigurasi/env agar tidak ada nilai yang ter-hardcode
    | di dalam controller maupun service.
    |
    */
    'system_prompt_path' => env('AI_SYSTEM_PROMPT_PATH', 'resources/prompts/enterprise_bank_assistant.txt'),

    'knowledge_document_path' => env('AI_KNOWLEDGE_DOCUMENT_PATH', 'resources/documents/sop_limit_transfer_bank.txt'),

    'default_temperature' => (float) env('AI_CHAT_TEMPERATURE', 0.0),

    'default_top_p' => (float) env('AI_CHAT_TOP_P', 0.9),

    'default_num_ctx' => (int) env('AI_CHAT_NUM_CTX', 4096),

    'default_max_tokens' => ($maxTokens = env('AI_CHAT_MAX_TOKENS')) !== null && $maxTokens !== ''
        ? (int) $maxTokens
        : null,

    'default_response_format' => env('AI_CHAT_RESPONSE_FORMAT', 'json'),
];
