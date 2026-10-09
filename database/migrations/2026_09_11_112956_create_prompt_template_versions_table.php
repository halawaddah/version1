<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_template_versions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('prompt_template_id')
                ->constrained('prompt_templates')
                ->cascadeOnDelete();

            $table->unsignedInteger('version');

            $table->longText('content');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['prompt_template_id', 'version'],
                'prompt_template_version_unique'
            );

            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_template_versions');
    }
};
