<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('pay_period_id')->constrained('pay_periods')->restrictOnDelete();

            // The pack is frozen when the run is calculated; deleting a pack that
            // a run depends on would destroy reproducibility.
            $table->foreignId('rule_pack_id')->constrained('rule_packs')->restrictOnDelete();

            // draft | preflight_failed | calculated | reviewed | approved | locked | void
            $table->string('status', 24)->default('draft');

            // Every run produced in W2 is synthetic. Production refuses it.
            $table->boolean('is_synthetic')->default(true);

            $table->timestamp('calculated_at')->nullable();

            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->timestamp('locked_at')->nullable();

            // SHA-256 of the canonical calculation result.
            $table->char('checksum', 64)->nullable();

            // Correction lineage: a locked run is never edited, a superseding
            // draft run points back to it and the old row points forward.
            $table->foreignId('supersedes_run_id')
                ->nullable()
                ->constrained('payroll_runs')
                ->nullOnDelete();
            $table->foreignId('superseded_by_run_id')
                ->nullable()
                ->constrained('payroll_runs')
                ->nullOnDelete();

            $table->timestamps();

            // One active run per company/period is enforced in the service;
            // NULL supersedes_run_id makes a DB unique index unreliable.
            $table->index(['company_id', 'pay_period_id'], 'payroll_runs_company_period_index');
            $table->index(['company_id', 'status'], 'payroll_runs_company_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_runs');
    }
};
