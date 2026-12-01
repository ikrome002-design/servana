# SEC-P00-01 local gate recovery

**1 December 2026 · Claude Code · recovery of the existing candidate (no new branch, phase or implementation)**

> **Current status (continuation, later on 1 December 2026; see §8): `LOCAL_GATES_VERIFIED` (descriptive).**
> The owner authorized two things: a narrow `cross-spawn` lockfile remediation inside SEC-P00-01, and native Windows
> as the frontend gate environment. Both are done. Every mandatory local gate is now green on the final bytes. The
> register stays `in_progress` because SEC-AC-05 / SRV-REC-05 / SRV-REC-08 remain PARTIAL pending owner decisions
> B1–B4; it is not `local_complete` and not `verified_complete`. Sections 1–7 below are the morning record and are
> kept unchanged as history.

Morning outcome (historical): **backend gate verified, frontend gate still failing.** The exact
`php artisan test --parallel` now passes on the final candidate bytes. The exact `npm run test` still fails on
this host, and a new critical npm advisory fails `npm audit --audit-level=high`. The register stays
`in_progress`; this is **not** `LOCAL_GATES_VERIFIED` and **not** `local_complete`.

The original records stay as they were: `claude-to-codex-handoff.{json,md}`, `codex-release-addendum.{json,md}`,
`test-matrix.json`, `phase-entry.json`, `command-event-trace.json` and `evidence/*` from 30 November are
byte-unchanged. This record and [`recovery-test-matrix.json`](recovery-test-matrix.json) add to them. The
recovery handoff is [`claude-to-codex-recovery-handoff.json`](claude-to-codex-recovery-handoff.json).

## 1. Workspace and inputs

| Item | Verified value |
|---|---|
| Worktree | `sec-p00-01`. Git common dir is the owner repository `.git`. No `GIT_DIR`, `GIT_WORK_TREE` or `GIT_INDEX_FILE` override. No in-progress Git operation. |
| Branch / HEAD | `security/sec-p00-01-platform-fee-maker-checker` at `1fa90ebd975eee5f32d80eeff99d099ce5862ca6`, tree `49ea32efe1ae69271ad0090e8f29c43a40451c66`. No upstream. Index empty. |
| Remote | `ikrome002-design/servana`. `ls-remote` shows `main` = `1fa90eb` (the baseline has not moved). There is no SEC-P00-01 remote ref. |
| Frozen inputs at entry | All 23 audited paths were present. Hashes matched for both handoff carriers (`c2f97233…`, `931e6248…`), both Codex addenda (`d832b8a8…`, `a9376333…`), the two application files (`ccff632b…`, `6438bce8…`), the test (`277c85e8…`) and both lockfiles (`76e0641d…`, `7e4038b3…`). Workflow, phpunit and composer.json blobs matched. |
| Owner P00 checkout | `phase-p00-november-backend-adoption` at `b3e753736598f8e0c8cede4c9d3b28411c11217f`, index empty. `git status --porcelain=v1 -z` SHA-256 is `178c0b9e…` (unchanged). |
| REM checkout | `main` at `1fa90eb`. No status lines. Tracking delta `0 0`. |
| Wallet | Not accessed. No Wallet container, file or repository was touched. |

## 2. Raw-log recovery (closes the audit's missing-log finding)

The 30 November raw logs were never lost. They were in the previous Claude session's scratchpad
(`…/Temp/claude/fe98461c…/f7109b7f…/scratchpad/evidence/`), not in the worktree. All 42 backend and 53
frontend files listed in `gates.sha256` and `fe.sha256` verified byte-exactly (95/95 OK). They are now
copied to a durable folder outside the repository and publication set:

`sec-p00-01-evidence/`

