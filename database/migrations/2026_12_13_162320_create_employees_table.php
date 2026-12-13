<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('employee_no', 30);
            $table->string('first_name');
            $table->string('last_name');

            // PII is encrypted at rest; the hash allows uniqueness/search without decryption.
            $table->text('national_id_encrypted');
            $table->char('national_id_hash', 64);
            $table->char('national_id_last4', 4);

            $table->string('insurance_number', 30)->nullable();
            $table->date('birth_date')->nullable();
            $table->date('hire_date');
            $table->date('termination_date')->nullable();
            $table->string('status', 20)->default('active');

            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'employee_no']);
            $table->unique(['company_id', 'national_id_hash']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'insurance_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
