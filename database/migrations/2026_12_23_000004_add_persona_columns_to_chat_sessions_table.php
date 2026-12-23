<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->foreignId('ai_persona_id')
                ->nullable()
                ->after('user_id')
                ->constrained('ai_personas')
                ->nullOnDelete();
            $table->longText('system_prompt')->nullable()->after('ai_persona_id');
            $table->float('temperature')->nullable()->after('system_prompt');
            $table->float('top_p')->nullable()->after('temperature');
            $table->integer('num_ctx')->nullable()->after('top_p');
            $table->integer('max_tokens')->nullable()->after('num_ctx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ai_persona_id');
            $table->dropColumn([
                'system_prompt',
                'temperature',
                'top_p',
                'num_ctx',
                'max_tokens',
            ]);
        });
    }
};
