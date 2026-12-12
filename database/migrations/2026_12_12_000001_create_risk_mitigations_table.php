<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_mitigations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_finding_id')
                ->constrained('risk_findings')
                ->cascadeOnDelete();
            $table->longText('recommendation');
            $table->text('rationale')->nullable();
            // No automatic approval: recommendations start as drafts.
            $table->string('status', 20)->default('draft');
            $table->string('source', 20)->default('ai');
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['risk_finding_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_mitigations');
    }
};
