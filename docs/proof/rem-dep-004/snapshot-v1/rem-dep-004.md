# REM-DEP-004: inherited Composer advisory remediation

| Field | Value |
|---|---|
| Proof ID | REM-DEP-004 (first and only assignment; none existed in `docs/remediation/register.yaml` or `docs/PROGRESS.md` on `b3e7537`) |
| Authority | Owner prompt "REM-DEP-004 Prompt 1" (2026-11-29). It authorizes narrowly scoped compatible dependency updates for the mandatory Composer gate, related regression work and an isolated worktree. `CLAUDE.md` §9 dependency authority is satisfied by that prompt. Precedent: REM-DEP-003 / PR #64. |
| Base | `main` = `origin/main` = live remote `b3e753736598f8e0c8cede4c9d3b28411c11217f`, tree `9ac5b9c1fb8eaa13182d3bb4bddc4ac01aa505c4` (PR #70; main CI run `38776788949` success) |
| Worktree / branch | `F:\Files\Business\Unlocked\Citrus Labs\Research & Development\Servana worktrees\rem-dep-004` on `security/rem-dep-004-composer-advisories`. HEAD is unchanged at the base. Changes are unstaged. Expected PR base: `main`. |
| Status | `in_progress`: local candidate ready for the Codex audit. The Composer gate is resolved locally. Not committed or published. A separate inherited npm-audit finding blocks the Frontend required check. |
| Out of scope | P00 adoption, P01, SEC-P00-01 (platform-fee maker-checker), frontend dependencies, schema, routes, permissions, money, legal text, owner assets |

Machine-readable evidence: [advisory matrix](rem-dep-004/advisory-matrix.json),
[test matrix](rem-dep-004/test-matrix.json), [command/event trace](rem-dep-004/command-event-trace.json),
[phase entry](rem-dep-004/phase-entry.json), [handoff](rem-dep-004/claude-to-codex-handoff.md)
([JSON](rem-dep-004/claude-to-codex-handoff.json)).

## 1. Bug Fix Protocol (CLAUDE.md §4)

| Field | Record |
|---|---|
| Observed problem | The CI Backend job's last step, `composer audit --no-interaction`, fails on the accepted lock. It is part of a required check under ruleset "Protect main". Any PR against `main` (including P00) would fail that check. |
| Evidence | Live `composer audit --locked --no-interaction --format=json` on the accepted lock (sha256 `0212cfdb…`) exited **1** at 2026-11-29T18:58:29Z. It reported **16 advisories in 8 packages**: 1 low, 1 medium, 14 unrated (unrated is treated as unknown, not low). The IDs and constraints are identical to the P00 continuation matrix. All advisories were published 2026-10-28 → 2026-11-25, after PR #70's green CI (2026-10-15). |
| Affected files | `composer.lock` only. `composer.json` is unchanged. |
| Root cause | The lock pins `laravel/framework` v12.69.3 and seven Symfony 7.4 components below their first fixed releases. The manifest ranges already admit the fixed patches; no constraint was wrong. The lock simply predates the fixes. |
| Why this is the root cause | A targeted solver dry-run fixes all 16 advisories by moving exactly those 8 packages within the existing ranges: 0 installs, 8 updates, 0 removals. No other package and no constraint needs to change. |
| Correct fix | `composer update --no-install --no-scripts --no-plugins --no-interaction laravel/framework symfony/filesystem symfony/http-foundation symfony/http-kernel symfony/mailer symfony/mime symfony/routing symfony/yaml --with laravel/framework:~12.71.0`. This is a lock-only change. `--with` keeps Laravel on the first fixed release (12.71.0) rather than the newest 12.x (12.74.0). Symfony takes the current 7.4 patch. No `--with-dependencies`, which would mean 1 install and 59 updates; rejected as broader than needed. No blanket update, no direct pins, no `--ignore-platform-reqs`, no audit ignore, no config change. |
| Files changed | `composer.lock` (52+/52−); new test `tests/Feature/Security/RemDep004AdvisoryRegressionTest.php`; records listed in §6 |
| Tests added | `RemDep004AdvisoryRegressionTest`: version floors for the 8 packages; Laravel 12 pin; untrusted forwarded headers cannot steer `url()`/`asset()` host, scheme or port; non-proxy client ignored; configured proxy still honoured (positive control); HEAD meets the same 401 boundary as GET; authenticated HEAD 200 (positive control); MIME parameter-name injection refused (5 variants); token parameter still rendered (positive control). |
| Test command / result | See §4 and the test matrix. |
| Proof of resolution | After the update: `composer validate --strict` exit 0; `composer audit --locked` exit 0 with "No security vulnerability advisories found". The exact CI command `composer audit --no-interaction`, run after a clean `composer install` of the new lock on PHP 8.3.35, also exits **0**. |
| Remaining risk | See §5. |

## 2. Lock change (reviewed)

| Package | Kind | Before | After | Advisories closed |
|---|---|---|---|---|
| laravel/framework | runtime, direct | v12.69.3 | v12.71.0 | CVE-2026-128083 (low) |
| symfony/filesystem | runtime, transitive | v7.4.11 | v7.4.25 | CVE-2026-135803 |
| symfony/http-foundation | runtime, transitive | v7.4.21 | v7.4.25 | CVE-2026-121619, -133748, -135802, -135801, -118514 |
| symfony/http-kernel | runtime, transitive | v7.4.13 | v7.4.25 | CVE-2026-133743, -123339 |
| symfony/mailer | runtime, transitive | v7.4.12 | v7.4.24 | CVE-2026-133751, -133755 |
| symfony/mime | runtime, transitive | v7.4.13 | v7.4.24 | CVE-2026-45070 (medium) |
| symfony/routing | runtime, transitive | v7.4.13 | v7.4.24 | CVE-2026-133746, -133754, -118516 |
| symfony/yaml | dev, direct | v7.4.21 | v7.4.25 | CVE-2026-123792 |

A structured old/new lock comparison confirms:

- top-level keys are unchanged, including `content-hash`;
- 99 runtime and 49 dev packages before and after;
- no additions or removals, and no `autoload`, `scripts`, `bin`, `extra` or `type` changes.

The only runtime `require` change is `symfony/http-kernel` v7.4.25 now requiring `symfony/http-foundation` `^7.4.24|^8.1.12`, which v7.4.25 satisfies. `require-dev` metadata changed in `laravel/framework`, `symfony/http-kernel` and `symfony/mime`; this has no install effect. `config.platform.php` 8.3.31 is respected. Laravel stays on 12 (ADR-001).

Lock: `0212cfdbf17e7acade4ed5954ee128d5745bf3ff1e7d2142e6b6804e78ebee97` → `76e0641d1ebe3e90168e0fd898350aa3d55f0a95008c85f476ee791bae193310`.

## 3. Exposure and impact (read-only call-site inspection)

- **Forwarded headers / generated URLs** (http-foundation, http-kernel): a real exposure class for an eight-host app. `bootstrap/app.php` trusts only an explicit `TRUSTED_PROXIES` list or `*`, never the `private_ranges` shortcut; the list is empty by default and in tests. New regressions pin both the denial and the trusted-proxy positive path. Existing `AccountHostResolutionTest` and `UnauthenticatedBrowserRedirectTest` already cover untrusted `X-Forwarded-Host`.
- **Mail** (mime, mailer): every Magic Link, invitation and notification email passes through Symfony Mime/Mailer. The parameter-name injection fix is pinned by the new test. Address CR/LF injection stays covered by `EmailHeaderInjectionTest`. The STARTTLS man-in-the-middle fixes cannot be proven by a unit test (residual).
- **Routing**: Servana declares no `Route::domain` host patterns and does not use Symfony's `UrlGenerator`. Updated for the gate.
- **Laravel Concurrency** (`ProcessDriver`): not referenced anywhere in `app/`, `bootstrap/`, `config/` or `routes/`.
- **Filesystem**: transitive (AWS SDK, framework); no direct Servana use.
- **YAML**: dev-only; parses repository-controlled YAML in tests; absent from the production image (`--no-dev`).
- **No change** to schema (132 migrations), routes, OpenAPI, permission keys, policies, money, tenancy, the audit chain, Magic Link/MFA, feature flags, legal copy, frontend dependencies or owner assets. The diff is the lock, one test file and records.

## 4. Verification

The full record is in [test-matrix.json](rem-dep-004/test-matrix.json) (environment, inputs, every exit code).

**Environment.** Docker Desktop cannot bind-mount the F: drive, so the tests ran on a scratch `git clone` of this branch with the identical changed files. `.git` and `.github` were retained, and `git status` shows the same paths.

- PHP: `servana-app:dev`, PHP 8.3.35.
- Node: 20.20.2.
- Services: PostgreSQL 16.14 (scram-sha-256 required for host and local connections), Redis 7, Meilisearch v1.10 and ClamAV. They share one network namespace on 127.0.0.1, as CI services do, with the CI environment values.

The Docker VM's outbound TLS is broken (the host network is fine). Dependencies were therefore fetched on the host from the exact locks and installed **offline** inside the pinned containers.

**Database isolation.** The test server is fresh, and wrong or missing passwords are refused. A LUAT-D03 canary database `servana` (row md5 `1a93b59c…`) was intact after the suite. Only `servana_test` and `servana_test_test_1…4` were created.

| Gate | Result |
|---|---|
| `composer validate --strict` | exit 0 |
| `composer audit --locked` before / after | exit 1 (16 / 8) → exit 0 |
| Clean `composer install` of the new lock (PHP 8.3.35, empty vendor) | exit 0, **148 installs**; installed refs equal the lock; Laravel 12.71.0 |
| `composer audit --no-interaction` (exact CI step) | exit 0, "No security vulnerability advisories found." |
| Pint `--test` | PASS, 1,952 files (corrected test re-checked: PASS) |
| Larastan level 8 | Parallel run: exit 1, a *PHPStan worker 600 s timeout*, not a finding (twice; host starvation and an engine outage). Serial run `--debug`, same `phpstan.neon`: **[OK] No errors, 1,494 files**. |
| Pest focused advisory-surface set (9 files) | 106 passed / 642 assertions |
| ClamAV EICAR `--fail-on-skipped` · Traceability `--fail-on-skipped` · Performance · UI-15 security set | all exit 0 (3 · 15 · 26 with 1 opt-in benchmark skip · 233 tests) |
| **`php artisan test --parallel`** (CI step, PostgreSQL) | **3,121 passed / 11 skipped / 0 failed / 50,339 assertions**, exit 0 |
| Frontend CI steps: lint, vue-tsc, API contract, screen inventory, host/token/content/asset/UI-05/UI-06/UI-07 generators and negative controls, UI-17 edge contract, build, bundle budget, UI-17 negative controls | all exit 0 |
| Vitest | **Not green locally (timeouts only).** Parallel run: 1,326 passed / 2 timed out (pool shutdown timeouts lost some files). Serial `--no-file-parallelism` run: all 155 files, **1,472 passed / 2 timed out** (`PublicPages.spec.ts`, two legal pages, more than 5 s each). That file passes alone (79/79). Each run timed out a *different* set of tests, with no assertion failure in any run. `testTimeout` was not changed. Hosted CI decides this gate. |
| `npm audit --audit-level=high` | **exit 1**: separate inherited finding, §5 |
| gitleaks (changed paths, repository config) | no leaks: 10 changed files with `.gitleaks.toml` (exit 0) and the tracked diff including `composer.lock` via `gitleaks stdin` (exit 0); gitleaks 8.30.1 |

The 11 skips break down as follows:

- **6** are Node-dependent checks that skip themselves because the PHP image has no Node. The CI Backend job installs Node and runs them, and the same generator checks passed in the Node container.
- **4** are the pre-existing explicit `FutureResourceIsolationTest` placeholders.
- **1** is the opt-in latency benchmark, which CI also skips.

**Not executed locally:**

- the CI Docker job (image builds, eight-host smokes, production-origin browser gate);
- Playwright E2E;
- the hosted gitleaks history scan.

Image and browser installs need container network. In addition, the Docker engine returned HTTP 500 for about 15 minutes mid-session; it recovered on its own. Shared Docker was not restarted. These remain required hosted checks.

## 5. Findings, constraints and residual risk

1. **Separate finding: npm advisories on the unchanged `package-lock.json` (blob `8aa7a14c`, identical to `main`).** `npm audit --audit-level=high` exits 1 with 2 high and 17 moderate, all published after PR #70.
   - `follow-redirects` 1.16.0 is a **runtime** dependency through `axios` 1.20.0 (GHSA-q3jh-wrc6-jgq8, GHSA-8r9p-f939-6h3c, GHSA-mrwp-f3q8-3g9p).
   - `vite` 8.1.5 is dev/build only (GHSA-587h-7wmj-h5pm and others).
   - The moderate findings are dev tooling chains: minimatch, glob, typescript-eslint, vitest and vue-tsc.

   A non-forced `npm audit fix --dry-run --package-lock-only` changes nothing. The prompt keeps frontend dependencies out of scope, so they are **not** changed here. Consequence: the Frontend required check will fail on any PR to `main`, this one included, until an owner-authorized frontend dependency remediation lands. It is the same pattern as REM-DEP-002/003. No ID has been assigned (owner/Codex to assign). This blocks hosted CI and merge, not this local handoff.
2. **Test-fixture correction (own defect, fixed).** The first focused run failed 2 cases because the new test assumed a port-less origin, while the suite's account origin is `http://finance.servana.test:8080`. The expectations now derive the origin from `accountHostUrl()`, with no assertion weakened: host, scheme, port, URL and asset are all still compared exactly. Rerun: 20/20, then 106/106 in the focused set.
3. **Host capacity.** The Docker VM has 3.77 GiB of memory and load average around 37 (its own ClamAV signature load plus Wallet's long-running `wallet-mvp05-fdrive-pg`, which was not touched). Under that load, parallel PHPStan workers and Vitest's 5 s per-test limit time out. No timeout or configuration was changed: Larastan passed serially, and Vitest is recorded as above. Hosted CI runs the configured parallel forms.
4. **Docker VM outbound TLS broken** (resets to Packagist, GitHub and npm). This needed offline installs and prevents local image builds. The owner action, at their convenience, is to restart Docker Desktop/WSL when nothing else depends on it. That was not done here, because it is shared with running Wallet containers.
5. **Residual dependency risk.** Mailer STARTTLS/`require_tls` fixes cannot be proven by an automated test. The trusted-proxy surface depends on production `TRUSTED_PROXIES` staying an explicit list, not `private_ranges`. The MIME and version-floor regressions were not run against the old vendor; that negative control would need a second install. Exploitability is not claimed from advisories alone, and unrated is not treated as low.
6. **Not touched:** SEC-P00-01 (`ApprovePlatformFeeConfiguration` maker-checker) stays a separate ruling and remediation. P00 adoption and P01 were not started.

## 6. Changed paths and rollback

Unstaged in the REM-DEP-004 worktree. Exact sizes, SHA-256 hashes, baseline blobs and the digest are in [claude-to-codex-handoff.json](rem-dep-004/claude-to-codex-handoff.json).

| Path | Change |
|---|---|
| `composer.lock` | modified: the 8 package updates |
| `tests/Feature/Security/RemDep004AdvisoryRegressionTest.php` | added |
| `docs/remediation/register.yaml` | modified: new `REM-DEP-004` item |
| `docs/PROGRESS.md` | modified: REM-DEP-004 section |
| `docs/CHANGELOG.md` | modified: REM-DEP-004 entry |
| `docs/proof/rem-dep-004.md` | added (this file) |
| `docs/proof/rem-dep-004/{advisory-matrix,test-matrix,command-event-trace,phase-entry}.json` | added |
| `docs/proof/rem-dep-004/claude-to-codex-handoff.{json,md}` | added (self-excluded from the digest; listed as intended paths) |

The owner's P00 checkout was left on `phase-p00-november-backend-adoption` at `b3e7537`, with an empty index and its seven tracked statuses and untracked P00 and asset paths unchanged. That was re-verified at closeout. The P00 `docs/PROGRESS.md` and `docs/CHANGELOG.md` edits are not in this worktree; Codex reconciles them later.

Rollback: a reviewed revert PR of the REM-DEP-004 commit restores the previous lock. It has no schema or data effect. It re-introduces the 16 advisories and the failing required check, so do not knowingly release it.

## 7. Cross-project incident check (Wallet by Citrus)

**Result: `NO_UNEXPECTED_CHANGE_OBSERVED`** for the inspected scope. This is not `UNAFFECTED_VERIFIED`: the prior session's full pre-images are unavailable. All inspection was read-only with `GIT_OPTIONAL_LOCKS=0`: no fetch, no checkout, no index update, no Wallet hook, test or install.

- The P00 Codex session is identified as `~/.codex/sessions/2026/11/29/rollout-2026-11-29T17-47-27-…`. Its recorded cwd is the Wallet folder and it ran 14:47–15:01Z (17:47–18:01 +03:00). Its 46 shell calls include four file writes; all use a `root`-relative path with a canonical-path containment assertion. The files it reported (Servana guides, source record, Codex addendum and inventory) exist in the Servana checkout with matching write times.
- Wallet at inspection: HEAD `92a48f7` on `wallet/consolidation-integration-readiness`. The last ref change was the owner's commit and push at 08:04–08:05 +03:00 on Nov 29, before the window. No ref or reflog entry falls inside the window, and no merge, rebase or cherry-pick is in progress. The index is empty and `.git/index` was last written 08:04.
- Working tree: 10 owner deletions plus untracked files. A scan of 15,385 entries (excluding `node_modules`, `vendor` and `.git`) found **zero** files written between 14:30 and 23:59 +03:00 on Nov 29. There are no tracked modifications.
- Linked Wallet worktrees under `~/.codex/worktrees`: last ref activity Nov 17–20; no change in the window.
- Docker: no Wallet container was created or started in the window. REM-DEP-004 created only its own `remdep004-*` containers and volumes, and touched no Wallet resource.
- Nothing was restored or changed in Wallet. No private Wallet content is reproduced here.

## 8. Lifecycle state (Governance I §8.1)

| Fact | State |
|---|---|
| Implementation | `IMPLEMENTATION_IN_PROGRESS`, with local backend gates proven (see §4). Frontend Vitest: not green locally (5 s timeouts only on an overloaded host; no assertion failure); hosted CI required. The required npm audit fails on the inherited lockfile (separate finding). |
| Codex audit | not started |
| Branch published / PR / hosted CI | none. Claude does not stage, commit, push or open PRs. Push and PR events stay `DAYBREAK_TRIGGER_UNVERIFIED` for Claude (hosted consumers beyond `ci.yml` are not visible). |
| Expected hosted outcome | Backend Composer audit should pass. Frontend `npm audit` will fail until the separate npm finding is remediated. Docker, E2E and Security still need to run. |
| Merge / main sync | not applicable yet |
| Production | `PRODUCTION_ACTIVATION_NOT_AUTHORIZED` |

**Codex may reuse:**

- the lock delta and its structured diff;
- the advisory matrix;
- the clean-install proof;
- the Pint, serial Larastan and Pest results bound to the input hashes above;
- the frontend generator, lint, type and build results;
- the Wallet incident result.

**Codex must still run or decide:**

- the independent audit;
- a staged/outgoing gitleaks scan;
- hosted CI on the exact head;
- the npm-advisory owner decision;
- the Docker/E2E jobs.
