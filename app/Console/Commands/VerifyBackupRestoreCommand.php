<?php

namespace App\Console\Commands;

use App\Services\Ops\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Throwable;

class VerifyBackupRestoreCommand extends Command
{
    protected $signature = 'backup:verify-restore
        {dump : path under storage/backups}
        {--scratch=kabin_restore_check : scratch database}';

    protected $description = 'آزمون بازیابی پشتیبان در پایگاه‌دادهٔ موقت';

    public function handle(BackupService $backups): int
    {
        $dump = $this->resolveDump((string) $this->argument('dump'));

        if ($dump === null) {
            $this->error('فایل پشتیبان باید موجود و داخل storage/backups باشد.');

            return self::FAILURE;
        }

        try {
            $exitCode = Process::timeout(600)
                ->run(['sh', base_path('scripts/db-restore-check'), $dump, (string) $this->option('scratch')])
                ->exitCode() ?? 1;
        } catch (Throwable) {
            $exitCode = 1;
        }

        if ($exitCode === 0) {
            $backups->recordRestoreVerified(basename($dump));
            $this->info('آزمون بازیابی پشتیبان موفق بود.');

            return self::SUCCESS;
        }

        $this->error('آزمون بازیابی پشتیبان ناموفق بود.');
        $backups->recordRestoreFailed(basename($dump), $exitCode);

        return self::FAILURE;
    }

    private function resolveDump(string $argument): ?string
    {
        $root = realpath(storage_path('backups'));
        $path = realpath($argument);

        if ($path === false) {
            $path = realpath(base_path($argument));
        }

        if ($root === false || $path === false || ! is_file($path)) {
            return null;
        }

        return str_starts_with($path, $root.DIRECTORY_SEPARATOR) ? $path : null;
    }
}
