<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_item_lines', function (Blueprint $table): void {
            // earning | deduction | employer_cost | statutory | employer_statutory
            $table->string('category', 24)->change();
        });

        Schema::table('payroll_runs', function (Blueprint $table): void {
            $table->unsignedInteger('run_no')->nullable()->after('pay_period_id');
            $table->unsignedInteger('version')->default(1)->after('run_no');
            $table->char('active_key', 64)->nullable()->after('is_synthetic');
            $table->unique(['company_id', 'pay_period_id', 'run_no'], 'payroll_runs_period_run_no_unique');
            $table->unique(['company_id', 'active_key'], 'payroll_runs_company_active_key_unique');
            $table->index(['company_id', 'pay_period_id', 'status'], 'payroll_runs_company_period_status_index');
        });

        DB::transaction(function (): void {
            $rows = DB::table('payroll_runs')
                ->select(['id', 'company_id', 'pay_period_id', 'status'])
                ->orderBy('company_id')
                ->orderBy('pay_period_id')
                ->orderBy('id')
                ->get();

            $runNumbers = [];
            $activeKeys = [];

            foreach ($rows as $row) {
                $periodKey = $row->company_id.'|'.$row->pay_period_id;
                $runNumbers[$periodKey] = ($runNumbers[$periodKey] ?? 0) + 1;

                $activeKey = null;
                if ($row->status !== 'void') {
                    if (! isset($activeKeys[$periodKey])) {
                        $activeKey = hash('sha256', $periodKey);
                        $activeKeys[$periodKey] = true;
                    } else {
                        $activeKey = hash('sha256', $periodKey.'|'.$row->id);
                    }
                }

                DB::table('payroll_runs')
                    ->where('id', $row->id)
                    ->update([
                        'run_no' => $runNumbers[$periodKey],
                        'version' => 1,
                        'active_key' => $activeKey,
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table): void {
            $table->dropUnique('payroll_runs_period_run_no_unique');
            $table->dropUnique('payroll_runs_company_active_key_unique');
            $table->dropIndex('payroll_runs_company_period_status_index');
        });

        Schema::table('payroll_runs', function (Blueprint $table): void {
            $table->dropColumn(['active_key', 'version', 'run_no']);
        });

        Schema::table('payroll_item_lines', function (Blueprint $table): void {
            $table->string('category', 16)->change();
        });
    }
};
