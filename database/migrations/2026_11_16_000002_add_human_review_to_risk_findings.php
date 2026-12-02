<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('risk_findings', function (Blueprint $table) {
            $table->string('review_status', 16)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::create('risk_finding_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_finding_id')->constrained('risk_findings')->cascadeOnDelete();
            $table->foreignId('risk_assessment_id')->constrained('risk_assessments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 24);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason');
            $table->timestamps();
            $table->index(['risk_assessment_id', 'user_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_finding_audits');
        Schema::table('risk_findings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['review_status', 'reviewed_at']);
        });
    }
};