- `original-2026-11-30/` holds the 30 November logs, re-verified after the copy (0 mismatches). Hash lists: `gates.sha256` `5011df73…`, `fe.sha256` `6fb5d9cd…`.
- `recovery-2026-12-01/` holds this session's raw logs, JUnit and the PostgreSQL server logs. Every file's SHA-256 and size is listed in `recovery-2026-12-01.sha256size` and in `recovery-test-matrix.json`.
- `recovery-2026-12-01/secp0001-pg-container-through-2026-11-30.log` holds the stopped container's own server log for 30 November (`00ac6e34…`, 1,283,886 B). It was read with `docker logs` without starting anything, and it is the evidence for R-1 and R-2 below.

## 3. Findings (CLAUDE.md §4, twelve fields each)

### R-1 — Pest runs 2 and 3: shared lock table exhausted by concurrent `migrate:fresh`

| Field | Content |
|---|---|
| Observed problem | Run 2 had 35 failures and run 3 had 7, all `SQLSTATE[53200] out of shared memory`. The failures landed in different, unrelated tests each run. |
| Evidence | The PostgreSQL log has 42 `out of shared memory` errors. **Every one** is the statement `drop table "public"."account_context_handoffs", …` (all 108 tables), from a new backend per test. They fall at 17:46:08–24 (run 2 launched 17:44:54) and at 18:11:55–18:12:00 (run 3 launched 18:11:29), so all of them are in worker start-up. An earlier JUnit guess blamed the introspection tests; the server log does not support that. A non-destructive probe measured this directly: `BEGIN; drop <all public tables> cascade; count pg_locks; ROLLBACK` on a populated worker DB held **4,729 locks** (909 relation and 3,818 object), and all 108 tables survived the rollback. The shared table holds about 64 × (100 + 0) = 6,400 slots, so two overlapping drops (9,458) must fail. In the clean run, the slowest cases (381–403 s) are each worker's **first** test, which absorbs the initial migrate. These are the same tests that failed in runs 2–3. |
| Affected files/symbols/tables | Test environment only: the per-worker databases `servana_test_test_{1..4}` in the phase PostgreSQL. Laravel `RefreshDatabase::refreshTestDatabase` → `migrate:fresh` → `PostgresBuilder::dropAllTables`. No application file. |
| Root cause | Stale per-worker databases persisted on the long-lived phase instance between runs. Each one already held the full 108-table, 757-relation schema. At start-up, all four workers ran `migrate:fresh` at once, and each dropped a fully populated schema in one statement. |
| Why it is the cause | `dropAllTables` returns early on an empty schema (vendor source read), so a fresh DB takes no locks. Hosted CI starts a new `postgres:16` service per job, where the worker DBs are created empty. The local failures appear only on runs where the worker DBs already existed: runs 2 and 3, not run 1. They appear only in the start-up window. |
| Correct fix | **No code or configuration change.** Restore CI's starting state: the four stale phase-owned worker DBs were dropped before the run, so Laravel's normal runner creates and migrates them. Ownership was proven first: the container is labelled `servana.phase=sec-p00-01` and used only by this phase, the DBs were created by this phase's run 1 (log 17:04:30–53, OIDs 79229/79231/79232; worker 2 OID 100912), and no session was connected. Their schema state was recorded beforehand. `max_locks_per_transaction` and `max_connections` stayed at the defaults 64 and 100. |
| Files changed | None. |
| Tests added/updated | None. Assertions, selection, timeouts and parallelism are all unchanged. |
| Test command | `php artisan test --parallel`, with the exact CI step environment (`DB_*` servana_test, Redis, ClamAV, Meilisearch `ciMasterKey`). `--log-junit` was added for evidence only. |
| Result | **PASS. Exit 0. 3,690 passed, 11 skipped, 0 failed, 0 errors, 0 incomplete. 53,289 assertions. Parallel: 4 processes. 2,310 s.** JUnit has 3,701 cases, equal to hosted main's 3,689 plus the 12 new tests. |
| Proof | The DDL log shows the runner recreating the four worker DBs (07:20:53–56) and migrating them (07:21–07:27) with no all-table drop. There were zero `out of shared memory` errors. After the run, every worker DB has 108 tables and 132 migrations. |
| Remaining risk | See R-6: one pre-existing test approaches the lock budget on its own. A reused stale instance would reproduce R-1, so local runs need fresh worker DBs (or a fresh instance), as CI has. |

