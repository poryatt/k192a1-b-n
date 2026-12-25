# Evidence — time-attendance (F04–F07)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### F04

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F04 | Attendance import | tested | Routes `attendance.import.create`, `attendance.import.preview.store`, `attendance.periods.import`; `AttendanceImportService`, `AttendancePreviewService`; `AttendancePreviewTest.php`; S05 calendar/leave-coupled row validation, active-only dedupe/provenance and audited preview expiry/purge; `AttendanceCalendarLeaveTest.php`, `AttendanceImportIntegrityTest.php` |

### F05

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F05 | Attendance records and exceptions | tested | Routes `attendance.periods.show`, `attendance.punches.resolve`, `attendance.batches.void`; `AttendanceDay`, `AttendancePunch`; `AttendancePreflight`, `AttendanceSummaryService`, `CalendarSnapshotService`; `AttendanceTest.php`, `AttendanceAdministrationTest.php`, `AttendanceCalendarLeaveTest.php`, `AttendanceImportIntegrityTest.php` |

### F06

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F06 | Attendance correction | tested | Route `attendance.days.correct`; `App\Http\Controllers\Attendance\DayController`; `AttendanceDayCorrection` (append-only guard); `AttendanceAdministrationTest.php`, `AttendanceCalendarLeaveTest.php` |

### F07

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F07 | Jalali pay period | tested | Routes `attendance.periods.store`, `.close`, `.reopen`; `Attendance\PeriodController`, `App\Models\PayPeriod`, `App\Services\Time\PayPeriodService`, `CalendarSnapshotService`; `AttendanceAdministrationTest.php`, `AttendanceCalendarLeaveTest.php` |

### F20

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F20 | Attendance device push | http+ui (tests not run) | Route `attendance.device.push` (`routes/public/device_api.php`); command `attendance:device-token`; `DeviceTokenService`, `HttpPushAttendanceDeviceAdapter`; `AttendanceDeviceAdapterTest.php`; ADR-030; vendor protocols gated (`G-DEVICE`) |
