<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Original User Story
            |--------------------------------------------------------------------------
            */

            $table->foreignId('user_story_id')
                ->constrained('user_stories')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | AI Model Configuration Used
            |--------------------------------------------------------------------------
            |
            | Nullable so assessment history can remain even if an
            | AI model configuration is later removed.
            |
            */

            $table->foreignId('ai_model_config_id')
                ->nullable()
                ->constrained('ai_model_configs')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Prompt Version Used
            |--------------------------------------------------------------------------
            */

            $table->foreignId('prompt_template_version_id')
                ->nullable()
                ->constrained('prompt_template_versions')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Prompt Version Snapshot
            |--------------------------------------------------------------------------
            |
            | We also keep the numeric version used during analysis.
            | This preserves traceability even if the referenced
            | prompt version is later unavailable.
            |
            */

            $table->unsignedInteger('prompt_version')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Assessment Process Status
            |--------------------------------------------------------------------------
            |
            | Expected Sprint 2 values:
            | pending, processing, completed, failed
            |
            */

            $table->string('status')->default('pending');

            /*
            |--------------------------------------------------------------------------
            | Structured LLM Result
            |--------------------------------------------------------------------------
            */

            $table->json('raw_response')->nullable();

            /*
            |--------------------------------------------------------------------------
            | AI Explanation
            |--------------------------------------------------------------------------
            */

            $table->longText('ai_explanation')->nullable();

            /*
            |--------------------------------------------------------------------------
            | User Who Started the Analysis
            |--------------------------------------------------------------------------
            */

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Analysis Completion Time
            |--------------------------------------------------------------------------
            */

            $table->timestamp('analyzed_at')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index('status');
            $table->index('analyzed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_assessments');
    }
};
