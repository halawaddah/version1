<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_templates', function (Blueprint $table) {
            $table->id();

            // Friendly template name
            $table->string('name');

            // Stable identifier used internally
            $table->string('slug')->unique();

            // Optional description of the template purpose
            $table->text('description')->nullable();

            // Determines whether this template can be used
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_templates');
    }
};
