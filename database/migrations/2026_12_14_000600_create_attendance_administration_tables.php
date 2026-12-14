<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_import_batches', function (Blueprint $table) {
            // A voided batch stays in the audit trail but its punches no longer
            // contribute to derived days, the correction queue, or preflight.
            $table->timestamp('voided_at')->nullable()->after('errors_json');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            $table->string('void_reason', 200)->nullable()->after('voided_by');

            $table->index(
                ['company_id', 'pay_period_id', 'voided_at'],
                'attendance_batches_period_voided_index',
            );
        });

        Schema::create('attendance_day_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->date('work_date');

            // Canonical UTC instants converted from the company's local wall
            // clock. The latest correction is applied to the derived day.
            $table->dateTime('first_in_at');
            $table->dateTime('last_out_at');
            $table->string('reason', 200);
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Append-only correction history. No update or delete route exists.
            $table->index(
                ['company_id', 'employee_id', 'work_date', 'created_at'],
                'attendance_corrections_employee_date_index',
            );
        });

        Schema::table('attendance_days', function (Blueprint $table) {
            $table->foreignId('attendance_day_correction_id')
                ->nullable()
                ->after('status')
                ->constrained('attendance_day_corrections')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_days', function (Blueprint $table) {
            $table->dropForeign(['attendance_day_correction_id']);
            $table->dropColumn('attendance_day_correction_id');
        });

        Schema::dropIfExists('attendance_day_corrections');

        Schema::table('attendance_import_batches', function (Blueprint $table) {
            $table->dropForeign(['voided_by']);
            $table->dropIndex('attendance_batches_period_voided_index');
            $table->dropColumn(['voided_at', 'voided_by', 'void_reason']);
        });
    }
};