### R-2 — Pest run 1: worker 2's database dropped and recreated mid-run (818 failures)

| Field | Content |
|---|---|
| Observed problem | 818 failures, all on `servana_test_test_2`, with `relation "permissions"/"merchants"/"users" does not exist`. |
| Evidence | The earlier record said the schema was missing "from that worker's first test". The server log contradicts that. The worker DBs were created at 17:04:30–53, and `relation … does not exist` errors start only at **17:32:22**, 31 minutes into the run. At **17:32:18** the log has `FATAL: database 79230 does not exist`. OID 79230 is the one missing from the 79229–79232 sequence, and worker 2 now has OID 100912. Its database was dropped and recreated mid-run. Just before that, at 17:32:18, a checkpoint took 57 s with a 50 s sync, so I/O was saturated. |
| Affected symbols | Laravel `Testing\Concerns\TestDatabases::ensureTestDatabaseExists` (vendor, Laravel 12.71.0), which runs before **every** database test. If its `Schema::hasTable('dummy')` probe throws **any** `QueryException`, it calls `dropDatabaseIfExists` and then `createDatabase`. The process's static `RefreshDatabaseState::$migrated` is still `true`, so the new empty DB is never migrated. Nothing else drops databases: a repository search found no other drop/create; `tests/bootstrap.php` only creates `<db>_test` for non-parallel runs. |
| Root cause | A transient connection or query failure of that probe, under extreme VM saturation (load about 69, full swap), triggered Laravel's drop-and-recreate path. The exact client-side exception was not logged, so it cannot be named. |
| Why it is the cause | The OID change and the timing match exactly. The vendor code path is the only one that can drop and recreate that DB. The failure did not reproduce in runs 2, 3 or R03. |
| Correct fix | No code change; it is outside SEC-P00-01 scope and is framework behaviour. The mitigation is running on a quiet VM. R03 recorded the worker DB OIDs before and after the run and saw no drop/recreate after the runner's initial creation. |
| Files changed / tests | None / none. |
| Test command / result | Same as R-1. **PASS.** |
| Proof | `R03-pest-full-post.txt`: OIDs 163841–163844 were created at 07:20:53–56, and no later `drop database` appears in the DDL log. |
| Remaining risk | Pre-existing framework behaviour: any transient DB error on a starved host can recreate an empty worker DB. A separate decision is needed if hardening is wanted. Not addressed here. |

### R-3 — Vitest exact gate: timeouts from CPU starvation on this host (still failing)

| Field | Content |
|---|---|
| Observed problem | `npm run test` failed in runs 1–3 (17/25/9 timeouts). It failed again in R05: 8 timeouts plus **3 `Failed to start forks worker … Timeout waiting for worker to respond`** errors, so 3 files with about 124 tests never ran (152 of 155 files collected, 1,350 of 1,474 tests). |
| Evidence | Runs 1–3 overlapped Larastan and ClamAV initialisation (`fe/progress` 15:53–16:28). R05 ran with ClamAV stopped, no PHP job and no install. Other projects' containers were at about 0% CPU, and 2.6 GiB of memory was available. The suite still spent 293 s transforming, 562 s importing and 399 s setting up the environment, against 36 s, 121 s and 138 s for the serial pass. The failing tests differ every run, and each one passes serially at the same 5 s timeout (1,474/1,474). Physical host: Intel i7-6500U with **2 cores / 4 threads** and 7.9 GiB RAM, of which 0.4 GiB was free. The Docker VM already has all 4 logical CPUs and 3.8 GiB; its 1 GiB swap is 100% used. |
| Affected files | None in the candidate. Frontend inputs are byte-identical to base `1fa90eb` (`git diff --quiet` over `resources`, `package*.json`, `vite.config.ts`, `vitest.setup.ts` and `tsconfig*`), and so are all 622 SPA source files in the container. |
| Root cause | Insufficient compute. Vitest's default fork pool on 4 logical CPUs backed by 2 physical cores (shared with Windows) starves workers. Their start handshake and 5 s test budgets expire. |
| Why it is the cause | There are no assertion, type or import errors. The failing set is random. The serial pass is green, and the same input tree passes the exact command on hosted CI (main run `46401902833`). |
| Correct fix | Not available in this session. There is no in-scope correction left: no config, timeout, worker or retry change is allowed, Docker already has every logical CPU, and pausing other projects is prohibited. Per the retry policy, the unchanged failing command was **not** re-run. |
| Files changed / tests | None / none. |
| Test command | `npm run test` (= `vitest run`), with `--reporter=default --reporter=junit` added for evidence only. |
| Result | **FAILED (exit 1).** 5 files failed, 147 passed (152). 8 tests failed, 1,342 passed (1,350). 3 errors. 494 s. |
| Proof | `evidence/recovery-vitest-summary.txt`; raw log `c4203680…`; JUnit `31fbac7b…`. |
| Remaining risk / owner action | See §6, action A1. |

