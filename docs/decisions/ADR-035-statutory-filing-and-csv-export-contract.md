# ADR-035 — Statutory filing and CSV export contract

- **Date:** 2026-12-25
- **Status:** Implemented for the non-production prototype; test suite not yet run
- **Supersedes:** nothing
- **Extends:** ADR-003 (database design), ADR-006 (security, tenancy, audit), ADR-034 (payroll line categories and lifecycle)
- **Related:** [`docs/plan/03_SLICES/S11-statutory-filings-insurance-tax-csv.md`](../plan/03_SLICES/S11-statutory-filings-insurance-tax-csv.md)

## 1. Context

Insurance lists and tax reports must be produced from locked payroll evidence. The exact portal file formats are unverified (owner gate `G-ACCT-FMT`, L-243), so no format may claim acceptance.

## 2. Decision

- Filings come only from a locked, non-superseded run. Amounts are copied from frozen `insurance.employee.*`, `insurance.employer.*` and `tax.*` lines and never recalculated.
- Filings, lines and errors are immutable. Regeneration creates a new version, and a SHA-256 snapshot checksum is verified before export.
- The annual tax filing aggregates the latest monthly tax filing of each month and must reconcile exactly.
- Identity errors block export. The annual filing also checks the national ID, because its CSV carries that column (the slice spec names only insurance and monthly tax).
- Export is a generic CSV (UTF-8 BOM, CRLF, RFC 4180 quoting, formula neutralization) labelled «نگاشت قابل‌تنظیم — تأییدنشده». Column headers can be renamed; columns cannot be added.
- The national ID is decrypted only while building CSV bytes and is never logged or audited.
- `filings.view` and `filings.export` are granted to owner and accountant only.

## 3. Consequences

- A portal-specific format needs owner-supplied accepted samples and a new decision.
- Corrections are new versions; old filings remain listable and exportable.
