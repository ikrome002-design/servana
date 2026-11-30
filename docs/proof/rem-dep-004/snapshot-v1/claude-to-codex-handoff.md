# REM-DEP-004: Claude → Codex handoff

This is an unstaged and uncommitted handoff for an independent Codex audit and publication. Claude did not stage, commit, push, open a PR, dispatch CI or merge.

| Item | Value |
|---|---|
| Worktree | `F:\Files\Business\Unlocked\Citrus Labs\Research & Development\Servana worktrees\rem-dep-004` |
| Git common dir | `F:\Files\Business\Unlocked\Citrus Labs\Research & Development\Servana\.git` (linked worktree `rem-dep-004`) |
| Branch | `security/rem-dep-004-composer-advisories` (local only; no remote branch) |
| HEAD = base | `b3e753736598f8e0c8cede4c9d3b28411c11217f`, tree `9ac5b9c1fb8eaa13182d3bb4bddc4ac01aa505c4`; HEAD unchanged since creation |
| Expected PR base | `main` (ordinary mode; no stacking basis) |
| Index | empty |
| Covered paths | 10 (listed with sizes, SHA-256 and baseline blobs in `claude-to-codex-handoff.json`) |
| **Covered-set digest** | **`42172c21628012d6bd5829ca0aeb58ac6ba4e16a53d6aefb17b867a913a5311a`** |
| Digest rule | SHA-256 over the concatenation, in bytewise UTF-8 path order, of `path\0sha256\n` for every changed path except this file and `claude-to-codex-handoff.json`. Both are self-excluded and recorded as intended paths. |
| GitHub repo | `ikrome002-design/servana` |

## Changed paths

| Status | Path | SHA-256 |
|---|---|---|
| ` M` | `composer.lock` | `76e0641d1ebe3e90168e0fd898350aa3d55f0a95008c85f476ee791bae193310` |
| ` M` | `docs/CHANGELOG.md` | `6548f646c6fccb8803e30e9738167b78ee7a019caac0f2cbd3d6fbfd2bdfe6c0` |
| ` M` | `docs/PROGRESS.md` | `543bbd14dafc2d84411c81ad52fcee5bc8ee15914996780ab4d5569da665e3d5` |
| `??` | `docs/proof/rem-dep-004.md` | `b1f175ee630030527a0603bb53150efecd4fb64b6963f713eb4b0b51c9e914fe` |
| `??` | `docs/proof/rem-dep-004/advisory-matrix.json` | `866d61ff41f9177a4649ca5c2b12d2ffa48c44b8abc28dc8d6e3e58234a5acd2` |
| `??` | `docs/proof/rem-dep-004/command-event-trace.json` | `913cac1b55b4ab915891aa5beca39326df729ca0478c729edf990f789acff532` |
| `??` | `docs/proof/rem-dep-004/phase-entry.json` | `6ec385035a8709b001820792c2fb6790120131d12013669367beeae598e9e7eb` |
| `??` | `docs/proof/rem-dep-004/test-matrix.json` | `10e69a400a722b75d99546de1f0ac145a175a7a34fa946cfcf5e685c1969f49a` |
| ` M` | `docs/remediation/register.yaml` | `a01e926dba11898602223b4ed77fcbf1c057549c3f883673a9d867c1c493126b` |
| `??` | `tests/Feature/Security/RemDep004AdvisoryRegressionTest.php` | `7fe1e78054eddc7a2d32a0202d25c6a73b57f851ac57314a5226bec371069701` |
| `??` | `docs/proof/rem-dep-004/claude-to-codex-handoff.json` | self-excluded (intended path) |
| `??` | `docs/proof/rem-dep-004/claude-to-codex-handoff.md` | self-excluded (intended path; this file) |

## Acceptance criteria

| Criterion | Status | Evidence |
|---|---|---|
| DEP-AC-01 | PASSED | Accepted base verified locally and remotely. Clean linked worktree. P00 checkout preserved (branch, HEAD, empty index, statuses re-verified at closeout). Wallet: `NO_UNEXPECTED_CHANGE_OBSERVED` (proof §7). |
| DEP-AC-02 | PASSED | Live audit exit 1, 16 advisories / 8 packages; lock and manifest identical to `main`; inherited, not P00 (`advisory-matrix.json`). |
| DEP-AC-03 | PASSED | Lock-only, exactly 8 updates; structured diff; no install, removal, constraint or `content-hash` change; no P00 content. |
| DEP-AC-04 | PARTIAL | Composer side passes: locked audit exit 0, exact CI audit after a clean PHP 8.3 install exit 0, `validate --strict` exit 0. **`npm audit --audit-level=high` fails on the unchanged inherited lockfile** (separate finding, needs owner authority). Gitleaks: no leaks. |
| DEP-AC-05 | PARTIAL | Pint, Larastan L8 (serial; parallel workers time out on this host), focused regressions, CI test steps and the **full Pest suite: 3,121 passed / 11 explained skips / 0 failed**; frontend lint, types, generators, build and budgets pass. **Vitest is not green locally**: only 5 s timeouts on an overloaded host, and the failing set differs per run. Docker job, E2E and hosted gitleaks were not executed locally. |
| DEP-AC-06 | PASSED | No schema, route, permission, financial, integration, UI, frontend-dependency or CI change. Traceability and Docs contract tests pass on the final records (111). |
| DEP-AC-07 | PASSED | Command and event ledger in `command-event-trace.json`; isolated `remdep004-*` services; dev-data canary intact. No publication events executed by Claude. |
| DEP-AC-08 | PASSED | This unstaged handoff, proof, rollback (revert PR) and progress records. |

## Codex next steps

1. Re-hash the 10 covered paths against this manifest.
2. Audit the lock delta and the new test independently.
3. Run a staged and outgoing gitleaks scan.
4. Trace the push and PR events, then stage exactly these 12 paths and nothing from the P00 checkout or owner assets.
5. Commit on `security/rem-dep-004-composer-advisories`, push, and open a PR to `main`. Suggested title: "REM-DEP-004: Remediate inherited Composer advisories".
6. Expect the Backend audit to pass and the Frontend `npm audit` to fail until the separate npm finding is authorized and fixed. Decide with the owner whether that lands first or alongside, as its own item.
7. Run hosted Docker, E2E and Security, and confirm Vitest on the hosted runner.

Rollback is a reviewed revert PR, emergency-only, because it re-introduces the advisories.

**Clean-up (Codex or owner, when no longer needed):** the containers and volumes labelled `servana.phase=rem-dep-004` (`remdep004-{pg,redis,meili,clamav,php,node}`; volumes `remdep004-vendor`, `remdep004-node-modules`, `remdep004-composer-cache` plus anonymous data volumes). Also the scratch candidate under Claude's session scratchpad. Do **not** remove `p00f-*`, `servana-*` or any `wallet-*` resource.