### R-4 — Authority citation

| Field | Content |
|---|---|
| Observed problem / evidence | The candidate cited "Plan §9 rule 7" for maker/checker. In the retained v4 Plan (`a43bc8ca…`, blob `e05a25b5`), §9 rule 7 is *Session/token revocation*. The quoted sentence ("Maker/checker separation is enforced server-side for financial workflows") is **§2.1 rule 7**, the Settled Cross-Cutting Rules (line 125). The applicable §9 rules are **rule 4** (authorization order: "maker/checker incompatibility") and **rule 16** ("Maker/checker + financial integrity"). Codex's audit found the same. |
| Root cause | The section was mislabelled. The rule itself is valid. |
| Correct fix / files changed | The citation now reads "Plan §2.1 rule 7, §9 rules 4 and 16" in the comments and records only: the `PlatformFeeException::makerIsChecker()` docblock, the test-file header comment, PROGRESS, CHANGELOG and the register `scope_requirement`. The historical `phase-entry.json` and the original proof text keep their bytes; an erratum is appended to `sec-p00-01.md` §11. |
| Tests / command / result | No behaviour changed; the diff touches comment lines only. Re-verified on final bytes: Pint PASS (1,954 files, exit 0, 57 s), Larastan L8 PASS (1,494 files, `[OK] No errors`, exit 0, 460 s, first attempt), the full parallel suite (R-1), and the documentary guards after the final document edits (§4). |
| Remaining risk | None. |

### R-5 — New critical npm advisory on the unchanged lockfile

| Field | Content |
|---|---|
| Observed problem / evidence | `npm audit --audit-level=high` exits 1 with 1 critical finding: `cross-spawn` 7.0.6, GHSA-ghv9-86vm-4v8m, "Command injection on Windows when spawning batch files" (CWE-78), range `>=7.0.0 <7.1.0`. It is dev-only and transitive via `eslint@10.15.0`. The lockfile is byte-identical to PR #71, which audited at 0 on 30 November, so the advisory was published since. `composer validate --strict` and `composer audit` still return no advisories. |
| Root cause / impact | An upstream advisory in a dev-only lint dependency. It is **not** introduced by SEC-P00-01 and affects `main` equally. CI's required **Frontend** job runs `npm audit --audit-level=high` (ci.yml line 400), and CLAUDE.md §7 forbids commits with high or critical npm findings. |
| Correct fix | **Not applied.** Updating dependencies is outside this recovery's authority. It is a separate prerequisite: owner action A2. |
| Files changed / tests | None. |
| Result / proof | `R07-npm-audit.json` (`44ea5874…`). |
| Remaining risk | SEC-P00-01 cannot pass its precommit audit gate, or the required Frontend check, until this is remediated on `main` or in an authorized package. |

