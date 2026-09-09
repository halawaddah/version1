<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'integration_id')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->foreignId('integration_id')
                    ->nullable()
                    ->constrained('integrations')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('user_stories', 'integration_id')) {
            Schema::table('user_stories', function (Blueprint $table) {
                $table->foreignId('integration_id')
                    ->nullable()
                    ->constrained('integrations')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('user_stories', 'integration_id')) {
            Schema::table('user_stories', function (Blueprint $table) {
                $table->dropConstrainedForeignId('integration_id');
            });
        }

        if (Schema::hasColumn('projects', 'integration_id')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropConstrainedForeignId('integration_id');
            });
        }
    }
};
