# Evidence — leave-calendar (A4 calendar, A5 leave)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### A4

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A4 | Company calendar | tested | Routes `time.holidays.*`, `time.workweek.*`; `HolidayController`, `WorkweekController`, `App\Services\Time\HolidayService`, `App\Services\Time\WorkweekService`, `App\Services\Time\WorkingDayCalculator`; `HolidayTest.php` |

### A5

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A5 | Leave | tested | Routes `leave.index`, `leave.entries.*`, `leave.types.store`; `LeaveController`, `App\Http\Requests\Leave\CancelLeaveEntryRequest`, `LeaveService`, `LeaveEntryPolicy`; `LeaveTest.php` (one known failure, line 506) |