### R-6 — Observation: one pre-existing test approaches the lock budget on its own

During R03 the lock sampler (one `pg_locks` count every 2 s; 761 samples; `evidence/recovery-pest-full-locksample.csv`)
peaked at **6,533 shared-table (non-fast-path) locks at 07:58:25** with 3–4 worker backends. The count rose steadily from
07:51:44, which matches `TenantBackfillMigrationTest` (402.7 s; 76 `drop table if exists` rollback statements at
07:51:44–52, then re-migration inside one test transaction). The run passed because nothing heavy overlapped it, but
this is a pre-existing suite fragility in hosted CI as well. It was recorded and not changed: changing tests or CI
configuration is outside this scope (owner action A4).

## 4. Gates and evidence reuse (final candidate identity)

| Gate | Earlier result | Input changed since? | This session | Status |
|---|---|---|---|---|
| Pint (`composer pint -- --test`) | PASS 1,954 | yes (comment lines) | **re-run** PASS 1,954, exit 0 | PASS |
| Larastan L8 (`composer stan`) | PASS 1,494 (3rd attempt) | yes (docblock) | **re-run** PASS 1,494, exit 0, first attempt | PASS |
| Full parallel Pest (exact CI step) | FAILED ×3 | env corrected and comment bytes | **re-run once** PASS 3,690 / 11 skip / 0 fail | **PASS** |
| Skip accounting | 11 | — | the same 11: CI's 5 (FutureResourceIsolation ×4, ApiLatencyBenchmark) and 6 that need Node in the PHP image (Ui05 staleness ×4, DesignTokenGeneration, Ui06 staleness), each covered by the Frontend checks | explained |
| Focused SEC tests on final bytes | 21/139 (pre-import JUnit) | yes (comment) | covered inside R03: all 21 maker-checker and lifecycle cases pass on the final bytes (resolves the JUnit-bytes caveat) | PASS |
| Red / race / EICAR / traceability / performance / UI-15 | PASS (raw logs recovered) | no behavioural input | reused; still applicable. EICAR, traceability, performance and UI-15 are also included in R03 | reused |
| Vitest (exact `npm run test`) | FAILED ×3 | no (frontend = base) | **re-run once** after the isolation correction: FAILED | **FAILED** |
| Lint, typecheck, generators, negative controls, build, budget | PASS | no | reused (frontend inputs = base) | reused |
| `composer validate --strict` and `composer audit` | 0 | lock unchanged | **refreshed**: valid; no advisories | PASS |
| `npm audit --audit-level=high` | 0 | lock unchanged; advisory DB changed | **refreshed**: 1 critical | **FAILED** |
| Documentary guards (`tests/Feature/Docs`, `tests/Feature/Traceability --fail-on-skipped`) | PASS | yes (final document edits) | re-run on final bytes; see recovery-test-matrix.json | see matrix |
| Gitleaks 8.30.1 (repository config, redacted) | no leaks | yes | re-run on final changed paths; see the handoff | see handoff |
| Playwright E2E, Docker builds and smokes, full-history gitleaks-action | not run locally | — | hosted-only CI jobs (Linux runners, publication boundary); not a local precommit gate in CLAUDE.md §7 | pending (hosted) |

### Environment deviations from CI (all test-environment-only)

- **Image.** `postgres:16-alpine` 16.14 instead of CI's `postgres:16` (Debian). The defaults are identical: `max_locks_per_transaction` 64, `max_connections` 100, `max_prepared_transactions` 0. No capacity setting was changed.
- **Worker databases.** The four stale phase-owned worker DBs were dropped before R03 so that the runner recreated them. This is CI's start state.
- **Diagnostic logging.** `log_statement = 'ddl'` was set with `ALTER SYSTEM` and a reload for the R03 window, then reset (`show log_statement` = `none`). It records statements and changes no behaviour.
- **Evidence flags.** Reporting flags only: `--log-junit` and the Vitest `junit` reporter.
- **LUAT-D03.** The canary database `servana` (`luat_d03_canary`) held count 1 with aggregate md5 `2644ec4d…` (note md5 `1a93b59c…`) before and after R03. The wrong password is rejected; the right one connects as `servana` to `servana_test` (PostgreSQL 16.14, 127.0.0.1:5432). There is no SQLite and no fallback.

