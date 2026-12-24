<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_basis_confirmations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('pay_period_id')->constrained('pay_periods')->restrictOnDelete();
            $table->foreignId('rule_pack_id')->constrained('rule_packs')->restrictOnDelete();
            $table->string('status', 20)->default('confirmed'); // confirmed | superseded
            $table->json('basis_json');
            $table->json('snapshot_json');
            $table->char('checksum', 64); // SHA-256 hex, service-set
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at');
            $table->timestamp('superseded_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'pay_period_id', 'status'], 'payroll_basis_confirmations_period_status_index');
            $table->index(['company_id', 'pay_period_id', 'checksum'], 'payroll_basis_confirmations_period_checksum_index');
        });

        Schema::table('payroll_preflight_issues', function (Blueprint $table): void {
            $table->string('entity_type', 80)->nullable()->after('employee_id');
            $table->unsignedBigInteger('entity_id')->nullable()->after('entity_type');
            $table->foreignId('acknowledged_by')->nullable()->after('resolved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable()->after('acknowledged_by');
            $table->string('acknowledgement_reason', 200)->nullable()->after('acknowledged_at');
            $table->index(['payroll_run_id', 'resolved_at'], 'payroll_preflight_issues_run_resolved_index');
            $table->index(['payroll_run_id', 'entity_type', 'entity_id'], 'payroll_preflight_issues_run_entity_index');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_preflight_issues', function (Blueprint $table): void {
            $table->dropIndex('payroll_preflight_issues_run_resolved_index');
            $table->dropIndex('payroll_preflight_issues_run_entity_index');
            $table->dropForeign(['acknowledged_by']);
            $table->dropColumn([
                'entity_type',
                'entity_id',
                'acknowledged_by',
                'acknowledged_at',
                'acknowledgement_reason',
            ]);
        });

        Schema::dropIfExists('payroll_basis_confirmations');
    }
};
