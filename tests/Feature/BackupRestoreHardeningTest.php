<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Services\Ops\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class BackupRestoreHardeningTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    private const HASH = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private int $exitCode = 0;

    private string $output = '';

    private string $workDir;

    /** @var list<string> */
    private array $dumps = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->workDir = sys_get_temp_dir().'/kabin-s13-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->workDir.'/private/docs', 0700, true);
        File::makeDirectory($this->workDir.'/backups', 0700, true);
        Process::fake(fn () => Process::result(output: $this->output, exitCode: $this->exitCode));
    }

    protected function tearDown(): void
    {
        $this->allowUnencrypted(false);
        File::deleteDirectory($this->workDir);
        File::delete($this->dumps);
        parent::tearDown();
    }

    public function test_encryption_guard_refuses_production_unflagged_and_in_repo_key_file(): void
    {
        $service = app(BackupService::class);

        $this->assertSame(
            ['encrypted' => false, 'warning' => 'UNENCRYPTED_LOCAL_ONLY'],
            $service->guardUnencrypted('local', true),
        );
        $this->assertRefused(fn () => $service->guardUnencrypted('production', true), BackupService::REFUSED_MESSAGE);
        $this->assertRefused(fn () => $service->guardUnencrypted('local', false), BackupService::REFUSED_MESSAGE);
        $this->assertRefused(
            fn () => $service->guardUnencrypted('local', true, base_path('composer.json')),
            BackupService::KEY_FILE_MESSAGE,
        );
        $this->assertRefused(
            fn () => $service->guardUnencrypted('local', true, $this->workDir.'/missing.key'),
            BackupService::KEY_FILE_MESSAGE,
        );

        File::put($this->workDir.'/outside.key', 'synthetic');
        $this->assertRefused(
            fn () => $service->guardUnencrypted('local', true, $this->workDir.'/outside.key'),
            BackupService::REFUSED_MESSAGE,
        );
    }

    public function test_manifest_builds_sorted_private_file_hashes_and_verifies_roundtrip(): void
    {
        $manifest = $this->makeManifest();

        $this->assertSame(['a.txt', 'docs/b.txt'], array_column($manifest['files'], 'path'));
        $this->assertSame(hash('sha256', 'alpha'), $manifest['files'][0]['sha256']);
        $this->assertSame(5, $manifest['files'][0]['size']);
        $this->assertFalse($manifest['encrypted']);
        $this->assertSame('G-BACKUP-ENC_PENDING', $manifest['encryption_status']);
        $this->assertSame(
            ['ok' => true, 'files_checked' => 2, 'errors' => []],
            $this->verify($manifest),
        );
    }

    public function test_manifest_detects_tampered_missing_file_and_path_traversal(): void
    {
        $manifest = $this->makeManifest();

        File::put($this->workDir.'/private/a.txt', 'changed');
        File::delete($this->workDir.'/private/docs/b.txt');
        $errors = $this->verify($manifest)['errors'];
        $this->assertContains('digest.mismatch', $errors);
        $this->assertContains('file.missing', $errors);

        foreach (['../escape', '/etc/passwd'] as $path) {
            $manifest['files'][0]['path'] = $path;
            $this->assertContains('path.invalid', $this->verify($manifest)['errors']);
        }

        unset($manifest['warning']);
        $this->assertSame(['manifest.invalid'], $this->verify($manifest)['errors']);
    }

    public function test_run_backup_command_fake_success_records_audit_per_company_without_secrets(): void
    {
        $companies = [$this->makeCompany(), $this->makeCompany()];
        $this->allowUnencrypted(true);
        $this->output = "warning: UNENCRYPTED_LOCAL_ONLY\nbackup: storage/backups/kabin_payroll-x.sql.gz\n"
            .'size: 62 bytes'."\n".'sha256: '.self::HASH."\n";

        $this->artisan('backup:run', ['db' => 'kabin_payroll'])->assertExitCode(0)->run();

        Process::assertRan(fn ($process) => $process->command === ['sh', base_path('scripts/db-backup'), 'kabin_payroll']);
        $logs = AuditLog::withoutGlobalScopes()->where('action', 'backup.completed')->orderBy('company_id')->get();
        $this->assertSame([$companies[0]->id, $companies[1]->id], $logs->pluck('company_id')->all());
        $this->assertSame(
            ['archive' => 'kabin_payroll-x.sql.gz', 'size_bytes' => 62, 'checksum' => self::HASH, 'encrypted' => false],
            $logs[0]->after_json,
        );
    }

    public function test_run_backup_command_fake_failure_notifies_exports_run_owners_only_and_audits(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $this->makeUser($company, 'accountant');
        $this->makeUser($company, 'hr');
        $this->makeUser($company, 'owner', ['status' => 'inactive']);
        $this->allowUnencrypted(true);
        $this->exitCode = 1;

        $this->artisan('backup:run', ['db' => 'kabin_payroll'])->assertExitCode(1)->run();

        $this->assertSame(
            [$owner->id],
            Notification::withoutGlobalScopes()->where('type', 'backup.failed')->pluck('user_id')->all(),
        );
        $log = AuditLog::withoutGlobalScopes()->where('action', 'backup.failed')->sole();
        $this->assertSame(['reason_code' => 'backup_failed', 'exit_code' => 1, 'encrypted' => false], $log->after_json);
    }

    public function test_run_backup_command_refuses_encryption_gate_and_records_failure_notice(): void
    {
        $company = $this->makeCompany();
        $this->makeUser($company, 'owner');
        $this->allowUnencrypted(false);

        $this->artisan('backup:run', ['db' => 'kabin_payroll'])->assertExitCode(1)->run();

        Process::assertNothingRan();
        $log = AuditLog::withoutGlobalScopes()->where('action', 'backup.failed')->sole();
        $this->assertSame('encryption_required', $log->after_json['reason_code']);
        $this->assertSame(1, Notification::withoutGlobalScopes()->where('type', 'backup.failed')->count());
    }

    public function test_verify_restore_command_fake_success_and_failure_emit_exact_audits_and_notifications(): void
    {
        $company = $this->makeCompany();
        $this->makeUser($company, 'owner');
        $dump = $this->makeDump();

        $this->artisan('backup:verify-restore', ['dump' => $dump])->assertExitCode(0)->run();

        $verified = AuditLog::withoutGlobalScopes()->where('action', 'backup.restore_verified')->sole();
        $this->assertSame(['archive' => basename($dump), 'passed' => true], $verified->after_json);
        $this->assertSame(0, Notification::withoutGlobalScopes()->count());

        $this->exitCode = 1;
        $this->artisan('backup:verify-restore', ['dump' => $dump])->assertExitCode(1)->run();

        $failed = AuditLog::withoutGlobalScopes()->where('action', 'backup.restore_failed')->sole();
        $this->assertSame(['archive' => basename($dump), 'passed' => false, 'exit_code' => 1], $failed->after_json);
        $this->assertSame(
            'آزمون بازیابی پشتیبان ناموفق بود. کد خروج: 1',
            Notification::withoutGlobalScopes()->where('type', 'backup.restore_failed')->sole()->body_fa,
        );
    }

    public function test_verify_restore_command_rejects_missing_or_outside_storage_path(): void
    {
        $this->makeCompany();
        $this->makeDump();
        File::put($this->workDir.'/outside.sql.gz', 'synthetic');

        foreach ([storage_path('backups/missing.sql.gz'), $this->workDir.'/outside.sql.gz'] as $path) {
            $this->artisan('backup:verify-restore', ['dump' => $path])->assertExitCode(1)->run();
        }

        Process::assertNothingRan();
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->count());
    }

    public function test_backup_scripts_enforce_checksum_manifest_private_files_and_policy_gate(): void
    {
        $backup = File::get(base_path('scripts/db-backup'));
        $restore = File::get(base_path('scripts/db-restore-check'));

        foreach (['KABIN_ALLOW_UNENCRYPTED', 'G-BACKUP-ENC', 'manifest.json', 'files.tar.gz', 'storage/app/private'] as $marker) {
            $this->assertStringContainsString($marker, $backup);
        }

        foreach (['checksum file missing', 'sha256sum -c', 'verifyManifest', 'information_schema'] as $marker) {
            $this->assertStringContainsString($marker, $restore);
        }

        $this->assertStringNotContainsString('skipped', $restore);
    }

    public function test_backup_failure_notification_is_deduped_per_day_and_mail_has_no_pii_or_paths(): void
    {
        $company = $this->makeCompany();
        $this->makeUser($company, 'owner');
        $service = app(BackupService::class);

        $service->recordBackupFailure('backup_failed', 1);
        $service->recordBackupFailure('backup_failed', 1);

        $this->assertSame(1, Notification::withoutGlobalScopes()->count());
        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $body = (string) $messages->first()->getOriginalMessage()->getTextBody();
        $this->assertStringContainsString('backup_failed', $body);
        $this->assertStringNotContainsString(base_path(), $body);
        $this->assertStringNotContainsString('storage/', $body);
    }

    private function allowUnencrypted(bool $allow): void
    {
        if ($allow) {
            putenv('KABIN_ALLOW_UNENCRYPTED=1');
            $_ENV['KABIN_ALLOW_UNENCRYPTED'] = $_SERVER['KABIN_ALLOW_UNENCRYPTED'] = '1';

            return;
        }

        putenv('KABIN_ALLOW_UNENCRYPTED');
        unset($_ENV['KABIN_ALLOW_UNENCRYPTED'], $_SERVER['KABIN_ALLOW_UNENCRYPTED']);
    }

    private function assertRefused(callable $callback, string $message): void
    {
        try {
            $callback();
            $this->fail('Expected the encryption gate to refuse.');
        } catch (RuntimeException $exception) {
            $this->assertSame($message, $exception->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function makeManifest(): array
    {
        File::put($this->workDir.'/private/docs/b.txt', 'bravo');
        File::put($this->workDir.'/private/a.txt', 'alpha');
        File::put($this->workDir.'/backups/base.sql.gz', 'dump');
        File::put($this->workDir.'/backups/base.files.tar.gz', 'files');

        return app(BackupService::class)->buildManifest(
            $this->workDir.'/private',
            ['backup_base' => 'base', 'sha256' => hash('sha256', 'dump')],
            ['sha256' => hash('sha256', 'files')],
            '2026-01-01T00:00:00Z',
            'kabin_payroll_test',
        );
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array{ok: bool, files_checked: int, errors: list<string>}
     */
    private function verify(array $manifest): array
    {
        return app(BackupService::class)->verifyManifest($manifest, $this->workDir.'/backups', $this->workDir.'/private');
    }

    private function makeDump(): string
    {
        File::ensureDirectoryExists(storage_path('backups'));
        $path = storage_path('backups/kabin_payroll_test-s13-'.bin2hex(random_bytes(4)).'.sql.gz');
        File::put($path, 'synthetic');
        $this->dumps[] = $path;

        return $path;
    }
}
