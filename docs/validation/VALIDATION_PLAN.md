# Validation Plan and Gate Evidence

**Status:** All gates open; Phase 1 instruments drafted on 2026-12-13  
**Rule:** No gate is “passed” without dated artifacts. Interviews, accountant approval, and paid pilots had not been completed when the report was written.

> **2026-12-13:** the owner approved preparing validation assets first and authorized the Phase 2 prototype only after Phase 0. The owner later directed that the product run on this Alpine container; MySQL 8.4 parity remains open (ADR-011). See [`OWNER_DECISION_2026-12-13.md`](OWNER_DECISION_2026-12-13.md). The instruments exist; **no interview, paid commitment, parallel run, accountant review, support drill, or pricing acceptance has been completed.**

### Phase 1 assets (tools, not evidence)

| Asset | Purpose | Status |
|---|---|---|
| [`INTERVIEW_KIT_FA.md`](INTERVIEW_KIT_FA.md) | Consent, screening, 15 questions, probes, ranking exercise, notes | v0.2; dry-run reviewed; not piloted with humans |
| [`CONSENT_FORM_FA.md`](CONSENT_FORM_FA.md) | Informed consent and anonymization | v0.2; data-controller/retention fields pending completion |
| [`PAIN_CODING_RUBRIC_FA.md`](PAIN_CODING_RUBRIC_FA.md) | P01–P25 coding and G1 counting | v0.2; protocol-lock section; no data coded |
| [`PAIN_CARDS_FA.md`](PAIN_CARDS_FA.md) | Print-ready 25 pain cards + researcher key | Draft; not printed/tested |
| [`PHASE1_EXECUTION_CHECKLIST.md`](PHASE1_EXECUTION_CHECKLIST.md) | Execution order, roles, quota, weekly plan, Phase 1 exit | Draft; 0/15 interviews |
| [`G1_TRACKER.tsv`](G1_TRACKER.tsv) | Per-interview tracking | Empty template |
| [`G1_CODING_SHEET.csv`](G1_CODING_SHEET.csv) | Coding data entry | Empty template |
| [`../../scripts/g1-count`](../../scripts/g1-count) | Reproducible G1 count/dedupe/consistency check | Tested on synthetic TSV only |
| [`MOCK_INTERVIEW_DRY_RUN_FA.md`](MOCK_INTERVIEW_DRY_RUN_FA.md) | Synthetic tool test; **not evidence** | Complete; findings applied |
| [`RULE_SOURCE_REGISTER.md`](RULE_SOURCE_REGISTER.md) | 1405 sources, values, effective dates, ambiguities | Draft; zero values approved |
| [`PILOT_OFFER_AND_LOI_FA.md`](PILOT_OFFER_AND_LOI_FA.md) | Pilot scope, pricing placeholders, LOI template | Draft; price blank; no offer made |
| [`ACCOUNTANT_REVIEW_PACK_FA.md`](ACCOUNTANT_REVIEW_PACK_FA.md) | G4 review process, questions, 20 golden cases | Draft; no reviewer engaged |
| [`ACCOUNTANT_REVIEW_FORM_FA.md`](ACCOUNTANT_REVIEW_FORM_FA.md) | Independent review/approval form | Draft |

---

## 1. Gate summary

| Gate | Threshold | Current status | Evidence needed |
|---|---|---|---|
| G1 Pain | ≥8/15 interviewees rank payroll error / insurance rejection / penalty in top 3 | **Open** | Consent, anonymized notes, coded pain table |
| G2 Payment | ≥3 credible paid-pilot commitments (even discounted) | **Open** | Signed LOI/commitment with scope, price, dates |
| G3 Accuracy | 3 months parallel runs; zero or explainable differences | **Open** | Reconciliation log, explanations, accountant sign-off |
| G4 Approval | 2 independent accountants approve 1405 rule pack + insurance outputs | **Open** | Signed review forms, issue log, resolved changes |
| G5 Support | 1-business-day response and peak coverage committed | **Open** | Support plan, capacity calculation, escalation |
| G6 Pricing | ≥3 customers accept the pricing model | **Open** | Pricing notes, accepted quotes/commitments |

## 2. G1 — Pain evidence

### Method

- 15 interviews: 10 HR/finance/accountants + 5 owners/managers; one vote per company (aim for 15 distinct companies/independent units).
- Screen for 10–80 employees, one main branch, at least one payroll/insurance error in 12 months.
- Ask about the **last real incident** and artifacts, not general opinions.
- No price anchoring with a proposed number.
- Consent for notes/anonymization; no recording without permission.

### Instrument outline

The executable kit is [`INTERVIEW_KIT_FA.md`](INTERVIEW_KIT_FA.md); coding follows [`PAIN_CODING_RUBRIC_FA.md`](PAIN_CODING_RUBRIC_FA.md). G1 counts a valid interview when at least one of P01 (payroll calculation error), P03 (insurance-list rejection), or P04 (insurance penalty/debt) is in the participant's top three. P02/P07/P08/P10/P11 are reported as sensitivity, not as primary gate hits.

1. Company size, structure, roles in payroll.
2. Walk through last month's payroll process and tools.
3. Last payroll/insurance error: what happened, cost, penalty, resolution.
4. How do you verify a calculation today? What evidence do you keep?
5. What happens when a rate/rule changes mid-year?
6. How do you handle a retroactive correction?
7. Rank pains P01–P25; top-3 forced choice.
8. Cost of the last error (time, penalty, trust).
9. Current software spend and switching barriers.
10. Willingness to run one parallel month with anonymized data.
11. Who approves payroll? What would make you trust a new tool?
12. What would make you reject it?
13. Ask for anonymized artifacts (payslip template, insurance error, checklist).
14. Consent/next steps (prototype, pilot).
15. Referral to another ICP company.

