<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_findings', function (Blueprint $table) {
            $table->unsignedTinyInteger('probability')->nullable();
            $table->unsignedTinyInteger('impact')->nullable();
            $table->unsignedTinyInteger('risk_score')->nullable();
            $table->string('severity', 16)->nullable();
            $table->text('scoring_evidence')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('risk_findings', function (Blueprint $table) {
            $table->dropColumn(['probability', 'impact', 'risk_score', 'severity', 'scoring_evidence']);
        });
    }
};
