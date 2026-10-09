<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_model_configs', function (Blueprint $table) {
            $table->id();

            // Friendly configuration name
            $table->string('name');

            // LLM provider, e.g. openai, anthropic, local
            $table->string('provider');

            // Model identifier
            $table->string('model');

            // Optional custom API endpoint
            $table->string('base_url')->nullable();

            // Stored encrypted through the model cast
            $table->text('api_key')->nullable();

            // Temperature, max_tokens, timeout, etc.
            $table->json('request_parameters')->nullable();

            // Determines which configuration is currently enabled
            $table->boolean('is_active')->default(false);

            $table->timestamps();

            $table->index('provider');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_model_configs');
    }
};
