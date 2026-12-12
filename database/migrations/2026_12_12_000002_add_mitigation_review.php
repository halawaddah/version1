<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('risk_mitigations', function (Blueprint $table) {
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::create('risk_mitigation_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_mitigation_id')->constrained('risk_mitigations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 24);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason');
            $table->timestamps();
            $table->index(['risk_mitigation_id', 'user_id', 'action'], 'risk_mitigation_audit_actor_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_mitigation_audits');
        Schema::table('risk_mitigations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn('reviewed_at');
        });
    }
};