## 5. Acceptance deltas (all other rows keep their 30 November audit state)

| ID | State after recovery | Basis |
|---|---|---|
| SEC-AC-02 | VERIFIED_HANDOFF | Red artifact unchanged. The final-bytes green is now inside R03 (all 21 cases pass). |
| SEC-AC-05 | **PARTIAL** (unchanged) | The supersede and editor-as-maker paths are still unresolved. §6 B1–B3. |
| SEC-AC-07 | VERIFIED_HANDOFF | The full backend suite is now green on final bytes. |
| SEC-AC-09 | **FAILED** | Backend gate PASS, but exact Vitest FAILED and `npm audit --audit-level=high` FAILED (R-3, R-5). |
| SEC-AC-11 | NOT_EXECUTED | Codex publication. Blocked by SEC-AC-09. |
| SRV-REC-05 / -08 | **PARTIAL** (unchanged) | Narrow guard only. Wider financial controls are undecided. |
| SRV-REC-06 | VERIFIED_HANDOFF | Real PG16 with isolated worker DBs and an intact canary. Full parallel backend green. |
| SRV-REC-10 | **FAILED** | Local default-parallel Vitest failed. |
| SRV-REC-11 | **FAILED** | Pint, Larastan, Pest and Composer pass. Vitest and the npm critical finding fail. |
| SRV-REC-12 | PASSED_AUDIT_ONLY | Commands traced in recovery-test-matrix.json. No Git write, GitHub call, hook or Daybreak path. |
| SRV-REC-13 | VERIFIED_HANDOFF | R-1 to R-6 recorded with all twelve fields. Citation corrected. History preserved. |

The full SEC-AC-01…11 and SRV-REC-01…20 matrix with these deltas is in `recovery-test-matrix.json`.

## 6. Owner actions and decisions still outstanding

**Prerequisites for the mandatory local gates:**

- **A1 — exact Vitest on adequate compute.** Run the unchanged `npm run test` once on a host that can execute it, using the frozen candidate files listed in the recovery handoff. A host has to be found, because this laptop cannot provide one: Docker already has every logical CPU. A suitable host is a Linux machine or VM with at least 4 physical cores and at least 8 GiB of free memory, on a lock-derived `npm ci` (Node 20.20.2, npm 10.8.2), running nothing else heavy. That is GitHub's `ubuntu-latest` shape; the 155-file serial pass took 371 s here. The other path is a written owner ruling on an equivalent environment under the governing gate. This prompt gives no such ruling, and hosted CI is not a substitute.
- **A2 — dependency remediation for `cross-spawn` (GHSA-ghv9-86vm-4v8m).** A separately authorized dependency package moves the dev chain to `cross-spawn >= 7.1.0`, normally on `main` first so that SEC-P00-01 can be reconciled onto it. Both `main` and this candidate fail the required Frontend audit step until then.

**Financial-control decisions, unchanged from the audit:**

- **B1 — supersede workflow.** Recommended: the successor becomes a proposal that a distinct checker must approve; current terms stay effective until an atomic, gap-free handover; no retroactive changes.
- **B2 — draft editing.** Recommended: restrict material edits to the creator (the smallest change), or track the last material editor and bar that person from approving. Either way, it must be decided whether the original creator remains barred.
- **B3 — release sequencing.** Ship the proven direct-approval guard as a narrow security improvement only if the owner treats B1/B2 as separately scoped obligations. Otherwise expand scope or authorize a successor package. SEC-P00-01 must not be declared `verified_complete` while an applicable control is unresolved.
- **B4 — historical exposure.** Optionally, a separately authorized read-only review. No historical writes.

