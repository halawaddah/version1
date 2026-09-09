<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedBigInteger('taiga_project_id')
                ->nullable()
                ->change();
        });

        Schema::table('user_stories', function (Blueprint $table) {
            $table->unsignedBigInteger('taiga_user_story_id')
                ->nullable()
                ->change();

            $table->unsignedBigInteger('taiga_project_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedBigInteger('taiga_project_id')
                ->nullable(false)
                ->change();
        });

        Schema::table('user_stories', function (Blueprint $table) {
            $table->unsignedBigInteger('taiga_user_story_id')
                ->nullable(false)
                ->change();

            $table->unsignedBigInteger('taiga_project_id')
                ->nullable(false)
                ->change();
        });
    }
};
