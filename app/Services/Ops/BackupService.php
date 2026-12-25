<?php

namespace App\Services\Ops;

use App\Models\AuditLog;
use App\Models\Company;
use App\Services\Notifications\NotificationService;
use FilesystemIterator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Backup policy gate, manifest build/verification, and backup audit/notices.
 *
 * No encryption is implemented: tool and key custody are an open owner
 * decision (G-BACKUP-ENC), so the only allowed backup is an explicitly opted-in
 * unencrypted one outside production.
 */
class BackupService
{
    public const WARNING = 'UNENCRYPTED_LOCAL_ONLY';

    public const ENCRYPTION_STATUS = 'G-BACKUP-ENC_PENDING';

    public const REFUSED_MESSAGE = 'پشتیبان بدون رمزنگاری در این محیط مجاز نیست؛ رمزنگاری و نگهداری کلید توسط مالک تأیید نشده است.';

    public const KEY_FILE_MESSAGE = 'فایل کلید رمزنگاری باید وجود داشته باشد و خارج از مخزن نگهداری شود.';

    private const FAILURE_REASONS = ['encryption_required', 'backup_failed', 'manifest_invalid', 'restore_failed'];

    private const PERMISSION = 'exports.run';

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * @return array{encrypted: false, warning: string}
     */
    public function guardUnencrypted(string $environment, bool $allowUnencrypted, ?string $keyPath = null): array
    {
        if ($keyPath !== null && $keyPath !== '') {
            $real = realpath($keyPath);
            $root = (string) realpath(base_path());

            if (
                $real === false
                || ! is_file($real)
                || ! is_readable($real)
                || str_starts_with($real, $root.DIRECTORY_SEPARATOR)
            ) {
                throw new RuntimeException(self::KEY_FILE_MESSAGE);
            }

            // A key alone does not enable encryption: nothing can use it yet.
            throw new RuntimeException(self::REFUSED_MESSAGE);
        }

        if ($environment === 'production' || ! $allowUnencrypted) {
            throw new RuntimeException(self::REFUSED_MESSAGE);
        }

        return ['encrypted' => false, 'warning' => self::WARNING];
    }

    /**
     * @param  array{backup_base: string, sha256: string}  $dbDumpInfo
     * @param  array{sha256: string}  $filesArchiveInfo
     * @return array<string, mixed>
     */
    public function buildManifest(
        string $privateRoot,
        array $dbDumpInfo,
        array $filesArchiveInfo,
        string $generatedAt,
        string $database,
    ): array {
        $base = (string) ($dbDumpInfo['backup_base'] ?? '');
        $dumpHash = (string) ($dbDumpInfo['sha256'] ?? '');
        $archiveHash = (string) ($filesArchiveInfo['sha256'] ?? '');

        if (! $this->isBaseName($base) || ! $this->isHash($dumpHash) || ! $this->isHash($archiveHash)) {
            throw new InvalidArgumentException('manifest.invalid');
        }

        return [
            'version' => 1,
            'generated_at' => $generatedAt,
            'backup_base' => $base,
            'database' => $database,
            'db_dump_sha256' => $dumpHash,
            'files_tar_sha256' => $archiveHash,
            'files' => $this->scan($privateRoot),
            'encrypted' => false,
            'encryption_status' => self::ENCRYPTION_STATUS,
            'warning' => self::WARNING,
        ];
    }

    /**
     * Errors are safe codes only: never paths, contents or personal data.
     *
     * @param  array<string, mixed>  $manifest
     * @return array{ok: bool, files_checked: int, errors: list<string>}
     */
    public function verifyManifest(array $manifest, string $backupDir, string $privateRoot): array
    {
        if (! $this->hasValidShape($manifest)) {
            return ['ok' => false, 'files_checked' => 0, 'errors' => ['manifest.invalid']];
        }

        $errors = [];
        $checked = 0;
        $prefix = rtrim($backupDir, '/').'/'.$manifest['backup_base'];

        foreach (['.sql.gz' => 'db_dump_sha256', '.files.tar.gz' => 'files_tar_sha256'] as $suffix => $key) {
            if (! is_file($prefix.$suffix)) {
                $errors[] = 'file.missing';
            } elseif (! hash_equals($manifest[$key], (string) hash_file('sha256', $prefix.$suffix))) {
                $errors[] = 'digest.mismatch';
            }
        }

        $root = rtrim($privateRoot, '/');
        $realRoot = (string) realpath($root);

        foreach ($manifest['files'] as $file) {
            $path = $file['path'];

            if (! $this->isRelativePath($path)) {
                $errors[] = 'path.invalid';

                continue;
            }

            $full = $root.'/'.$path;

            if (! is_file($full)) {
                $errors[] = 'file.missing';

                continue;
            }

            if (is_link($full) || ! str_starts_with((string) realpath($full), $realRoot.DIRECTORY_SEPARATOR)) {
                $errors[] = 'path.invalid';

                continue;
            }

            $checked++;

            if (filesize($full) !== $file['size'] || ! hash_equals($file['sha256'], (string) hash_file('sha256', $full))) {
                $errors[] = 'digest.mismatch';
            }
        }

        $errors = array_values(array_unique($errors));

        return ['ok' => $errors === [], 'files_checked' => $checked, 'errors' => $errors];
    }

