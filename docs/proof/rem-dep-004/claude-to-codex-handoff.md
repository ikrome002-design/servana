# REM-DEP-004: Claude → Codex handoff (v2: Composer + npm)

This is an unstaged and uncommitted handoff for an independent Codex audit and publication. Claude did not stage, commit, push, open a PR, dispatch CI or merge. It supersedes the v1 Composer-only handoff, which is preserved byte-for-byte in [snapshot-v1](snapshot-v1/README.md) (v1 digest `7fe1e78054eddc7a2d32a0202d25c6a73b57f851ac57314a5226bec371069701`, 10 paths, re-verified before the expansion).

| Item | Value |
|---|---|
| Scope | Inherited Composer advisories (Prompt 1, 2026-11-29) + inherited npm advisories (owner scope expansion, 2026-11-30). One package, same ID and branch. |
| Worktree | `F:\Files\Business\Unlocked\Citrus Labs\Research & Development\Servana worktrees\rem-dep-004` |
| Git common dir | `F:\Files\Business\Unlocked\Citrus Labs\Research & Development\Servana\.git` (linked worktree `rem-dep-004`) |
| Branch | `security/rem-dep-004-composer-advisories` (local only; no remote branch) |
| HEAD = base | `b3e753736598f8e0c8cede4c9d3b28411c11217f`, tree `9ac5b9c1fb8eaa13182d3bb4bddc4ac01aa505c4`; HEAD unchanged since creation; live `origin/main` still `b3e7537` |
| Expected PR base | `main` (ordinary mode; no stacking basis) |
| Index | empty |
| Changed paths | 24 = 22 covered + 2 self-excluded (this file and `claude-to-codex-handoff.json`) |
| **Covered-set digest** | **`bff7839fb1c33d72f60332e2386aa1839c1b833723b899be80061d8dad472948`** (recomputed independently with `sha256sum`; not copied from v1) |
| Digest rule | SHA-256 over the concatenation, in bytewise UTF-8 path order, of `path\0sha256\n` for every changed path except this file and `claude-to-codex-handoff.json`. Both are self-excluded and recorded as intended paths. All paths are regular files, mode `100644`; no deletions. |
| GitHub repo | `ikrome002-design/servana` |

## Changed paths

| Status | Path | SHA-256 |
|---|---|---|
| ` M` | `composer.lock` | `76e0641d1ebe3e90168e0fd898350aa3d55f0a95008c85f476ee791bae193310` |
| ` M` | `docs/CHANGELOG.md` | `5a02a8cd2070d2fdf2595416640c260083b77679c3120cd7677c42f58958a317` |
| ` M` | `docs/PROGRESS.md` | `95d9f0b023c47c19869e1afc2812ebb00a98e95809ef7c69f391b611fdbfdaa8` |
| `??` | `docs/proof/rem-dep-004.md` | `c5aacc1902e94a43bf64283c3db143cdc33feb31e89abff12b8d461817408509` |
| `??` | `docs/proof/rem-dep-004/advisory-matrix.json` | `866d61ff41f9177a4649ca5c2b12d2ffa48c44b8abc28dc8d6e3e58234a5acd2` (unchanged from v1) |
| `??` | `docs/proof/rem-dep-004/command-event-trace.json` | `b3ea10ed93cfa9c188c310b1555fe1b9bd2c837838c05b515a4d0c9ec1f4222a` |
| `??` | `docs/proof/rem-dep-004/npm-advisory-matrix.json` | `6d48bbe902f7f0527a88798232e3913771c4ab5f2ff221ec6f80f216ebab8b01` |
| `??` | `docs/proof/rem-dep-004/npm-lock-delta.json` | `4dbec4dcb2cc0fa2c0b7278a343399afb89c98a7981dc80b0e5c6a0248d1f1d5` |
| `??` | `docs/proof/rem-dep-004/phase-entry.json` | `f78f36dc67d44a7acb10a7b37bc51be261b2074e009a75e6fdd170512f6bb2d9` |
| `??` | `docs/proof/rem-dep-004/snapshot-v1/README.md` | `6a4663350c4bfddf56fc2e04700128d76fad3b338e9efa07f0e440454aa87c2a` |
| `??` | `docs/proof/rem-dep-004/snapshot-v1/advisory-matrix.json` | `866d61ff41f9177a4649ca5c2b12d2ffa48c44b8abc28dc8d6e3e58234a5acd2` |
| `??` | `docs/proof/rem-dep-004/snapshot-v1/claude-to-codex-handoff.json` | `ec6b21bb907b85221ad97d34577f6720de86edb5e8bab0216c3033552c801ce7` |
| `??` | `docs/proof/rem-dep-004/snapshot-v1/claude-to-codex-handoff.md` | `6bbdb5ce15de2ec58429263a485ecd06911d2fe7354a69b9b8e7417cc7a88a37` |
| `??` | `docs/proof/rem-dep-004/snapshot-v1/command-event-trace.json` | `913cac1b55b4ab915891aa5beca39326df729ca0478c729edf990f789acff532` |
| `??` | `docs/proof/rem-dep-004/snapshot-v1/phase-entry.json` | `6ec385035a8709b001820792c2fb6790120131d12013669367beeae598e9e7eb` |
| `??` | `docs/proof/rem-dep-004/snapshot-v1/rem-dep-004.md` | `b1f175ee630030527a0603bb53150efecd4fb64b6963f713eb4b0b51c9e914fe` |
| `??` | `docs/proof/rem-dep-004/snapshot-v1/test-matrix.json` | `10e69a400a722b75d99546de1f0ac145a175a7a34fa946cfcf5e685c1969f49a` |
| `??` | `docs/proof/rem-dep-004/test-matrix.json` | `03b4651916cae427dc2680c62bc74dcc945b0eed5dbff40cddeee3faea51bf3e` |
| ` M` | `docs/remediation/register.yaml` | `51ec52c491329f27f49bff381f1d0bb15cd879b04f95496e634638b6c4eeb268` |
| ` M` | `package-lock.json` | `7e4038b3c325336866d012b9ea903bf80b3d7e0d7f2e4c843a775bbd423a72a4` |
| ` M` | `package.json` | `075c949bf07523482662a8b66711f6d2e8b7d778d806121f683eece1fd931edb` |
| `??` | `tests/Feature/Security/RemDep004AdvisoryRegressionTest.php` | `7fe1e78054eddc7a2d32a0202d25c6a73b57f851ac57314a5226bec371069701` |
| `??` | `docs/proof/rem-dep-004/claude-to-codex-handoff.json` | self-excluded (intended path) |
| `??` | `docs/proof/rem-dep-004/claude-to-codex-handoff.md` | self-excluded (intended path; this file) |

