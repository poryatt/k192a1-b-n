<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statutory_filings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->restrictOnDelete();
            // insurance | tax_monthly | tax_annual
            $table->string('kind', 24);
            $table->unsignedSmallInteger('year_jalali');
            $table->unsignedTinyInteger('month_jalali')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 16)->default('generated');
            $table->bigInteger('total_rial')->default(0);
            $table->unsignedInteger('line_count')->default(0);
            $table->unsignedInteger('employee_count')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->json('column_map_json')->nullable();
            $table->json('source_filing_ids_json')->nullable();
            $table->string('mapping_label', 120)->default('نگاشت قابل‌تنظیم — تأییدنشده');
            $table->char('snapshot_checksum', 64);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at');
            $table->timestamps();
            $table->unique(['company_id', 'payroll_run_id', 'kind', 'version'], 'statutory_filings_run_kind_version_unique');
            $table->index(['company_id', 'kind', 'year_jalali', 'month_jalali'], 'statutory_filings_company_kind_period_index');
            $table->index(['company_id', 'generated_at'], 'statutory_filings_company_generated_index');
        });

        Schema::create('statutory_filing_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('statutory_filing_id')->constrained('statutory_filings')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->unsignedTinyInteger('month_jalali')->nullable();
            $table->string('rule_key', 120);
            $table->string('category', 24);
            $table->bigInteger('amount_rial');
            $table->foreignId('payroll_item_id')->nullable()->constrained('payroll_items')->restrictOnDelete();
            $table->foreignId('payroll_item_line_id')->nullable()->constrained('payroll_item_lines')->restrictOnDelete();
            $table->char('item_checksum', 64)->nullable();
            $table->timestamps();
            $table->unique(['statutory_filing_id', 'payroll_item_line_id'], 'statutory_filing_lines_filing_item_line_unique');
            $table->index(['company_id', 'employee_id'], 'statutory_filing_lines_company_employee_index');
            $table->index(['statutory_filing_id', 'month_jalali'], 'statutory_filing_lines_filing_month_index');
        });

        Schema::create('filing_errors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('statutory_filing_id')->constrained('statutory_filings')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('code', 64);
            // error | warning
            $table->string('severity', 16)->default('error');
            $table->string('field', 64)->nullable();
            $table->string('message_fa', 255);
            $table->timestamps();
            $table->unique(['statutory_filing_id', 'employee_id', 'code'], 'filing_errors_filing_employee_code_unique');
            $table->index(['company_id', 'code'], 'filing_errors_company_code_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filing_errors');
        Schema::dropIfExists('statutory_filing_lines');
        Schema::dropIfExists('statutory_filings');
    }
};
