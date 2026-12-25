<?php

namespace App\Services\Attendance;

use App\Models\AttendanceDeviceToken;
use App\Models\AttendanceImportBatch;

/**
 * Turns one device payload into an attendance import batch for the token's company.
 */
interface AttendanceDeviceAdapter
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function push(AttendanceDeviceToken $token, array $payload): AttendanceImportBatch;
}
