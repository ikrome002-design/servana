# REM-DEP-004: inherited Composer and npm advisory remediation

| Field | Value |
|---|---|
| Proof ID | REM-DEP-004 (first and only assignment; none existed in `docs/remediation/register.yaml` or `docs/PROGRESS.md` on `b3e7537`) |
| Authority | Owner prompt "REM-DEP-004 Prompt 1" (2026-11-29): narrowly scoped compatible dependency updates for the mandatory Composer gate, related regression work and an isolated worktree. **Scope expansion** (owner continuation prompt, 2026-11-30): the narrowly scoped compatible npm changes needed to resolve the inherited frontend advisories and complete the remaining valid local gates, in the same package, ID and branch. `CLAUDE.md` §9 dependency authority is satisfied by both prompts. Precedent: REM-DEP-003 / PR #64. |
| Base | `main` = `origin/main` = live remote `b3e753736598f8e0c8cede4c9d3b28411c11217f`, tree `9ac5b9c1fb8eaa13182d3bb4bddc4ac01aa505c4` (PR #70; main CI run `38776788949` success), re-verified 2026-11-30 |
| Worktree / branch | `F:\Files\Business\Unlocked\Citrus Labs\Research & Development\Servana worktrees\rem-dep-004` on `security/rem-dep-004-composer-advisories`. HEAD is unchanged at the base. Changes are unstaged. Expected PR base: `main`. |
| Status | `in_progress`: local candidate ready for the Codex audit. Composer and npm audits are clean locally. Not committed or published. |
| Out of scope | P00 adoption, P01, SEC-P00-01 (platform-fee maker-checker), framework majors, toolchain migration, schema, routes, permissions, money, auth, legal text, owner assets |

Machine-readable evidence: [Composer advisory matrix](rem-dep-004/advisory-matrix.json),
[npm advisory matrix](rem-dep-004/npm-advisory-matrix.json), [npm lock delta](rem-dep-004/npm-lock-delta.json),
[test matrix](rem-dep-004/test-matrix.json), [command/event trace](rem-dep-004/command-event-trace.json),
[phase entry](rem-dep-004/phase-entry.json), [handoff](rem-dep-004/claude-to-codex-handoff.md)
([JSON](rem-dep-004/claude-to-codex-handoff.json)). The first (Composer-only) handoff, proof and
matrices are preserved byte-for-byte in [snapshot-v1](rem-dep-004/snapshot-v1/README.md); its digest
`42172c21628012d6bd5829ca0aeb58ac6ba4e16a53d6aefb17b867a913a5311a` was re-verified before the expansion.

Sections 1–3 are the Composer remediation (unchanged in substance). Section 4 is the first local
run (historical). Section 9 is the npm remediation and section 10 the final-candidate verification.

## 1. Bug Fix Protocol — Composer (CLAUDE.md §4)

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
| Test command / result | §4 (first run) and §10 (final candidate). |
| Proof of resolution | After the update: `composer validate --strict` exit 0; `composer audit --locked` exit 0 with "No security vulnerability advisories found" (re-checked 2026-11-30 against current advisory data: exit 0). The exact CI command `composer audit --no-interaction`, run on the installed vendor tree of a clean install on PHP 8.3.35, exits **0** (also re-run 2026-11-30). |
| Remaining risk | §5. |

## 2. Composer lock change (reviewed)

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

The only runtime `require` change is `symfony/http-kernel` v7.4.25 now requiring `symfony/http-foundation` `^7.4.24|^8.1.12`, which v7.4.25 satisfies. `require-dev` metadata changed in `laravel/framework`, `symfony/http-kernel` and `symfony/mime`; this has no install effect. `config.platform.php` 8.3.31 is respected. Laravel stays on 12 (ADR-001). The npm expansion did not touch `composer.lock`.

Lock: `0212cfdbf17e7acade4ed5954ee128d5745bf3ff1e7d2142e6b6804e78ebee97` → `76e0641d1ebe3e90168e0fd898350aa3d55f0a95008c85f476ee791bae193310`.

## 3. Composer exposure and impact (read-only call-site inspection)

- **Forwarded headers / generated URLs** (http-foundation, http-kernel): a real exposure class for an eight-host app. `bootstrap/app.php` trusts only an explicit `TRUSTED_PROXIES` list or `*`, never the `private_ranges` shortcut; the list is empty by default and in tests. New regressions pin both the denial and the trusted-proxy positive path. Existing `AccountHostResolutionTest` and `UnauthenticatedBrowserRedirectTest` already cover untrusted `X-Forwarded-Host`.
- **Mail** (mime, mailer): every Magic Link, invitation and notification email passes through Symfony Mime/Mailer. The parameter-name injection fix is pinned by the new test. Address CR/LF injection stays covered by `EmailHeaderInjectionTest`. The STARTTLS man-in-the-middle fixes cannot be proven by a unit test (residual).
- **Routing**: Servana declares no `Route::domain` host patterns and does not use Symfony's `UrlGenerator`. Updated for the gate.
- **Laravel Concurrency** (`ProcessDriver`): not referenced anywhere in `app/`, `bootstrap/`, `config/` or `routes/`.
- **Filesystem**: transitive (AWS SDK, framework); no direct Servana use.
- **YAML**: dev-only; parses repository-controlled YAML in tests; absent from the production image (`--no-dev`).
- **No change** to schema (132 migrations), routes, OpenAPI, permission keys, policies, money, tenancy, the audit chain, Magic Link/MFA, feature flags, legal copy or owner assets.

## 4. First local run (2026-11-29, Composer-only candidate) — historical

These are the first run's results on the Composer-only candidate (unchanged `package.json`/`package-lock.json`).
They are retained as recorded; §10 says which were reused, invalidated or rerun for the final candidate.
The full record is the `gates` array of [test-matrix.json](rem-dep-004/test-matrix.json).

**Environment.** Docker Desktop cannot bind-mount the F: drive, so the tests ran on a scratch `git clone` of this branch with the identical changed files. `.git` and `.github` were retained, and `git status` shows the same paths. PHP: `servana-app:dev`, PHP 8.3.35. Node: 20.20.2. Services: PostgreSQL 16.14 (scram-sha-256 required for host and local connections), Redis 7, Meilisearch v1.10 and ClamAV, sharing one network namespace on 127.0.0.1 as CI services do, with the CI environment values. The Docker VM's outbound TLS was broken at the time, so dependencies were fetched on the host from the exact locks and installed offline inside the pinned containers.

**Database isolation.** The test server is fresh, and wrong or missing passwords are refused. A LUAT-D03 canary database `servana` (row `1|canary`, `md5(note)` `1a93b59c…`) was intact after the suite, and again on 2026-11-30 after the final run. Only `servana_test` and `servana_test_test_1…4` were created.

| Gate | Result (first run) |
|---|---|
| `composer validate --strict` | exit 0 |
| `composer audit --locked` before / after | exit 1 (16 / 8) → exit 0 |
| Clean `composer install` of the new lock (PHP 8.3.35, empty vendor) | exit 0, **148 installs**; installed refs equal the lock; Laravel 12.71.0 |
| `composer audit --no-interaction` (exact CI step) | exit 0 |
| Pint `--test` | PASS, 1,952 files |
| Larastan level 8 | parallel run: PHPStan worker 600 s timeout (not a finding); serial `--debug`, same `phpstan.neon`: **[OK] No errors, 1,494 files** |
| Pest focused advisory-surface set (9 files) | 106 passed / 642 assertions |
| ClamAV EICAR `--fail-on-skipped` · Traceability `--fail-on-skipped` · Performance · UI-15 security set | all exit 0 (3 · 15 · 26 with 1 opt-in benchmark skip · 233 tests) |
| `php artisan test --parallel` | 3,121 passed / 11 skipped / 0 failed / 50,339 assertions, exit 0 |
| Frontend CI steps other than Vitest | all exit 0 |
| Vitest | **not green**: parallel 1,326 passed / 2 timed out; serial 1,472 passed / 2 timed out; every failure a 5 s timeout, a different set per run. Superseded by §10. |
| `npm audit --audit-level=high` | exit 1 (2 high / 17 moderate). Resolved by §9. |
| gitleaks (changed paths) | no leaks |

## 5. Findings, constraints and residual risk

1. **npm advisories — resolved in this package** (§9). They were a separate finding in the first handoff; the owner expanded the scope on 2026-11-30.
2. **Test-fixture correction (own defect, fixed, first run).** The new test first assumed a port-less origin, while the suite's account origin is `http://finance.servana.test:8080`. The expectations now derive the origin from `accountHostUrl()`, with no assertion weakened.
3. **Host capacity and I/O (root cause of the first-run timeouts, corrected).** The first run served the Node tree over the 9p bind mount of C: with the VM at load ~37 and PHP jobs running concurrently. Moving the Node gates to container-local disk and running jobs strictly one at a time cut lint from 438 s to 32 s, vue-tsc from 487 s to 64 s and the full Vitest run from 3,545 s to 214 s, which then passed (§10). No timeout or configuration was changed.
4. **Residual test-timing sensitivity (pre-existing).** A focused diagnostic run on a cold cache timed out two tests (18.4 s, 10.9 s) that take ~220 ms alone and passed in the full run. The same files timed out on the old dependency set in the first run, so this is not caused by the dependency change. Under heavy concurrent cold-start load on a 4-vCPU / 3.8 GiB VM, a few UI specs can exceed the 5 s per-test limit. Hosted runners are the confirming environment; no test or timeout was changed.
5. **Docker VM network still degraded.** Docker Hub was unreachable (two `node:20-bookworm` pulls timed out) and npm fetches stalled for minutes (one optional binding fetch failed silently). This prevents a local Linux Playwright run and local image builds (§10). Shared Docker/WSL was not restarted: Wallet containers depend on it.
6. **Residual dependency risk.** Mailer STARTTLS/`require_tls` fixes cannot be proven by an automated test. The trusted-proxy surface depends on production `TRUSTED_PROXIES` staying an explicit list. The MIME and version-floor regressions were not run against the old vendor. The four raised minimatch overrides and the scoped glob override force packages above their declared ranges (as the existing ^10.2.5 overrides already did); compatibility is evidenced by behaviour probes and gates, not by the upstream packages' own test suites, and each override has a removal condition (§9). `@redocly/openapi-core` 1.34.20 calls `require("minimatch")` as a function in its remote-URL header matcher; that object is non-callable under both the old (10.2.5, existing override) and new (11.0.9) versions — pre-existing, unchanged, and not reached by any repository script. Exploitability is not claimed from advisories alone, and unrated is not treated as low.
7. **Not touched:** SEC-P00-01 (`ApprovePlatformFeeConfiguration` maker-checker) stays a separate ruling and remediation. P00 adoption and P01 were not started.

## 6. Changed paths and rollback

Unstaged in the REM-DEP-004 worktree. Exact sizes, modes, SHA-256 hashes, baseline blobs and the digest are in [claude-to-codex-handoff.json](rem-dep-004/claude-to-codex-handoff.json).

| Path | Change |
|---|---|
| `composer.lock` | modified: the 8 Composer package updates |
| `package.json` | modified: `overrides` only (four minimatch overrides ^10.2.5 → ^11.0.1; added `js-beautify > glob ^14.0.2`) |
| `package-lock.json` | modified: npm remediation (11 added, 29 removed, 49 version changes) |
| `tests/Feature/Security/RemDep004AdvisoryRegressionTest.php` | added |
| `docs/remediation/register.yaml` | modified: `REM-DEP-004` item (both ecosystems) |
| `docs/PROGRESS.md` | modified: REM-DEP-004 section |
| `docs/CHANGELOG.md` | modified: REM-DEP-004 entry |
| `docs/proof/rem-dep-004.md` | added (this file) |
| `docs/proof/rem-dep-004/{advisory-matrix,npm-advisory-matrix,npm-lock-delta,test-matrix,command-event-trace,phase-entry}.json` | added |
| `docs/proof/rem-dep-004/snapshot-v1/*` | added: immutable copy of the v1 proof, matrices, trace, phase entry and handoff, with `README.md` sums |
| `docs/proof/rem-dep-004/claude-to-codex-handoff.{json,md}` | added (self-excluded from the digest; listed as intended paths) |

The owner's P00 checkout was left on `phase-p00-november-backend-adoption` at `b3e7537`, with an empty index and its seven tracked statuses and untracked P00 and asset paths unchanged (re-verified at closeout). The P00 `docs/PROGRESS.md` and `docs/CHANGELOG.md` edits are not in this worktree; Codex reconciles them later.

Rollback: a reviewed revert PR of the REM-DEP-004 commit restores both previous locks and the previous overrides. It has no schema or data effect. It re-introduces the 16 Composer and 19 npm findings and the failing required checks, so do not knowingly release it.

## 7. Cross-project incident check (Wallet by Citrus)

**Result: `NO_UNEXPECTED_CHANGE_OBSERVED`** for the inspected scope. This is not `UNAFFECTED_VERIFIED`: the prior session's full pre-images are unavailable. All inspection was read-only with `GIT_OPTIONAL_LOCKS=0`: no fetch, no checkout, no index update, no Wallet hook, test or install. The 2026-11-30 continuation reused this inventory and did no new Wallet-wide search; it touched no Wallet file, container, volume or network (Wallet containers were only listed by `docker ps`/`docker stats`).

- The P00 Codex session is identified as `~/.codex/sessions/2026/11/29/rollout-2026-11-29T17-47-27-…`. Its recorded cwd is the Wallet folder and it ran 14:47–15:01Z (17:47–18:01 +03:00). Its 46 shell calls include four file writes; all use a `root`-relative path with a canonical-path containment assertion. The files it reported (Servana guides, source record, Codex addendum and inventory) exist in the Servana checkout with matching write times.
- Wallet at inspection: HEAD `92a48f7` on `wallet/consolidation-integration-readiness`. The last ref change was the owner's commit and push at 08:04–08:05 +03:00 on Nov 29, before the window. No ref or reflog entry falls inside the window, and no merge, rebase or cherry-pick is in progress. The index is empty and `.git/index` was last written 08:04.
- Working tree: 10 owner deletions plus untracked files. A scan of 15,385 entries (excluding `node_modules`, `vendor` and `.git`) found **zero** files written between 14:30 and 23:59 +03:00 on Nov 29. There are no tracked modifications.
- Linked Wallet worktrees under `~/.codex/worktrees`: last ref activity Nov 17–20; no change in the window.
- Docker: no Wallet container was created or started in the window. REM-DEP-004 created only its own `remdep004-*` containers and volumes, and touched no Wallet resource.
- Nothing was restored or changed in Wallet. No private Wallet content is reproduced here.

## 8. Lifecycle state (Governance I §8.1)

| Fact | State |
|---|---|
| Implementation | `LOCAL_IMPLEMENTATION_VERIFIED` for all local gates (§10): Composer and npm audits clean, full Pest and full Vitest green on the final candidate. E2E, Docker and the full-history secret scan are hosted gates, not run locally (§10). |
| Codex audit | not started |
| Branch published / PR / hosted CI | none. Claude does not stage, commit, push or open PRs. Push and PR events stay `DAYBREAK_TRIGGER_UNVERIFIED` for Claude (hosted consumers beyond `ci.yml` are not visible). |
| Expected hosted outcome | Backend `composer audit` and Frontend `npm audit` should pass. Docker, E2E and Security still need to run; E2E and Docker were not executed locally (§10). |
| Merge / main sync | not applicable yet |
| Production | `PRODUCTION_ACTIVATION_NOT_AUTHORIZED` |

**Codex may reuse:** both lock deltas and their structured diffs; both advisory matrices; the clean-install proofs; the Pint, serial Larastan and Pest results bound to the input hashes in §10; the frontend gate results; the minimatch/glob compatibility probe; the Wallet incident result.

**Codex must still run or decide:** the independent audit; a staged/outgoing gitleaks scan; hosted CI on the exact head (including E2E and Docker); confirmation of Vitest on the hosted runner.

## 9. npm remediation (scope expansion, 2026-11-30)

### 9.1 Bug Fix Protocol — npm

| Field | Record |
|---|---|
| Observed problem | The CI Frontend job's last step, `npm audit --audit-level=high`, fails on the accepted `package-lock.json` (blob `8aa7a14c`, identical to `main`). It is part of a required check, so every PR to `main` fails it. |
| Evidence | Live `npm audit --json` on the unchanged lock (2026-11-30T06:0xZ, registry.npmjs.org bulk advisory endpoint): exit **1**, **19 vulnerable packages: 2 high, 17 moderate** = **12 distinct advisories** in 5 packages (follow-redirects ×3 high; vite ×5: 1 high, 3 moderate, 1 low; @vitest/mocker ×2; glob ×1; minimatch ×1) plus **14 metavulnerabilities** flagged only through a vulnerable dependency (eslint, @eslint/config-array, typescript-eslint and five @typescript-eslint packages, vitest, vue-tsc, @vue/language-core, editorconfig, js-beautify, @redocly/openapi-core). Every GHSA was cross-checked with `gh api advisories/<id>` (ranges and first patched versions in the matrix). All were published 2026-10-20 → 2026-10-30, after PR #70. |
| Affected files | `package-lock.json`; `package.json` `overrides` |
| Root cause | (a) The lock pins `follow-redirects` 1.16.0, `vite` 8.1.5 and `vitest`/`@vitest/*` 4.1.11 below fixes that their existing ranges already admit. (b) `minimatch` has **no 10.x fix** (first patched 11.0.1), and the repository's own `overrides` cap four consumers at ^10.2.5, while the locked eslint 10.8.0 and typescript-eslint 8.65.0 declare ^10. (c) `js-beautify` 1.15.4 (through `@vue/test-utils`) declares `glob` ^10.4.2, and no 10.x fix exists (first patched 14.0.2). |
| Why this is the root cause | (b) explains why the earlier non-forced `npm audit fix --dry-run --package-lock-only` changed nothing: it cannot leave an override range, so it proposed vue-tsc 3 (a major). The solver below clears all 19 findings by moving exactly these chains, with no dependency range change. |
| Correct fix | Run with npm 10.8.2 / Node 20.20.2 (the CI toolchain) in a scratch copy, then copied in: (1) raise the four existing minimatch overrides `^10.2.5 → ^11.0.1`; add the scoped override `js-beautify > glob ^14.0.2`; (2) `npm install --package-lock-only --ignore-scripts vite@8.1.7 vitest@4.1.12 eslint@10.15.0 typescript-eslint@8.73.0`, then restore the original ranges in `package.json` and run `npm install --package-lock-only --ignore-scripts` (the lock keeps the chosen versions; ranges unchanged); (3) `npm update follow-redirects --package-lock-only --ignore-scripts`. Each package moves to the **lowest release line containing the fix, at its latest patch** (vite 8.1.6 is the first fix and 8.1.7 the 8.1 line's last patch; vitest 4.1.12; eslint 10.15.0 is the first to declare minimatch ^11; typescript-eslint 8.73.0 is the first after the vulnerable 8.72.2). No `npm audit fix --force`, broad `npm update`, `--legacy-peer-deps`, `--force`, engine/peer bypass, advisory ignore, threshold change, Node/npm/CI pin change or package removal. |
| Alternatives rejected | vue-tsc 3.x (npm's suggestion): semver-major toolchain upgrade, not authorized and unnecessary. `@vue/test-utils` 2.6.0: in range, but its js-beautify 2.0.3 still pulls vulnerable glob ^13 and editorconfig ^3.0.2, and it changes `html()` formatting. `npm update` maxima (vite 8.4.0, eslint 10.16.0, typescript-eslint 8.74.0): larger than necessary. |
| Files changed | `package.json` (+4/−4 changed override values, +3 added override lines), `package-lock.json` (359+/603−) |
| Tests | No new npm test file. The affected packages are tooling, a build/dev server and one runtime transitive that the browser bundle does not include, so a synthetic test would add count without coverage. Behaviour evidence: the minimatch/glob consumer probe (§9.3), the bundle check (§9.4), and the complete existing suites listed in §10 (ESLint and vue-tsc exercise the minimatch consumers; Vitest 1,474 tests include the axios client interceptor and store specs; the build, UI-17 budget and negative controls and the PHP shell contracts exercise vite/rolldown output). |
| Proof of resolution | Final candidate, clean `npm ci` on Node 20.20.2 / npm 10.8.2: `npm audit --audit-level=high` exit **0**; `npm audit --json` exit **0** with **0 vulnerabilities at every severity** (info, low, moderate, high, critical); `npm ls --all` exit 0. |
| Remaining risk | §5 items 4–6. |

### 9.2 npm lock delta (reviewed)

| Package | Kind | Before | After | Reason |
|---|---|---|---|---|
| follow-redirects | **runtime**, transitive (axios) | 1.16.0 | 1.16.3 | GHSA-q3jh-wrc6-jgq8, GHSA-8r9p-f939-6h3c (high, fixed 1.16.1), GHSA-mrwp-f3q8-3g9p (high, fixed 1.16.2) |
| vite | dev, direct | 8.1.5 | 8.1.7 | GHSA-587h-7wmj-h5pm (high), GHSA-698v-4r3x-3vcv, GHSA-r825-w8mm-5pxw, GHSA-rq7h-c2jc-7f22 (moderate), GHSA-9jrq-w75r-8gcw (low); fixed 8.1.6 |
| rolldown + 15 `@rolldown/binding-*` | dev, transitive | 1.1.5 | 1.1.8 | vite 8.1.7 declares `rolldown ~1.1.7` |
| vitest + `@vitest/*` (7) | dev | 4.1.11 | 4.1.12 | GHSA-qxg6-89mg-rqv8, GHSA-xp26-3454-mjgp (@vitest/mocker) |
| eslint | dev, direct | 10.8.0 | 10.15.0 | first line declaring minimatch ^11 (GHSA-g3hv-75wg-m249) |
| @eslint/config-array, @eslint/plugin-kit | dev | 0.23.5, 0.7.2 | 0.23.7, 0.7.3 | eslint 10.15.0's own ranges |
| file-entry-cache, flat-cache, flatted, keyv (+7 added cache helpers) | dev | 8.0.0, 4.0.1, 3.4.3, 4.5.4 | 11.1.5, 6.1.23, 3.4.4, 5.6.0 | eslint 10.15.0's own dependency chain |
| typescript-eslint + `@typescript-eslint/*` (10) | dev, direct | 8.65.0 | 8.73.0 | vulnerable 6.16.0–8.72.2 via minimatch |
| minimatch (+ added `@isaacs/nonrecursive-glob-match`) | dev | 10.2.5 | 11.0.9 | GHSA-g3hv-75wg-m249 (fixed 11.0.1) |
| glob, path-scurry (+ nested lru-cache) | dev | 10.5.0, 1.11.1 | 14.0.7, 3.0.3 | GHSA-3g3m-2fjr-6pw4 (fixed 14.0.2); glob 14 drops jackspeak/cliui, so 29 entries are pruned |

Totals: 414 → 396 entries; **11 added, 29 removed, 49 version changes** (every entry in [npm-lock-delta.json](rem-dep-004/npm-lock-delta.json)). Review: the install-script set is unchanged (`vue-demi` postinstall; `fsevents` ×2, darwin-only); every resolved URL is `https://registry.npmjs.org/`; every non-link entry has an sha512 integrity except the same six bundled wasm32-wasi helpers as the baseline; added licences are MIT ×9 and BlueOak-1.0.0 ×2 (same licence as minimatch/glob/lru-cache already present); the linux-x64 gnu and musl bindings are both kept. Engines: minimatch 11.0.9 `20 || >=22`, glob 14.0.7 `18 || 20 || >=22`, eslint 10.15.0 `^20.19.0 || ^22.13.0 || >=24`, vite 8.1.7 `^20.19.0 || >=22.12.0`; CI's Node 20.20.x satisfies all. No peer conflict (`npm ls --all` exit 0).

`package.json`: `636ef046…` → `075c949b…`. `package-lock.json`: `575d048b…` → `7e4038b3c325336866d012b9ea903bf80b3d7e0d7f2e4c843a775bbd423a72a4`.

### 9.3 Override compatibility and removal conditions

minimatch 11 removes the top-level `makeRe` export and the `AST`/`MMRegExp` types. None of the overridden consumers uses them: `@vue/language-core` 2.2.12 calls the named `minimatch()` for `htmlAttributes`/`dataAttributes`; `editorconfig` 1.0.7 uses `new Minimatch(...).match()`; glob 14 declares minimatch ^11.0.5 itself; js-beautify 1.15.4 calls only `globSync` (CLI path), which glob 14 exports. A behaviour probe on the baseline tree (minimatch 10.2.5, glob 10.5.0) and the candidate tree (11.0.9, 14.0.7) gave identical `minimatch()` results for seven patterns (including `aria-*`, `data-*`, globstar and brace cases), identical `Minimatch.match()`, identical `editorconfig.parseSync()` of the repository `.editorconfig` and identical `globSync()` hits.

Removal conditions: drop each scoped override once its parent declares a patched range natively — `@redocly/openapi-core` (an openapi-typescript upgrade), `@vue/language-core` (vue-tsc 3 under a future owner-approved toolchain change), `editorconfig` and `js-beautify > glob` (a `@vue/test-utils` release whose js-beautify uses glob ≥14.0.2 and minimatch ≥11.0.1). The overrides suppress nothing: `npm audit` would report any regression.

### 9.4 Exposure

- **follow-redirects** is reached only by axios's Node `http` adapter. axios's `browser` field maps `lib/adapters/http.js` to null, and the built SPA (707 files) contains no `follow-redirects` code: only the axios config key name `beforeRedirect` appears. No repository script imports axios in Node, and Vitest runs axios on jsdom's `XMLHttpRequest`. Production exploitation is therefore not demonstrated, but the package ships as a prod dependency and is fixed.
- **vite** advisories (launch-editor, `server.fs`) affect the dev and preview servers (developer machines; the Playwright preview origin). Production serves the built assets through Laravel. `vite.config.ts` (explicit `allowedHosts`, `fs.allow`) is unchanged.
- **@vitest/mocker, minimatch, glob**: test runner and lint/typecheck tooling; js-beautify's glob use is CLI-only. No production code path.

## 10. Final-candidate verification (2026-11-30)

Full record: `npm_expansion` in [test-matrix.json](rem-dep-004/test-matrix.json).

**Environment correction (tested, not assumed).** Preflight: engine 29.9.3 responsive; VM 4 vCPU / 3.77 GiB shared with 20 other running containers (Wallet and `p00f-*`, untouched); own Node container load 1.1 with 2.7 GiB available; registry TLS working from the container. Corrections: Node gates moved from the 9p bind mount to a container-local ext4 copy of the candidate (`/srv/cand`, a tar of the repository-faithful clone with `.git` and `.github`; lock, manifest and test hashes re-verified after the copy); every heavy job run strictly one at a time; the Node container stopped before the PHP suite. Same commands, CI order, configuration and 5 s Vitest timeout. The first frontend attempt was **discarded**: npm silently skipped the optional `@rolldown/binding-linux-x64-musl` after its tarball fetch failed on a slow connection. The tarball was cached and the clean install repeated with a native-binding load check.

| Gate | Result |
|---|---|
| `npm ci` (clean, scripts as CI) + native-binding check + `npm ls --all` | exit 0 (321 packages) · exit 0 · exit 0 |
| `npm audit --audit-level=high` (exact CI step) | **exit 0** |
| `npm audit --json` | exit 0, **0 vulnerabilities** (all severities); 396 dependencies |
| `composer audit --locked` (re-check) · `composer validate --strict` · `composer audit --no-interaction` (exact CI step, installed) | exit 0 · exit 0 · exit 0 |
| ESLint · vue-tsc · API contract · screen inventory | exit 0 (32 s · 64 s · 7 s · 11 s) |
| Account-host, design-token, content, asset, UI-06 and UI-07 checks; UI-05 and UI-07 negative controls; UI-17 edge contract | all exit 0 |
| **Full Vitest** (`npm run test`, exact CI command, default parallelism, 5 s timeout) — the single stabilized run | **exit 0: 155 files, 1,474 passed, 0 failed, 0 skipped** (212.7 s) |
| Vitest focused diagnostic (12 files, cold cache, before the full run) | exit 1: 160 passed / 2 timed out (18.4 s, 10.9 s). Disclosed; not gate evidence. The same tests took 492 ms / 488 ms per file in the full run and ~220 ms alone on a cold cache (§5 item 4). |
| `npm run build` · UI-17 bundle budget · UI-17 negative controls | exit 0 (78 s) · exit 0 · exit 0 (18/18) |
| Bundle exposure check | no `follow-redirects` code in `public/spa` (§9.4) |
| Pest shell contracts against the final build + `RemDep004AdvisoryRegressionTest` | 35 passed / 690 assertions |
| Pest UI-15 security set (CI step, after the build) | 233 passed / 6,562 assertions / 0 skipped |
| **`php artisan test --parallel`** (CI step, final candidate and build) | **exit 0: 3,121 passed / 11 skipped / 0 failed / 0 errors / 50,339 assertions** (2,190 s, 4 processes). The 11 skips are the same classified set as the first run: 6 Node-absent checks in the PHP image (their equivalents — content, assets, UI-05 controls, design tokens, UI-06 artifacts and the UI source inventory `--check` — passed under Node 20 on the final candidate), 4 `FutureResourceIsolationTest` placeholders, 1 opt-in benchmark. LUAT-D03 canary intact afterwards. |
| Traceability (`--fail-on-skipped`) + Docs on the final register, PROGRESS and CHANGELOG | exit 0 · exit 0: 15 + 96 = **111 passed** |
| gitleaks 8.30.1 (every changed path as a directory scan with `.gitleaks.toml`, plus `git diff HEAD` via stdin, which includes both lock files) | no leaks (exit 0 · exit 0) on the final files. One intermediate run flagged `generic-api-key` on a prose JSON key in `test-matrix.json` (the word "tokens" followed by script names; no secret); the key was reworded, with no allowlist or rule change, and the scan rerun clean after the handoff files were written. |

**Reuse / invalidation decisions.**

| Gate | Decision | Rule |
|---|---|---|
| Composer validate, locked audit, installed CI audit | rerun (cheap) | CLAUDE.md §7 gate; inputs unchanged |
| Clean 148-package Composer install | reused | `composer.lock`/`composer.json` bytes unchanged; same vendor volume |
| Pint (1,952 files), Larastan L8 serial (1,494 files) | reused | inputs are PHP sources, their configs and vendor — unchanged; npm files and the SPA build are not analysed |
| Pest focused set, ClamAV EICAR, Performance (CI-step variants) | reused | PHP-only inputs unchanged; the same tests also re-ran inside the final full suite |
| Pest UI-15 set and full `--parallel` suite | **rerun** | the Backend CI job builds the SPA before them and shell/manifest tests read `public/spa`; CLAUDE.md §5 runs the full suite at phase end on the final candidate |
| Traceability, Docs | **rerun** after the final record edits | they read the register, PROGRESS and proof records |
| Every frontend CI step | **rerun** | `package.json`/`package-lock.json` changed |

**Not executed locally (hosted pending):**

- **E2E — Playwright** (CI job). Repository policy makes the hosted Linux job the authoritative browser gate ("MUST be exercised here on Linux"; local Windows runs are documented to stall). A local Linux run was attempted for the targeted build-compatibility specs, but Docker Hub was unreachable from the VM (two `node:20-bookworm` pulls timed out), so no Linux browser image was available. Prerequisite for a local run: VM outbound access to Docker Hub and the Playwright CDN (or a pre-pulled Debian Node 20 / Playwright image).
- **CI Docker job** (image builds, eight-host smokes, production-origin and UI-17 edge smokes): needs base-image and package downloads inside BuildKit; same network prerequisite. Repository policy sets no local Docker-build requirement for dependency remediation.
- **Security — gitleaks-action over full history**: hosted only.