Baseline blobs and sizes for every modified path are in `claude-to-codex-handoff.json`.

## Acceptance criteria (both ecosystems)

| Criterion | Status | Evidence |
|---|---|---|
| DEP-AC-01 | PASSED | Accepted base re-verified locally and remotely; same linked worktree, branch, HEAD and empty index; P00 checkout preserved (branch, HEAD, empty index, 7 tracked statuses, 18 untracked entries; re-verified at closeout); Wallet `NO_UNEXPECTED_CHANGE_OBSERVED` (proof §7), no Wallet resource touched in the continuation. |
| DEP-AC-02 | PASSED | Composer: live audit exit 1, 16 advisories / 8 packages. npm: live audit exit 1, 19 vulnerable packages (2 high, 17 moderate) = 12 distinct advisories + 14 metavulnerabilities. Both locks identical to `main`; inherited, not P00 (`advisory-matrix.json`, `npm-advisory-matrix.json`). |
| DEP-AC-03 | PASSED | Composer: lock-only, exactly 8 updates. npm: lowest fixed lines within unchanged ranges; `package.json` changes `overrides` only (4 raised, 1 scoped added) with compatibility evidence and removal conditions; 11 added / 29 removed / 49 changed, all reviewed (`npm-lock-delta.json`). No P00 content. |
| DEP-AC-04 | PASSED | `composer validate --strict`, `composer audit --locked` and the exact CI `composer audit --no-interaction` exit 0. `npm audit --audit-level=high` (exact CI step) exit 0 and `npm audit` reports **0 at every severity** on a clean `npm ci` under Node 20.20.2 / npm 10.8.2. Gitleaks: no leaks. |
| DEP-AC-05 | PASSED (local gates) | Final candidate: full Pest 3,121 passed / 11 classified skips / 0 failed; UI-15 233; shell contracts 35; **full Vitest 1,474 passed / 0 failed / 0 skipped (exit 0)** after an environment correction (no test, timeout or config change); every other Frontend CI step exit 0. Pint and serial Larastan reused (inputs unchanged). A focused diagnostic run's 2 cold-start timeouts are disclosed (proof §5.4, §10). Hosted-only, not run locally: E2E, Docker job, full-history gitleaks (prerequisite: VM access to Docker Hub). |
| DEP-AC-06 | PASSED | No schema, route, OpenAPI, permission, financial, auth, tenancy, integration, generated-artifact, UI, CI or legal change; content, navigation, asset and UI-06 generators report no drift; Traceability + Docs 111 passed on the final records. |
| DEP-AC-07 | PASSED | `command-event-trace.json` (incl. the discarded install attempt and one no-effect operator slip); isolated `remdep004-*` services; LUAT-D03 canary intact; no publication event, agent launch or Daybreak change by Claude. |
| DEP-AC-08 | PASSED | This unstaged handoff v2, the v1 snapshot, proof, rollback and progress records. |

Eligibility: **`LOCAL_IMPLEMENTATION_VERIFIED`**, handoff eligible for the Codex audit. Not `verified_complete`, not merged, not production-ready.

## Codex next steps

1. Re-hash the 22 covered paths against this manifest and recompute the digest.
2. Audit the Composer and npm lock deltas, the five `overrides` edits and the new test independently.
3. Run a staged and outgoing gitleaks scan.
4. Trace the push and PR events, then stage exactly these 24 paths and nothing from the P00 checkout or owner assets.
5. Commit on `security/rem-dep-004-composer-advisories`, push, and open a PR to `main`. Suggested title: "REM-DEP-004: Remediate inherited Composer and npm advisories".
6. Expect Backend and Frontend (both audits) to pass. Run the hosted Docker, E2E and Security jobs, and confirm Vitest on the hosted runner.

Rollback is a reviewed revert PR, emergency-only, because it re-introduces the advisories.

**Clean-up (Codex or owner, when no longer needed):** the containers and volumes labelled `servana.phase=rem-dep-004` (`remdep004-{pg,redis,meili,clamav,php,node}`; volumes `remdep004-vendor`, `remdep004-node-modules`, `remdep004-composer-cache` plus anonymous data volumes). Also the scratch candidate under Claude's session scratchpad. Do **not** remove `p00f-*`, `servana-*` or any `wallet-*` resource.