### Coding

- Map notes to P01–P25 and F01–F18.
- Count top-3 pain rankings for payroll error/insurance rejection/penalty.
- Record verbatim anonymized quotes for the report.
- G1 passes only if ≥8/15.

### Artifacts

`validation/g1/` (to be created outside Git if it contains personal data): consent record index, anonymized notes, coded table, summary. Do not commit personal data.

## 3. G2 — Paid-pilot commitments

### Offer principles

The draft offer and LOI template are in [`PILOT_OFFER_AND_LOI_FA.md`](PILOT_OFFER_AND_LOI_FA.md). The price fields are intentionally blank until the owner sets them, informed by G6 interviews.

- Narrow scope: one company, one period parallel run, insurance preflight, payslips.
- Clear deliverables and limitations.
- Discounted price is acceptable; free pilots do not satisfy G2.
- No promise of portal acceptance or “zero errors”.
- Written terms: scope, price, dates, data handling, termination.

### Evidence

- ≥3 signed LOIs/commitments with payment terms.
- Track stage: verbal → LOI → paid.
- Record objections and lost deals; they inform G6.

## 4. G3 — Parallel-run accuracy

### Method

- 3 companies, 3 months, 10–50 employees.
- Run the product and the customer's current process in parallel.
- Compare per employee: gross, deductions, net, employer cost, insurance base, tax.
- Every difference classified: bug, rule interpretation, input data, rounding, customer process.
- No difference may remain “unexplained”.

### Exit

- Zero unexplained differences; every explained difference has a documented cause and owner.
- Accountant signs the reconciliation.
- This gate cannot be passed by unit tests alone.

## 5. G4 — Professional approval

### Scope

The draft review pack is [`ACCOUNTANT_REVIEW_PACK_FA.md`](ACCOUNTANT_REVIEW_PACK_FA.md); the independent form is [`ACCOUNTANT_REVIEW_FORM_FA.md`](ACCOUNTANT_REVIEW_FORM_FA.md). No reviewer has been engaged or approved anything.

- 1405 rule pack: values, sources, effective dates, brackets, insurance components, rounding.
- Ambiguities: housing 30M vs 9M, insurance total 30% vs 33%, pending bonus.
- Insurance list outputs and tax report.
- Golden-case inputs/expected outputs.

### Method

- Two independent accountants (not employed by the builder; no conflict of interest).
- Separate review forms; issue log; response to each issue.
- Approval recorded with date, version/checksum, and scope.
- A “reviewed” status is not “approved”; use explicit wording.

### Evidence

- Signed review forms; rule-pack checksum; issue log; final approval statement.
- No claim that approval covers 1406.

## 6. G5 — Support capability

- Define support hours, channels, response target (≤1 business day), escalation.
- Capacity calculation for peak month-end/new-year.
- Runbooks: failed import, failed export, restore, rule-pack change, security incident.
- Test with a simulated peak ticket batch.
- Do not promise support that cannot be staffed.

## 7. G6 — Pricing validation

- Interview 5–8 ICP buyers about budget/current spend, without anchoring.
- Present 2–3 packaging options; record acceptance/rejection reasons.
- ≥3 customers accept a concrete price/terms.
- Distinguish “sounds fine” from a signed commitment.
- Feed results into pilot terms and roadmap.

## 8. Gate decision rules

| Situation | Decision |
|---|---|
| G1 and G2 both fail | Reject the niche; reconsider report alternatives N2/N4 |
| G1 passes, G2 fails | Do not build production; revisit offer/ICP/pricing |
| G3 fails | Product not ready; fix and rerun parallel month |
| G4 fails | Fix rule pack; no production payroll calculation |
| G5 fails | Change support model or reduce pilot count |
| G6 fails | Revisit price/ICP/packaging |
| Owner overrides a gate | Record explicit decision, risks, scope, and review date |

## 9. What can be built before gates

Permitted with approval:

- documentation, ADRs, validation instruments;
- synthetic fixtures;
- a clearly labelled non-production prototype;
- test harness that does not calculate real payroll or accept real PII.

Not permitted:

- production payroll calculation;
- real employee data;
- statutory submission;
- V2 modules;
- marketing claims of correctness/compliance.

## 10. Evidence log template

```
Gate: G1
Date:
Owner:
Artifacts (paths, not personal data):
Result: Open | Passed | Failed
Threshold met: yes/no
Notes/risks:
Next review date:
```

## 11. Current evidence

### Gate status

| Gate | Status | Evidence |
|---|---|---|
| G1 | **Open** | Instruments drafted; zero interviews/consent records/coded table |
| G2 | **Open** | Pilot/LOI template drafted; zero commitments; price unset |
| G3 | **Open** | No parallel run; no reconciliation |
| G4 | **Open** | Review pack/form drafted; zero independent reviewers |
| G5 | **Open** | No support plan drill/capacity evidence |
| G6 | **Open** | No pricing interviews/acceptance |

### What exists on 2026-12-13

- Draft instruments listed at the top of this document.
- No interview notes, signed consent forms, LOI, accountant form, parallel-run data, support test, or pricing acceptance.
- No application code; no rule pack; no checksum.

**This is a plan plus tools, not evidence. Do not mark any gate passed until dated artifacts exist and are reviewed.**