**Optional hardening (not blocking this candidate):**

- **A4 — `TenantBackfillMigrationTest` lock headroom.** A separately authorized test or CI change would address R-6, for example isolating that test or raising the CI service's `max_locks_per_transaction` with evidence.

No written owner decision on B1–B4 was found at entry. Neither the source documents nor the worktree records contain one.

## 7. Lifecycle (Governance I §8.1)

| Fact | State |
|---|---|
| Implemented locally | yes (unstaged) |
| Local gates | backend PASS; frontend Vitest FAILED; npm audit FAILED |
| Independent Codex audit | complete for the 30 November candidate. This recovery adds a citation-only code diff and new records, so Codex need only authenticate this record and the handoff, not run another full audit. |
| Staged / committed / pushed / PR / hosted CI / merged | no / no / no / no / no / no |
| Register status | `in_progress` |
| Production | none |

## 8. Continuation: dependency remediation and the native Windows frontend gate (later on 1 December 2026)

**Authority.** The owner's continuation instruction does three things:

- It authorizes a narrow `cross-spawn` remediation within SEC-P00-01 (no REM-DEP-005, no new branch).
- It authorizes native Windows as an alternative frontend verification environment, once its suitability and equivalence are established.
- It forbids repeating the unchanged failing Docker Vitest execution.

Owner decisions B1–B4 remain separate and untouched.

### 8.1 Dependency correction (R-5 resolved)

`package-lock.json` changed by a lockfile-only, solver-produced update of the single entry `node_modules/cross-spawn`
from 7.0.6 to 7.1.2: 3 lines; SHA-256 `7e4038b3…` → `b7b6ffc0…`. Version 7.1.0 was rejected, because it is still
vulnerable to the maintainer advisory GHSA-w3gc-668g-rf8f (high) and carries a regression. The full record, with
advisory evidence, paths, engines and solver behaviour, is
[`dependency-remediation-cross-spawn.md`](dependency-remediation-cross-spawn.md). `npm audit --audit-level=high`:
0 findings, exit 0.

### 8.2 Why native Windows is suitable, and how it is equivalent (R-3 resolved)

| Requirement | Evidence |
|---|---|
| Pinned toolchain | Node **v20.20.2** from the official `node-v20.20.2-win-x64.zip` (30,283,903 B). Its SHA-256 `dc3700fd…` matched `SHASUMS256.txt`, and `gpgv` reported a good signature from a Node.js release key (`CC68F5A3…5B0A215F`) over the active-keys keyring. npm **10.8.2** is bundled. The host's own Node 24.15.0 was not used. |
| Repository-faithful candidate | A local `git clone` of the branch at `1fa90eb`, keeping `.git` and `.github`, with its `origin` remote removed so it cannot push. It sits on the C: SSHD, because F: is a USB external HDD. The 31 worktree changed paths were copied in. **All 5,441 tracked files are byte-equal to the worktree**, and its status path set equals the worktree's. `.gitattributes` (`* text=auto eol=lf`) keeps LF bytes. |
| Clean lock-derived install | `npm ci --cache <isolated scratch cache>` exited 0 in 203 s, adding 314 packages; the Linux run added 321, the difference being platform-specific optional bindings. `cross-spawn@7.1.2` and the Rolldown `binding-win32-x64-msvc` load. `npm audit signatures`: 313 verified registry signatures and 102 attestations. |
| Capacity, measured before the full suite | Intel i7-6500U, 2 cores / 4 logical (`os.availableParallelism()` = 4, so Vitest's default pool is the same as on CI's 4-vCPU runner). CPU 5–24% busy across five 2-second samples. 1.14 GiB physical RAM free plus a 13.6 GiB pagefile. C: has 69.5 GB free. No other Node process ran. Docker's VM stayed up (owned by other projects, untouched), and no PHP job, install or scan ran concurrently. |
| Unchanged test contract | The exact `npm run test` (`vitest run`), with only reporter flags added for evidence. Test files, `vite.config.ts` and `vitest.setup.ts`, default file parallelism and workers, the 5 s timeout, retries and assertions are all unchanged. |
| Output equivalence with Linux | 14 of 16 comparable step logs are **byte-identical** to the 30 November Linux-container logs (lint differs only in absolute file paths and screen inventory only in timings), for example typecheck `c77af020…`, api-contract `b1d2cc13…`, content-check `832fcde0…`, assets-check `6374bd33…`, nav-check `84b0b7ce…`, UI-17 budget `ab7ee71f…`. Lint reports the same 3 pre-existing warnings and 0 errors. The production build is **byte-identical: 707/707 files**, manifest `7b5bb79f…`, index `4ec79113…`. |

