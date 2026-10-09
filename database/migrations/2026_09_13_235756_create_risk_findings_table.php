<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_findings', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Parent Risk Assessment
            |--------------------------------------------------------------------------
            */

            $table->foreignId('risk_assessment_id')
                ->constrained('risk_assessments')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Risk Finding Data - Sprint 2
            |--------------------------------------------------------------------------
            */

            $table->string('type');

            $table->text('description');

            $table->longText('technical_details')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_findings');
    }
};
