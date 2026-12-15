<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_preflight_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();

            // Null when the issue concerns the run as a whole.
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();

            $table->string('code', 64);

            // error | warning
            $table->string('severity', 16);

            $table->text('message_fa');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['payroll_run_id', 'severity'], 'payroll_preflight_issues_run_severity_index');
            $table->index(['payroll_run_id', 'code'], 'payroll_preflight_issues_run_code_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_preflight_issues');
    }
};
