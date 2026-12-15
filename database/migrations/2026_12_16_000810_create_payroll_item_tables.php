<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('contract_id')->constrained('contracts')->restrictOnDelete();

            // Integer Rial only. Never a float or a decimal money column.
            $table->bigInteger('gross_rial');
            $table->bigInteger('deduction_rial');
            $table->bigInteger('net_rial');
            $table->bigInteger('employer_cost_rial');

            // Frozen inputs used for this employee's calculation.
            $table->json('snapshot');
            $table->char('checksum', 64)->nullable();
            $table->timestamps();

            $table->unique(['payroll_run_id', 'employee_id'], 'payroll_items_run_employee_unique');
        });

        Schema::create('payroll_item_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained('payroll_items')->cascadeOnDelete();

            // The rule key is data, not a hard-coded legal value.
            $table->string('rule_key', 96);

            // earning | deduction | employer_cost
            $table->string('category', 16);

            $table->bigInteger('amount_rial');
            $table->json('basis')->nullable();
            $table->foreignId('rule_value_id')->nullable()->constrained('rule_values')->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(
                ['payroll_item_id', 'category', 'sort_order'],
                'payroll_item_lines_item_category_order_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_item_lines');
        Schema::dropIfExists('payroll_items');
    }
};
