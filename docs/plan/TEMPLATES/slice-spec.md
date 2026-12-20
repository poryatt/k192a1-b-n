# S## — <name>
## 1. Goal (≤5 lines) and ledger IDs covered
## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason) — for new slices write "greenfield"
## 3. Scope in / out (out = explicit)
## 4. Actors and permissions (role × action matrix; permission names from 07)
## 5. Database: for each table — columns, types, PK, FKs (ON DELETE), unique, indexes, constraints; migration filenames from 07; model + factory
## 6. Rules (numbered, each testable; legal values only via rule packs)
## 7. Service API: class, method signatures, exceptions, audit actions emitted (payload fields)
## 8. FormRequests: rules + exact Persian messages; authorize()
## 9. Routes: method, URI, name, middleware, throttle, controller@method
## 10. Views and UI: files, components reused, exact Persian labels/buttons/messages, empty/error states
## 11. Audit labels (Persian) for app/Support/Audit/Map/<domain>.php
## 12. Tests: file names and the list of test method names (success, validation, 403, other-company, rule edge cases) + one wiring assertion ("proof it is connected")
## 13. Integration: Provides (signatures others may call) / Requires (from which slice, exact signatures)
## 14. Files created/modified (exact paths, ≤12 excluding tests) — must match 06_OWNERSHIP_MAP
## 15. Must NOT do (table)
## 16. Acceptance checklist (commands + expected results)
