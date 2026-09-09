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
        Schema::create('user_stories', function (Blueprint $table) {
            $table->id();

            // IDs القادمة من Taiga
            $table->unsignedBigInteger('taiga_user_story_id')->unique();
            $table->unsignedBigInteger('taiga_ref')->nullable();
            $table->unsignedBigInteger('taiga_project_id');

            // بيانات الـ User Story
            $table->string('subject');
            $table->text('description')->nullable();
            $table->string('status')->nullable();

            // رابط الـ User Story داخل Taiga
            $table->text('taiga_url')->nullable();

            // وقت استقبالها من Taiga
            $table->timestamp('received_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_stories');
    }
};
