<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pay_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->unsignedSmallInteger('year_jalali');
            $table->unsignedTinyInteger('month_jalali');
            $table->date('start_date');
            $table->date('end_date');

            // open | closed (the prototype has no close UI yet)
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->unique(['company_id', 'year_jalali', 'month_jalali']);
            $table->index(['company_id', 'start_date', 'end_date']);
        });

        Schema::create('attendance_import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('pay_period_id')->constrained('pay_periods')->restrictOnDelete();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name', 255);

            // SHA-256 of the exact uploaded bytes; re-uploading a file is blocked.
            $table->char('file_hash', 64);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('accepted_rows')->default(0);
            $table->unsignedInteger('rejected_rows')->default(0);
            $table->unsignedInteger('pending_rows')->default(0);
            $table->json('errors_json')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'file_hash']);
            $table->index(['company_id', 'pay_period_id', 'created_at'], 'attendance_batches_period_created_index');
        });

        Schema::create('attendance_punches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('attendance_import_batch_id')->constrained('attendance_import_batches')->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->restrictOnDelete();

            // Raw identifier from the file, kept for the correction queue.
            $table->string('employee_no_raw', 40);
            $table->date('work_date');

            // Canonical UTC instant derived from the company's local wall-clock
            // time; work_date stays the local Gregorian workday.
            $table->dateTime('punch_at');
            $table->string('direction', 3);
            $table->char('source_hash', 64);
            $table->string('status', 20)->default('accepted');
            $table->unsignedInteger('row_number');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution_reason', 200)->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'source_hash']);
            $table->unique(['employee_id', 'punch_at', 'direction'], 'attendance_punch_employee_time_direction_unique');
            $table->index(['company_id', 'work_date', 'employee_id']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('attendance_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->date('work_date');
            $table->dateTime('first_in_at')->nullable();
            $table->dateTime('last_out_at')->nullable();
            $table->unsignedTinyInteger('punch_count')->default(0);

            // complete | incomplete
            $table->string('status', 20);
            $table->timestamps();

            $table->unique(['employee_id', 'work_date']);
            $table->index(['company_id', 'work_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_days');
        Schema::dropIfExists('attendance_punches');
        Schema::dropIfExists('attendance_import_batches');
        Schema::dropIfExists('pay_periods');
    }
};
