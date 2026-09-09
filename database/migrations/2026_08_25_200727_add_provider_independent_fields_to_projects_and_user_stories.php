<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('external_id', 191)->nullable();
            $table->text('external_url')->nullable();

            $table->unique(
                ['integration_id', 'external_id'],
                'projects_integration_external_unique'
            );
        });

        Schema::table('user_stories', function (Blueprint $table) {
            $table->foreignId('project_id')
                ->nullable()
                ->constrained('projects')
                ->nullOnDelete();

            $table->string('external_id', 191)->nullable();
            $table->string('external_ref', 191)->nullable();
            $table->text('external_url')->nullable();

            $table->unique(
                ['integration_id', 'external_id'],
                'user_stories_integration_external_unique'
            );
        });

        /*
         * Copy existing Taiga identifiers into
         * provider-independent columns.
         */
        DB::table('projects')
            ->whereNotNull('taiga_project_id')
            ->update([
                'external_id' => DB::raw('taiga_project_id'),
                'external_url' => DB::raw('taiga_url'),
            ]);

        DB::table('user_stories')
            ->whereNotNull('taiga_user_story_id')
            ->update([
                'external_id' => DB::raw('taiga_user_story_id'),
                'external_ref' => DB::raw('taiga_ref'),
                'external_url' => DB::raw('taiga_url'),
            ]);

        /*
         * Convert the old external project relationship
         * into a normal local database relationship.
         */
        $projects = DB::table('projects')
            ->select(
                'id',
                'integration_id',
                'taiga_project_id'
            )
            ->whereNotNull('taiga_project_id')
            ->get();

        foreach ($projects as $project) {
            DB::table('user_stories')
                ->where('integration_id', $project->integration_id)
                ->where('taiga_project_id', $project->taiga_project_id)
                ->update([
                    'project_id' => $project->id,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('user_stories', function (Blueprint $table) {
            $table->dropUnique(
                'user_stories_integration_external_unique'
            );

            $table->dropConstrainedForeignId('project_id');

            $table->dropColumn([
                'external_id',
                'external_ref',
                'external_url',
            ]);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropUnique(
                'projects_integration_external_unique'
            );

            $table->dropColumn([
                'external_id',
                'external_url',
            ]);
        });
    }
};
