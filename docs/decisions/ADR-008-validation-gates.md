# ADR-008: Validation Gates and Prototype Boundary

- **Status:** Accepted in part (2026-12-13): validation-asset work approved; Phase 0 and Phase 2 start remain pending
- **Date:** 2026-12-13
- **Deciders:** Project owner (partial decision recorded)
- **Related:** `docs/validation/VALIDATION_PLAN.md`, ADR-004

## Context

The report defines six validation gates (G1–G6) and states that primary interviews, accountant approval, and paid pilots had not been completed when it was written. It also warns that payroll is a trust product and that unvalidated functionality must not be presented as production-ready.

The engineering rules in `AGENTS.md` require full production development to wait for G1, G2 and G4 unless the owner explicitly records a change to that decision.

## Decision

1. All gates start **open**; none is claimed passed.
2. **Full production implementation is blocked** until G1, G2 and G4 are satisfied, or the owner explicitly authorizes a documented override with risks and affected scope.
3. Before those gates, permitted work is limited to:
   - documentation, ADRs, validation instruments;
   - synthetic-data fixtures;
   - a **clearly labelled non-production prototype** of a narrow vertical slice, only with explicit approval;
   - architecture/test harness that does not calculate real payroll or accept real PII.
4. The prototype must display a persistent “non-production / synthetic data / unverified rules” notice in the UI and README.
5. The prototype must not:
   - accept real employee/national-ID/bank/salary data;
   - submit to government portals;
   - claim legal compliance or “zero errors”;
   - implement V2 modules;
   - be marketed as production-ready.
6. Gate evidence is recorded in `docs/validation/VALIDATION_PLAN.md` with dates, artifacts, and reviewer names (no sensitive personal data).
7. Any override is recorded as a new ADR or an amendment to this one, with the owner's explicit instruction, the risks accepted, and the affected features.

## Rationale

- Building a full payroll product before validating pain/payment and accountant approval risks wasted effort and legal exposure.
- A narrow prototype can support interviews and accountant review without pretending to be production.
- Explicit gate evidence prevents “we feel validated” decisions.
- The rule preserves the report's intent and the repository's operating constraints.

## Alternatives considered

| Alternative | Why not |
|---|---|
| Build full MVP first, validate later | High waste/legal risk; contradicts the report and AGENTS.md |
| No prototype at all | Interviews/accountant review would be abstract; a synthetic slice is useful |
| Prototype with real data | Privacy/security risk before controls are verified |
| Treat interviews as optional | G1 is the core market evidence |

## Consequences

**Positive:** disciplined investment; early feedback; honest claims; lower legal/reputation risk.

**Negative:** slower visible progress; prototype needs careful labelling; gate work competes with build time.

**Mitigation:** Phase 1 validation plan; reusable prototype slice; strict scope; owner decision log.

## Revisit triggers

- G1/G2/G4 evidence is recorded.
- Owner explicitly authorizes an override.
- Market evidence changes the ICP or product scope.
- A pilot requires a production-grade slice earlier than expected (requires a new decision).

## Update — 2026-12-13 (owner decision, partial)

- The owner approved preparing **validation assets first**: the Persian G1 interview kit, consent form, P01–P25 coding rubric, 1405 rule-source register, pilot/LOI template, and accountant review pack/form.
- The owner selected **Linux VM/VPS** as the future parity target; it is not provisioned.
- The owner authorized the **Phase 2 non-production prototype only after Phase 0**; Phase 0 itself is not yet approved, and Phase 2 has not started.
- No gate was overridden or passed. The production block on G1/G2/G4 remains.
- Record: `docs/validation/OWNER_DECISION_2026-12-13.md`.

## References

- `FINAL_REPORT_FA.md` validation gates and conclusions.
- `AGENTS.md` §3; `docs/validation/VALIDATION_PLAN.md`.
