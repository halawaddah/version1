<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            // Project ID الأصلي في Taiga
            $table->unsignedBigInteger('taiga_project_id')->unique();

            // بيانات المشروع
            $table->string('name');
            $table->string('slug')->nullable();
            $table->text('description')->nullable();

            // رابط المشروع داخل Taiga
            $table->text('taiga_url')->nullable();

            // آخر وقت مزامنة
            $table->timestamp('received_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
