# Evidence — leave-calendar (A4 calendar, A5 leave)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### A4

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A4 | Company calendar | tested | Routes `time.holidays.*`, `time.workweek.*`; `HolidayController`, `WorkweekController`, `App\Services\Time\HolidayService`, `App\Services\Time\WorkweekService`, `App\Services\Time\WorkingDayCalculator`, `App\Services\Time\CalendarSnapshotService`; `HolidayTest.php`, `AttendanceCalendarLeaveTest.php` |

### A5

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A5 | Leave | tested | Routes `leave.index`, `leave.entries.*`, `leave.types.store`; `LeaveController`, `App\Http\Requests\Leave\CancelLeaveEntryRequest`, `LeaveService` (stores calendar snapshot per entry), `LeaveEntryPolicy`; `LeaveTest.php`, `AttendanceCalendarLeaveTest.php` |

### F22

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F22 | Leave workflow and balances | http+ui | `LeaveWorkflowService`, `LeaveBalanceService`, `LeaveBalanceEntry`; routes `leave.types.toggle`, `leave.balances.*`; permission `leave.balances.manage`; `LeaveWorkflowBalanceTest.php` (written, not run) |
