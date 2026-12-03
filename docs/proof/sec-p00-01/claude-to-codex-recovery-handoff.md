# SEC-P00-01 — Claude → Codex recovery handoff (unstaged)

**1 December 2026 · do not stage yet: SEC-AC-09 is FAILED**

| Field | Value |
|---|---|
| Worktree | `sec-p00-01` |
| Branch | `security/sec-p00-01-platform-fee-maker-checker` (local only; no remote ref, no PR) |
| HEAD / tree | `1fa90ebd975eee5f32d80eeff99d099ce5862ca6` / `49ea32efe1ae69271ad0090e8f29c43a40451c66` (= live `main`) |
| Index | empty |
| Covered paths | 28: 7 modified, 21 added. No deletion, rename or mode change. |
| Covered-set digest | `e42f1fd97ef0bf6b83d53c11ac3087a042a4c0b4e296abe5dbda17a83337d569`, recomputed independently in shell |
| Digest rule | `SHA256(concat(path + NUL + lowercase_sha256 + LF))`, UTF-8 bytewise path order |
| Carriers (excluded, intended added paths) | `claude-to-codex-recovery-handoff.json` (per-path manifest) and this file. Intended total: 30. |
| Preserved prior values | Original handoff: 19 covered (`07157409…`) and 21 incoming (`6730e3cf…`). Codex audit checkpoint: 23 paths. The per-path comparison is in the JSON. |
| Register | `SEC-P00-01` = `in_progress` |

## What changed since the 23-path audit checkpoint

- **Comment-only code bytes.** The citation now reads Plan §2.1 rule 7 and §9 rules 4 and 16 (§9 rule 7 is session revocation). It is changed in the `PlatformFeeException::makerIsChecker()` docblock and in the header comment of `PlatformFeeConfigurationMakerCheckerTest.php`. Behaviour is unchanged.
- **Records.** PROGRESS, CHANGELOG and the register were updated: the citation, the recovery status, and withdrawal of "hosted CI decides" wording. `sec-p00-01.md` gained section 11 by append only; its first 25,279 bytes still hash `bb053dd3…`.
- **New files.** [`local-gate-recovery.md`](local-gate-recovery.md), [`recovery-test-matrix.json`](recovery-test-matrix.json), and `evidence/recovery-pest-full-summary.txt`, `evidence/recovery-pest-full-locksample.csv` and `evidence/recovery-vitest-summary.txt`.
- **Unchanged.** Both original handoff carriers, both Codex addenda, `test-matrix.json`, `phase-entry.json`, `command-event-trace.json`, the 30 November evidence and the guard itself.

## Gates on the final bytes

| Gate | Result |
|---|---|
| `php artisan test --parallel` (exact CI step environment) | **PASS.** 3,690 passed, 11 skipped (all explained), 0 failed. 53,289 assertions, 4 processes, exit 0. |
| `composer pint -- --test` / `composer stan` | PASS (1,954 files) / PASS (1,494 files, `[OK] No errors`) |
| Documentary guards after the final edits | Traceability `--fail-on-skipped`: 15/20 PASS. `tests/Feature/Docs`: 96/8,755 PASS. |
| `composer validate --strict`, `composer audit` | PASS, no advisories |
| `npm run test` (exact) | **FAILED.** 8 timeouts and 3 worker-start timeouts on a 2-core / 4-thread host. Frontend inputs equal base. |
| `npm audit --audit-level=high` | **FAILED.** 1 critical: `cross-spawn` 7.0.6 (dev, via eslint), GHSA-ghv9-86vm-4v8m. The lockfile is unchanged since PR #71. |
| Gitleaks 8.30.1 (repository config, redacted) | 0 findings in each covered path and in the `git diff` stdin scan. `git diff --check` is clean. |

Raw logs and JUnit, with SHA-256 and size for each, are outside the repository at
`…/Servana worktrees/sec-p00-01-evidence/`, in `original-2026-11-30/` (95/95 hash-verified) and
`recovery-2026-12-01/`. Do not stage that folder.

## Next action

Codex should not stage, commit or publish until both of these are done:

- **A1:** the unchanged `npm run test` passes once on adequate compute against these frozen bytes, or the owner gives a written equivalent-environment ruling under the governing gate.
- **A2:** a separately authorized dependency package clears the `cross-spawn` advisory, normally on `main` first, after which this candidate is reconciled onto it.

After that, Codex authenticates this manifest and the new evidence. A full re-audit of the unchanged guard is not
needed. Financial-control decisions B1–B4 (supersede, draft-editor identity, sequencing, historical review) still
bound `verified_complete`. They are listed in `local-gate-recovery.md` §6.
