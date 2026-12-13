# Environment Setup and Handoff Report

**Date:** 2026-12-13  
**Status:** Completed for the documentation/skills environment; application implementation not started  
**Primary handoff:** [`AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](AI_HANDOFF_AND_ENVIRONMENT_SETUP.md)

---

## 1. Purpose

This report records what was set up and verified for the OpenCode agent environment, what remains unavailable, and what the next AI or developer must do before starting application work.

It is a session record, not the product specification. The product is defined by [`FINAL_REPORT_FA.md`](FINAL_REPORT_FA.md), and the engineering workflow by [`OPENCODE_MASTER_PROMPT_HRM.md`](OPENCODE_MASTER_PROMPT_HRM.md).

---

## 2. Delivered

- [`AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](AI_HANDOFF_AND_ENVIRONMENT_SETUP.md) — single entry point for skills, MCP servers, tools, dependencies, installation, verification, troubleshooting, and the maintenance contract.
- [`docs/skills/SKILLS_MANIFEST.tsv`](docs/skills/SKILLS_MANIFEST.tsv) — 30-skill tree digests and `SKILL.md` SHA-256 hashes.
- Exact skill provenance and install procedures, with guarded, no-overwrite scripts.
- Environment snapshot, toolchain instructions for Alpine/Debian/Fedora, and verification checklist.
- Updated handoff documents:
  - [`docs/handoff/CURRENT_STATE.md`](docs/handoff/CURRENT_STATE.md)
  - [`docs/handoff/NEXT_STEPS.md`](docs/handoff/NEXT_STEPS.md)
  - [`docs/handoff/KNOWN_ISSUES.md`](docs/handoff/KNOWN_ISSUES.md)
- Updated repository index and history:
  - [`README.md`](README.md)
  - [`CHANGELOG.md`](CHANGELOG.md)
  - [`AGENTS.md`](AGENTS.md) — startup now requires reading the handoff and running its verification.

---

## 3. Environment changes

Installed without overwriting any existing skill source files or configuration:

| Component | Version | Location / note |
|---|---|---|
| Python 3 | `3.14.11` | For skill helper scripts and verification |
| jq | `1.8.2` | JSON verification and config inspection |
| Chromium | `158.0.8127.107` | `/usr/bin/chromium` (Alpine package) |
| Playwright npm package | `1.57.0` | `playwright-skill/node_modules` |

A headless Playwright smoke test passed against system Chromium in the prior session, including Persian RTL text and the skill's `run.js` executor. The current container does not have Chromium/Playwright; see §8.

> **Fresh-container note (2026-12-13):** these installed tools did not survive the container reset. Chromium and Playwright are **not** present in the current container; the 30 skills were reinstalled and manifest-verified. Do not cite the smoke test as current evidence until it is re-run. See §8.

No MCP servers are configured or required. No OpenCode MCP configuration file was created. No real API keys, passwords, or tokens were written; the documentation uses `{env:...}` and `<REDACTED>` placeholders only.

---

## 4. Skill provenance

30 skills are installed under `/root/.agents/skills`:

- **26 skills** from `sickn33/agentic-awesome-skills`, commit `a947cc0ec602c3a581914d2ec122cad74d6f5087`.
- `animate` from `emilkowalski/skills`, commit `8191efe18fc813cc77854c0b7dc10960d18130fa`.
- `design-taste-frontend` from `Leonxlnx/taste-skill`, commit `952435f63acece7d2fcb4b4d3c1786c1c43603e0`.
- `find-skills` from `vercel-labs/skills`, commit `d6a9216cb6f70efaec9906aa923dd4a3d4b1f5a3`.
- `impeccable` from `pbakaus/impeccable`, tag `skill-v4.13.11` → commit `d1820ca390ed5b71e9368bedfff946e2848848dd`.

The installed AAS snapshot is commit `a947cc0`, **not** the upstream `v22.2.0` tag commit (`bdecb4ab…`).

---

## 5. Verification results

| Check | Result |
|---|---|
| 30 skill directories with `SKILL.md` | ✅ 30 |
| 26 AAS trees vs. commit `a947cc0` | ✅ Match, excluding generated `node_modules` |
| 4 external `SKILL.md` hashes | ✅ Match |
| Integrity manifest | ✅ `manifest verified: 30 skills` |
| Relative Markdown links | ✅ 64 links, 0 broken |
| Code-fence balance | ✅ All balanced |
| Secret scan | ✅ No obvious secrets |
| Application code present | ✅ None |
| Install scripts | ✅ `bash -n` passed |
| External installer test | ⚠️ `animate` installed; Taste fetch hit a transient HTTP/2 reset |
| PHP checks | ✅ Run in Phase 0 — see §9 |
| Apache local runtime | ✅ Apache 2.4.72 + mod_php on `127.0.0.1:8080`; PHP-FPM/TLS not verified |
| MariaDB local runtime | ✅ MariaDB 11.8.10 on `127.0.0.1:3306`; migrations and sessions verified |
| MySQL 8.4 checks | ❌ Not run — MySQL 8.4 not installed; MariaDB is **not** parity |

