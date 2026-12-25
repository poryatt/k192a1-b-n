<?php

namespace App\Console\Commands;

use App\Services\Ops\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

class RunBackupCommand extends Command
{
    protected $signature = 'backup:run {db : kabin_payroll or kabin_payroll_test}';

    protected $description = 'پشتیبان‌گیری پایگاه‌داده و فایل‌های خصوصی';

    public function handle(BackupService $backups): int
    {
        try {
            $backups->guardUnencrypted(
                (string) app()->environment(),
                (string) env('KABIN_ALLOW_UNENCRYPTED') === '1',
                env('KABIN_BACKUP_KEY_FILE'),
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return $this->failure($backups, 'encryption_required', null);
        }

        $exitCode = null;

        try {
            $result = Process::timeout(600)->run(['sh', base_path('scripts/db-backup'), (string) $this->argument('db')]);
            $exitCode = $result->exitCode();
            $output = $result->output();

            $path = $this->lastMatch('/^backup: (\S+)\s*$/m', $output);
            $checksum = $this->lastMatch('/^sha256: ([0-9a-f]{64})\s*$/m', $output);
            $size = $this->lastMatch('/^size: (\d+)\b/m', $output);
            $succeeded = $result->successful() && $path !== null && $checksum !== null && $size !== null;
        } catch (Throwable) {
            $succeeded = false;
        }

        if (! $succeeded) {
            $this->error('پشتیبان‌گیری ناموفق بود.');

            return $this->failure($backups, 'backup_failed', $exitCode);
        }

        $backups->recordBackupSuccess(basename($path), (int) $size, $checksum);
        $this->info('پشتیبان ساخته شد: '.basename($path));
        $this->warn(BackupService::WARNING);

        return self::SUCCESS;
    }

    private function lastMatch(string $pattern, string $output): ?string
    {
        return preg_match_all($pattern, $output, $matches) > 0 ? end($matches[1]) : null;
    }

    /** A recording error (for example, database down) must not hide the failure. */
    private function failure(BackupService $backups, string $reasonCode, ?int $exitCode): int
    {
        try {
            $backups->recordBackupFailure($reasonCode, $exitCode);
        } catch (Throwable) {
            $this->error('ثبت رویداد شکست پشتیبان‌گیری ممکن نشد.');
        }

        return self::FAILURE;
    }
}
