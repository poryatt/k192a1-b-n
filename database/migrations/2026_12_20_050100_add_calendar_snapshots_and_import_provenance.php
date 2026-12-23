<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pay_periods', function (Blueprint $table): void {
            $table->json('calendar_snapshot_json')->nullable()->after('end_date');
            $table->unsignedSmallInteger('working_days')->nullable()->after('calendar_snapshot_json');
        });

        Schema::table('leave_entries', function (Blueprint $table): void {
            $table->json('calendar_snapshot_json')->nullable()->after('working_days');
        });

        Schema::table('attendance_import_batches', function (Blueprint $table): void {
            $table->char('original_file_hash', 64)->nullable()->after('file_hash');
            $table->json('mapping_json')->nullable()->after('original_file_hash');
            $table->unsignedBigInteger('source_preview_id')->nullable()->after('mapping_json');
            $table->char('active_dedupe_key', 64)->nullable()->after('source_preview_id');
            $table->dropUnique('attendance_import_batches_company_id_file_hash_unique');
            $table->index(['company_id', 'file_hash'], 'attendance_batches_company_file_hash_index');
            $table->index(['company_id', 'original_file_hash'], 'attendance_batches_company_original_hash_index');
            $table->index('source_preview_id', 'attendance_batches_source_preview_index');
            $table->unique(['company_id', 'active_dedupe_key'], 'attendance_batches_company_active_dedupe_unique');
        });

        Schema::table('attendance_punches', function (Blueprint $table): void {
            $table->char('active_source_key', 64)->nullable()->after('source_hash');
            $table->char('active_punch_key', 64)->nullable()->after('active_source_key');
            $table->dropUnique('attendance_punches_company_id_source_hash_unique');
            $table->dropUnique('attendance_punch_employee_time_direction_unique');
            $table->index(['company_id', 'source_hash'], 'attendance_punches_company_source_hash_index');
            $table->unique(['company_id', 'active_source_key'], 'attendance_punches_company_active_source_unique');
            $table->unique(['company_id', 'active_punch_key'], 'attendance_punches_company_active_punch_unique');
        });

        Schema::table('attendance_days', function (Blueprint $table): void {
            $table->string('source', 20)->default('imported')->after('status');
            $table->index(['company_id', 'source'], 'attendance_days_company_source_index');
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('pay_periods', function (Blueprint $table): void {
            $table->dropColumn(['calendar_snapshot_json', 'working_days']);
        });

        Schema::table('leave_entries', function (Blueprint $table): void {
            $table->dropColumn('calendar_snapshot_json');
        });

        Schema::table('attendance_days', function (Blueprint $table): void {
            $table->dropIndex('attendance_days_company_source_index');
            $table->dropColumn('source');
        });

        Schema::table('attendance_import_batches', function (Blueprint $table): void {
            $table->dropUnique('attendance_batches_company_active_dedupe_unique');
            $table->dropIndex('attendance_batches_company_file_hash_index');
            $table->dropIndex('attendance_batches_company_original_hash_index');
            $table->dropIndex('attendance_batches_source_preview_index');
            $table->dropColumn(['original_file_hash', 'mapping_json', 'source_preview_id', 'active_dedupe_key']);
            $table->unique(['company_id', 'file_hash']);
        });

        Schema::table('attendance_punches', function (Blueprint $table): void {
            $table->dropUnique('attendance_punches_company_active_source_unique');
            $table->dropUnique('attendance_punches_company_active_punch_unique');
            $table->dropIndex('attendance_punches_company_source_hash_index');
            $table->dropColumn(['active_source_key', 'active_punch_key']);
            $table->unique(['company_id', 'source_hash']);
            $table->unique(['employee_id', 'punch_at', 'direction'], 'attendance_punch_employee_time_direction_unique');
        });
    }

    private function backfill(): void
    {
        DB::table('attendance_import_batches')
            ->select(['id', 'file_hash', 'voided_at'])
            ->orderBy('id')
            ->chunkById(200, function ($batches): void {
                foreach ($batches as $batch) {
                    DB::table('attendance_import_batches')
                        ->where('id', $batch->id)
                        ->update([
                            'original_file_hash' => $batch->file_hash,
                            'active_dedupe_key' => $batch->voided_at === null ? $batch->file_hash : null,
                        ]);
                }
            });

        $batchVoided = DB::table('attendance_import_batches')
            ->pluck('voided_at', 'id')
            ->all();

        DB::table('attendance_punches')
            ->select(['id', 'attendance_import_batch_id', 'employee_id', 'punch_at', 'direction', 'source_hash', 'status'])
            ->orderBy('id')
            ->chunkById(200, function ($punches) use ($batchVoided): void {
                foreach ($punches as $punch) {
                    $isVoided = ($batchVoided[$punch->attendance_import_batch_id] ?? null) !== null;

                    if ($isVoided) {
                        $activeSourceKey = null;
                        $activePunchKey = null;
                    } else {
                        $activeSourceKey = $punch->source_hash;
                        $activePunchKey = null;

                        if ($punch->status === 'accepted' && $punch->employee_id !== null) {
                            $punchAtUtc = CarbonImmutable::parse((string) $punch->punch_at, 'UTC')
                                ->format('Y-m-d H:i:s');
                            $activePunchKey = hash('sha256', $punch->employee_id.'|'.$punchAtUtc.'|'.$punch->direction);
                        }
                    }

                    DB::table('attendance_punches')
                        ->where('id', $punch->id)
                        ->update([
                            'active_source_key' => $activeSourceKey,
                            'active_punch_key' => $activePunchKey,
                        ]);
                }
            });

        DB::table('attendance_days')
            ->whereNotNull('attendance_day_correction_id')
            ->update(['source' => 'corrected']);
    }
};
