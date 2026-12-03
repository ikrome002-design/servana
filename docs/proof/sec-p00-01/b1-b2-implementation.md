# SEC-P00-01 — B1/B2 implementation (owner amendment 1 December 2026)

Continuation of SEC-P00-01 on `security/sec-p00-01-platform-fee-maker-checker`, measured from the
published narrow head `c3f8debf3880515f934799ef372bb4924dc5f947` (tree `2147db2c…`, sole parent
`1fa90ebd…`, PR #72 open, auto-merge off). Exact unstaged, uncommitted handoff for the Codex independent
audit. Not `verified_complete`, not merged; B3 holds merge; B4 is a production-acceptance obligation.

Authority: owner amendment `Servana_SEC-P00-01_Final_Owner_Decisions_and_Codex_Scope_Amendment.md`
§5.1 (B1) and §5.2 (B2), SHA-256 `12765249…` as supplied in the execution prompt (the file itself was not
found at the checked local locations; the prompt embeds the binding clauses verbatim and was used as the
source), Plan §2.1 rule 7, §9 rules 4/16, §13.10, §19.3/§19.5, §§51–52, Phase 20E, ADR-005/007/017.
Carriers authenticated by SHA-256 before use: `closeout-receipt.md` `ce9ca56a…`,
`claude-continuation.md` `20c4becd…`, `b4-read-only-review.md` `dbf4f320…`, `command-event-audit.md`
`7dbcc793…` (all match the prompt). `responses++.txt` was not found at the checked locations; the
closeout receipt (newer) was used.

## 1. Entry baseline (SRV-REC-01/02)

| Check | Observed |
|---|---|
| Worktree / common dir | `…/Servana worktrees/sec-p00-01`, common dir `…/Servana/.git` |
| HEAD / tree / parent | `c3f8debf…` / `2147db2c…` / `1fa90ebd…` (match the receipt) |
| Status / index / upstream | clean, empty index, `origin/security/sec-p00-01-platform-fee-maker-checker` 0/0 |
| Git environment | only `GIT_EDITOR=true`; no `core.hooksPath`; origin `ikrome002-design/servana` |
| Owner P00 checkout, main checkout, Wallet | not written (read-only inspection only; no Wallet operation) |

## 2. Findings (Bug Fix Protocol, CLAUDE.md §4)

Each reproduction is in `tests/Feature/Billing/PlatformFeeConfigurationSuccessorWorkflowTest.php`, group
`sec-p00-01-b1b2-red`, and was run unchanged against an isolated container checkout of `c3f8debf` (tree
`2147db2c`, approval action `ccff632b…`, only the new test file added, SHA-256 `fecfdda9…`): **7 of 7
failed with assertion failures** (not fixture errors), and pass on the candidate. Raw: `red-b1b2.txt`
`3c2f2255…`, JUnit `2e02cc18…` (external evidence folder, §8).

### F-1 — supersede is a maker-approved, immediately effective replacement (B1)
- **Observed / evidence:** a maker's `POST …/supersede` returned the successor already `active`/`scheduled`
  with `approved_by = maker`, and the predecessor `superseded` in the same request. Red: predecessor row
  changed (`Failed asserting that two arrays are identical`, line 168).
- **Affected:** `SupersedePlatformFeeConfiguration::handle` (wrote `approved_by`/`approved_at` = maker,
  forced `active → superseded` on the predecessor).
- **Root cause / why:** the Phase 20E action modelled supersede as one atomic maker operation; no
  checker step existed, so B1 item 1 and the §19.3 MC rule were bypassed for every replacement.
- **Fix:** supersede now creates only a `draft` (`created_by` = authenticated actor, `version` 1,
  `predecessor_id`), validates scope/start, refuses a predecessor that already has an approved successor,
  and leaves the predecessor untouched. Audit `configuration_created` (`origin=successor_proposal`).
- **Files:** `app/Domain/Billing/Actions/SupersedePlatformFeeConfiguration.php`.
- **Tests:** "B1 red: a maker supersede request creates only an unapproved draft…", "B1: the proposal records
  the authenticated maker…", "B1: a proposal has no effect on resolution, invoices, ledger…", predecessor-state
  and scope/date datasets, competing proposals.
- **Remaining risk:** none known in scope; the same immediate-supersede pattern exists in
  `SupersedePreferredPersonnelFeeRule` (Phase 20A preferred-personnel fees) — outside SEC-P00-01, reported
  in §9, not changed.

### F-2 — any administrator could rewrite another maker's draft (B2)
- **Observed / evidence:** B's `PATCH` of A's draft returned 200 (red: `Expected 403 but received 200`, line 186).
- **Affected / root cause:** `UpdatePlatformFeeConfigurationDraft::handle` checked only `status = draft`.
- **Fix:** after the existing state check (422 precedence preserved): persisted `created_by` must equal the
  actor (`403 permission_denied`, the cross-cutting code); unversioned legacy drafts are frozen
  (`409 conflict`); a successor keeps its predecessor's scope/start rules; `version` + 1 on every edit;
  audit records `version_before`, `version`, `changed_fields`, before/after. `created_by`,
  `predecessor_id`, `status` and approval fields are never written.
- **Tests:** "B2 red: another administrator cannot rewrite…", "B2: a checker or another administrator cannot
  materially edit… by HTTP or by the action", "B2: an edit cannot change identity, lineage, scope…".

### F-3 — approval was not bound to the reviewed terms (B1 item 3, B2)
- **Observed / evidence:** C reviewed 250 bps, A changed it to 900 bps, C's approval applied 900 bps
  (red: `Expected 409 but received 200`, line 199).
- **Root cause:** no version identifier existed; approval acted on whatever the row held.
- **Fix:** `version` column (+1 per edit; distinguishes same-clock edits and change-then-revert);
  `ApprovePlatformFeeConfigurationRequest` requires `expected_version` (`integer:strict`, ≥ 1); the action
  compares it with the row-locked version after the maker check and before any mutation (`409 conflict`).
- **Tests:** stale review, same-clock/change-then-revert, missing/malformed datasets (8 cases), idempotent
  retry of a stale approval, race `edit_vs_approve`.

### F-4 — future successor opened a resolution gap (B1 items 2 and 5)
- **Observed / evidence:** after an approved future successor the predecessor was already `superseded`
  and today's resolution returned nothing (red: line 212, predecessor status not `active`).
- **Root cause:** predecessor superseded at proposal time; resolver read only stored `active` rows.
- **Fix:** see F-6 (window-bound handover).

### F-5 — late approval activated a past effective date (B1 item 5)
- **Observed / evidence:** a distinct checker approved a draft dated yesterday → `active` (red: `Expected 422
  but received 200`, line 231).
- **Fix:** approval refuses `effective_from` before today's Africa/Nairobi date (`422 validation_failed`);
  no retrospective activation. Proposals also refuse a past start.

### F-6 — an approved scheduled version never took effect (B1 item 5)
- **Observed / evidence:** no code path performed `scheduled → active`; the only route was re-approving
  the scheduled row (re-stamping approval attribution). Resolution of an approved scheduled first
  configuration on its date returned `null` (red: line 245).
- **Root cause:** the documented "activation boundary" transition had no executor, and the resolver
  ignored `scheduled`.
- **Fix (design §3):** approval bounds the predecessor's `effective_to` at the successor's start; the
  resolver selects the **approved** version whose window contains the date — stored `active`, or
  `scheduled` with a reviewed `version`. Exactly one version covers any date (EXCLUDE over active+scheduled),
  so the handover is exact without a scheduler. The stored `scheduled → active` / predecessor
  `active → superseded` bookkeeping (`PlatformFeeConfigurationHandover::applyDue`, audit
  `platform_fee.configuration_activated`, no actor) runs under the scope lock inside every
  approve/supersede/cancel of that scope and via the new, **unscheduled**
  `billing:apply-platform-fee-handovers`; late, repeated or absent runs change nothing financial.
  Approving an already approved scheduled row is now `422 invalid_state_transition` for everyone.

### F-7 — resolution used the UTC calendar date of a UTC instant
- **Observed / evidence:** finalization passes `CarbonImmutable::now()` (UTC); at 00:30 EAT on a boundary day
  the resolver used the previous UTC date (red: line 259). The state-machine spec says resolution uses the
  Africa/Nairobi date; approvals and handovers already did.
- **Fix:** the resolver converts the instant to its Africa/Nairobi business date. Without this, the B1
  handover would leave a 00:00–03:00 EAT gap on every boundary day.
- **Remaining risk:** invoices finalized between 21:00 and 24:00 UTC on a boundary day now resolve the
  configuration of the Nairobi date (the documented contract) rather than the UTC date.

### F-8 — the SPA never sent `Idempotency-Key` on fee-configuration mutations
- **Observed / evidence:** `platformFeeConfigStore` posted create/approve/supersede/cancel without the header
  the routes require (`422 idempotency_key_required`), so the UI could not perform those actions.
- **Fix:** every mutation sends a fresh `randomUuid()` key (repository convention, `cashUpStore`); approval
  sends the reviewed record's `version`; a refusal is never retried automatically.

## 3. Design decisions

**State transitions** (arrow set unchanged; semantics per `docs/architecture/state-machines/platform-fee-configuration.md`):

| From → to | Action / trigger | Rule |
|---|---|---|
| none → draft | create; propose (supersede route) | `version` 1; proposal adds `predecessor_id`; no approval stamp |
| draft → draft | edit (creator only) | `version` + 1 |
| draft → scheduled / active | approve (distinct checker, exact version) | future start → scheduled; today → active (+ predecessor superseded) |
| scheduled → active | handover at the approved date | bookkeeping; resolution already exact |
| scheduled → cancelled | cancel before effect | restores predecessor window; due version is in force → 422 |
| active → superseded | its approved successor takes effect | never by the maker's request |

**Effective scope** = (`billing_mode`, `currency`), from the EXCLUDE constraint and the resolver.
**Version** = integer counter (not a timestamp or content hash, which fail same-clock and change-then-revert).
**Lock order** = scope advisory lock → due-handover recovery → target row → predecessor row; draft edits
take only their row lock. If a draft moved scope between the unlocked read and the row lock, approval fails
closed (`409`) instead of taking a second scope lock after a row lock (deadlock avoidance).
**Error precedence (approve)** = `422 invalid_state_transition` → `403 maker_is_checker` → `409 conflict`
(version/legacy) → `422 validation_failed` (late) → `409 conflict` (predecessor) → DB guards (`409 overlap`,
unique successor → `409 conflict`). No new public error code: `permission_denied` and `conflict` are the
existing cross-cutting codes (Plan §11.5, `App\Enums\ErrorCode`).
**Derived invariant** (not a new policy): a successor must start strictly after its predecessor's start
and no later than its end, because half-open windows cannot be empty (`effective_to > effective_from` CHECK).

## 4. Schema (migration `2026_12_01_000001`, forward-only expand)

Before: 19 columns, 14 constraints; 132 migrations. After: +3 nullable columns (`version` DEFAULT 1 set after
the ADD so existing rows stay NULL; `predecessor_id` self-FK RESTRICT; `predecessor_prior_effective_to`),
+4 CHECKs (version ≥ 1; versioned `approved_by <> created_by`; lineage only on versioned rows; not own
predecessor), +1 index, +1 partial UNIQUE (one approved successor per predecessor); 133 migrations.
- **Fresh:** every test run migrates fresh (RefreshDatabase).
- **Upgrade (populated):** the disposable race database held 41 pre-existing rows (17 historical same-actor
  approvals from the original unfixed baseline race). After `migrate`: 41 rows, 0 versioned, 0 lineage;
  original-column digest identical before/after (`42f01f60c2e66b164074a0972f1045f8`); the new CHECKs did not
  reject any historical row.
- **Rollback/forward:** the migration test runs `down()` → writes rows under the old schema (incl. a
  same-actor approval) → `up()` inside one PostgreSQL transaction and proves every pre-existing column is
  unchanged and new rows default to version 1. `down()` is for isolated environments only.
- **Legacy rows:** drafts frozen (no edit, no approval; cancel allowed); legacy scheduled never
  auto-activated (pre-B1 behaviour kept, B4 disposition); legacy active keeps resolving. No backfill, no
  re-attribution.

## 5. API, contract and UI

- `POST …/approve` body: `change_reason`, **`expected_version`** (required). Old clients without it get 422 —
  deliberately not supported (no weakening). Responses add `version` and `predecessor_id` (ULID); capability
  flags stay boolean and are now viewer-aware (`editable` = own versioned draft; `approvable` = another
  maker's versioned draft; `cancellable` = draft or scheduled not yet in force; `supersedable` = in force).
  No actor ids exposed.
- OpenAPI regenerated with `php artisan servana:openapi` (deterministic: two runs byte-identical; 360
  routes); `api.ts` with `npm run api:types`; `npm run api:contract:check` OK (309 paths, 360 operations).
  Delta: new `ApprovePlatformFeeConfigurationRequest` schema, two operation summaries, the two resource
  fields and the new audit action enum value.
- SPA (`PlatformFeeConfigSection.vue`, `platformFeeConfigStore.ts`): "Review and approve" opens the exact
  terms, effective window, reason, version and the configuration being replaced; "Approve version N" posts
  that version; a `409` shows a refresh notice, reloads, removes the approve button and requires a new
  review; maker and legacy explanations; "Propose replacement" locks billing mode/currency and requires an
  explicit start date. Existing `Sv*` components and tokens only.
- Permission matrix: only the derived `audit_event` cell of `platform.platform_fee.configure` changed (adds
  `platform_fee.configuration_activated`; enforced by `PermissionMatrixPlanMetadataParityTest`). No key,
  grant, role, scope or MFA/step-up change.

## 6. Concurrency and negative controls

`scripts/sec-p00-01-approval-race.php` (extended; independent PHP processes and PostgreSQL connections;
coordinator barrier = row `FOR UPDATE` or the scope advisory lock; release only after every worker is seen
waiting on a lock; spawn order alternated). Run on `secp0001_race` (PG 16.14):

| Scenario (5 rounds each) | Outcomes observed | Invariant |
|---|---|---|
| maker_vs_checker | checker approved 5; maker denied 5 (3 `maker_is_checker`, 2 invalid state after the checker) | creator never approves |
| maker_vs_two_checkers | one approval per run; others denied | exactly one approval audit |
| competing_successors | one successor approved per run (both sides won across rounds); loser `409 conflict` | predecessor bounded once; no gap/overlap |
| edit_vs_approve | edit won 3 → stale approval `409`; approve won 2 → edit `422 not_editable` | approved terms = reviewed v1 |
| cancel_vs_approve | cancel first 3 → approval refused; approve first 2 → then cancelled | never approved after cancel |
| handover_recovery | exactly one recovery applied; the other found nothing | one activation + one supersede audit; coverage unchanged |

Verdict PASS, 30/30, 0 violations (`race-b1b2.json` `021cf36b…`). Kept, not counted: run 0 executed the
stale harness bytes (`ArgumentCountError`; `INVALID-stale-harness-*`), run 1 had two harness expectation
errors corrected before run 2 (`run1-harness-expectation-*`, `c4d82f0f…`). A final run on the final bytes is
in §7.

Guard-removal negative controls (scratch copy of the candidate, one mutation at a time, restored after):
creator check removed → 2 B2 tests fail; version check removed → 4 fail; resolver back to active-only → 5
fail; version check removed under the race harness → `edit_vs_approve` violations in every edit-first round
(`neg-M2-race.json` `7ad30484…`).

## 7. Local gates (SEC-AC-09)

Every applicable mandatory gate ran on the final candidate inputs, sequentially (no two heavy jobs at
once). Backend: phase container `secp0001-php` (PHP 8.3.35, Composer 2.10.3, Laravel 12.71.0) on a
container-local worktree of `c3f8debf` plus the exact delta, CI step environment from workflow blob
`e84a71d4` (unchanged), `.env` = `.env.example` + generated key, PostgreSQL 16.14 (`secp0001-pg`, defaults:
`max_locks_per_transaction` 64, `max_connections` 100; wrong password rejected; dedicated `servana_test` and
fresh worker DBs; LUAT-D03 canary `1|266a6369…` identical before and after). Frontend: native Windows,
Node 20.20.2 / npm 10.8.2 (archive SHA-256 `dc3700fd…` matches the signed SHASUMS; re-extracted 1,961/1,961
files after the earlier extraction was found incomplete), clean lock-derived `npm ci` (exit 0, 0
vulnerabilities, lock identical to `c3f8debf`).

| Gate | Result |
|---|---|
| `composer validate --strict` | PASS (exit 0) |
| `composer pint -- --test` | PASS, 1,959 files |
| `composer stan` (Larastan L8) | PASS `[OK] No errors` on attempt 2 (1,514 s). Attempt 1 INCOMPLETE: "Child process timed out after 600 s" while the VM had 0 swap free and 5-min CPU pressure ~70%; kept. No timeout, worker or config change. |
| ClamAV readiness + EICAR (`--fail-on-skipped`) | PASS 3/3 against a real clamd (genuine `PONG`). The old `secp0001-clamav` could not start (stale containerd task dir); a new phase-labelled container from the same local image (`--pull never`) was used; the old one is untouched. |
| Meilisearch readiness | PASS |
| Traceability (`--fail-on-skipped`) | PASS 15/15 |
| Performance | PASS 25 + 1 classified skip (ApiLatencyBenchmark, as on CI) |
| UI-15 security block | PASS 233/233 |
| `php artisan test --parallel` (exact CI command and env) | **PASS 3,739 passed, 14 skipped, 0 failed, exit 0** (1,946 s, 4 processes; 3,753 = previous 3,701 + 52 new). Run 1 INVALID (environment): worker 1's database was recreated mid-run after checkpoint `sync` stalls of 631 s/332 s on a swap-exhausted VM (recorded risk R-2), giving 971 failures, all "relation does not exist"/empty-schema in that worker; kept with the PostgreSQL server log. Correction before the single re-attempt: the phase's own clamd (984 MiB of the 3.77 GiB VM) was stopped and fresh worker DBs created; worker OIDs then stayed constant for the whole run. |
| Skip accounting (14) | the same 11 classified before (FutureResourceIsolation ×4, ApiLatencyBenchmark, Ui05 staleness ×4, DesignTokenGeneration, Ui06 staleness — Node-dependent, covered by the frontend steps) + `ClamAvEicarIntegrationTest` ×3 (clamd stopped for the re-attempt; the same three passed against real clamd in the EICAR gate on identical bytes) |
| `composer audit` | PASS, no advisories |
| Race diagnostic (final bytes) | PASS 30/30, PostgreSQL 16.14 |
| ESLint | PASS, 0 errors (same 3 pre-existing warnings); re-run after the final E2E spec edit |
| `vue-tsc` | PASS |
| `api:contract:check` | PASS, 309 paths, 360 operations |
| Screen inventory, account hosts, design tokens, content, assets, UI-05 negative controls, UI-06 check, UI-17 edge security | PASS |
| `nav:check` / `nav:negative-controls` | First `nav:check` FAILED: the 12 UI-07 audit JSONs embed the permission-matrix SHA-256, which changed with the derived `audit_event` cell. Regenerated with `npm run nav:generate`; exactly 12 lines changed (the digest); `nav:check` and negative controls PASS. |
| `npm run test` (exact Vitest, default parallelism, 5 s timeout) | **PASS 155/155 files, 1,480/1,480 tests** (267 s; 1,474 + 6 new) |
| `npm run build` + UI-17 budget + negative controls | PASS; 707 SPA files, manifest `e2203c9e…`; this build was used for the backend run |
| `npm audit --audit-level=high` | PASS, 0 vulnerabilities |
| Playwright E2E (`tests/e2e/phase-20e.spec.ts` updated, incl. review/approve + axe light/dark) | **Not run locally**: installed Chromium is revision 1248, Playwright 1.62.0 needs 1234 (would require a download). Hosted CI job; pending. |
| Docker image build, full-history gitleaks action | hosted CI jobs; pending |

## 8. Evidence location

External, durable: `Servana worktrees/sec-p00-01-evidence/b1b2-2026-12-01/` (raw logs, JUnit, race JSON,
negative controls, gate rc files, hash index). Repository copies are limited to this record and the
machine-readable matrix/handoff.

## 9. Boundaries and residual risk

- **Out of scope, reported:** `SupersedePreferredPersonnelFeeRule` (Phase 20A) has the same maker-approved
  immediate supersede; it is a different artifact and needs its own authorization.
- **Operational:** approval requires two genuinely distinct eligible administrators (users-row identity;
  two accounts held by one person are not a workaround). `billing:apply-platform-fee-handovers` is not
  scheduled; scheduling it is an operational decision (financial truth does not depend on it).
- **B4:** historical approvals (including same-actor rows) are untouched and remain for the separately
  authorized read-only review. The review's event mapping gains `configuration_activated` (§10).
- **Not changed:** fee formula, rates, tiers, basis, rounding, currency handling, invoice/ledger/adjustment/
  dispute records, Wallet/R&E/Approval integrations, permissions, roles, routes, dependencies.

## 10. B4 mapping update (minimal)

For reviews of data written after this change: proposals are `configuration_created` with
`origin=successor_proposal` and `predecessor_configuration_id`; approvals carry `version` and the
predecessor window before/after; boundary handovers are `configuration_activated` (no actor) plus
`configuration_superseded` (no actor, `trigger=effective_boundary`); edits carry `changed_fields` with
before/after. Rows with `version` NULL predate the change and keep the original classification rules.
