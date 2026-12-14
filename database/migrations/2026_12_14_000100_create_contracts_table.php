<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('contract_no', 40);

            // permanent | fixed_term | project | part_time
            $table->string('type', 20);
            $table->date('start_date');
            $table->date('end_date')->nullable();

            // Money is always an integer number of Rial, never a float.
            $table->unsignedBigInteger('base_salary_rial');

            // draft | active | ended | cancelled
            $table->string('status', 20)->default('active');
            $table->date('signed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'contract_no']);
            $table->index(['company_id', 'employee_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