### 8.3 Frontend gate results (W03–W20, sequential CI Frontend job order, all on final bytes)

| Step | Result |
|---|---|
| `npm run lint` | exit 0 (0 errors, 3 pre-existing warnings), 94 s |
| `npm run typecheck` | exit 0, 116 s |
| `npm run api:contract:check` | exit 0 |
| `npx vitest run src/screens/screenInventory.spec.ts` | exit 0 |
| account hosts, design tokens, `content:check`, `assets:check` | exit 0 each |
| UI-05 negative controls, UI-06 check, `nav:check`, nav negative controls, UI-17 edge security | exit 0 each |
| **`npm run test`** | **exit 0: 155/155 files, 1,474/1,474 tests, 0 failed, 0 skipped, 269 s** (transform 52 s, import 280 s, tests 103 s) |
| `npm run build` | exit 0, 77 s, output byte-identical to the Linux build |
| UI-17 bundle budget / UI-17 negative controls | exit 0 / exit 0 (18/18 controls) |
| `npm audit --audit-level=high` | exit 0, 0 findings |

The candidate's `git status` after all steps equals the 31 intended paths, so no generator or negative control left a
change behind. Raw logs, rc files, the JUnit report (`W16-vitest.junit.xml`, `4f34bd86…`, 1,474 cases) and SPA hash
lists are in `…/sec-p00-01-evidence/recovery-2026-12-01/` (`W*`, `D*`), and every file is listed with SHA-256 and size
in `recovery-2026-12-01.sha256size`. The compact summary is `evidence/windows-frontend-summary.txt`.

### 8.4 Backend evidence: assessed, not re-run

There is no PHP, test, script, CSV or PHP-config change since R03, R04 and R08/R09. The only new executable input is
`package-lock.json`, and no PHP test reads it; `RuntimeParityTest` and `UiIconSourceGuardTest` read `package.json`,
which is unchanged. The backend job's SPA artifact from `npm ci && npm run build` is byte-identical (§8.2). R01 Pint,
R03 full parallel Pest, R04 Larastan, R06 Composer and the red, race and focused evidence therefore remain valid. The
documentary guards were re-run after the final document edits (see the refreshed handoff).

### 8.5 Acceptance after the continuation

| ID | State | Basis |
|---|---|---|
| SEC-AC-09 | **PASSED** | Every mandatory local gate is green on the final bytes: backend R01/R03/R04/R06/R08/R09, frontend W03–W20 including the exact Vitest run, both audits, and gitleaks. |
| SRV-REC-10 | **PASSED** | Lint, types, contracts, Vitest and the build pass locally. Phase Playwright stays a hosted job. |
| SRV-REC-11 | **PASSED** | Pint, Larastan, Pest, Vitest, Composer and npm audits, and changed-path gitleaks are all clean. |
| SEC-AC-05 / SRV-REC-05 / SRV-REC-08 | **PARTIAL** (unchanged) | B1 supersede, B2 editor-as-maker, B3 sequencing and B4 historical review are owner decisions. Complete financial maker/checker enforcement is not claimed. |
| SEC-AC-11 | NOT_EXECUTED | Codex: staging, commit, push, PR, hosted CI and merge. |

All other rows keep the values in §5 and `recovery-test-matrix.json`.
