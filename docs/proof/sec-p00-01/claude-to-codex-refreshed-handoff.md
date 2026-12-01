# SEC-P00-01 — Claude → Codex refreshed handoff (unstaged)

**1 December 2026 · current handoff · `LOCAL_GATES_VERIFIED` (descriptive) · register `in_progress`**

This is the single current handoff. The original handoff, both Codex addenda and the morning recovery handoff
(`claude-to-codex-recovery-handoff.*`) are preserved byte-unchanged as covered content.

| Field | Value |
|---|---|
| Worktree | `sec-p00-01` |
| Branch | `security/sec-p00-01-platform-fee-maker-checker` (local only; no remote ref, no PR) |
| HEAD / tree | `1fa90ebd975eee5f32d80eeff99d099ce5862ca6` / `49ea32efe1ae69271ad0090e8f29c43a40451c66` (= live `main`) |
| Index | empty |
| Covered paths | 33: 8 modified (now including `package-lock.json`), 25 added. No deletion, rename or mode change. |
| Covered-set digest | `efe1e351c9eaedf9a708ff1f50f108b0415795c60838fbf2b52a32d5c514b4ce`, recomputed independently in shell |
| Digest rule | `SHA256(concat(path + NUL + lowercase_sha256 + LF))`, UTF-8 bytewise path order |
| Carriers (excluded, intended added paths) | `claude-to-codex-refreshed-handoff.json` (per-path size, SHA-256, baseline mode/blob/SHA-256, predicted blob, dependency delta, advisories, test matrix, trace, identities, acceptance, risks) and this file. Intended total: 35. |
| Preserved prior values | Original handoff: 19 covered (`07157409…`) and 21 incoming (`6730e3cf…`). Codex audit checkpoint: 23 paths. Recovery handoff: 28 covered (`e42f1fd9…`), 30 intended. |

## Delta since the recovery handoff

- **`package-lock.json`** — lockfile-only, solver-produced: `cross-spawn` 7.0.6 → **7.1.2**. That is one entry and
  3 lines; SHA-256 `7e4038b3…` → `b7b6ffc0…`. This closes GHSA-ghv9-86vm-4v8m / CVE-2026-137199 (critical) and the
  maintainer advisory GHSA-w3gc-668g-rf8f (high, which 7.1.0 does not fix). `package.json`, overrides and the
  toolchain are unchanged. Record: [`dependency-remediation-cross-spawn.md`](dependency-remediation-cross-spawn.md).
- **New:** `dependency-remediation-cross-spawn.md` and `evidence/windows-frontend-summary.txt`.
- **Updated records:** PROGRESS, CHANGELOG, the register status comment, `sec-p00-01.md` (append-only §12; earlier
  bytes intact), and `local-gate-recovery.md` (status banner and new §8; §1–§7 kept as the morning history).
- **Unchanged:** all application, test and script bytes since the recovery handoff, so the guard and the
  comment-only citation fix are as reviewed.

## Gates on the final bytes

| Gate | Environment | Result |
|---|---|---|
| `php artisan test --parallel` (exact CI step env) | phase PHP + PostgreSQL 16.14 (defaults), fresh worker DBs | **PASS**: 3,690 passed, 11 skipped (explained), 0 failed. Still applicable (§ below). |
| Pint / Larastan L8 / `composer validate --strict` + `composer audit` | phase PHP | PASS (1,954 files) / PASS (1,494 files) / PASS, no advisories |
| `npm ci` (clean, lock-derived) | native Windows, verified Node 20.20.2 / npm 10.8.2 | PASS, 314 packages. 313 verified registry signatures and 102 attestations. |
| Lint, typecheck, API contract, screen inventory, account hosts, design tokens, content, assets, UI-05/UI-06/UI-07 checks and negative controls, UI-17 edge security | native Windows | PASS, all exit 0 |
| **`npm run test` (exact)** | native Windows, capacity measured first | **PASS**: 155/155 files, 1,474/1,474 tests, exit 0, 269 s |
| `npm run build`, UI-17 budget, UI-17 negative controls | native Windows | PASS. The build's 707 files are byte-identical to the Linux build. 18/18 controls. |
| `npm audit --audit-level=high` | native Windows | **PASS**, 0 findings at every severity |
| Documentary guards after the final edits | phase PHP | Traceability `--fail-on-skipped` 15/20 PASS; Docs 96/8,755 PASS. The LUAT-D03 canary is unchanged. |
| Gitleaks 8.30.1 (repository config, redacted) | host | 0 findings across all 33 covered paths and the `git diff` stdin scan. `git diff --check` is clean. |

**Why native Windows counts as equivalent.** Node and npm are the pinned versions, from the official zip whose
checksum matched the GPG-verified `SHASUMS256.txt`. The candidate is a clone at `1fa90eb` with all 5,441 tracked
files byte-equal to the worktree and LF enforced. Vitest's default pool matches CI's 4-vCPU runner. 14 of 16
comparable step logs are byte-identical to the Linux-container logs, and the SPA build is byte-identical. The failed
Docker Vitest attempts (R05; 30 November runs 1–3) are kept as history and were not repeated.

**Backend evidence: assessed, not re-run.** No PHP, test or script byte changed. No PHP test reads
`package-lock.json`. The SPA artifact the backend consumes is byte-identical.

Raw logs and JUnit (each with SHA-256 and size) are outside the repository in
`…/Servana worktrees/sec-p00-01-evidence/`. Do not stage that folder.

## Acceptance

SEC-AC-09, SRV-REC-10 and SRV-REC-11 are now **PASSED**. SEC-AC-05, SRV-REC-05 and SRV-REC-08 stay **PARTIAL**.
SEC-AC-11 is NOT_EXECUTED (Codex). The full matrix is in the JSON.

## Remaining blockers and risks

1. **Owner decisions B1–B4 are open:** supersede workflow, draft-editor identity, release sequencing, and
   historical-exposure review. Complete financial maker/checker enforcement is **not** claimed, and
   `verified_complete` is bounded by these decisions. B3 decides whether the narrow direct-approval guard may be
   published while B1/B2 remain open.
2. **Publication-boundary checks belong to Codex:** hosted CI on the published head (Backend, Frontend, Docker,
   Security, E2E Playwright), plus the staged and outgoing secret scans.
3. **Pre-existing, non-blocking risks:** R-2 (Laravel recreates an empty worker database on a transient probe error)
   and R-6 (`TenantBackfillMigrationTest` approaches the PostgreSQL lock budget). Optional separate hardening is
   listed as A4.

## Next action (Codex)

Authenticate this manifest and the new evidence. A full re-audit of the unchanged guard is not needed. Then apply the
ordinary staging, commit and publication boundaries to exactly the 35 intended paths, subject to the owner's B3
ruling.
