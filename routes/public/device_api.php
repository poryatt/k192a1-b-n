<?php

use App\Http\Controllers\Attendance\DevicePushController;
use App\Http\Middleware\AssignRequestContext;
use App\Http\Middleware\AuthenticateAttendanceDevice;
use Illuminate\Support\Facades\Route;

// ADR-030: the only public API route. This file is loaded from web.php, so the
// web group (CSRF, session, cookies) is removed: a device has none of them.
Route::post('/api/attendance/push', [DevicePushController::class, 'push'])
    ->withoutMiddleware('web')
    ->middleware(['api', AssignRequestContext::class, 'throttle:60,1', AuthenticateAttendanceDevice::class])
    ->name('attendance.device.push');
