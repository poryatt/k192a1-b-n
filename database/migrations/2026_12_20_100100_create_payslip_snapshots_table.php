<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payslip_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->restrictOnDelete();
            $table->foreignId('payroll_item_id')->constrained('payroll_items')->restrictOnDelete();
            $table->foreignId('pay_period_id')->constrained('pay_periods')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->json('snapshot_json');
            $table->char('checksum', 64);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at');
            $table->timestamps();
            $table->unique('payroll_item_id', 'payslip_snapshots_item_unique');
            $table->unique(['payroll_run_id', 'employee_id'], 'payslip_snapshots_run_employee_unique');
            $table->index(['company_id', 'payroll_run_id'], 'payslip_snapshots_company_run_index');
            $table->index(['company_id', 'employee_id'], 'payslip_snapshots_company_employee_index');
            $table->index(['company_id', 'pay_period_id'], 'payslip_snapshots_company_period_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payslip_snapshots');
    }
};
