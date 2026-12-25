<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balance_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('leave_type_id')->nullable()->constrained('leave_types')->restrictOnDelete();
            $table->string('entry_type', 16); // accrual|usage|reversal|adjustment
            $table->integer('days_x100'); // signed hundredths of a day; +credit, -debit
            $table->string('rule_key', 120)->nullable();
            $table->string('dedupe_key', 160);
            $table->string('reason', 500)->nullable();
            $table->foreignId('leave_entry_id')->nullable()->constrained('leave_entries')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'dedupe_key'], 'leave_balance_entries_company_dedupe_unique');
            $table->index(['company_id', 'employee_id', 'leave_type_id'], 'leave_balance_employee_type_index');
            $table->index(['company_id', 'entry_type'], 'leave_balance_company_type_index');
        });

        // One claim per employee and working date, so two blocking leave entries can never share a working day.
        Schema::create('leave_entry_working_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('leave_entry_id')->constrained('leave_entries')->cascadeOnDelete();
            $table->date('work_date');

            $table->unique(['company_id', 'employee_id', 'work_date'], 'leave_working_days_company_employee_date_unique');
            $table->index(['leave_entry_id'], 'leave_working_days_entry_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_entry_working_days');
        Schema::dropIfExists('leave_balance_entries');
    }
};
