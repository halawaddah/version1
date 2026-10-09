<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_dimension_results', function (Blueprint $table) {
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
            | Risk Dimension
            |--------------------------------------------------------------------------
            |
            | Expected Sprint 2 values:
            |
            | technical_complexity
            | requirement_clarity
            | dependency_risk
            | security_risk
            | performance_risk
            | business_impact
            |
            */

            $table->string('dimension');

            /*
            |--------------------------------------------------------------------------
            | AI Analysis for this Dimension
            |--------------------------------------------------------------------------
            */

            $table->longText('analysis');

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Constraints & Indexes
            |--------------------------------------------------------------------------
            |
            | Each Risk Assessment can contain only one result
            | for each predefined Risk Dimension.
            |
            */

            $table->unique(
                ['risk_assessment_id', 'dimension'],
                'risk_assessment_dimension_unique'
            );

            $table->index('dimension');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_dimension_results');
    }
};
