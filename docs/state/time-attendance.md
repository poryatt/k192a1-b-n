# Evidence — time-attendance (F04–F07)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### F04

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F04 | Attendance import | tested | Routes `attendance.import.create`, `attendance.import.preview.store`, `attendance.periods.import`; `AttendanceImportService`, `AttendancePreviewService`; `AttendancePreviewTest.php` |

### F05

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F05 | Attendance records and exceptions | tested | Routes `attendance.periods.show`, `attendance.punches.resolve`, `attendance.batches.void`; `AttendanceDay`, `AttendancePunch`; `AttendanceTest.php`, `AttendanceAdministrationTest.php` |

### F06

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F06 | Attendance correction | tested | Route `attendance.days.correct`; `App\Http\Controllers\Attendance\DayController`; `AttendanceDayCorrection`; `AttendanceAdministrationTest.php` |

### F07

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F07 | Jalali pay period | tested | Routes `attendance.periods.store`, `.close`, `.reopen`; `Attendance\PeriodController`, `App\Models\PayPeriod`, `App\Services\Time\PayPeriodService`; `AttendanceAdministrationTest.php` |