    public function recordBackupSuccess(string $archiveBase, int $size, string $checksum): void
    {
        $this->audit('backup.completed', [
            'archive' => $archiveBase,
            'size_bytes' => $size,
            'checksum' => $checksum,
            'encrypted' => false,
        ]);
    }

    public function recordBackupFailure(string $reasonCode, ?int $exitCode = null): void
    {
        if (! in_array($reasonCode, self::FAILURE_REASONS, true)) {
            throw new InvalidArgumentException('Unknown backup failure reason code.');
        }

        $this->audit(
            'backup.failed',
            ['reason_code' => $reasonCode, 'exit_code' => $exitCode, 'encrypted' => false],
            [
                'type' => 'backup.failed',
                'title' => 'شکست پشتیبان‌گیری',
                'body' => 'پشتیبان‌گیری پایگاه‌داده ناموفق بود. کد خطا: '.$reasonCode,
                'dedupe' => 'backup:failed:'.now('UTC')->format('Ymd').':'.$reasonCode,
                'data' => ['reason_code' => $reasonCode, 'exit_code' => $exitCode],
            ],
        );
    }

    public function recordRestoreVerified(string $archiveBase): void
    {
        $this->audit('backup.restore_verified', ['archive' => $archiveBase, 'passed' => true]);
    }

    public function recordRestoreFailed(string $archiveBase, int $exitCode): void
    {
        $this->audit(
            'backup.restore_failed',
            ['archive' => $archiveBase, 'passed' => false, 'exit_code' => $exitCode],
            [
                'type' => 'backup.restore_failed',
                'title' => 'شکست آزمون بازیابی پشتیبان',
                'body' => 'آزمون بازیابی پشتیبان ناموفق بود. کد خروج: '.$exitCode,
                'dedupe' => 'backup:restore_failed:'.now('UTC')->format('Ymd').':'.$exitCode,
                'data' => ['exit_code' => $exitCode],
            ],
        );
    }

    /**
     * One audit row (and optional notice) per company.
     *
     * @param  array<string, mixed>  $after
     * @param  array{type: string, title: string, body: string, dedupe: string, data: array<string, mixed>}|null  $notice
     */
    private function audit(string $action, array $after, ?array $notice = null): void
    {
        DB::transaction(function () use ($action, $after, $notice): void {
            foreach (Company::query()->orderBy('id')->get() as $company) {
                AuditLog::record($action, 'Backup', null, (int) $company->id, null, $after);

                if ($notice === null) {
                    continue;
                }

                try {
                    $this->notifications->notifyPermission(
                        $company,
                        self::PERMISSION,
                        $notice['type'],
                        $notice['title'],
                        $notice['body'],
                        $notice['dedupe'],
                        $notice['data'],
                    );
                } catch (PermissionDoesNotExist) {
                    // Roles not re-seeded yet: keep the audit trail anyway.
                }
            }
        });
    }

    /**
     * @return list<array{path: string, size: int, sha256: string}>
     */
    private function scan(string $privateRoot): array
    {
        if (! is_dir($privateRoot)) {
            return [];
        }

        $root = rtrim($privateRoot, '/');
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $entry) {
            if ($entry->isLink()) {
                throw new RuntimeException('path.invalid');
            }

            if (! $entry->isFile()) {
                continue;
            }

            $files[] = [
                'path' => substr($entry->getPathname(), strlen($root) + 1),
                'size' => $entry->getSize(),
                'sha256' => (string) hash_file('sha256', $entry->getPathname()),
            ];
        }

        usort($files, static fn (array $a, array $b): int => strcmp($a['path'], $b['path']));

        return $files;
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private function hasValidShape(array $manifest): bool
    {
        if (
            ($manifest['version'] ?? null) !== 1
            || ($manifest['warning'] ?? null) !== self::WARNING
            || ($manifest['encrypted'] ?? null) !== false
            || ! is_string($manifest['generated_at'] ?? null)
            || ! is_string($manifest['database'] ?? null)
            || ! is_string($manifest['encryption_status'] ?? null)
            || ! is_string($manifest['backup_base'] ?? null)
            || ! $this->isBaseName($manifest['backup_base'])
            || ! $this->isHash($manifest['db_dump_sha256'] ?? null)
            || ! $this->isHash($manifest['files_tar_sha256'] ?? null)
            || ! is_array($manifest['files'] ?? null)
        ) {
            return false;
        }

        foreach ($manifest['files'] as $file) {
            if (
                ! is_array($file)
                || ! is_string($file['path'] ?? null)
                || ! is_int($file['size'] ?? null)
                || ! $this->isHash($file['sha256'] ?? null)
            ) {
                return false;
            }
        }

        return true;
    }

    private function isHash(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9a-f]{64}$/D', $value) === 1;
    }

    private function isBaseName(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9_-]+$/D', $value) === 1;
    }

    private function isRelativePath(string $path): bool
    {
        return $path !== ''
            && ! str_starts_with($path, '/')
            && ! str_contains($path, '\\')
            && ! str_contains($path, "\0")
            && preg_match('/^[A-Za-z]:/', $path) !== 1
            && ! in_array('..', explode('/', $path), true);
    }
}
