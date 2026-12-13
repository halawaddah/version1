<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('risk_mitigation_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_mitigation_id')->unique()->constrained('risk_mitigations')->cascadeOnDelete();
            $table->string('status', 20)->default('not_started');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('risk_mitigation_execution_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_mitigation_execution_id');

          $table->foreign('risk_mitigation_execution_id', 'fk_rme_audit_execution')
             ->references('id')
             ->on('risk_mitigation_executions')
             ->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_mitigation_execution_audits');
        Schema::dropIfExists('risk_mitigation_executions');
    }
};
