<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Attendance\DeviceTokenService;
use Illuminate\Console\Command;

class IssueAttendanceDeviceToken extends Command
{
    protected $signature = 'attendance:device-token
        {company_id : شناسهٔ شرکت}
        {name : نام دستگاه}
        {--expires-days= : انقضای توکن بر حسب روز (اختیاری)}';

    protected $description = 'صدور توکن دستگاه حضور و غیاب';

    public function handle(DeviceTokenService $tokens): int
    {
        $companyId = (string) $this->argument('company_id');
        $company = ctype_digit($companyId) ? Company::query()->find((int) $companyId) : null;

        if ($company === null) {
            $this->error('شرکت با این شناسه یافت نشد.');

            return self::FAILURE;
        }

        $name = trim((string) $this->argument('name'));

        if ($name === '' || mb_strlen($name) > DeviceTokenService::NAME_MAX) {
            $this->error(DeviceTokenService::NAME_MESSAGE);

            return self::FAILURE;
        }

        $days = $this->option('expires-days');

        if ($days !== null && (! ctype_digit((string) $days) || (int) $days < 1 || (int) $days > 3650)) {
            $this->error('مدت انقضا باید بین ۱ تا ۳۶۵۰ روز باشد.');

            return self::FAILURE;
        }

        $issued = $tokens->issue($company, $name, $days === null ? null : (int) $days);

        $this->line('توکن دستگاه ساخته شد و فقط همین بار نمایش داده می‌شود:');
        $this->line($issued['token']);
        $this->line('id: '.$issued['id'].' · prefix: '.$issued['prefix'].' · expires_at: '.($issued['expires_at'] ?? '-'));

        return self::SUCCESS;
    }
}