The Taste failure was a network interruption, not a partial install. The existing `design-taste-frontend` directory is intact and hash-verified. Retry guidance is in `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §8.

### Re-run the checks

```sh
# Skill count
find /root/.agents/skills -mindepth 2 -maxdepth 2 -name SKILL.md | wc -l

# Integrity manifest (checker is embedded in the handoff)
python3 /tmp/opencode/check_manifest.py /root/.agents/skills docs/skills/SKILLS_MANIFEST.tsv

# Browser smoke test
cd /root/.agents/skills/playwright-skill
node -e "const {chromium}=require('playwright');(async()=>{const b=await chromium.launch({headless:true,executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const p=await b.newPage();await p.setContent('<h1>ok</h1>');console.log(await p.textContent('h1'));await b.close();})()"
```

If the manifest checker is not present in `/tmp`, use the inline script in `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §3.9.

---

## 6. Constraints and open gates

> **Superseded in part by §9 (Phase 0 local scaffold, 2026-12-13):** Git, PHP 8.4, Composer, and the Laravel scaffold now exist. MySQL 8.4, Apache, and browser tooling still do not.

- Git repository exists (`main`); Phase 0 scaffold committed at `6e9980a`.
- PHP 8.4.28 and Composer 2.11.4 are installed on the agent; **MySQL 8.4 and Apache are not**.
- Alpine's `composer` package depends on PHP 8.5, and its `mysql` package is MariaDB 11.8, not Oracle MySQL 8.4. Neither is parity evidence.
- Laravel 13.46.0, shell tests, and the RTL shell exist; no payroll/domain code exists.
- Validation gates **G1, G2, G3, G4, G5, and G6 are open**.
- Full production implementation remains blocked by G1 (pain evidence), G2 (paid pilots), and G4 (accountant approval), unless the owner records a documented override.
- The 1405 rule values are unverified; no 1406 figures exist.

---

## 7. Next actions

1. Read [`AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](AI_HANDOFF_AND_ENVIRONMENT_SETUP.md) and run its verification.
2. Provision the Linux VM/VPS with PHP 8.4 + MySQL 8.4 + Apache/PHP-FPM (N3), then run MySQL migrations and record evidence in `docs/handoff/PHASE0_COMPLETION.md`.
3. Run the browser/keyboard/print pass and the N4a fresh-machine rehearsal.
4. Run mock interviews, then validation interviews, paid-pilot recruitment, and accountant rule review (N5–N7).

See [`docs/handoff/NEXT_STEPS.md`](docs/handoff/NEXT_STEPS.md) for acceptance criteria and skills to load.

---

## 8. Fresh-container re-verification (2026-12-13)

The container was reset after the initialization session. The repository documents persisted; installed skills, Chromium, Playwright, and shell history did not.

| Item | Current result (fresh-container check) |
|---|---|
| Required documents | Present |
| 30 skills | Reinstalled from the pinned commits; `manifest verified: 30 skills`; all frontmatter names match |
| Chromium / Playwright | Not installed; browser smoke test not run in this container |
| PHP / Composer | Installed later in Phase 0 — see §9 |
| MySQL 8.4 / PHP-FPM / TLS | Not installed; Apache 2.4.72 + MariaDB 11.8.10 run locally |
| Git repository | Initialized (`main`); Phase 0 scaffold `6e9980a` |
| MCP servers | None |
| Application code/tests | Laravel 13 shell only — see §9 |
| Validation gates | All G1–G6 open |

This section records the fresh-container re-verification before Phase 0 code was written. See §9 for the later Phase 0 state; the prior session's browser result remains historical, not current evidence.

---

## 9. Phase 0 local scaffold (2026-12-13, later in the same day)

After the owner authorized Phase 0 start (`docs/validation/OWNER_DECISION_2026-12-13.md` §3.1):

| Item | Result |
|---|---|
| PHP | 8.4.28 with required extensions; `composer check-platform-reqs` passes |
| Composer | 2.11.4 PHAR under PHP 8.4 (not Alpine's php85 package) |
| Laravel | 13.46.0 scaffolded; `composer.lock` committed |
| Git | `main`; scaffold commit `6e9980a`; baseline `81cc41c` |
| Database | MariaDB 11.8.10 local runtime; 9 framework migrations; tests use in-memory SQLite; **not MySQL 8.4** |
| RTL shell | `lang="fa"`, `dir="rtl"`, skip link, local Bootstrap/Vazirmatn/Alpine/Chart.js |
| Tests | 4 tests / 16 assertions pass |
| Style / audit | Pint passes; `composer audit` reports no advisories |
| HTTP smoke | `/` 200; CSS/font/JS 200; unknown path 404; no CDN URL; DB session row written |
| Skills | 30/30 verified against `docs/skills/SKILLS_MANIFEST.tsv` |
| MySQL 8.4 / PHP-FPM / TLS | **Not provisioned**; Apache 2.4.72 + MariaDB 11.8.10 run locally |
| Browser/a11y/print | **Not run** (no Chromium) |
| N4a rehearsal | **Not performed** |

Full evidence and gaps: [`docs/handoff/PHASE0_COMPLETION.md`](docs/handoff/PHASE0_COMPLETION.md).

---

**Rule:** This report records verified environment state. It does not claim that any product feature, legal rule, or validation gate is complete.
