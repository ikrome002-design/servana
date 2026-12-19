# Changelog

All notable changes to Servana by Citrus. Format loosely follows
[Keep a Changelog](https://keepachangelog.com/); phases now map to the active v4
roadmap (Plan §§79–80), which supersedes the old §27 roadmap.

## [Unreleased]

### P01 — public session and footer

- Resolve current Composer advisories through the constrained dependency admission update,
  including Laravel 12.77.0. The existing Composer requirements and pinned stack are retained.
- Check account-specific internal return paths at Magic Link and account-handoff issuance and
  consumption, confirm current eligible browser-session context, and keep the existing `/me`
  response private and non-cacheable. Preserve authorized destinations through the existing MFA
  challenge and enrollment flow.
- Use the existing auth store to select shared footer links according to confirmed session state,
  handle stale responses and operational failures, and preserve direct public legal/FAQ access.
  See [P01 proof](proof/p01-public-shell.md) for the locally verified core and outstanding
  protected release and visual gates.

### P00 — November roadmap adoption

- Adopt the scoped November roadmap (P00–P10i), the paired plans, the written replacement source
  decision, and the 34 planning rulings in [ADR-026](architecture/adr/0026-november-2026-change-set-adoption.md).
  [P00 proof](proof/p00-adoption.md) records the work map and release gates.

### SEC-P00-02 — preferred-personnel fee rule approval

PR #73 merged through ordinary protection at 07:36:45 UTC on 4 December 2026 as
`50dcd72064d6a389a5ad113193d465d32ae7485b`. The reviewed and accepted tree is
`9109dca3e37e989d17c1b0d70d37c93c1d287c16`. All five jobs passed on
[the final PR head](https://github.com/ikrome002-design/servana/actions/runs/47284271771). Canonical
main was synchronized. [Main CI](https://github.com/ikrome002-design/servana/actions/runs/47290620358)
is recorded separately from the merge. The historical production attribution and invoice snapshot
review remains a separate controlled requirement. See [SEC-P00-02 proof](proof/sec-p00-02.md).

- Local checks passed on 4 December 2026. A separate maker and checker review the exact persisted draft version. Scheduled
  replacements preserve the current fee until the approved Nairobi date. See [the remediation
  proof](proof/sec-p00-02.md) for the release evidence and retained Phase 20A items.

### SEC-P00-01 — platform-fee configuration maker/checker remediation (`security/sec-p00-01-platform-fee-maker-checker`) — in_progress; B1/B2 merge hold

- **Protected merge receipt (2026-12-03)** — PR #72 merged as `439185af54c6299d2630b48019bc36da224d4222`.
  Final PR run `47152437448` and post-merge main run `47165696073` each passed all five checks.
  Production historical review remains a separate requirement.

Base `1fa90eb…` (PR #71 merge). Owner-authorized security correction of existing Phase 20E work;
proof [`docs/proof/sec-p00-01.md`](proof/sec-p00-01.md).

- **Security** — `ApprovePlatformFeeConfiguration` refuses approval by the configuration's own creator
  with `403 maker_is_checker` (Plan §2.1 rule 7, §9 rules 4 and 16, §19.3 MC entry for
  `platform.platform_fee.configure`, §19.5; ADR-007). The check compares the trusted authenticated actor with the persisted, row-locked
  `created_by`, runs after the transition check (invalid states keep `422 invalid_state_transition`)
  and before any mutation, activation or audit. New `PlatformFeeException::makerIsChecker()`; the
  message names no other actor.
- **Tests** — `tests/Feature/Billing/PlatformFeeConfigurationMakerCheckerTest.php` (12 tests: 7 fail on
  the unchanged source, all pass after the fix); the existing lifecycle test in
  `PlatformFeeConfigurationApiTest.php` now approves as a distinct checker. Proof diagnostic
  `scripts/sec-p00-01-approval-race.php` races the creator against one or two checkers on real
  PostgreSQL row locks (before: 12 violations in 10 runs; after: 0).
- **Not changed** (narrow fix as published in `c3f8debf`; superseded for the approved B1/B2 scope below)
  — routes, permissions and grants, state machine, fee arithmetic, schema (no migration), OpenAPI and
  TypeScript contracts, UI, legal copy, existing configurations.
- **Owner decisions (2026-12-01)** — B1 requires distinct approval of a draft successor and B2 requires
  creator-only draft edits and version-bound review. Both controls await implementation and independent
  verification. B3 authorizes the narrow PR and holds its merge. B4 requires a separate historical review
  before production acceptance.
- **Local gates** — all pass except the exact parallel Pest and Vitest commands, which are not green on the
  contended local host (PostgreSQL lock-table exhaustion in unrelated tests; Vitest timeouts with the serial
  run green). Details in the proof §5. (Superseded 2026-12-01: hosted CI does not decide failed
  mandatory local gates.)
- **Local gate recovery (2026-12-01)** — root causes were test-environment faults, not application
  defects: stale populated per-worker databases made concurrent `migrate:fresh` drops exhaust the
  PostgreSQL lock table, and Laravel recreated an empty worker database mid-run. On fresh worker
  databases with unchanged PostgreSQL defaults the exact `php artisan test --parallel` passed (3,690
  passed, 11 skipped, 0 failed); Pint and Larastan L8 passed on final bytes. The exact `npm run test`
  still fails on the 2-core local host (timeouts and worker-start timeouts only), and a new critical
  `cross-spawn` advisory fails `npm audit --audit-level=high` on the unchanged lockfile — both need
  owner action. Citation corrected to Plan §2.1 rule 7 and §9 rules 4 and 16 (comments and records only).
  Record: [`docs/proof/sec-p00-01/local-gate-recovery.md`](proof/sec-p00-01/local-gate-recovery.md).
- **Dependency security (2026-12-01, owner-authorized within SEC-P00-01)** — `package-lock.json` only:
  `cross-spawn` 7.0.6 → 7.1.2 (dev, via `eslint@10.15.0`), closing GHSA-ghv9-86vm-4v8m / CVE-2026-137199
  (critical) and the maintainer advisory GHSA-w3gc-668g-rf8f (high, which 7.1.0 does not fix). No `package.json`,
  override or toolchain change. `npm audit --audit-level=high` reports 0 findings. Record:
  [`dependency-remediation-cross-spawn.md`](proof/sec-p00-01/dependency-remediation-cross-spawn.md).
- **Frontend gate (2026-12-01)** — the exact `npm run test` passed on native Windows with verified Node 20.20.2 /
  npm 10.8.2 (155/155 files, 1,474/1,474 tests). The full CI Frontend sequence is green, and the SPA build is
  byte-identical to the Linux build. Evidence and release status are in the
  [Codex recovery addendum](proof/sec-p00-01/codex-recovery-addendum.md).
- **B1/B2 implementation (2026-12-01; narrow head published as PR #72 `c3f8debf`, merge held by B3)** —
  - *Successor proposal (B1):* `POST …/{configuration}/supersede` now creates only an unapproved `draft`
    linked to its predecessor (`predecessor_id`, `version` 1); the predecessor is untouched until the
    approved successor's start date. A proposal keeps the predecessor's billing mode and currency and
    starts today or later inside its window.
  - *Independent, exact approval (B1/B2):* approve requires `expected_version` (the reviewed version);
    a changed draft → `409 conflict`, a legacy (pre-migration) draft → `409 conflict`, a past start →
    `422 validation_failed`, a predecessor that is no longer current or already replaced → `409 conflict`.
    The creator stays refused (`403 maker_is_checker`). Approval bounds the predecessor's window at the
    successor's start; an immediate successor supersedes it in the same transaction.
  - *Creator-only editing (B2):* only the persisted creator edits a draft (`403 permission_denied`); each
    edit increments `version` and audits the changed fields before/after.
  - *Handover:* resolution selects the approved version whose window contains the Africa/Nairobi date
    (stored `active`, or a reviewed `scheduled` version), so the boundary is exact whether or not the new,
    unscheduled `billing:apply-platform-fee-handovers` bookkeeping has run (new audit event
    `platform_fee.configuration_activated`). A reviewed scheduled version already in force cannot be
    cancelled; cancelling an approved successor before effect restores the predecessor's window.
  - *Schema:* additive `2026_12_01_000001` (nullable `version`, `predecessor_id`,
    `predecessor_prior_effective_to`; DB CHECK that a versioned row cannot be self-approved; one approved
    successor per predecessor). Existing rows stay unversioned (legacy, fail closed); nothing is backfilled.
  - *Contract and UI:* approve request schema, `version`/`predecessor_id` on the resource, regenerated
    OpenAPI and `api.ts`; the Platform fees tab now opens a review of the exact terms before approval,
    refreshes and requires a new review after a `409`, and sends an `Idempotency-Key` on create, propose,
    approve and cancel. Draft edits and same-operation transport retries remain open.
  - *Not changed:* fee formula, rates, tiers, basis, rounding, currency handling, permissions, roles and
    routes. Proof: [`b1-b2-implementation.md`](proof/sec-p00-01/b1-b2-implementation.md).
- **Independent B1/B2 audit (2026-12-02)** — Found open replay, checker review, audit lineage and date-resolution requirements. PR #72 remains at the narrow head. See the [Codex B1/B2 audit](proof/sec-p00-01/codex-b1-b2-addendum.md).
- **F1–F4 continuation (2026-12-02)** — Bind replay and audit to the platform-fee mutation transaction,
  require checker review of persisted terms, preserve lifecycle audit evidence and keep the captured
  Nairobi business date stable across handover. The changes are local pending release verification.
  [Continuation proof](proof/sec-p00-01/f1-f4-verification.md).
- **Local verification (2026-12-03)** — All 1,483 Vitest cases passed with the owner-approved
  one-worker schedule and existing deadlines. Statement tests now use isolated temporary storage
  so synthetic generation exercises a real file write without contacting a provider. The
  hosted workflow retains its default execution and release protections.
  [Final local verification](proof/sec-p00-01/codex-f1-f4-final.md).
- **Laravel security (2026-12-03)** — Update the framework lock from 12.71.0 to
  12.74.0 for CVE-2026-142611 and CVE-2026-142612, found by the default hosted
  Composer audit. [Dependency remediation proof](proof/sec-p00-01/laravel-12-74-advisory.md).

### REM-DEP-004 — inherited Composer and npm advisory remediation (`security/rem-dep-004-composer-advisories`) — verified_complete; PR #71 merged as `1fa90eb`

Base `b3e7537…` (PR #70 merge). Owner-authorized dependency remediation (Composer 2026-11-29; scope
expanded to npm 2026-11-30, same ID and branch); proof [`docs/proof/rem-dep-004.md`](proof/rem-dep-004.md).
*Receipt (recorded by SEC-P00-01, 2026-11-30):* PR #71 merged through the ordinary protected path as
`1fa90ebd975eee5f32d80eeff99d099ce5862ca6` (tested head `b66181b`, tree `49ea32ef`); PR CI
`46393633226` and post-merge main CI `46401902833` five jobs success each; Codex closeout
[addendum](proof/rem-dep-004/codex-release-addendum.md).

- **Security** — `composer.lock` moves exactly the eight packages named by 16 advisories published
  after PR #70's CI: `laravel/framework` v12.69.3 → v12.71.0 (first fixed release on the 12 line),
  `symfony/filesystem` v7.4.11 → v7.4.25, `symfony/http-foundation` v7.4.21 → v7.4.25,
  `symfony/http-kernel` v7.4.13 → v7.4.25, `symfony/mailer` v7.4.12 → v7.4.24, `symfony/mime`
  v7.4.13 → v7.4.24, `symfony/routing` v7.4.13 → v7.4.24, `symfony/yaml` (dev) v7.4.21 → v7.4.25.
  No install/removal, no `composer.json` or `content-hash` change, no audit ignore. `composer audit`
  (locked and the exact CI command after a clean install on PHP 8.3) exits 0.
- **Tests** — `tests/Feature/Security/RemDep004AdvisoryRegressionTest.php`: fixed-version floors,
  Laravel 12 pin, forged forwarded headers cannot steer generated URLs (with a trusted-proxy positive
  control), HEAD meets the same authentication boundary as GET, MIME parameter-name injection refused.
- **Security (npm)** — `package-lock.json` resolves the 19 inherited npm findings (2 high, 17
  moderate; 12 distinct advisories, all published after PR #70): `follow-redirects` 1.16.0 → 1.16.3
  (runtime via axios), `vite` 8.1.5 → 8.1.7 (with `rolldown` 1.1.8), `vitest`/`@vitest/*` 4.1.11 →
  4.1.12, `eslint` 10.8.0 → 10.15.0, `typescript-eslint` 8.65.0 → 8.73.0, `minimatch` 10.2.5 →
  11.0.9, `glob` 10.5.0 → 14.0.7. `package.json` changes only `overrides`: the four existing
  minimatch overrides move ^10.2.5 → ^11.0.1 and one scoped `js-beautify > glob ^14.0.2` is added;
  no dependency range, Node/npm pin or CI step changes. `npm audit` reports 0 vulnerabilities at every
  severity after a clean `npm ci` on Node 20 / npm 10.8.2.
- **Not changed** — application code, routes, schema (132 migrations), permissions, money, OpenAPI,
  generated artifacts, CI, legal copy, owner assets.

### LOCAL-UAT-001 — complete-application local browser readiness (`phase-local-browser-uat-001`) — local_complete; product-owner UAT pending

Base `c7e963c8…` (PR #69 merge). Makes the whole implemented application usable in an ordinary Windows
browser on the eight `http://*.servana.test:8080` hosts against the real nginx → Laravel → PostgreSQL /
Redis / queue / Mailpit stack, and fixes the defects that only a real browser on that stack could expose.
Not production, not owner approval. Proof: [`docs/proof/local-uat-001.md`](proof/local-uat-001.md);
runbook: [`docs/runbooks/local-browser-uat.md`](runbooks/local-browser-uat.md).

- **LUAT-D01 (C1, owner decision "Narrow FO endpoint")** — five Front Office screens (walk-in, appointment
  create/detail, queue entry, queue transfer) read the Branch Manager catalogue (`GET /services`,
  `/services/{service}/eligibility`, `service.view`) and were refused with 403 in real use. New read-only
  `GET /api/v1/front-office/service-options?purpose=` and
  `GET /api/v1/front-office/services/{service}/personnel-options?purpose=`, each `purpose` mapped
  server-side to the EXISTING key of its one workflow (`queue.create`, `appointment.create`,
  `appointment.assign`, `appointment.transfer`, `queue.assign`, `queue.transfer`); picker fields only;
  active services, active employed personnel with active eligibility, acting branch only. **No permission
  key added; `service.view` unchanged.** OpenAPI 307/358 → 309/360 (regenerated); 12 API tests + 3 client
  tests + 5 live browser flows.
- **LUAT-D02** — `?active=true` (the OpenAPI-declared query-boolean serialisation the SPA sends) was 422 on
  the branch queue, Front Office queue/sessions and Personnel work-queue lists, so those screens showed no
  data. `NormalizesQueryBooleans` maps the literal `true`/`false` before validation on the five affected
  list requests; any other value is still refused. 6 tests.
- **LUAT-D03** — a non-parallel `php artisan test` in the app container used the developer database
  (`DB_DATABASE=servana`) and `RefreshDatabase` dropped every local table. `tests/bootstrap.php` now
  redirects such runs to `<name>_test` (created when missing) and never falls back; parallel and CI
  unchanged. Proven with a dev-database canary.
- **LUAT-D04** — after sign-in, five accounts landed on legacy in-app "role landing" routes (`/platform`,
  `/merchant`, `/branch`, `/hr`, `/finance`) instead of the authenticated home `/dashboard` (UI/UX plan
  §4.1, `default_authenticated_route`). `ROLE_ENTRY` now points every account at its `*.dashboard` route.
- **LUAT-D05** — `crypto.randomUUID()` exists only in secure contexts, so on plain-HTTP local hosts every
  toast crashed after a successful save and every Idempotency-Key-protected financial action failed before
  sending. `utils/uuid.ts` (`randomUuid()`, `getRandomValues` fallback) replaces 28 calls in 16 stores.
- **Local tooling** — `scripts/dev/servana-hosts.ps1` (reviewed, idempotent hosts mapping; BOM/CRLF/
  unrelated-line preservation; conflict refusal; fixture self-test 21/21), `scripts/dev/servana-local.ps1`
  (preflight/hosts/start/status/restart/stop/logs/migrate/seed/build/watch/uat),
  `LocalUatDatasetSeeder` (two synthetic merchants, three branches, eight-account identities; local-only,
  idempotent), `playwright.local-uat.config.ts` + `tests/e2e-local-uat/` (real-stack acceptance, native
  Windows resolver).
- **Existing mocked specs** updated only for the two approved contract changes: `appointments.spec.ts`,
  `queue.spec.ts` and `support/releaseAudit.ts` stub the new Front Office selection reads (LUAT-D01);
  `auth-magic-link.spec.ts` and `Verify.spec.ts` expect `/dashboard` (LUAT-D04). No assertion weakened,
  no baseline regenerated.
- **Recorded, not changed (owner/UI scope):** LUAT-F01 `/register` form still renders when typed directly on
  non-Merchant-Administrator hosts (no landing link; backend binds the link to the Merchant Administrator
  host); LUAT-F03 `/auth/check-email?email=` carries the address in the URL; LUAT-F04 a pre-UI-17 nginx
  container log still holds one long-expired sign-in URL. Super Administrator billing settings answer 404
  until first saved — intended fresh-install behaviour, not a defect.

### COR-UI08-UI12-VIS-001 — corrective reference-grade visual redesign of UI-08 … UI-12 (`design/ui08-ui12-reference-grade-redesign`) — local_complete; PR #69 release verification; product-owner visual acceptance pending

- Codex release verification (2026-10-14): PR #69 pending protected merge; six references, 36 comparisons and 510 frame hashes verified. COR-REL-002 corrects three date separators to explicit "to" after the hosted icon-source guard failed; original failure retained, guard 17/17 after correction, no rule/test weakening. COR-REL-003 fixes populated mobile compensation values clipped by a 15rem label column; all widths and both themes now have a text-fit regression. Focused browser checks 5/5. Owner aesthetic approval remains pending.

Base `562ffbbb…` (UI-17 PR #68 merge). The product owner rejected the look of the five oldest
authenticated experiences; all **82 live pages** (17 / 15 / 15 / 15 / 20) are recomposed and the
**24 gated pages stay inert**. Presentation only: no route, API (307 / 358), permission
(169 / 134 / 35), store contract, finance arithmetic, migration or legal copy changed; contract
160 = 132 + 28 unchanged. Front Office, Personnel, Audit, public, legal, FAQ and auth are unchanged.

- **Scoped experience**: `design-system/experience.ts` + `AppShell` mark `<html data-sv-experience="refined">`
  for the five accounts only; all refinements key off it (`styles/refined-experience.css`), so the other
  three accounts render byte-identically (scope guard in the new visual spec).
- **Tokens**: warm `linen` canvas and `night` dark canvas, refined semantic colours, panel/field/shell
  radii, panel/float shadows; ten new generator-checked contrast requirements.
- **Shell**: floating sidebar panel with a filled active pill; Super Administrator Deep Earth header
  capsule with pill groups; editorial page header; translucent footer; refined states, badges, tables,
  buttons, dialogs (blurred scrim, layered sheet) and toasts; reduced-motion parity.
- **Composition kit**: `sv-r-*` layout/record/ledger/timeline/feature classes in `@layer components` and
  `SvPanel`, `SvKpiCard`, `SvFeaturePanel`.
- **Pages**: every live page recomposed around its contract (command centres, rule workspaces, ledgers,
  lifecycle boards, verdict desk, case files, statements, contract clauses, timelines, identity cards,
  stepped forms) — see `docs/frontend/audits/cor-ui08-ui12-vis-001/page-redesign-acceptance.json`.
- **Fixes found in review**: null export row count no longer shown as `0` (COR-DEF-001); Nairobi-formatted
  dates on liability adjustments and preferred-fee rules (COR-DEF-002); commission rule described in
  words via a shared `describeCommissionRule` (COR-DEF-003); cash-up variance wrap (COR-DEF-004).
- **Fixes found by the full suite** (COR-DEF-008…014): no checker vocabulary for a viewer on payment
  detail; original "Prices & entitlements" selector label kept; transform-only motion (no mid-fade or
  theme-transition contrast dips); calendar tiles keep table semantics and every `dl` holds only
  `dt`/`dd`; Branch financial records stay `<article>`; multi-column compositions and the account grid
  answer to a `sv-main` content container (1025px with sidebar, 200% zoom) and the desktop top bar may
  wrap; compact padding on the platform access roster.
- **Tests**: new `tests/e2e/cor-ui08-ui12-visual-regression.spec.ts` (13 archetypes, 6 dense dark/mobile
  frames, decision-dialog overlay, eight-account experience scope, negative control) with win32 + linux
  baselines; populated synthetic overlay `tests/e2e/support/corPopulated.ts`; evidence writer
  `tests/e2e/cor-ui08-ui12-capture.spec.ts`; 38 UI-16 frames of the five accounts re-baselined per
  platform (no other account's frame moved); UI-16 negative control repointed to `.sv-r-feature`
  (COR-DEF-005).

### Phase UI-17 — Performance, security, production deployment and closeout (`phase-ui-17-performance-security-production-closeout`) — local_complete; GitHub code release pending; production blocked_external

Base `1e8bd5f7…` (UI-16 PR #67). **Nothing is deployed**: `servana.ke` is a lame delegation (0 of 8 hosts
resolve) and no deployment pipeline exists; live production acceptance is deferred to Phase 25 with a
runbook, a release-receipt schema and a rehearsed mechanism. No route, API, permission, policy,
migration, page count, content or legal text changed.

- **Edge security** (`docker/nginx/default.conf`): strict CSP pinned to the SHA-256 of the one inline
  theme script; Permissions-Policy; HSTS only over HTTPS, staged at `max-age=0`; the access log no
  longer records query strings or referers, so Magic Link and handoff tokens are no longer logged
  (UI17-SEC-001); the edge no longer appends a weaker Referrer-Policy over the handoff's
  `no-referrer` (UI17-SEC-002).
- **Application browser security**: strict same-origin CORS (`config/cors.php`, UI17-SEC-003); session
  cookies Secure by default in production (UI17-SEC-004); the production image pins
  `APP_DEBUG=false` / `SESSION_SECURE_COOKIE=true`, so a missing `.env` no longer exposes stack traces
  (UI17-SEC-005).
- **Performance**: gzip for static assets, including behind an HTTP/1.0 proxy (UI17-PERF-001/006);
  metric-compatible `Inter Fallback`/`Manrope Fallback` faces in the font tokens, and Tailwind font
  utilities read the tokens (UI17-PERF-002); the shell preloads the entry's imports, this account's
  landing chunks and the two hero fonts from the real manifest (UI17-PERF-003); one `/api/v1/me` per
  load (UI17-PERF-004); fonts are never inlined as `data:` (UI17-SEC-007). Landing CLS 0.174 → 0.0016;
  LCP p75 (lab) desktop 1.68–1.88 → 0.98–1.24 s, Fast 4G 2.48–6.77 → 2.01–2.21 s; slow 4G
  4.70–5.14 → 2.99–3.17 s (routed, UI17-PERF-005).
- **Gates**: reviewed compressed budgets (`config/frontend-performance-budget.json`) with a bundle
  analyser, an edge-policy contract and 18 negative controls in CI's Frontend job; an eight-host
  edge smoke, an access-log credential check and a throwaway PostgreSQL in CI's Docker job; a UI-17
  production-origin browser spec.
- **Cleanup**: the unrouted legacy Personnel `Earnings.vue` is removed (UI14-RES-001).

### REM-DEP-003 — dependency security remediation (verified_complete; PR #64 merged)

Final head `cddb878227932cf71f5210726c7223a2c2d1f08b`; exact-head CI `37863919256` all five jobs success; normal squash `43b623c0e484c0ead76cca8c9d02ad41694c700e`; reviewed/merge trees equal. Subsequent paragraphs preserve pre-merge implementation and failed-run history.

Fresh audits independently reproduce 13 high / 4 moderate npm entries and five
Composer advisories, then pass with zero findings after compatible security
updates. Laravel 12.69.3, CommonMark 2.10.3 and Flysystem 3.36.0 retain PHP 8.3
compatibility; sharp's exact pin becomes 0.35.5. Vue, Axios, Vitest and affected
transitives use patched versions within existing major constraints.

The product-owner's conditional Tailwind 4 exception is required by the latest
Tailwind 3.4.19 chain's unpatched braces 3.0.3. The migration uses the supported
PostCSS plugin, the existing token configuration and class-based dark preference.
Self-hosted font imports move to Vite's module pipeline after the first build
exposed unresolved package-relative font URLs. `rounded-pill` consumes the
existing radius token. Focus-variant compatibility preserves the previous transparent
outline despite v4's native utility change. Image determinism produces zero new
artifacts; all approved originals/derivatives remain unchanged. Local checks pass:
1,402 Vitest tests, 413 focused PHP passes (four unchanged historical placeholders),
17 cross-account browser cases, 25 shared-control cases and 224 real image requests.
Separate exact-head PR CI/normal merge remain pending; no application authority,
permission, financial or legal changes.
The original 242-path UI-14 handoff remains uncommitted in its separate worktree.
Evidence: [rem-dep-003.md](proof/rem-dep-003.md).

First PR CI retained: four jobs passed; 14 E2E cases failed. Three legacy success
badges now consume the existing AA semantic token pair, and the readability test
decodes CSS Color 4 instead of silently treating it as black. Thirty focused
browser checks pass with transparent/matching-text negative controls; replacement
exact-head five-job CI remains mandatory.

### Phase UI-16 — Responsive, accessibility, theme and visual regression (`phase-ui-16-responsive-accessibility-theme-visual-regression`) — verified_complete; PR #67 merged

Reconciled once on the UI-17 branch (2026-10-13): normal merge commit `1e8bd5f744a65329ced22c0275b728929aae5245` (parents `088a6cd7…`, final reviewed head `43526c48650ef9559cafe8d1df451b055c0eec2d`), equal tree `25780c74…`, exact-head CI `38288846434` five jobs success (E2E 2,107 passed), governance comment `6130701107`, 0 reviews/approvals. The 122 baselines are agent-accepted, not product-owner approved. The paragraphs below are the pre-merge record, unchanged.

Release-wide responsive, accessibility, theme and visual-regression acceptance, plus the mandatory
visual remediation of the 82 older UI-08 … UI-12 pages to the UI-13/14/15 bar. The 160-page contract
is unchanged (132 implemented / 28 disabled_by_gate); no route, API, permission, policy, migration,
financial rule or authentication change.

- **Convergence:** `SvPageHeader` renders the tonal title band with the account's tone; raised
  `SvDataTable`/`SvFilterBar` surfaces; icon navigation with distinct inert gated entries
  (`GatedNavigationEntry`); sticky sidebar; platform strip on its own row; recomposed Get Started
  checklist; `PlatformRuleWorkspace` for effective-dated rule pages; five primitives registered.
  24 older pages redesigned and 58 converged (mean 18.9 → 28.4 / 30); 50 newer pages preserved.
- **Defects:** 76 `sm:`/`xl:` utilities that compiled to nothing; a footer taller than its reserve at
  360 px; a multi-root state-boundary slot; dead colour utilities; raw status tokens; browser-local
  timestamps; a literal `entry.hint`; a missing `SvDialog` import; fixture drift — each with a guard.
- **Proof:** 307/307 responsive/axe/theme cases over all 160 rows; 106 candidate baselines
  (win32 + linux) with a negative control; a new production-origin browser gate (16/16 on the built
  images, closes `UI01-PROV-003`, wired into CI); backend 3,055 passed / 14 skipped; Vitest 1,467;
  whole-product Playwright 2,078 passed / 4 stale expectations corrected and re-run green.
- Predecessor evidence rewritten by the browser runs was restored file by file; all 17 frozen
  aggregates match. Evidence: [ui-16.md](proof/ui-16.md).

Codex verification additions: authentication now renders the shared account-context footer with
reserved space, and offers merchant self-registration only where the canonical host registry allows
it. Additional light/dark legal/form/state-family/mobile-record comparisons close the §21.7 coverage
gap. CI preserves successful browser/JUnit evidence and has a bounded 120-minute E2E allowance.
Hosted Linux review and all final-head jobs remain pending; see the Codex proof/addendum.

Linux review subsequently accepted eight deterministic hosted frames (initial/retry hashes equal),
bringing active baselines to 122 while retaining the original 106 unchanged. Three strictly failing
missing-expectation runs and two artifact-capture fixes are preserved in proof. Final full-suite CI,
governance and normal merge remain pending at this source checkpoint.

Full-suite adjudication found two retry-only quality failures despite green jobs. Active navigation
now switches its paired theme colours without an inaccessible interpolated midpoint; a frame-sampled
contrast regression includes a negative control. UI08's geometry assertion waits for fonts/layout
while preserving zero overflow tolerance. Nine focused repetitions passed; baseline images are
unchanged and a new final-head full CI run remains mandatory.

### Phase UI-15 — Audit experience (`phase-ui-15-audit-experience`) — verified_complete; PR #66 merged

Reconciled once on the UI-16 branch (2026-10-12): normal squash `088a6cd764534ac5a4e44d1ce8c1e72cebfd480b`
merged `2026-10-11T18:23:30Z`; final head `0ae694b8…`, equal head/merge tree `73bd2171…`; exact-head CI
`38160619788` all five jobs success; governance comment `6112205584`; 0 reviews / 0 approvals (not
independent approval); source branch absent. The paragraphs below preserve the pre-merge record.

Implements the 15-page Audit account on `audit.servana.ke` (UI/UX plan Phase UI-15, Appendix A §12):
**14 implemented / 1 disabled_by_gate (Notifications, Phase 21N behind External Gate W) / 0 planned /
0 removed**. The global 160-page contract now holds no planned page.

- **Routes:** host-relative canonical tree (`/dashboard`, `/get-started`, `/audit`, `/audit/:eventUlid`,
  `/audit/flags`, five `/audit/*` views, `/audit/integrity`, `/exports`, `/exports/history`, `/account`)
  with supporting flag and export records; the Phase 19 `/audit/events|flagged|exports` paths redirect
  on the same host with filters and ids preserved; the non-contract `/audit` landing is retired.
- **Narrow read seams (no permission, no migration):** server-decided review lenses
  (`AuditReviewView`: operational, access, privacy_preferred), `flagged` and `correlation_id` filters,
  a review-status summary kept apart from immutable severity, and `GET /audit-integrity` — a bounded,
  read-only segment verification of the caller's merchant chain with the canonical hasher; `verified`
  only from genesis, `partial` otherwise, out-of-branch breaks unnamed. OpenAPI 306/357 → 307/358;
  permissions 169/134/35 unchanged.
- **Experience:** risk command centre, URL-held investigation filters, time-led evidence cards,
  structured before/after diff, triage queue with review age, inline masked-export workspace with a
  masking preview and server-count estimate, export history, truthful integrity page, Profile-style
  account with export/masking level; separate severity and review vocabularies; light and dark.
- **Shared fixes:** `SvBreadcrumbs` links meet 44px; seven curated icons; Audit hero in Get Started.
- **Defects:** 14 recorded and closed locally (`docs/frontend/audits/ui-15/defect-closure.json`);
  UI15-SEC-OBS-001 subsequently authorized for Codex export-domain repair; UI15-INT-RES-001 remains deferred.
- **Gates:** API 13/13; full PostgreSQL 3,025 passed / 14 environment-or-placeholder skips / 0 failed
  (after one traceability wording fix); Pint, Larastan L8, Composer validate/audit clean; Vitest
  1,449/1,449; focused UI-15 Playwright 50/50; whole-product 1,721/1,721 with predecessor evidence
  restored exactly; production PHP `81d42ff0…` + Nginx `b7930e97…`, `audit.servana.ke` host proof 48/48;
  npm audit 0; gitleaks 0. Details in `docs/proof/ui-15.md`.

Claude Code made no commit, push or PR; Codex Prompt 2 owns the GitHub lifecycle.

### Phase UI-14 — Personnel experience (`phase-ui-14-personnel-experience`) — verified complete

Reconciled live exactly once on the UI-15 branch (2026-10-11): PR #65 merged by normal squash
`20c27dcac7d0663d93a566d8a3ff42aa566171d7` (parent `43b623c0…`), final reviewed head
`92603fa612ffc94e790de2575c7df203defa2f49`, equal reviewed/merge tree `93ec8269…`, exact-head CI
`38089104875` Backend/Frontend/Docker/Security/E2E all success, governance comment `6102827769`,
blank decision with 0 reviews and 0 approvals (not independent approval), source branch absent.
All 31 UI-14 closures are promoted to `verified_complete`. The entry below is the original
pre-merge record and is preserved as authored.

Current Codex release checkpoint (2026-10-10): REM-DEP-003 PR #64 is verified merged as `43b623c0e484c0ead76cca8c9d02ad41694c700e`, exact-head CI `37863919256` all five jobs success. The complete PostgreSQL result is **3,578 passed / five exact authorized skips / zero failed / 52,419 assertions**; six collector negative controls reject. Accepted Vitest 1,426, Personnel browser 73, Tailwind compatibility 17 and whole-product Playwright 1,653 remain attributable to the frozen source; 69 captures and 535 predecessor hashes are preserved. The identical Tailwind key removal has ordered-config and **652-file byte parity**, including the actual new Nginx image. Current PHP and Nginx production builds pass; PostgreSQL 16.14 connects, all 132 migrations pass, `nginx -t` passes and **43/43 staff.servana.ke checks** pass. Exact owned proof resources were removed; development services and volumes were untouched. Final documentation/security/contract/scope checks precede the first implementation commit. UI14 PR CI/governance/merge are still pending; UI15/UI16/UI17/Phase25 and Gate-W-dependent phases were not started.

Final recovery gates (2026-10-11 Africa/Nairobi): fresh npm audit zero at every severity; current production locked Composer audit zero advisories/abandoned and strict validation exit 0; current nav/UI14/UI06/OpenAPI/token/content/asset/source-inventory checks pass; gitleaks tracked/diff/untracked scans zero findings; complete 373-path authorized scope passes; git diff --check and git fsck --full exit 0. Changed-document PostgreSQL consumers: **111 passed / 8,756 assertions / zero failures, errors or skips**; complete JUnit hash `1a62eab44519e456964ecf115792ef7be33b8f3cd5cb31b2b2e1e38bb0ad1503`. Exact owned test resources returned to stopped. Local mandatory gates are green; implementation commit, clean REM ancestry integration and the full UI14 GitHub lifecycle remain to be executed. No independent approval or future phase is claimed.

The following tables retain the historical pre-remediation handoff; current acceptance is the checkpoint above.

#### Historical pre-remediation implementation

Built on verified UI-13 squash `14cfadcb512d867d2aebefe0fa628fdee3563e02`. Exact 20-page contract:
**19 implemented / 1 disabled_by_gate (Notifications — Phase 21N / External Gate W) / 0 planned /
0 removed**; global contract still 160. Working tree intentionally uncommitted; release is delegated
to Codex and is currently blocked only by dependency advisories published after UI-13's CI
(UI14-DEP-001 npm, UI14-DEP-002 composer).

#### Added — Personnel workday companion on `staff.servana.ke`

- Canonical host-relative Personnel tree (`/dashboard`, `/work/*`, `/clients`, `/messages*`,
  `/earnings*`, `/availability`, `/account`) with same-account `/personnel/*` redirects.
- Seven read-only own-scope GETs under `/api/v1/personnel/me/` (workspace, service history,
  preferred requests, served clients, commissions, salary, availability). OpenAPI **299/350 →
  306/357**. No migration, permission (169/134/35 unchanged), policy namespace, mutation or financial
  rule. Served-client views are audited (`personnel.served_clients.viewed`, export false).
- Shared primitives `SvTonalPageHeader`, `SvStatTile`, `SvLeadRecord` and `SvMaskedIdentity`
  extend the UI-13 language; every live page scores **27–30/30** on the 15-criterion rubric.
- Dashboard with a connected workday flow and a dominant next-service surface; agenda-grouped
  appointments; relationship-style served clients with deliberate masking; a composer with server
  preview, the exact branch billing notice, structured confirmation and sent-status handoff;
  statement-style earnings with model-specific Commission/Salary; Profile-style account header.

#### Fixed

- Earnings overview no longer adds salary/commission/adjustment amounts in the browser (UI14-FIN-001).
- `rounded-pill` mapped to its token, so shared badges render with the intended radius (UI14-DS-001).
- Dead `sm:`/`xl:` utilities removed from Personnel pages (UI14-CSS-001).
- Stale OpenAPI projection regenerated; UI-01/UI-07 registers updated for the retired
  `personnel-landing` identity, the delivered dashboard and the Personnel notifications gate.

#### Unchanged boundaries

No contact export anywhere; availability stays HR-owned and read-only for Personnel; no Notifications
runtime; `REM-SMS-002`, `REM-EXP-001`, `REM-PERM-002`, `UI07-ENV-001` untouched; UI-15, UI-16,
UI-17, Phase 25, 20D-W, 21R-B and 21N not started. Details: [docs/proof/ui-14.md](proof/ui-14.md).

### Phase UI-13 — Front Office experience (`phase-ui-13-front-office-experience`) — verified complete

#### Reconciled — PR #63 lifecycle

Live Git/GitHub evidence was verified exactly once on the UI-14 branch. PR #63 merged by normal
squash as `14cfadcb512d867d2aebefe0fa628fdee3563e02` at `2026-08-20T13:36:11Z`; final reviewed head
`126756b3a91caa68c09412ff80889dfa9b9477b2` and the merge both have tree
`9d91b415c7ee12007f840faa4d88b82d5ac12be5`. Exact-head CI run `32371896795` passed Backend,
Frontend, Docker, Security and E2E. Governance comment `5356633232` records blank/NONE
`reviewDecision`, 0 submitted reviews, 0 approvals and no independent review. The feature branch is
absent locally and remotely. UI-13 and all 24 closures are promoted to `verified_complete`; the
pre-merge implementation record below remains preserved.

Started from verified UI-12 squash `6796d82b2db8866529352b47300d63bc6a29941d`.
The authority and readiness pass freezes the exact 19-page contract at **17 implemented /
2 disabled_by_gate / 0 planned / 0 removed**, with zero permission-matrix change. All six
product-owner design-reference images were inspected; their hierarchy, asymmetric composition,
grouped work surfaces and restrained depth guide composition while Servana tokens remain the
color authority.

#### Added — assigned-branch service-desk command centre

- Seventeen canonical host-relative pages and five supporting deep links replace the legacy
  `/front-office/*` tree. Operational Search now stays inside the role shell; navigation follows the
  exact eight-group account order at desktop, tablet and mobile.
- Three narrow read-only GETs provide a server-owned branch-today workspace, a safe same-day
  activity timeline and maker-safe payment/receipt lifecycle status. OpenAPI moves **296/347 →
  299 paths / 350 operations** without a migration, permission, financial calculation or mutation.
- A branded operational hero, workflow strips, status surfaces and refined clients, appointments,
  walk-ins, queue, sessions, invoices, payment and account pages replace the generic inherited
  presentation. All 17 live pages pass the mandatory visual rubric at **27–30/30** with settled,
  hashed light and dark captures.

#### Preserved — Front Office maker authority

Front Office remains assigned-branch operational maker only. Client duplicate protection, tenant/
branch scoped ULID binding, appointment and queue state machines, personnel eligibility, server-
derived invoice money, Idempotency-Key payment recording, Finance-only validation, maker/checker
separation and validation-before-original-receipt remain backend enforced. The permission catalogue
is unchanged. Finance validation/rejection/duplicate override/manual receipt issuance, HR/Branch/
Audit administration and Personnel contact export controls are absent.

Subscription Payment and Recovery has no route/component/network runtime while External Gate W and
20D-W are closed. Notifications remains equally inert behind Phase 21N. No provider, Wallet,
success, unread-count or preference state is fabricated.

#### Local-completion verification

Focused PostgreSQL suites pass **125 tests / 500 assertions** across UI-13, search, traceability and
the owning client/scheduling/payment/receipt workflows. Focused Vitest passes **61/61**; typecheck,
ESLint (0 errors; existing warnings only), deterministic generators/contracts and production build
pass. Focused UI-13 Playwright passes **59/59**, including 17 light and 17 dark pages, seven widths,
axe 0 serious/critical, 44px targets, 200%-equivalent footer reserve, keyboard and reduced motion.
Final Vitest passes **1,402/1,402 across 145 files** after precisely reconciling the authoritative
runtime screen inventory and bounding cold dynamic-import waits. The authoritative PostgreSQL run
completed **2,984 passed / 14 skipped / 4 deterministic current-consumer failures / 48,788
assertions**; all runtime coverage passed, UI13-017 corrected the four route/gate projections, and
the full invalidated consumer set passes **54/54 with 6,746 assertions** without invalidating the
runtime suite.

The final whole-product Playwright run passes **1,526/1,526 in 52.6m** with no failure, flake or skip.
UI13-018…022 preserve the broad-run compatibility/fixture/audit/role-entry/evidence-writer RCAs;
bounded Windows evidence-write retry passed a 27/27 stress before the authoritative run. All 419
frozen predecessor files across ten aggregate groups match exactly; UI-06/UI-07 current projections
were regenerated and UI-13 evidence retained.

Final production PHP `bb9c9653…` (**926,592,572 bytes**) and Nginx `46a8642…`
(**317,705,869 bytes**) pass Nginx syntax and **51/51** isolated no-volume
`office.servana.ke` checks. Both named containers and the network were removed. Composer/npm audits
report zero vulnerabilities, gitleaks reports no leaks across 78 commits, Git integrity is clean,
and all 24 UI-13 closures reached `local_complete` before the merge and are now
`verified_complete`. UI13-023 records the initial standalone Nginx
syntax command's missing-upstream orchestration error and the unchanged image's successful
production-network rerun; UI13-024 records the safely removed, stale zero-byte Git index lock that
blocked the first staging command without staging any file. The pre-merge record intentionally claims no PR,
CI, governance or merge fact; the UI-14 reconciliation above now records those observed facts.

### Phase UI-12 — Finance experience (`phase-ui-12-finance-experience`) — verified complete

Started from verified UI-11 squash `dc74e28a8288fc24045ceadc9e4d7de474a7ad2f`. Startup
reconciliation proved clean synchronized `main`, PR #61's final five-job exact-head run, truthful
solo-maintainer governance, equal reviewed/merge trees and source-branch cleanup. The exact
24-page Finance contract was classified against shipped APIs, permissions, branch scope,
MFA/step-up, maker/checker, period locks, External Gate W and Phase 21N before activation.

All six product-owner design-reference images were readable and inspected. Their hierarchy,
asymmetric dashboard composition, compact financial tables, grouped records, progressive
disclosure and restrained depth guide composition only; Servana Brand Identity tokens remain the
color authority. Foreign branding, payment-card/provider controls, password auth, unsupported
charts, dark-only surfaces and fabricated Wallet/report/notification state are explicitly rejected.

#### Added — Finance financial-control command centre

- Exact seven-group left navigation and 20 canonical host-relative routes: dashboard, Get Started,
  prioritized task inbox, payment validations/detail, duplicate review, invoices, payment records,
  partial/split payments, receipts, disputes, external refunds, cash-up, periods, payout checking,
  compensation liabilities, earnings queries, controlled exports, Finance audit and own security.
- A branch-scoped `FinanceWorkspaceReadModel` plus three narrow paginated GETs for workspace,
  duplicate-reference and partial/split presentation. OpenAPI moves **293 paths / 344 operations →
  296 / 347**. No financial mutation, calculation rule or new permission was introduced.
- A modern, colorful-but-controlled dashboard and task hierarchy using Servana orange, teal, green,
  warm cream/sand and risk colors through existing semantic tokens. Recorded, pending, validated,
  disputed, locked, approved and paid states are labelled in text and composition, never color alone.
- Independent request state for overview, duplicate and partial/split reads, including one deduplicated
  in-flight overview shared by the shell and page. No page-one client aggregation or unknown-as-zero.

#### Preserved — financial and security authority

The permission catalogue remains **169 total / 134 active / 35 planned**. Finance stays assigned-
branch scoped and checker-first: it cannot create invoices, edit HR compensation terms, move payout
funds or become maker/checker for the same transaction. Payment validation remains atomic; original
receipts follow validation; duplicate override remains masked, reasoned, idempotent and fresh-step-up
protected; refunds/cash-up/payouts retain separation of duties; locked periods fail closed. Export
create/download remain independent capabilities, masked and audited. APIs, policies, Form Requests,
MFA and server state remain the security boundary.

#### Gated and removed ownership

Subscription Billing and Subscription Payment Attempts remain owned by 20D-W after External Gate W;
Finance Reports and Notifications remain owned by Phase 21N. All four are visible and inert with no
route, component, request, provider/Wallet state, fake report or notification. The old non-contract
Finance platform-fee destination is retired with **no alias**; other account-owned platform-fee
surfaces remain intact. Final arithmetic: **20 implemented / 4 disabled_by_gate / 0 planned / 0
removed_by_authority = 24**.

#### Quality and evidence

Focused API **4 tests / 52 assertions**; Pint **1,908**; Larastan L8 **1,462 units / 0 errors**.
The final backend acceptance combines **2,984 passed / 14 skipped / 48,725 assertions** with the
focused 15-test/2,145-assertion closure of its sole UI-01 removal-registry consumer; earlier OpenAPI
projection failures are preserved and closed by deterministic regeneration. ESLint has 0 errors,
TypeScript passes, Vitest passes **1,390 tests / 141 files**, and the 1,299-module build passes.

Focused UI-12 Playwright passes **59/59**. The initial whole-product run preserved **1,453 passed /
8 failed**; two route-authorization defects and six superseded consumers were corrected precisely.
The authoritative rerun passes **1,461/1,461** with no flaky/skipped case. All 20 pages pass 360,
767, 768, 1024, 1025, 1280 and 1440px plus 200% equivalent; axe finds 0 serious/critical; light is
the default, dark persists, reduced motion and keyboard/focus behavior pass.

Exactly 45 browser-written predecessor files were restored inside the **250-file** frozen baseline,
whose hashes all match. Final Git scope review exposed 10 additional tracked predecessor proof files
and 112 exact run-suffixed additions outside that initial baseline; UI12-017 records the omission,
the 10 were restored individually from the verified base and the 112 removed individually. Current
UI-06/UI-07 projections were regenerated. Production PHP `ffa9d301…` and Nginx `2ea187e8…` pass
Nginx syntax and **46/46** isolated no-volume `finance.servana.ke` checks. Composer/npm audits,
commit/pre-commit gitleaks and Git object integrity are clean. Seventeen UI-12 closures are
`verified_complete`. PR #62 merged by normal squash `6796d82b…`; final reviewed head
`df541979…` passed exact-head five-job CI run `31764745586`, governance comment
`5288994536` records zero reviews/approvals, reviewed and merge trees are equal, and source
branches are absent. The preserved initial-failure history remains unchanged.

### Phase UI-11 — Human Resource experience (`phase-ui-11-human-resource-experience`) — verified complete

Started from verified UI-10 squash `d7988dca90ad8694dee4c0b066f2581155fcb40a`. The exact
19-page Human Resource contract has readiness A2/B6/C5/D2/E4/F0 and a target disposition of
**15 implemented / 4 `disabled_by_gate` / 0 planned / 0 removed_by_authority = 19**. UI-11 will
reuse shipped branch-scoped staff, invitation, lifecycle, eligibility, availability, compensation
and payout-preparation authority; a narrow presentation-only dashboard/audit read seam may expose
completed facts but cannot create a business transition. Edit Staff Profile and Role/Branch
Assignment remain inert because their canonical server mutation authority is inactive/absent; HR
Reports and Notifications remain owned by Phase 21N after Gate W. Permission baseline remains
**169 total / 134 active / 35 planned**. Gate W stays closed; UI-12 and Phase 25 are excluded.

UI-11 now provides the exact five-group Human Resource shell and 15 live host-relative pages for
dashboard, Get Started, staff/invitations/detail/lifecycle, eligibility, availability, compensation
list/detail/setup/history, payout preparation, masked HR audit activity and own-account security.
Three narrow same-branch presentation GETs move OpenAPI from 341 to **344 operations** without a new
mutation or permission. Edit Profile, Role/Branch Assignment, Reports and Notifications remain
visible and inert with no route/component/network runtime; Gate W and Phase 21N remain closed.

Final local gates: PostgreSQL **2,981 passed / 14 skipped / 49,015 assertions**; Vitest
**1,379/1,379**; Playwright affected **115/115** and whole product **1,393/1,393**; all 15 pages
axe serious/critical zero and seven responsive widths overflow-free. Production PHP `660ec8b0…`
and Nginx `9bb1ca75…` passed Nginx syntax and **40/40** isolated no-volume HR-host checks. Frozen
historical evidence was restored byte-for-byte. This pre-commit entry claims neither PR CI nor merge.

PR #61 retained local-completion commit `55adab7070…` and corrected only the stale current UI-06
route projection at final reviewed head `38bb9014df…`. Replacement exact-head run `31728277786`
passed Backend, Frontend, Docker, Security and E2E. Governance comment `5284811253` records zero
submitted reviews, zero approvals and blank/`NONE` review decision; no independent approval is
claimed. The PR merged normally as squash `dc74e28a82…` at `2026-08-13T18:30:14Z`; reviewed and
merge trees equal `ce181099a3…`; local and remote source branches are absent. All eleven UI-11
closures are `verified_complete`.

### Phase UI-10 — Branch experience (`phase-ui-10-branch-experience`) — verified complete

Started from verified UI-09 squash `84b7f803ea06124772eb87252552bb54e2a41416`. All **18** Branch
contract entries are accounted for: **15 implemented**, **3 `disabled_by_gate`**, **0 planned** and
**0 removed**. The global contract remains 160 pages. Four narrow assigned-branch reads move
OpenAPI from **337 to 341 operations**; no permission was added or activated, preserving
**169 total / 134 active / 35 planned**.

#### Added — Branch control workspace

- Exact eight-group left navigation with persistent desktop sidebar, tablet rail, accessible mobile
  drawer, active branch identity and canonical host-relative routes.
- Truthful assigned-branch Dashboard and observed Get Started; Branch Profile, Operating Calendar
  and a state/blocker-dominant Branch Day workspace.
- Branch-owned service catalogue and cash-up submission; HR-controlled staff availability,
  queue/appointment operational visibility and invoice/payment/receipt financial visibility remain
  read-only where authority requires it.
- A masked assigned-branch audit timeline and Branch-specific own-account/security presentation.
- Four Form-Request/permission/tenant/branch-scoped API reads: Dashboard, invoices, payment records
  and audit events. They add no business transition and do not bypass existing domain policies.

#### Gated — no fabricated runtime

Branch Reports remains owned by Phase 21N; Subscription Payment and Recovery remains owned by
20D-W after External Gate W; Notifications remains owned by 21N after 20D-W. All three entries are
visible and inert with no route, component, fake record, provider request, report PDF or payment
success. Gate W remains closed.

#### Changed — deliberate visual/product-design refinement

Dashboard makes the operating pulse the dominant landmark; Branch Day prioritizes state and close
blockers; financial context is visibly read-only; Cash-Up separates server-derived expected values
from counted inputs. Creative review refined machine blocker labels, session experience labels and
viewport evidence without inventing a metric or raw design token. The shared short-viewport footer
fallback now protects the 200%-equivalent obstruction contract through 32rem.

#### Quality and lifecycle

Focused PostgreSQL: **4 tests / 57 assertions**. Final local gates: Pint **1,892**; Larastan level 8
**1,448 / 0 errors**; PostgreSQL parallel **2,976 passed / 14 skipped / 48,859 assertions**; ESLint
0 errors; TypeScript clean; Vitest **1,371/1,371**; production build **1,277 modules**. Focused
Playwright **52/52** in 145.6s and final whole-product Playwright **1,325/1,325** in 46.8m cover all
live/gated pages, 360/767/768/1024/1025/1280/1440 px, 200% equivalent, light/dark and axe
serious/critical 0. Frozen evidence was restored exactly while current projections remain current.
Production PHP `56c853a1…` and Nginx `fd348f4d…` passed Nginx syntax plus **38/38** isolated
canonical-host checks. Composer/npm/gitleaks/Git integrity gates are green. This pre-commit entry
does not claim PR CI or merge. UI-11 and Phase 25 were not started; Gate W remains closed.

Implementation commit `c73d1be…` opened non-draft PR #60. Initial exact-head run `31665290449`
passed Docker, Security and E2E; Frontend's UI-06 artifact check and Backend's only failed Pest test
both named the same stale `docs/frontend/audits/ui-06/public-route-matrix.json` (Backend otherwise
3,541 passed / 5 skipped / 51,545 assertions). UI10-CI-001 applies the established rule that this
file is a current router projection inside an otherwise historical UI-06 directory, regenerates
only that changed artifact and requires a replacement five-job exact-head run.

Replacement exact-head run `31667335687` passed Backend, Frontend, Docker, Security and E2E on
final head `e5f2a6fb…`. Governance comment `5276187980` records the truthful solo-maintainer
process; submitted reviews and approvals were both zero and the review decision was blank, so no
independent approval is claimed. PR #60 merged normally as squash `d7988dca…` at
`2026-08-13T05:04:49Z`; source and merge tree are equal at `0a75dedd…`; local and remote source
branches are absent. All eleven UI-10 closures are `verified_complete`.

### Phase UI-09 — Merchant Administrator experience — verified complete

Off verified `main` = `b435f4840649687bef3d54e61424d88047a10d4b` (the Phase UI-08 PR #58
squash merge). The authorized contract is exactly 23 Merchant Administrator pages; External Gate W
and Phase 21N stay closed. UI-10, backend Phase 25 and provider-owned runtime work are excluded.

All **23** contract entries are accounted for: **15 implemented**, **8 `disabled_by_gate`**, **0
planned**, **0 removed**. The global authenticated contract remains **160** pages. UI-09 adds no
permission key: the catalogue remains **169 total / 134 active / 35 planned**. The OpenAPI contract
is **337 operations**.

#### Added — Merchant Administrator ownership experience

- A modern owner-oriented left shell: persistent desktop sidebar, intentional tablet rail and
  focus-trapped mobile drawer, with canonical grouped navigation and truthful inert Gate-W entries.
- Real setup, owner dashboard and observed Get Started journey; Merchant Profile with the private
  logo pipeline; branch portfolio/detail and a narrow, tenant-safe staff lifecycle directory.
- Canonical subscription overview, plan, invoice directory/detail, compensation summary, payout and
  finance-reopen approvals, plus own-account identity, MFA, sessions and theme controls.
- Tenant/account/owner-role enforcement remains server-side. Foreign branch and invoice identifiers
  do not enumerate, Merchant Admin gains no HR operational scope, and no personnel contact export,
  provider operation, Wallet collection or fabricated report/metric was introduced.

#### Changed — deliberate visual/product-design refinement

The dashboard now uses brand and status accents with clearer ownership hierarchy; Get Started uses
a warm progress composition rather than dead struck-through rows; Branches reads as a purposeful
portfolio rather than sparse generic cards; Subscription gives the active plan and billing state
the dominant visual weight. All refinements remain truthful to server data and are polished in
light/dark at 360, 767, 768, 1024, 1025, 1280 and 1440 px plus 200% zoom.

#### Quality

Final local evidence: corrected PostgreSQL parallel suite **2,971 passed / 14 skipped / 48,712
assertions**; Pint **1,880 files clean**; Larastan level 8 **1,437 analyzed / 0 errors**; ESLint 0
errors, vue-tsc clean, Vitest **1,364**, production build green; focused UI-09 Playwright **65/65**
and whole-product Playwright **1,255/1,255** with no flaky/skipped case. Axe reported 0 serious and
0 critical findings, all responsive widths had zero horizontal overflow, and the final disposable
production-host proof passed **44/44** against the recorded PHP/Nginx images. Composer/npm high gates
and gitleaks are clean. Proof: `docs/proof/ui-09.md`; artifacts: `docs/frontend/audits/ui-09/`.

The branch's single local-completion commit is `0142d0a`; PR #59 was opened from that exact head.
Initial CI `31614642395` found one stale generated UI-06 route projection through both the Frontend
contract step and Backend's `Ui06GeneratedArtifactStalenessTest` (all other 3,537 Pest tests passed).
`UI09-CI-001` regenerates only that derived consumer from the canonical route module. Corrected-head
run `31617605102` then exposed two UI-06 test assertions that still treated `/setup` as the alias of
the retired onboarding route. `UI09-CI-002` aligns only that predecessor consumer with canonical
`merchant.setup` at `/setup` and its `/onboarding/first-time-setup` compatibility alias. Final
exact-head CI `31618625302` subsequently passed all five required jobs on final reviewed head
`59d10333340d66b2fc900783964ccbc4581ec9e4`. Governance comment `5269937398` truthfully records
zero reviews and no independent approval. GitHub squash-merged PR #59 as
`84b7f803ea06124772eb87252552bb54e2a41416` at `2026-08-12T17:06:03Z` without an admin bypass;
reviewed-head and merge trees both equal `3077b246089ca28dea3c9a372c0443c7111e956d`, and the source
branch was deleted locally and remotely. All fifteen UI-09 closures are `verified_complete`.

### Phase UI-08 — Super Administrator experience — verified complete

Off `main` = `16d544c58747a1d69ef390c2d4511c649315fde7` (the Phase UI-07 PR #57 merge commit).
Proof: `docs/proof/ui-08.md`. Artifacts: `docs/frontend/audits/ui-08/`, `docs/backend/audits/ui-08/`.
Plan authority: UI/UX plan §5.4 (the 22-page Super Administrator contract), §7, §9, §11–§13, §17–§19,
§21; ADR-016, ADR-017, ADR-018, ADR-021, ADR-024, ADR-025; Plan §9, §10.2, §10.3, §22, §24.1, §70,
§80.1, §80.2. Product-owner decision: `COR-UI08-001`.

PR [#58](https://github.com/ikrome002-design/servana/pull/58) merged as squash
`b435f4840649687bef3d54e61424d88047a10d4b` at `2026-08-10T15:55:21Z`. Final reviewed head
`2fdf878427f9a87b2e02055d1191e73621292669` and merge share tree
`60a1085a42c7bc3bec793fe6a15a62a350ca02c7`. Final CI run `31403883471` completed all five
required jobs successfully. Governance comment `5242660629` records the solo-maintainer process;
`reviewDecision` was blank and GitHub returned zero submitted reviews, which is **not** independent
approval. The source branch is deleted locally and remotely. All fourteen merged UI-08 closures are
now `verified_complete`.

#### Added — the Super Administrator account experience

All **22** contract entries are now accounted for: **17 implemented**, **5 `disabled_by_gate`**,
**0 planned**, **0 removed**. The global authenticated contract stays at **160** pages and the other
seven accounts are unchanged.

Seventeen canonical, host-relative destinations: `/dashboard`, `/get-started`, `/billing/settings`,
`/billing/plans`, `/billing/prices`, `/billing/promotions`, `/billing/free-periods`,
`/billing/preferred-personnel-fees`, `/billing/sms`, `/billing/subscriptions`,
`/merchants/registrations`, `/merchants`, `/merchants/:merchantUlid`, `/audit`, `/platform-access`,
`/platform/feature-flags` and `/account`.

- **Header primary navigation** across eight contract groups — the one account whose primary
  navigation lives in the header (ADR-018). No left rail on desktop at any width; a disclosure and
  link pattern rather than `role="menu"`, so link semantics and open-in-new-tab survive; the
  overflow split is declared in CSS, never measured in JavaScript.
- **Platform governance dashboard** over one server-side aggregate read. The browser computes no
  total — every other platform read is paginated, so a client-side aggregation over page one would
  misreport the platform on the very screen used to govern it.
- **Get Started** composing six already-shipped reads with `Promise.allSettled`, so one unreadable
  endpoint degrades only its own step.
- **Six Billing & Commercial pages** split out of two consolidated screens, composing the shipped
  Phase 20A/20C/20E sections rather than restating any money rule.
- **Three merchant governance pages.** The merchant record finally has an address:
  `/merchants/:merchantUlid` resolves from the URL, not from a row the user clicked first. Operational
  status and billing status are two separate, prominently labelled cards, and a governance action
  never touches billing.
- **Platform Audit** over the append-only platform chain, and **Account and Security** for the
  signed-in administrator's own identity, MFA, sessions and preferences.

#### Added — corrective backend (`COR-UI08-001`)

Four platform-governance domains the contract required and the repository did not have: SMS billing
settings, subscription operations (read-only), internal platform access, and feature flags — 33
operations, 8 new tables and 1 expand migration. Plus one separately itemised read,
`platform.dashboard.show`. OpenAPI **302 → 336**.

Exactly **two** permission keys were added, under the product-owner decision:
`platform.internal_access.view` and `platform.internal_access.manage` (catalogue **169** = 134 active
+ 35 planned).

#### Changed — the router is built per account host

`createAppRouter(accountKey)` replaces the module-level singleton, and `main.ts` resolves the
account context *before* the router exists. This is what made canonical routing possible at all:
`/audit`, `/dashboard`, `/account` and `/reports` are contract paths for more than one account, and
one router carrying all eight trees could not register both claimants. The host selects the
experience and nothing else — every route still re-checks the server.

Four same-account compatibility redirects preserve query and hash
(`/platform/get-started`, `/platform/billing-settings`, `/platform/promotions`,
`/platform/registration-monitoring`). There is deliberately **no** `/platform/dashboard` redirect —
UI-07 removed that route because it rendered a stub — and `/platform` remains the role landing.

#### Removed — two consolidated screens

`BillingSettings.vue` and `RegistrationMonitoring.vue`, with the retired route names
`platform.promotions` and `platform.registration-monitoring`, and their specs. Each had delivered several contract pages behind tabs, which is the defect UI-08
exists to correct; every page they carried now has its own route, component and inventory row.

#### Fixed

- **`UI08-NAV-003`** — the header's tail groups were classed `hidden xl:block`, but `tailwind.config`
  overrides `screens` to `md` and `lg` only, so `xl` compiled to nothing and three of the eight
  groups were reachable only through "More" at every width including 1440px. The unit test had
  passed because it asserted the class *string*; it now rejects any unconfigured breakpoint.
- **`UI08-RESP-001`** — Platform Audit, Internal Platform Access and Account and Security overflowed
  the 768px tablet floor. Their tables render from the desktop floor; tablet reads labelled cards.
- **`UI08-A11Y-001`** — a `<p>` beside `<dt>`/`<dd>` inside a `<dl>` on the dashboard (axe `serious`).
- **`UI08-NAV-002`** — `NavigationContext.openGates` was documented as controlling gate state and was
  never consulted. It was **removed**, not wired: a client-supplied "gate is open" would have turned
  a backend-less entry into a live-looking destination.
- **`UI08-AUDIT-001`** — fifteen corrective mutations were classified in neither `AUDITED` nor
  `EXEMPT`. Every one emits a typed event; the registry is exhaustive again.
- **`UI08-EXPORT-001`** — two platform subscription-invoice reads were unclassified in the Phase 23
  export-hardening matrix.
- **`UI08-E2E-001`** — the shared account-context stub called `appendChild` before `document.head`
  existed, so every authenticated spec had been emitting a page error nothing asserted against.
- **`UI08-API-001`**, **`UI08-API-002`**, **`UI08-NAV-001`** — recorded in `docs/proof/ui-08.md`.

#### Proof

Focused browser suite `tests/e2e/ui-08-super-administrator-experience.spec.ts`: 79 passed, 0 failed,
0 flaky, 0 skipped — every implemented page with real reads and a clean console, every gated path
non-live, eight header groups, 360–1440 plus 200% zoom, axe 0 serious / 0 critical in light and
dark, and the security negatives. 44 indexed screenshots with SHA-256, all synthetic data.

Production images built and probed on the canonical host `citrus.servana.ke`: 42 host-proof checks,
`nginx -t` green, and the `/audit` collision proven safe on both account hosts.

#### Not included

The five gated entries stay `disabled_by_gate` behind External Gate W — two directly (Phase 20D-W)
and three transitively (Phase 21R-B, Phase 21N). No Wallet-owned or Refer & Earn-owned runtime was
implemented in Servana, no merchant-operation control exists in the Super Administrator account, and
Gate W was not opened.

#### Predecessor

Phase UI-07 is reconciled to `verified_complete` (PR #57 merged as `16d544c5`), with
`UI07-GUARD-001`, `UI07-GUARD-002`, `UI07-ROUTE-001` and `UI07-NAV-001` promoted. `UI07-ENV-001`
remains an open test-determinism residual, honoured rather than worked around.


### Phase UI-07 — Navigation registry and screen contracts (`phase-ui-07-navigation-screen-contracts`) — local_complete pending PR CI/review/merge

Off `main` = `6b67ad2e1cc2c1031a89dc8d82902a025feac721` (the Phase UI-06 PR #56 merge commit).
Proof: `docs/proof/ui-07.md`. Artifacts: `docs/frontend/audits/ui-07/`.
Plan authority: UI/UX plan §6.1–§6.5, §7.1–§7.5, §9.4, §18, §19, §21, §25 (Phase UI-07);
ADR-016, ADR-017, ADR-018, ADR-020, ADR-025; Plan §9 rule 2, §10.2, §10.3, §80.2.

**No pull request was created.** UI-07 stops at a pushed branch by instruction.

#### Added — one canonical authority for the 160 authenticated pages

`docs/frontend/navigation/servana-user-account-navigation-map.yaml` is the single handwritten
statement of the authenticated page contract: **160** pages — Super Administrator 22, Merchant
Administrator 23, Branch 18, Human Resource 19, Finance 24, Front Office 19, Personnel 20,
Audit 15. The total is **summed from the entries**; a declared total that disagrees is rejected.

It cannot drift from the document it encodes: `Ui07NavigationContractTest` parses the binding human
map and compares account, label, route path and purpose for all 160 pages, and refuses any entry
the map does not contain.

Every other machine-readable representation is derived from it — the typed runtime registry, the
160 screen specifications and fourteen contract matrices — and CI fails when any of them is stale.
The route table those matrices describe is read by loading the real router modules through Vite's
SSR transform, never by parsing source text: UI-06 recorded how a regex-read contract produces an
artifact that looks right and describes something the code does not do.

`docs/frontend/screens/contract/{account}/{screen_key}.md` — 160 specifications, one per contract
page, each carrying all 44 sections §7.3 requires. A page that is not implemented says so, names
the owner phase that will implement it, and contains no bare `TBD`.

#### Added — deterministic runtime navigation

`navigationFilter.ts` filters one result that desktop, the tablet rail and the mobile drawer all
render, so the three cannot disagree. The order is fixed and asserted: account ownership,
removed-by-authority, implementation status, external gate, feature flag, forbidden account,
permissions, navigation visibility, parent pruning, stable order. `permission_all` requires every
key and `permission_any` requires one; when both are present both must pass, and missing permission
data fails closed. Navigation is discoverability — the backend remains the security boundary.

`navigationIcons.ts` resolves every contract icon through a curated Heroicons set with a **closed**
key set, so an unknown icon is a type error rather than a runtime miss, and tree-shaking survives.

#### Changed — navigation derives from the contract instead of restating it

`roleNavigation.ts` held eight hand-written arrays that were a second statement of metadata the
navigation map already owned. It now derives from the generated registry. `role-navigation.yaml`
remains as a readable fixture of what each account actually renders.

#### Fixed — seven authenticated account trees rendered for any account (`UI07-GUARD-001`)

UI-03 guarded `/platform` and deferred the rest to this phase. Until now `/merchant`, `/branch`,
`/hr`, `/finance`, `/front-office`, `/personnel` and `/audit` carried `requiresAuth` +
`requiresActiveMerchant` only — neither is account-aware — so an authenticated Personnel user
rendered the Finance shell. All eight trees plus the merchant setup route now carry the existing
account guard and declare `meta.accountKey`, so the requirement is readable from the router record
rather than hidden inside an anonymous guard closure. Allow and deny are proven for all eight in
unit and browser tests; a denial names neither the forbidden account nor the one the user holds.

#### Fixed — four planned pages exposed as live routes (`UI07-ROUTE-001`)

`platform.dashboard`, `front-office.dashboard`, `personnel.dashboard` and `audit.dashboard` all
rendered `DashboardStub.vue`, a six-line component reading *"Phase 4 stub — implementation in later
phases"*. Four contract pages therefore looked implemented while implementing nothing. The routes
and the dead components are removed; the contract reserves their identities as `planned`, owned by
UI-08, UI-13, UI-14 and UI-15.

#### Fixed — a primary navigation link bound to a parameterised route (`UI07-NAV-001`)

Three entries resolved to `/branch/:id`-shaped routes. A primary link is rendered from the route
name alone, so it threw `Missing required param` at mount. Those pages are `planned` until a
parameter-free route delivers them, and the generator now rejects the whole class.

#### Changed — the screen inventory speaks §7.2's vocabulary

18 rows carried `phase_11` — a phase marker used as a status. Each had a real route or rendered
boundary, a real component and UI-01/UI-04 browser proof, so all 18 became `implemented`. The five
`planned` rows were all blocked by External Gate W (two Phase 20D-W; three Phase 21N, which
Plan §80.1 sequences behind 20D-W) and now say so as `disabled_by_gate` naming the gate. Four
placeholder rows were removed. 122 rows, **0** legacy values, and a test that fails on any status
outside the closed set.

#### Recorded rather than hidden

`UI01-ROUTE-003` (73 implemented pages served at the account path prefix rather than the
host-relative contract path) and `UI01-NAV-001` (seven runtime routes each serving more than one
contract page) are now machine-checkable per page with a named owner, instead of an aggregate count
and a source comment. `UI01-ROUTE-005` is answered by a required `non_navigation_reason` on every
non-primary entry. `UI01-ROUTE-001` and `UI01-ROUTE-004` are closed.

#### Fixed — the account guard was coarser than screen ownership (`UI07-GUARD-002`)

Guarding `/branch` and `/hr` as whole trees used the account implied by the **path prefix**, and a
path prefix is not an account boundary. `docs/frontend/screens/inventory.json` records the branch
list, branch record and operating hours as **both** Merchant Administrator and Branch screens, and
branch **creation** as the Merchant Administrator's alone — Plan §13 gives that account "owns within
entitlement" and the Branch Manager "No". `StaffInvitations.vue` likewise offers Branch Manager /
Human Resource to a merchant admin and the operational roles to everyone else. The first pass
therefore denied the account that owns the capability, and the failing browser tests were right.

`requiresAccount` now takes the accounts that genuinely own a route. The tree root admits both
owners; the ten Branch-only and nine HR-only children re-assert their single owner. The served host
account must be one of the owners **and** the user must hold that same account, so host and held
account still have to agree — nothing was widened beyond real ownership.

#### Fixed — the shared E2E harness never served the host account context

Authenticated specs stubbed `/api/v1/me` but not the account context the Laravel shell embeds, so
extending the guard denied them all at once: **235 failures across 26 specs**. Central
`accountKeyForRole` / `stubAccountContextForRole` helpers — one role→account mapping instead of
twenty-six copies — took it to **15**, and fifteen individually classified corrections took it to
**0**. Four of the fifteen were the product defect above; two were intentional denial tests whose
denial now lands earlier, at the guard; the rest were specs handed the wrong account context. One
navigation label moved to the map's verbatim "Subscription Dashboard".

No test was deleted, no assertion loosened, and no cross-account route alias, wildcard account,
all-accounts test user or environment bypass was introduced.

#### Test counts

Full Playwright **1,054 passed / 0 failed / 0 flaky / 0 skipped**. The listed total moved from
1,066 to 1,054: exactly the four placeholder screens removed by `UI07-ROUTE-001`, swept three ways
each by the Phase 23 release audit. Their non-exposure is now proven by contract tests, a negative
control and a browser case rather than by rendering them.

#### Unchanged, deliberately

No API operation, permission key (the matrix stays at **167**), policy, migration, financial
behaviour, Magic Link, session-family or account-switching behaviour. No content, legal text or
asset. No account page was implemented — that is UI-08 … UI-15. No responsive, accessibility,
theme or visual-baseline review — that is UI-16. No performance or deployment work — UI-17 and
Phase 25. No Gate-W work.

#### Tests

`Ui07NavigationContractTest` (39 cases, 4,461 assertions) · `navigationFilter.spec.ts` (25) ·
`accountRouteGuard.spec.ts` extended to 47 · `roleNavigation.spec.ts` extended to 13 ·
`screenInventory.spec.ts` extended to 14 · `ui07-negative-controls.mjs` (24 controls, each
mutating a disposable copy, with control 0 proving the unmodified copy passes) ·
`tests/e2e/ui-07-navigation-screen-contracts.spec.ts` (42 browser cases across all eight shells).

### Phase UI-06 — Eight public landing pages (`phase-ui-06-public-landing-pages`) — **verified_complete**

**PR [#56](https://github.com/ikrome002-design/servana/pull/56) MERGED** as squash commit
`6b67ad2e1cc2c1031a89dc8d82902a025feac721` (single parent `e6664f2ec1c60e55fa27c0a40fa2685a6442932f`),
reviewed head `e7cac3bf39d8a905094768f281b9343de96a29d3` whose tree `a83361024c60bb83e2e961de454d6bdc4f99dc6c`
equals the merge tree, `mergedAt 2026-08-04T17:09:51Z`. Branch deleted local and remote.

Three preserved reviewed commits: `7877e7b` implementation, `71af50d` screenshot evidence,
`e7cac3b` CI dependency + E2E-budget correction. Run `30917088915` failed on two **external
dependency advisories** (a transitive dev-only `brace-expansion`; Guzzle, fixed in 7.15.2) and an
**E2E job cancelled at a stale 20-minute budget with no failing test**. Final CI `30924581598`:
five required checks SUCCESS. Governance comment `5182250114`; **0** submitted reviews,
`reviewDecision` blank — not independent approval. The `brace-expansion` 5.0.9 override,
`guzzlehttp/guzzle` 7.15.2 and E2E `timeout-minutes: 60` are preserved.

Five closures reconciled to `verified_complete`: `UI01-ASSET-004`, `UI01-LEGAL-001`,
`UI01-LEGAL-002`, `UI05-CONTENT-001`, `UI05-CONTENT-002`. Open residuals keep their owners:
`UI06-CTA-002` and `UI06-PRICE-001` (product owner), `UI06-AUDIT-002`, `UI06-AUDIT-003`,
`UI01-PROV-003/004/005`, `UI01-A11Y-001` and pending visual approval (UI-16/UI-17).

The original implementation record follows unchanged.

### Phase UI-06 — implementation record

Off `main` = `e6664f2ec1c60e55fa27c0a40fa2685a6442932f` (the Phase UI-05 PR #55 merge commit).
Proof: `docs/proof/ui-06.md`. Artifacts: `docs/frontend/audits/ui-06/`.
Plan authority: UI/UX plan §4.2, §6.5, §8.1–§8.8, §11, §12, §13, §17, §18, §19, §21, §22.1–§22.2,
§25 (Phase UI-06), §26, §28.2; ADR-016, ADR-017, ADR-021, ADR-024, ADR-025; the Brand Identity
**Buttons** sentence-case rule.

**No pull request was created.** UI-06 stops at a pushed branch by instruction.

#### Added — the eight public landing pages

`/` on every approved account host now serves that account's own landing page. Before this phase it
served a foundation-only entry card that said so in its own header: the finished pages were UI-06's,
and inventing them earlier would have been fabricating product claims.

Each page presents **all sixteen** semantic regions of §8.3, built from that account's compiled
content, its curated imagery, its own navigation vocabulary and calls to action resolved from the
account-host registry. One shared architecture — a layout, eight landing components, one page
component — and **eight typed composition modules**, loaded on demand through a static import table
so a visitor to one host downloads neither the modules nor the images of the other seven. §8.1
forbids "one generic content object with only the role title changed", and the distinctness is
asserted rather than asserted-in-a-comment: every account differs on title, description, eyebrow,
trust evidence, plan access, CTA contract, imagery, FAQ and legal hashes.

#### Added — a closed annotation vocabulary, so build instructions are never published

The approved landing documents are written for a human page-builder. They interleave reader-facing
copy with production annotations — `**CTA:** **GET STARTED**`, `**Navigation Links:** Features |
How It Works | …`, `**Best Hero Image Direction:** …`, `**Meta Title:** …` — and rendering a
compiled section verbatim would print those at a visitor.

Rewriting the sources is forbidden, so `content/landing/landingSection.ts` **classifies** lines
instead and changes not one word. Every `**Label:**` in the eight documents is classified exactly
once: an instruction (removed with its body, and reported), an editorial lead-in (the label goes,
every word it introduces stays), or content (both rendered). The vocabulary is scanned against the
real documents in CI, so a future source edit fails the build rather than publishing an instruction —
or silently swallowing a paragraph.

Two phrases that *mention* a call to action inside real copy are preserved, because removing them
would be editing approved text: Branch asks "What happens when I click GET STARTED?" in its FAQ, and
Human Resource's first step reads "Use GET STARTED to create a business account or log in". The
resulting wording mismatch on invitation hosts is recorded as `UI06-CTA-002` for the product owner.

#### Added — `/faq` on every account host (closes `UI01-LEGAL-001`)

The account's own compiled FAQ, in full, through UI-04's `SvFaq`. The account is host-derived: no
path segment, query parameter or stored value can reach a different one. All **1,264** compiled
items are reachable — including the 196 Merchant Administrator questions `UI05-FAQ-001` recovered —
with the source's own category dividers preserved as headings. `SvFixedFooter` now renders its FAQ
link, because the destination finally exists.

#### Changed — legal documents are host-derived, not path-derived (closes `UI01-LEGAL-002`)

Twenty-four canonical routes: `/legal/data-policy`, `/legal/privacy-policy` and
`/legal/terms-of-service` on each of the eight hosts. The account comes from the server-resolved
context and the document slug is one of three fixed values matched by the route itself, so neither
can be steered by a visitor.

The previous `/legal/:role/:doc` shape read the account from the URL. It survives as a compatibility
route only: the account's own documents redirect to the canonical path, and any other role fails
closed — it renders nothing, and it is deliberately **not** redirected, because sending a visitor to
another account's document would be a worse defect than the one being fixed. Every internal link was
migrated (`SvFixedFooter`, `RoleLandingScaffold`), so no destination in the application carries a
role in its path.

#### Added — the §4.2 public route contract, as aliases rather than second pages

`/login`, `/register`, `/setup`, `/auth/magic-link/request` and `/auth/magic-link/consume` are
**aliases** of the routes that already exist. One implementation means one thing to secure;
`router.resolve({ name })` is unchanged, so every UI-03 redirect, guard and test is unaffected; and
an alias preserves the query string exactly, which matters for the consume path — a redirect that
dropped `?token=` would break the Magic Link flow outright. The Magic Link security model is
untouched.

The catch-all now states that an address does not exist. It previously rendered the account entry
surface, which made every wrong path look like a working page.

#### Added — a CTA resolver that the security model, not the copy, decides

Six of the eight approved sources declare a call to action opening "login and create account". Their
account-host registry rows say `selfRegistration: false`. Publishing the copy's intention would put
open merchant registration on an invitation-only host.

So a CTA declares its *kind*, and `content/landing/ctaResolver.ts` checks that kind against the
registry and the live route table. A CTA that fails either check is **rejected and reported**, not
silently hidden — a CTA that quietly disappears is how a page ends up with no way in. Merchant
self-registration is exposed by exactly one account and linked by none of the other seven, asserted
per account in the browser. Every destination is a path on the current host.

Labels are rendered in sentence case ("Get started", "Log in") because the Brand Identity's
**Buttons** rule requires it — "Use sentence case. Good: Create invoice. Avoid: CREATE INVOICE."
The action and destination are unchanged.

#### Added — approved factual trust evidence instead of testimonials

**Binding product-owner decision.** No supplied customer testimonial quotation is approved for
production. Three accounts supply no testimonials section at all; four supply one carrying an
unverified attributed quotation or, for Personnel, three quotations the source itself marks as
placeholders to be replaced before launch.

All eight pages therefore carry a factual trust-evidence region: implemented capability, security
control, role boundary, operational workflow, policy commitment or account purpose — each naming the
repository source that backs it, and each asserted to exist. Human Resource's own region-11 source
is already a factual trust statement with no customer claim, so it is preserved and rendered
verbatim above its items.

The guarantee is structural, not editorial: `customerClaim` and `metricClaim` are typed as the
literal `false`, and the evidence vocabulary contains no category capable of carrying a customer
claim, so an unverified quotation cannot be expressed in the type at all. The region renders no
blockquote, no quotation mark and no attribution — a factual statement dressed as a quote still
reads as a customer saying it. No source text was deleted or rewritten; the sections stay compiled,
hashed and flagged non-renderable. Closes `UI05-CONTENT-001` and the testimonial half of
`UI05-CONTENT-002`.

#### Changed — no public page states a plan amount

**Binding product-owner decision.** The canonical price authority is the plan-price catalogue the
platform operator maintains at runtime. No seeder or config file supplies it, and no public endpoint
exposes it: `GET /api/v1/subscription/plans` requires an authenticated merchant session and the
platform catalogue requires `platform.plan.view`.

A public page therefore cannot prove any amount is current, and §8.5 forbids showing a stale one. So
every account renders role-appropriate plan-access content and **no amount**. The Merchant
Administrator source is the only one of the eight that states amounts; its four tier blocks are
withheld with the reason recorded in `pricing-plan-access-matrix.json`, and the page says plainly
that current prices come from the live catalogue at account creation. Super Administrator, whose
source supplies no pricing section at all, carries approved plan-access-and-administration content
rather than an invented pricing table.

`showsAmount` and `purchaseCta` are typed as the literal `false` and the component has no branch
capable of rendering a price or a purchase action. Closes the pricing half of `UI05-CONTENT-002`;
the reduction in published information is recorded as `UI06-PRICE-001`.

#### Added — the curated images finally render (closes `UI01-ASSET-004`)

All **32** curated images render across the eight pages — four per account, each in its
manifest-assigned region — through a `<picture>` carrying the AVIF and WebP candidates, the file's
**measured** intrinsic dimensions, an aspect-ratio reservation, the manifest's loading strategy and
fetch priority, the recorded focal point as `object-position`, and the curated alternative text.
Exactly one image per page — the hero — is eager and high priority.

The isolation assertion is over what the browser actually **requested** after scrolling the full
page, not over what the markup declares: **0** cross-account asset requests, and every image
requested returned. No image was reselected and none was re-encoded; the manifest and all 192
derivatives are byte-identical to UI-05's.

#### Changed — one theme control per public page

`SvLandingSection` gained an additive `media` slot so the responsive `<picture>` occupies the same
media column as the existing `imageSrc` path, rather than the page rebuilding the content/media
split beside it. `SvFixedFooter`, `SvFaq`, `SvLegalDocument`, `SvLogo`, `SvLink`, `SvThemeToggle`,
`SvStateBoundary` and `useFocusTrap` are consumed unchanged, and the 54-component registry is
untouched.

A theme control briefly appeared in both the landing header and the fixed footer. It was removed
from the header rather than disambiguated in the test: plan §11.1 places the control in the footer,
and two switches for one setting is ambiguous to a screen-reader user regardless of what any test
asks for.

#### Backend authority unchanged

**No** API operation, permission key, policy, migration, tenant query, financial calculation or
state machine changed. `routes/api.php`, `docs/api/openapi.json` and
`docs/auth/permission-matrix.yaml` are untouched, and the UI-03 authentication, session-family and
account-switching controls are unweakened. The account host selects public content and grants
nothing (ADR-017).

#### Reconciled — Phase UI-05 is `verified_complete`

PR [#55](https://github.com/ikrome002-design/servana/pull/55) merged into `main` as squash commit
`e6664f2ec1c60e55fa27c0a40fa2685a6442932f` (single parent `e6afe832…`), reviewed head
`3902633ce992e4973cbe7eaa229dd87dbabc57cb` whose tree `64aeb959…` equals the merge tree, `mergedAt
2026-08-03T08:46:31Z`, final CI run `30797162231` with **five** successful required jobs, governance
comment `5164195590`, **0** submitted and **0** approving reviews with a blank `reviewDecision` —
**not** independent approval — and both branch refs deleted. `UI01-ASSET-002`, `UI05-FAQ-001` and
`UI05-IMAGE-001` are promoted to `verified_complete`.

`UI01-ASSET-002`'s lifecycle was hard-coded in `scripts/generate-landing-images.mjs`, so promoting a
merged closure required editing a build tool. It now lives in the reviewed decision record
(`config/brand-asset-quarantine.json`), the generator copies it, and the test asserts the generated
artifact cannot state a lifecycle the decision record does not.

---

### Phase UI-05 — Content and asset pipeline (`phase-ui-05-content-asset-pipeline`) — verified_complete

Merged as PR [#55](https://github.com/ikrome002-design/servana/pull/55) — squash commit
`e6664f2ec1c60e55fa27c0a40fa2685a6442932f`, `mergedAt 2026-08-03T08:46:31Z`, final CI `30797162231`
with five successful required checks, governance comment `5164195590`, 0 reviews. Reconciled on the
UI-06 branch; the implementation record below is unchanged.

Off `main` = `e6afe832fa9b45c4f452bcd43e19338ac87bfd9a` (the Phase UI-04 PR #54 merge commit).
Proof: `docs/proof/ui-05.md`. Contracts: `docs/frontend/content/`.
Artifacts: `docs/frontend/audits/ui-05/`.
Plan authority: UI/UX plan §8.1–§8.8, §17.1–§17.4, §22.2, §25 (Phase UI-05), §26, §28.2, §28.8;
ADR-025; backend Plan §27.2.

**Pull request #55 was created and merged** after UI-05 stopped at a pushed branch by instruction; the record below describes the branch as it was reviewed.

#### Changed — production no longer discovers repository Markdown at build time

The approved role content in `docs/**` was loaded with
`import.meta.glob('../../../../docs/**/*.md', '?raw')`, which reaches out of the SPA source tree at
build time and resolves a document by matching a path **suffix** — so a missing file could be
answered with a sibling's, and nothing ever noticed a document had changed. UI/UX plan §8.8 rule 1
forbids exactly that.

`scripts/generate-role-content.mjs` now compiles the **forty** approved documents (8 accounts × 5
categories) into typed, committed modules under `resources/spa/src/content/generated/`, recording
each source path, SHA-256 and byte length. `npm run content:check` regenerates in memory and fails
when a committed artifact no longer matches its source. The account keys come from
`config/account-hosts.json` — the existing authority — so the pipeline adds no second role list.

The compiler **refuses**, naming file and line, on a missing source, a duplicate mapping, a
cross-role content key, a source outside its canonical directory, raw HTML, an unsafe link scheme,
an unmapped landing section or a duplicate FAQ identifier. Unsafe content is refused, never
stripped: silently sanitising approved legal text would change what the product owner published.

Loading stays lazy and per-document — forty **static** dynamic imports, one per account and
category, so Vite still emits forty chunks and no browser-supplied value can choose a file.

#### Added — legal text preservation, proven independently

All twenty-four legal documents are reproduced **byte for byte**.
`LegalContentVerbatimTest` extracts the generated string literal and decodes it with PHP's own JSON
decoder rather than trusting the emitter, then compares line, heading, list-item and link counts, and
asserts `git status -- docs/legal` is empty so a run that modified an approved source would fail
even if its own output still matched.

`/legal/:role/:doc` now renders through UI-04's `SvLegalDocument`, so there is one audited Markdown
path instead of two, and the rendered `<article>` carries the source path and hash it was compiled
from. An unknown account or document type renders the not-found boundary — never another account's
document.

#### Fixed — sixty FAQ questions were silently dropped (`UI05-FAQ-001`)

The runtime parser accepted a question only at heading level two. Merchant Administrator writes 60
of its 196 questions at level three, and all seven other accounts write every question at level two
— so the defect was invisible in seven of eight cases. Heading level has been removed from the rule:
a question is any heading whose text begins with dotted numbering, which is how the source documents
themselves define one. **1,264** items now compile across the eight accounts, up from 1,204.

#### Added — curated landing-image manifest and responsive derivatives (`UI05-IMAGE-001`)

`roleContent.ts` enumerated **all 61** supplied images from a hard-coded count table, assumed every
role's `1.png` was its hero, and rendered it with invented alternative text at a declared 800 × 600
for files that are 1672 × 941 or 1448 × 1086. §8.7 forbids rendering every image.

`config/landing-image-selection.json` now records the curated human decision — **four images per
account, thirty-two in total** — and `scripts/generate-landing-images.mjs` measures everything else
from the files themselves. Each image is mapped to a landing region its own content actually
supplies, with measured dimensions, aspect ratio, focal position, per-breakpoint crop, loading
strategy and curated alternative text.

**192 derivatives** (96 AVIF + 96 WebP at 640/1024/1440, 9.8 MB) with pinned encoder options and
`withoutEnlargement`, so the pipeline never synthesises pixels the artwork did not have. Deleting the
whole generated tree and regenerating produced byte-identical files. The untouched original is the
`<picture>` fallback; downscaled PNGs were deliberately not generated, because they would add roughly
seventy megabytes of binary to serve a path AVIF and WebP already cover. All 61 supplied originals
are re-hashed against the UI-00 inventory on every test run and are unchanged.

Social-proof and testimonial artwork is deliberately **not** selected: those regions carry unverified
customer evidence and are marked not renderable until the product owner decides.

#### Fixed — eleven unapproved brand files were publicly served (`UI01-ASSET-002`)

`PNG.png` and ten `v1/ChatGPT Image …png` working files shipped inside the public web root of the
production image, because `docker/nginx.Dockerfile` copies the whole `public` tree.

They were **moved, not deleted**, with `git mv`, into `docs/brand/quarantine/ui01-asset-002/`, which
is never copied into the nginx image. Every hash was verified against the UI-00 inventory before the
move and re-verified from the archived bytes afterwards; `config/brand-asset-quarantine.json` is the
reviewed decision record. Deleting product-owner artwork is not this phase's call, and a quarantine
leaves the decision reversible. `public/assets/brand` now holds exactly the eight approved assets;
`Logo.svg` remains absent and unreferenced.

#### Added — guards that are themselves proven to fire

`scripts/ui05-negative-controls.mjs` breaks exactly one thing in a disposable copy of the repository
— seventeen controls — and requires the generator to exit non-zero naming that problem. Each control
verifies the **unmutated** copy passes first, so a control can never pass because the sandbox was
already broken. Nothing is ever mutated in the working tree.

`content:check`, `assets:check` and the negative controls run in the existing
`Frontend — ESLint, vue-tsc, Vitest, build` job; the UI-05 asset smoke runs in `Docker — build
images` against the built nginx image. **The five required CI job names are unchanged.**

#### Recorded, deliberately not fixed

`UI05-CONTENT-001` — four accounts supply testimonial copy carrying unverified customer quotes (one
source says outright that its quotes are placeholders). `UI05-CONTENT-002` — four of the sixteen plan
regions have no source content. Both are compiled verbatim, flagged not renderable, and left to
UI-06 and the product owner: §8.3 and §8.4 forbid inventing commercial or customer evidence, and
rewriting approved copy is not an engineering decision.

#### Not changed

No route, no API operation, no permission key, no policy, no migration, no tenant query and no
financial logic. No landing page, no FAQ route, no account experience. The eight public landing
pages and the final FAQ routes remain UI-06's; `UI01-ASSET-004`, `UI01-LEGAL-001` and
`UI01-LEGAL-002` are **not** claimed closed.

#### Dependency

`sharp` 0.35.3 added as a pinned, exact **development** dependency for derivative generation. It is
never imported by the SPA or by PHP, and the lockfile carries every platform variant.
`npm audit --audit-level=high` reports 0 vulnerabilities.

---

### Phase UI-04 — Design system and shared components (`phase-ui-04-design-system-shared-components`) — **verified_complete**

**PR [#54](https://github.com/ikrome002-design/servana/pull/54) MERGED** — squash commit
`e6afe832fa9b45c4f452bcd43e19338ac87bfd9a` (single parent `00c9c1e…`), reviewed head
`cf36cee837fa5f724a9e0d8b3018c9c868ce6697` whose tree `bd6728fb…` is identical to the merge tree,
`mergedAt 2026-08-02T13:37:16Z`.

Final CI run `30748616089` — Backend, Frontend, Docker, Security and E2E all successful. The earlier
run `30746233065` failed **only** on gitleaks, against one exact fingerprint
(`d7c64c3…:resources/spa/src/design-system/tokens.generated.ts:generic-api-key:13`). That value is
`DESIGN_TOKEN_SOURCE_SHA256`, a reproducible SHA-256 digest of a committed file, printed in plaintext
in the same file's own header. **Verified false positive**; no credential existed, so nothing was
revocable. One corrective commit added that single historical fingerprint to `.gitleaksignore`; no
rule, path, glob, entropy threshold, workflow step or job permission was weakened.

Governance comment `5158172398` records the **product owner's approval of the `#FDBA74` light-theme
primary-hover value** (8.17:1 against the ADR-009-fixed `#4A2208` CTA label; none of the seventeen
approved brand base values changed) and a solo-maintainer exception: **0 submitted reviews, 0
approving, `reviewDecision` blank — not independent approval**. Both branch refs are deleted.

All **thirteen** UI-04 closures — `UI01-NAV-002`, `UI01-THEME-001`, `UI01-ASSET-001`,
`UI01-ASSET-003`, `UI01-RENDER-001`, `UI04-TOKEN-001/002/003`, `UI04-TOAST-001/002`,
`UI04-POPOVER-001`, `UI04-RESP-001`, `UI04-A11Y-001` — are now `verified_complete`.

The detailed UI-04 implementation entry below is preserved unchanged.

Off `main` = `00c9c1e0025e3979464691be662915ada872cc18` (the Phase UI-03 PR #53 merge commit).
Proof: `docs/proof/ui-04.md`. Design system: `docs/frontend/design-system/`.
Artifacts: `docs/frontend/audits/ui-04/`.
Plan authority: UI/UX plan §9–§14, §17–§19, §21, §25 (Phase UI-04), §26, §28; ADR-009, ADR-021,
ADR-024, ADR-025; backend Plan §2 AS-3, §9 rule 7, §10.2, §11.5, §13.2.

*(Superseded by the merge facts above: PR #54 was created, reviewed under the solo-maintainer
exception, and merged. The entry below records what UI-04 built and is otherwise unchanged.)*

#### Added — one canonical design-token authority

`resources/spa/src/design-system/tokens.json` is now the single source of Servana's brand,
semantic and component tokens, with `scripts/generate-design-tokens.mjs` deriving
`styles/generated/tokens.css` and `design-system/tokens.generated.ts`. Tailwind reads the same
file for its breakpoints, so the binding viewport contract (mobile ≤767, tablet 768–1024, desktop
≥1025) cannot drift from the plan.

48 palette entries, 48 semantic tokens with an explicit value in **both** themes, 62 component
tokens, and **35 contrast requirements computed** — not asserted by eye — in light and dark. That
gate caught three real failures on its first run, which produced a separate `color-border-input`
token held to WCAG 1.4.11's 3:1 while decorative separators keep a documented lower floor.

A raw-value source guard now fails the build on any hex outside the authority, on an arbitrary
Tailwind colour literal, on JavaScript device detection, on disabled zoom and on a hard-coded
production host — each with a **negative control** proving the matcher fires.

#### Added — light is the clean-browser default (closes `UI01-THEME-001`)

`prefers-color-scheme` is gone from the pre-hydration script in **both** shells, from the theme
store, and from the generated token CSS. A clean Chromium context with `colorScheme: 'dark'` now
renders **light**, and the store is proven never to *call* `matchMedia` at all.

Authenticated persistence arrived as the smallest self-owned contract: an expand-only
`users.theme_preference varchar(5) NULL` with a `CHECK` constraining it to `light|dark`, a
`ThemePreference` backed enum, `PATCH /api/v1/auth/preferences` (own scope, **no permission key**),
and the value exposed through `/me` as both the explicit choice and the server's resolution. The
data-dictionary entry was written before the migration. `system` and `auto` are deliberately
unrepresentable at every layer.

The Laravel shell stamps `data-sv-theme` on `<html>` for a signed-in user, so an authenticated
preference applies before any authenticated content is painted — no extra request, no flash.

#### Added — Heroicons and the web app manifest (closes `UI01-ASSET-001`, `UI01-ASSET-003`)

`@heroicons/vue` pinned at `2.2.0` with a curated re-export module using static named re-exports,
so tree-shaking survives; there is deliberately **no** runtime name-to-component map. Twenty
genuine glyph icons were replaced across fourteen files. The icon guard distinguishes an icon from
prose — `← Back` is an icon, `{{ from }} → {{ to }}` is a date range — with negative controls both
ways.

`public/assets/brand/site.webmanifest` references both approved Android icons and is linked from
both shells. nginx declares `application/manifest+json` for it in its own exact-match location:
an inner `types { }` block inside `/assets/` would replace the inherited MIME map wholesale, which
cost the brand PNGs their `image/png` type during this phase and was corrected. No service worker
was added and no offline capability is claimed.

#### Added — 54 shared `Sv*` components

Registered in `resources/spa/src/design-system/componentRegistry.ts` and enforced by
`ComponentContractTest`: every required component present, every source and test file real, every
test actually referencing its component, no placeholder, typed props and emits only.

Three consolidations carry most of the value: **one** focus trap shared by every modal overlay;
**one** association owner (`SvFormField`) for label, help, error and `aria-describedby`, replacing
three incompatible strategies; and **one** column contract driving both `SvDataTable` and
`SvResponsiveRecordList`, so a screen defines its data once and the mobile transformation loses
nothing.

Four legacy duplicates were **removed rather than aliased** — `SvInput` → `SvTextInput`,
`SvTextarea` → `SvTextArea`, `SvModal` → `SvDialog`, and UI-03's minimal `SvAccountSwitcher` →
`SvAccountContextSwitcher` — with 71 files migrated.

#### Added — profile control, account switch, fixed footer

`SvProfileControl` presents identity as one unit and generates its avatar fallback locally, so no
external avatar service receives the user's identity. `SvAccountContextSwitcher` refines UI-03's
control **without touching any of its security**: the context list stays server-derived, the
submitted identifier stays opaque, the target URL still comes from the server, and account-scoped
stores are reset before leaving. UI-03's own suites re-run unweakened — 67 passed / 324 assertions.

`SvFixedFooter` renders on every authenticated page. One token per breakpoint drives **both** the
footer's height and the space the page reserves, so the two cannot drift apart — which is exactly
how the obstruction defects ADR-024 catalogues appear.

#### Fixed — the Human Resource shell (closes `UI01-NAV-002`)

`ROLE_ENTRY` mapped both `merchant_branch` and `merchant_human_resource` to `BranchLayout`, making
HR the one account presenting under another account's identity. The correction is compositional,
not a copy: `HumanResourceLayout` delegates to the same shared `RoleShell` every sibling uses. The
account is now labelled "Human Resource" in the shell and in the host registry. Eight accounts,
eight distinct shells. Backend authority is untouched — HR remains branch-scoped.

#### Fixed — twelve routes that threw while rendering (closes `UI01-RENDER-001`)

Thirteen uncaught `TypeError`s across twelve routes, each an unguarded dereference of a nested
money object or a collection. Each was settled against the backend contract rather than guessed:
`CashUpResource.lines` is `whenLoaded` and legitimately absent; `preferred_personnel_fee` is
explicitly nullable; the rest were an audit fixture supplying an empty envelope where an object
belongs.

Twenty-eight targeted guards across ten components — no blanket optional-chaining sweep. Money now
renders through `SvMoney`, which shows "Not available" and **never** coerces a missing amount to
zero: a false financial figure would be worse than the crash it replaced. `RecordPayment` received
the sharpest correction, since defaulting an unknown balance to `0` would have read as "fully paid"
and silently forbidden a legitimate payment.

A second pass was needed: running the closure spec reached *further* unguarded money renders the
audit never saw, because the first exception had stopped the render.

#### Fixed — eight defects found during the work

- **`UI04-TOKEN-001`.** Sixteen `var(--custom, #hex)` fallbacks across fourteen pages referenced
  custom properties that were **never defined anywhere**. The literal fallback was therefore live,
  not dead: a non-brand `#dc2626` and a generic blue `#2563eb` focus ring, outside the theme layer
  entirely and never contrast-checked.
- **`UI04-TOAST-001`.** Colour-only status; a live region nested inside a live region announcing
  every message twice; positioning inside the band the fixed footer occupies; and removal
  scheduled only on mount, so later toasts never expired.
- **`UI04-POPOVER-001`.** Escape and outside-click were registered only by a watcher on `open`, so
  a popover mounted already open had both dismissal paths dead.

The remaining five were surfaced by the **final full Playwright gate**, which an earlier truncated
terminal tail had recorded as clean; read in full it reported 166 failures.

- **`UI04-TOKEN-002`.** The shell's initials chip paired `surface-warm` with `text-on-brand`. Brand
  Deep is fixed across themes while `surface-warm` inverts, so it read **1.07:1** in dark on every
  screen carrying the shell — **103 of the 166 failures from a single element**. The chip sits on a
  surface, so it now takes the surface's own text colour, and `text-primary-on-warm` gates it.
- **`UI04-RESP-001`.** The profile trigger is `inline-flex`, so it sized to its content and
  `truncate` never engaged; a long name made it 562px wide and the header overflowed at exactly the
  768px tablet boundary, the first width at which the identity block appears. Capped by a new
  `profile-identity-max-width` token plus `min-w-0` on the shrinkable ancestors.
- **`UI04-TOAST-002`.** Removing the nested live region also removed `role="status"`, and
  `aria-live` confers no role — so the toast stack announced but could not be addressed by role.
  Both now sit on the same element: one region, no nesting.
- **`UI04-A11Y-001`.** `SvProfileControl` hard-coded `text-sv-text`, which is unreadable on the
  `bg-brand-deep` header the Super Administrator's header navigation uses (**1.07:1** on every
  platform screen). The identity text now inherits, so one component is correct on both treatments.
- **`UI04-TOKEN-003`.** The light-theme brand hover shade `orange-800 #9A3412` gave **1.89:1**
  against the CTA label ADR-009 fixes to Brand Deep, and the contrast contract gated only the base
  brand colour. Since the foreground cannot move, hover now **lightens** to `orange-300 #FDBA74`
  (8.17:1), matching dark theme, gated by `text-on-brand-hover`. **This changes a visible brand
  shade and is flagged for product-owner review**; it alters none of the seventeen approved brand
  palette values and is forced by the AA release gate.

#### Security

The shared markdown renderer now constrains link schemes to http(s), `mailto:`, root-relative and
fragment. It escaped all HTML already, but a markdown link target went straight into an `href`, so
`[x](javascript:…)` would have survived — defence in depth for the version-controlled legal and FAQ
content that `SvLegalDocument` and `SvFaq` render.

#### Evidence

Focused browser proof: **25 passed / 0 failed**, including the `UI01-THEME-001` closure under a
real dark operating system and axe reporting **0 serious / 0 critical** in light, dark and at
360px. Production-pair smoke against the built nginx + PHP images: **22 observations / 0 failures**.
UI-01/UI-02/UI-03 historical evidence verified **byte-identical, 177 files** before and after the
full browser run — the run did rewrite `docs/proof/ui-01/`, and one tracked blob was restored and
139 generated additions removed rather than the capture policy being changed (UI-16 owns that).

#### Boundaries

No content compiler, no landing pages, no FAQ route, no 160-page route contract, no account
experiences, no release-wide visual baselines, no deployment, no Gate-W work, no Phase 25 work.
`SvNotificationsControl` is a data-driven visual contract because no notification API exists — no
table, controller, route or fake record was created.

### Phase UI-03 — Authentication, session family and account switching — verified_complete (PR #53 merged as `00c9c1e`)

**Merge record, reconciled on the Phase UI-04 branch from live Git/GitHub evidence.** PR
[#53](https://github.com/ikrome002-design/servana/pull/53) is `MERGED`, not a draft, base `main`,
reviewed base `fb64ba67c8555ab68aff4f64d97a4d10e4eeab0f`, head branch
`phase-ui-03-auth-session-account-switching`, final reviewed head
`182f2cca78f56e1d0f74984ccb723a83be805140`, merge commit
`00c9c1e0025e3979464691be662915ada872cc18`, raw GitHub `mergedAt` `2026-08-01T07:08:07Z`. It is a
**regular merge commit**, not a squash: parents in order `fb64ba67…` then `182f2cca…`, deliberately
preserving **four** reviewed commits — `64ca7cc` (implementation), `415d2f5` (deployed-origin
browser proof), `5bd6e12` and `182f2cc` (fixture-only payout-test corrections). Final CI run
`30688440846` attempt 1, event `pull_request`, head `182f2cca…`, **five required jobs all SUCCESS**.
Governance comment `5150328091` present exactly once. `reviewDecision` blank with **0 submitted
reviews** — **not** independent approval. Both UI-03 branch refs deleted;
`main == origin/main == 00c9c1e…`.

**Superseding the earlier statement below that the deployed-origin browser proof was not
performed:** it *was* performed, in commit `415d2f5`, with **47 observations / 0 failures** against
the built production images, and nine screenshots are committed. The historical text is retained
because it accurately records the state at the time it was written.

**The retracted `2,528` backend figure is now replaced by a measured one.** The merged full-suite
baseline, read from the successful Backend log of run `30688440846`, is **3,108 passed / 5 skipped
/ 0 failed** (20,697 assertions, parallel, 4 processes). Residual risk R8 is closed.

**Correction history preserved.** PR CI first failed because a pre-existing compensation fixture was
calendar-boundary nondeterministic — adjustment eligibility uses `created_at` in `Africa/Nairobi`
and the uncontrolled timestamp crossed out of the fixed `2026-07-01`…`2026-07-31` payout period
(run `30668756173`, attempts 1–2, **3,107 passed / 5 skipped / 1 failed**). The first correction
`5bd6e12` then failed with `SQLSTATE[42703]` because the append-only `compensation_adjustments`
table has **no `updated_at` column** (run `30672973928`, backend job `91294393810`, same totals,
20,691 assertions). The final correction `182f2cc` removed only the unsupported `updated_at` value,
**retaining** the deterministic `created_at = 2026-07-15 09:00:00` and the
`adjustment_amount_minor === -1000` assertion. **No payout production code, financial behaviour or
database schema changed.**

All seven UI-03-owned closures — `UI01-ROLE-001`, `UI03-AUTH-001`, `UI03-EDGE-001`, `UI03-CTX-001`,
`UI03-MFA-001`, `UI03-TEST-001`, `UI03-E2E-001` — are promoted to `verified_complete` in
`docs/frontend/audits/ui-03/defect-closure.json`. The historical UI-01 register is unchanged.

#### Original UI-03 branch record (retained verbatim)

Branch `phase-ui-03-auth-session-account-switching`.

Off `main` = `fb64ba67c8555ab68aff4f64d97a4d10e4eeab0f` (the Phase UI-02 PR #52 squash-merge).
Proof: `docs/proof/ui-03.md`. Threat model: `docs/security/ui-03-auth-session-threat-model.md`.
Artifacts: `docs/frontend/audits/ui-03/`.
Plan authority: UI/UX plan §5.1–§5.4, §6.1–§6.5, §18.1–§18.7, §21, §23–§26, §25 (Phase UI-03),
§27; ADR-016, ADR-017, ADR-018, ADR-019; backend Plan §9, §18, §70, §79 R6, §13.2.

**Phase UI-02 reconciled to `verified_complete`** from live Git/GitHub evidence: PR #52 MERGED,
implementation commit `db3ace4912acd569433216db137671a672276033`, final head
`5add80c41a9f59c9350b148ef95aaa260a486cd7` (`ci: build SPA before backend shell tests` — a tested
CI-contract correction touching only `.github/workflows/ci.yml`, **not** a governance-only commit),
squash merge `fb64ba67c8555ab68aff4f64d97a4d10e4eeab0f`, **sole** parent
`413c1466be96373a408954c3813b982241b25273`, source tree == merge tree
`442ed1df21bf35fafb949e69bd256f884624d38d`, merged `2026-07-30T10:38:01Z` (raw GitHub `mergedAt`),
final CI run `30532318808` attempt 1 with all five required checks SUCCESS, governance comment
`5129527972` present exactly once, `reviewDecision` blank with `0` submitted reviews (**not**
independent reviewer approval), local and remote UI-02 branches deleted. The four UI-01 defects
UI-02 owns — `UI01-PROV-001`, `UI01-PROV-002`, `UI01-HOST-001`, `UI01-ASSET-005` — are promoted to
`verified_complete`; the historical UI-01 register is unchanged.

#### Added — deployed-origin browser proof (Increment 7), and the three defects it found

The focused cross-host proof ran against the **built production images** — `servana-ui03-nginx:audit`
as the edge and `servana-ui03-php:audit` (`--target prod`) as the app — with a real PostgreSQL
database, a real Mailpit inbox, and Chromium sending genuine `Host` headers for the eight
`*.servana.test` account hosts. **47 observations, 0 failures.** This closes residual risk R1.

It found three product defects that no other gate could reach, because the backend test client never
passes through nginx and never carries a host-only cookie:

- **`UI03-EDGE-001` (critical).** `CorrelationIdMiddleware` accepted an inbound `X-Correlation-ID` of
  up to 64 characters while `audit_logs.correlation_id` is `character(26)`. `docker/nginx/default.conf`
  supplies nginx's own 32-character `$request_id` when the client sends none, so **every audited
  request through the real edge failed** with `SQLSTATE[22001]` and returned 500 — and any client
  could trigger it with a 27-character header. The boundary is now bounded to the storable width and
  **replaces** an over-wide value rather than truncating it, since truncation would collide traces.
- **`UI03-CTX-001` (high).** After an authorized switch to a second merchant's account,
  `/api/v1/me` on the target host still reported the **source** merchant and the source
  permissions: tenant resolution used `activeMembership()` — the first membership — and never
  consulted the `host_sessions` binding the switch had just written. A new session/host boundary
  (`SessionBindingResolver` + a neutral `SessionBinding`) now decides which account the session is
  operating as, and the tenant layer consumes that verified answer while knowing nothing about
  hosts. ADR-017 is untouched: the host still grants nothing, the comparison is an
  anti-substitution check on a server-created binding, and the structural guard
  `AccountHostDoesNotAuthorizeTest` passes **unweakened**.
- **`UI03-MFA-001` (high).** The MFA challenge regenerates the Laravel session id but did not follow
  the `host_sessions` row onto it, orphaning the binding — so every mandatory-MFA role (Super
  Administrator, Merchant Admin, Finance) received `409` from account switching after completing
  their challenge. `SessionFamilyService::rebindSessionId()` now re-points the row atomically,
  never resurrecting a revoked one.

Also recorded: **`UI03-TEST-001`** — seven tests were failing in files **byte-identical to the
UI-03 implementation commit**, so the previously recorded `2,528 passed / 8 skipped / 0 failed`
backend figure is **not reproducible** and is marked unverified. All seven are fixed.

Evidence added: `docs/frontend/audits/ui-03/screenshot-index.json` and nine targeted screenshots;
browser evidence populated into the three UI-03 matrices; `scripts/ui03-auth-browser-proof.mjs` and
`scripts/ui03-browser-fixture.php`. The UI-01 and UI-02 historical evidence sets (163 files) were
verified **byte-identical** before and after the run.

#### Added — Magic Link host binding (ADR-019)

- Six expand-only binding columns on `magic_login_tokens` (user, account, exact host, environment,
  safe redirect, audience), with a shaped `CHECK` making the invariant permanent: **any row that is
  still usable must be fully bound**. The migration invalidates every in-flight unconsumed link, so
  no unbound credential survives the upgrade.
- The bindings are verified **inside** the single atomic consume update. A wrong-host attempt
  therefore matches zero rows: it cannot mint a session, and it cannot burn the legitimate holder's
  token either.
- The emailed URL is generated by `AccountHostUrlGenerator` from the registry, never from the
  request — proven against a poisoned `X-Forwarded-Host`.
- Every rejection cause returns a **byte-identical** response; only the audit trail distinguishes a
  substitution attempt from an ordinary expiry.

#### Added — session families and cross-host revocation (ADR-018)

- `session_families`, `host_sessions` and `account_context_handoffs`, all identity-owned and
  registered EXEMPT in `TenantOwnership` with written rationales. None of them stores a permission
  snapshot, and the schema test proves no permission-shaped column exists.
- `SessionFamilyService` creates families and per-host bindings and revokes them at family,
  merchant, membership, branch or single-session granularity — **deleting the underlying row in
  Laravel's `sessions` table**, which is what actually denies the next request on every host.
- `AccessRevocationService` is extended, not duplicated: it remains the single lifecycle entry
  point and delegates the session-family half. Branch-assignment revocation is scoped to the one
  membership, so a manager covering two branches keeps the branch they still hold.
- `POST /api/v1/auth/logout-all` (global logout), `GET /api/v1/auth/sessions` and
  `DELETE /api/v1/auth/sessions/{session}` (own scope only, sanitized — no raw session id, IP or
  user agent ever leaves the server).

#### Added — account-context discovery and switching (ADR-018)

- `AccountContextResolver` derives enterable contexts from live rows, reading `merchant_users` and
  `branch_user_assignments` directly because it runs *before* tenant context exists and legitimately
  spans merchants.
- The browser names a context by an **opaque HMAC identifier** and nothing else. The switch request
  has no rule — and therefore no reader — for a role, host, merchant, branch, permission or MFA
  field.
- `POST /api/v1/auth/account-contexts/switch` mints a single-use, hashed, 120-second token and
  returns only a registry-generated absolute URL; `GET /auth/switch` on the target host consumes it
  atomically under a row lock, rebuilds the context from current state, regenerates the session,
  forgets any MFA assertion, and redirects to a token-free URL with `Referrer-Policy: no-referrer`.
- Replay, expiry, wrong host, wrong environment, revoked family, revoked source session, removed
  membership, changed role, withdrawn branch assignment and suspended user all reject uniformly.

#### Fixed

- **`UI01-ROLE-001`** — `/platform` carried `requiresAuth` alone, so any authenticated user rendered
  the Super Administrator shell. A new `requiresAccount()` guard requires the route's account, the
  server-resolved host account and a server-derived held account to agree before the surface mounts;
  a mismatch renders a role-safe denial and never redirects to another account.
- **`UI03-AUTH-001`** — an HTML-accept request to an auth-protected `/api/v1` route returned `500`
  because Laravel fell back to the `route('login')` that has never existed. `Authenticate::
  redirectUsing()` now supplies a **relative** destination, so the fallback is never reached and no
  untrusted host can steer it.
- **Sanctum stateful domains** were pinned to `localhost` in the test bootstrap, which made all eight
  account hosts non-stateful under test — a Magic Link verify returned 200 with no session cookie at
  all. The list is now derived from the account-host registry (no wildcard), and `SESSION_DOMAIN` is
  documented as necessarily empty so every host gets a host-only cookie.

#### Changed

- `/me` returns `account_keys` — the account experiences the user may enter, derived server-side —
  so the SPA never needs a role→account mapping of its own.
- `ErrorCode` gains `misdirected_request` (421); `ResolveAccountHost` now answers the API surface
  with the standard envelope as well as the browser page.

#### Not done

- **No deployed-origin browser proof was performed.** No Playwright run, no production-image smoke,
  no screenshots, and no browser evidence is claimed. This is recorded as residual risk R1 and must
  be closed before the UI-03 pull request is considered complete.

### Phase UI-02 — Multi-host foundation (`phase-ui-02-multi-host-foundation`) — verified_complete (PR #52 merged as `fb64ba6`)

Off `main` = `413c1466be96373a408954c3813b982241b25273` (the Phase UI-01 PR #51 squash-merge).
Proof: `docs/proof/ui-02.md`. Artifacts: `docs/frontend/audits/ui-02/`.
Plan authority: UI/UX plan §4.1–§4.7, §6.1–§6.5, §18.1, §18.5–§18.7, §21, §23–§26, §25 (Phase
UI-02), §28; ADR-016, ADR-017.

**Phase UI-01 reconciled to `verified_complete`** from live Git/GitHub evidence: PR #51 MERGED,
final head `5c52372e78088ebeb23bcb7d98bbc0d750681149`, squash merge
`413c1466be96373a408954c3813b982241b25273`, **sole** parent
`d3f6e10c1ff9490bc558199940f76fbec9497272`, source tree == merge tree
`e00866fa7839e242baf5b23fc6782413948ea7ff`, merged `2026-07-29T12:33:28Z` (raw GitHub
`mergedAt`), final CI run `30450612654` with all five required checks SUCCESS, governance
comment `5117766612` present exactly once, `reviewDecision` blank with `0` submitted reviews
(**not** independent reviewer approval), local and remote UI-01 branches deleted. All UI-01
audit artifacts — including the 141 baseline screenshots and the 27-row defect register — are
preserved unmodified.

#### Added — one account-host authority

- `config/account-hosts.json` is the **single** source for the eight account hosts. Three
  consumers are derived from it and checked in CI: `config/account_hosts.php` (env-aware,
  survives `config:cache`), `resources/spa/src/host/accountHosts.generated.ts` and
  `docker/nginx/account-hosts.generated.conf`. Generator:
  `node scripts/generate-account-hosts.mjs` (`--check`).
- **24 hosts = 8 accounts × 3 environments.** Production `servana.ke` + seven subdomains; local
  `*.servana.test`; staging **derived** from `ACCOUNT_HOST_STAGING_SUFFIX`, never hard-coded.
- Registry fields cover account key, display name, per-environment hosts, public/legal content
  keys, landing-image directory, navigation placement, route-name prefix, default authenticated
  route, setup and MFA requirements, role family, self-registration, invitation acceptance and
  public CTA category.

#### Added — backend host resolution and URL generation

- `AccountHostRegistry` (**exact** allowlist membership — never a suffix or wildcard match),
  `AccountHostResolver`, `AccountHostUrlGenerator`, `AccountHost`, and the `ResolveAccountHost`
  middleware returning a safe non-enumerating `421` with a redacted, correlated log line.
- Trusted proxies are configured explicitly; empty means trust nothing, so a forwarded host from
  an untrusted source can never steer host resolution.
- `GET /health/host` reports requested host, resolved account key, machine-host flag and
  environment — and nothing else.

#### Fixed — four UI-01 defects (locally closed; not `verified_complete` until the PR merges)

- **`UI01-PROV-001`** (critical) — the deployed root served Laravel's stock scaffold
  (`<title>Laravel</title>`, remote laravel.com images) because `routes/web.php` returned
  `view('welcome')`. Laravel now renders the Servana SPA shell on every approved host; the
  scaffold view is deleted.
- **`UI01-PROV-002`** (critical) — SPA chunks 404'd. Root cause was a *path-ownership
  collision*: Vite's default `assetsDir` and Laravel's `public/assets` both claimed `/assets/`.
  Vite now emits to `spa-assets/`; Nginx serves `/spa-assets/` immutably and `/assets/` from
  Laravel's public tree; the shell names the entry from the real Vite manifest.
- **`UI01-HOST-001`** (high) — `server_name _` accepted any Host and no host concept existed in
  the runtime. Replaced by the generated 24-host allowlist, a `default_server` returning `444`,
  a typed server-side resolver, and machine hosts modelled in a separate server block.
- **`UI01-ASSET-005`** (low) — brand assets unreachable on a standalone SPA origin. Nginx serves
  the authoritative copy; a build-time Vite plugin copies the same source into the bundle for
  preview parity.

Closure evidence: `docs/frontend/audits/ui-02/defect-closure.json`. The other **23** audited
defects remain open with their original owner phases; `UI01-PROV-003` (preview-origin browser
suite) explicitly stays with **UI-16**.

#### Fixed — a defect found in this phase's own design

Rehearsing the host smoke against the **built images** returned `500` on every browser route:
the Vite manifest was absent from the application image, because `public/spa` is in
`.dockerignore`, the SPA is built into the nginx image, and `docker-compose.prod.yml` shares no
volume between `app` and `nginx`. `docker/php.Dockerfile` now copies the manifest (only) from a
`spa-manifest` stage. The dev stack hid this because both containers bind-mount `./public`.

#### Added — frontend account context and a foundation-only public surface

- `accountHostContext.ts` resolves the **server-provided** context before the router, validates
  it against `window.location`, and fails closed on `missing`, `malformed`, `unknown_account` or
  `host_mismatch`. The browser never decides its own account identity.
- `pages/Home.vue` renders the correct account for each host, marked
  `data-servana-surface="foundation_only"`. It is explicitly **not** the finished landing page —
  no hero copy, features, testimonials, pricing, curated imagery or final CTAs (UI-06 owns
  those, sourced verbatim from approved role content).

#### Security

- **Host context is never authorization** (ADR-017), asserted directly: one unauthenticated
  protected call swept across all 24 approved hosts returns `401` on every one; platform data is
  refused identically on the platform host and a merchant host; a structural guard proves no
  policy, gate or query scope can reference the resolved host; no policy takes a host argument.
- Resolution rejects deceptive suffixes (`evil-servana.ke`, `servana.ke.attacker.test`),
  CR/LF and control-character injection, comma-joined proxy chains, ambiguous forwarded hosts,
  userinfo, wildcards and over-long values.
- URL generation never derives a target host from the incoming request, and rejects
  protocol-relative, absolute and backslash-smuggled redirect paths.

#### Testing

46 backend tests across six new host suites, 17 frontend context tests, and `Home.spec.ts`
expanded 1 → 14. Two deterministic tools: `scripts/ui02-host-smoke.mjs` (probes the **built
production image** — `fetch` silently drops a custom `Host`, so it uses `node:http`) and
`scripts/ui02-host-screenshots.mjs` (eight captures via Chromium `--host-resolver-rules`, with
no hosts-file edit and no elevation). CI gains a registry staleness check in the Frontend job
and the host smoke in the Docker job; all five required check names are unchanged.

#### Documentation

`docs/frontend/hosts/local-account-hosts.md` (Windows hosts-file entries, validation, removal,
staging derivation, and an explicit statement that no DNS/TLS/HSTS/deployment is claimed) and
`.env.example` placeholders for the host map, schemes, local port, machine hosts, trusted
proxies and Vite HMR.

#### Not done in UI-02

Magic Link host binding and session families (UI-03) · design tokens and theme correction
(UI-04) · content compilation (UI-05) · the eight landing pages (UI-06) · the 160-page runtime
contract (UI-07) · account experiences (UI-08…UI-15) · release-wide accessibility and visual
regression (UI-16) · production DNS, TLS, HSTS and deployment (UI-17) · **backend Phase 25 not
started** · **Gate W remains closed**, so 20D-W, 21R-B and 21N stay blocked.

### Phase UI-01 — As-built browser and repository audit (`phase-ui-01-as-built-browser-audit`) — `verified_complete` (PR #51 merged `413c146`)

Off `main` = `d3f6e10c1ff9490bc558199940f76fbec9497272` (the Phase UI-00 PR #50 squash-merge).
Proof: `docs/proof/ui-01.md`. Artifacts: `docs/frontend/audits/ui-01/`. Methodology:
`docs/frontend/audits/ui-01/README.md`. Plan authority:
`Servana_Role_Specific_UI_UX_Subdomain_Software_Development_Plan.md` §25 (Phase UI-01), plus §0–§3.1,
§6–§9, §11–§19, §21, §23–§25, §28, §30 and Appendix A.

**Phase UI-00 reconciled to `verified_complete`** from live Git/GitHub evidence: PR #50 MERGED, final
head `c09adbaf479d62e5db839ca6dd99fd42d31df57b`, squash-merge
`d3f6e10c1ff9490bc558199940f76fbec9497272`, single squash parent
`db3827be40194c4a3905679e5d182f014113641b` (the Phase 24 PR #49 merge), merge tree equal to the
final PR-head tree at `360278dbc9172384e4f8d290f882c421aa794dac`, merged 2026-07-29T06:35:40Z, final
CI run `30425113792` with Backend/Frontend/Docker/Security/E2E all `SUCCESS`, governance comment
`5114064349` present exactly once, `reviewDecision` blank and **0 submitted reviews** — no
independent reviewer approval exists or is claimed. Both UI-00 branches are deleted.

#### Added

- `scripts/audit-ui-as-built.mjs` — deterministic as-built audit collector. `--capture` records
  volatile host evidence once; the default pass regenerates six sorted artifacts from it; `--check`
  proves a second pass produces no diff.
- `tests/e2e/ui-01-as-built-audit.spec.ts` — audit-only browser harness (16 tests) that probes both
  the `vite preview` origin and the real production nginx image, and emits sanitized evidence.
- `tests/Feature/Docs/Ui01AuditContractTest.php` — 15 tests enforcing evidence completeness,
  artifact hashing, classification vocabulary, screenshot provenance, register well-formedness,
  sanitization, and the phase boundary (every product defect must remain open).
- `docs/frontend/audits/ui-01/` — README, `audit-manifest.json`, `served-build-provenance.json`,
  `route-component-page-audit.json`, `navigation-role-audit.json`, `theme-asset-legal-audit.json`,
  `baseline-screenshot-manifest.json`, `defect-register.csv`.
- `docs/proof/ui-01.md`, `docs/proof/ui-01/network/` (sanitized capture and browser evidence) and
  `docs/proof/ui-01/screenshots/` (141 baseline images).

#### Proven current state — recorded, not corrected

- **Served-build provenance closed end to end.** Commit `d3f6e10`, tree `360278d`, Vite manifest
  `43a1608a…` byte-identical between the local Node 24 build and the `node:20-alpine` production
  image, 259 emitted assets, no service worker and no Cache Storage anywhere.
- **123 implementation claims classified** — 95 `true`, 4 `false`, 1 `unreachable`, 0 `stale`,
  23 `not_claimed`. **All 160 required contract pages reconciled** — 42 `claimed_by_route`,
  118 `not_claimed`. The two registers are kept separate and never summed.
- **Navigation:** 102 registry items against 102 fixture items with zero drift and zero dead links;
  placement matches the contract for all eight accounts.
- **27 defects, all open** — 2 critical, 7 high, 10 medium, 3 low, 5 observation — each with
  evidence, a proven-or-unproven root cause, a first-actor owner phase, an entry condition and a
  future acceptance test. The two critical ones: the deployed root serves the stock Laravel welcome
  page, and the deployed SPA mounts nothing because every emitted chunk 404s under the `/spa/`
  alias. Neither was visible to the existing browser suite, which only ever ran against
  `vite preview`.

#### Unchanged by design

No runtime Vue component, router file, layout, stylesheet, theme initializer, host resolver,
controller, middleware, policy, permission key, migration, legal document, brand asset or landing
image was modified. The existing screen inventory and navigation registry were read as evidence and
left untouched. No product defect was fixed. Gate W remains closed; 20D-W, 21R-B and 21N remain
blocked; backend Phase 25 was not started; `REM-PERM-002`, `REM-EXP-001`, `REM-SMS-002` and
`REM-RE-002` are unchanged.

### Phase UI-00 — Plan adoption and source reconciliation (`plan/role-ui-ux-subdomains`) — verified_complete (PR #50 merged as `d3f6e10`)

> Historical record. The local-completion narrative below is preserved as written; the phase was
> subsequently merged and reconciled during UI-01. See the UI-01 entry above for the closure
> evidence.

Off `main` = `db3827be40194c4a3905679e5d182f014113641b` (the Phase 24 PR #49 squash-merge).
Proof: `docs/proof/ui-00.md`. Plan authority:
`Servana_Role_Specific_UI_UX_Subdomain_Software_Development_Plan.md` §0, §1, §2, §3.2, §3.3, §4,
§7, §8, §9, §11, §12, §17, §25 (Phase UI-00), §26, §28, §30, Appendix A.

**Phase 24 reconciled to `verified_complete`** from live Git/GitHub evidence: PR #49 MERGED, final
head `46bed762f3e9afadce920ba9376bf6bc6f9b6e5e`, squash-merge
`db3827be40194c4a3905679e5d182f014113641b`, single squash parent
`13f54a4df54a46abb2928783373383a87ba301d2` (the Phase 23 PR #48 merge), merged
2026-07-28T08:19:47Z, final CI run `30340905747` with Backend/Frontend/Docker/Security/E2E all
SUCCESS (the required check set was not weakened), solo-maintainer governance comment recorded,
`reviewDecision` blank with `0` submitted reviews (**not** independent reviewer approval), local and
remote Phase 24 branches deleted, `git fsck --full` exit 0. Traceability rows `SRV-OPS-003`,
`SRV-OPS-004` and `SRV-OPS-005` promoted `local_complete → verified_complete`; the stale
**`SRV-PERF-001`** row promoted `deferred_future_phase → verified_complete` — it was still deferring
to a phase that had already delivered it. Phase 24 opened no remediation item, so no `REM-*` status
changed. **External Gate W re-checked and remains CLOSED** — Phases **20D-W**, **21R-B** and **21N**
stay truthfully blocked, and `REM-PERM-002`, `REM-EXP-001`, `REM-SMS-002`, `REM-RE-002` stay open.
**Backend Phase 25 was not started.**

#### Adopted

- **Canonical UI/UX plan** registered at the product-owner-supplied root path
  `Servana_Role_Specific_UI_UX_Subdomain_Software_Development_Plan.md`
  (`sha256:2cea4ddd…`). Plan §3.2's `docs/plans/…` path is an example ("such as"), not a mandate; no
  second copy was created and a guard asserts none exists.
- **Canonical navigation map** materialised verbatim from plan Appendix A to
  `docs/frontend/navigation/servana-user-account-navigation-maps.md` (`sha256:1f69a7bb…`, 7 043
  lines), with a provenance header naming the source plan, section, plan hash, extracted hash and
  generation command. No independent copy existed. Nothing was paraphrased.
- **Ten ADRs, `ADR-016` … `ADR-025`** (next available after the existing `0015`): eight account hosts
  on one application · host context versus authorization context · cross-subdomain account-context
  switching · Magic Link host binding · role-navigation registry and navigation-map parity ·
  design tokens with light-mode default and dark-mode persistence · static content and
  legal-document compilation · role-specific landing-image manifest · fixed-footer layout and
  obstruction prevention · visual-regression and browser-proof policy.

#### Corrected — proven stale source paths

- **`docs/landing page/` → `docs/landing_page/`** in `CLAUDE.md` and `AGENTS.md`. The space-named
  directory **has never existed** in this repository; the underscore directory is canonical and is
  what the implementation reads. The stale path had already caused a real defect (recorded in
  `docs/proof/phase-24.md`), and `docs/PROGRESS.md` had noted "repository wins" without the workflow
  document ever being fixed.
- **`Logo (SVG)` row removed** from both workflow guides. `public/assets/brand/Logo.svg` was deleted
  under product-owner authority in `49160cd` (2026-07-07) and must never be restored, referenced or
  treated as required. Historical references in `PROGRESS.md`, `docs/proof/phase-1.md` and this
  changelog are retained as factual history.
- **`Favicon.ico` → the six exact lowercase favicon filenames.** The documentation was corrected to
  match the files; **no filename was re-cased**, so no HTML, manifest, Nginx, Vite, test or
  documentation reference needed to change. On Linux and CI the old path resolved to nothing.

#### Navigation contract

`node scripts/generate-ui-source-inventory.mjs` parses **160** authenticated pages across the eight
accounts — Super Administrator 22 · Merchant Administrator 23 · Branch 18 · Human Resource 19 ·
Finance 24 · Front Office 19 · Personnel 20 · Audit 15 — each with section identifier, account, host,
page title, required route, navigation placement and purpose. The parser fails hard on an incomplete
page. Validated: no duplicate section identifier, no duplicate account/route pair, every route
rooted, every account key canonical. The plan **§30 register was parsed independently (160 rows) and
reconciled field-by-field: parity exact.** Every page is recorded `planned`, owned by **UI-07**;
**no route, component or page was created and nothing was marked implemented.**

#### Source inventories

Generated, deterministic and sorted under `docs/frontend/source-inventory/`:

- `role-content.json` — **40** role documents (8 landing · 8 data policy · 8 privacy policy · 8
  terms of service · 8 FAQ), each with path, byte size and SHA-256. All eight canonical role keys
  have all five categories; no role maps to another role's source.
- `brand-assets.json` — the approved primary logo `public/assets/brand/Logo.png` (PNG 500×500,
  `sha256:ada6fb03…`), all six favicons, the `Logo.svg` deletion recorded as `deleted_by_authority`,
  and the eleven remaining files under `public/assets/brand/` classified `present_unreferenced` so
  the inventory is a true statement about the filesystem.
- `landing-images.json` — all **61** supplied images (10/8/9/5/8/6/7/8) with dimensions, aspect
  ratio, byte size, SHA-256 and cross-role duplicate detection. All valid PNG; **0 duplicates**;
  counts match the product-owner baseline exactly.

#### Traceability

`docs/traceability/servana-requirements.csv` 65 → 80 rows. Fifteen UI rows added using the existing
`SRV-*` ID pattern and the closed status vocabulary: four `local_complete` UI-00 deliverables, ten
`architecture_adopted` ADR decisions, and `SRV-UI-AUDIT-001` `deferred_future_phase` to **UI-01**.
No UI-00 row is `verified_complete`. The Phase 23 guard was **extended, not weakened**: `24` joins
the verified phases, `UI-00` … `UI-17` join the known-phase set, `P23_DEFERRABLE_PHASES` replaces the
hard-coded `['24','25','21N']` so UI work can name a real owner phase, and `P23_IN_FLIGHT_PHASE`
advances to `UI-00`. Every existing invariant still passes.

#### Consistency guards added

`tests/Feature/Docs/UiSourceContractTest.php` — **22 tests, 453 assertions**, offline and
deterministic: one canonical plan and one canonical navigation map with provenance; workflow guides
point at the UI authorities and never at a stale path; eight accounts with exact counts; exactly 160
pages; complete unique page specifications; exact §30 parity; **no implementation claimed**; 40 role
documents at canonical directories with no misfiled legal document; the duplicate-landing-directory
question closed permanently; source content matching the inventoried hashes; approved logo with
exact case; `Logo.svg` deletion still in force; six lowercase favicons; brand inventory equal to the
filesystem; 61 images against the approved baseline, each a real PNG correctly filed with no
duplicate; **no landing-image selection made** (the manifest's absence is asserted); all ten ADRs
complete with unique numbers; the binding UI decisions recorded rather than implied; and generated
artifacts reproducible and current against the plan hash.

#### No runtime or visual change

**No route, API, policy, permission, migration, component, style, token, asset or legal byte was
modified.** OpenAPI is untouched. No screenshot was captured and no visual baseline was created.

#### Skipped work and future owners

`UI-01` as-built browser audit (also the owner of the finding that **no served-build provenance was
available at UI-00 kickoff** — `public/build/manifest.json` does not exist) · `UI-02` eight-host
runtime foundation · `UI-03` Magic Link host binding, session family, account switching ·
`UI-04` design tokens, shared components, theme initialiser, fixed footer · `UI-05` content compiler
and asset pipeline · `UI-06` eight production landing pages and the curated image manifest ·
`UI-07` full machine-verifiable 160-page runtime contract · `UI-08 … UI-15` the eight account
experiences · `UI-16` responsive/accessibility/theme/visual release audit · `UI-17` UI performance,
security, deployment and closeout · **Backend Phase 25** — not started.

#### Lifecycle

`UI-00 = local_complete pending PR CI/review/merge`. One atomic completion commit; branch
`plan/role-ui-ux-subdomains` pushed; **no pull request created**; UI-01 not started; backend Phase 25
not started.

### Phase 24 — Performance optimization (`phase-24-performance-optimization`) — `verified_complete` (PR #49 merged `db3827b`)

Off `main` = `13f54a4df54a46abb2928783373383a87ba301d2` (the Phase 23 PR #48 squash-merge).
Proof: `docs/proof/phase-24.md`; benchmark documents under `docs/performance/`.
Plan authority: §80 Phase 24 entry (Correction 24.2), §72, §69, §67, §71, §13, §19, §23–§25,
§28–§30, §64–§65, §68, §73–§76, §80.1, §85.

**Phase 23 reconciled to `verified_complete`** from live Git/GitHub evidence: PR #48 MERGED, final
head `ee2dc2b48d50ff156f8034552d9965bbb4186967`, squash-merge
`13f54a4df54a46abb2928783373383a87ba301d2`, single squash parent
`d010ec50f412dfe97ee1c412362e16bf263c2a4d` (the Phase 22 PR #47 merge), merged
2026-07-27T19:18:34Z, final CI run `30296509464` with Backend/Frontend/Docker/Security/E2E all
SUCCESS, governance comment `5095716132`, `reviewDecision` blank under the PR-specific
solo-maintainer exception (**not** independent reviewer approval), `0` submitted reviews, local and
remote Phase 23 branches deleted. `REM-SCR-002` and `REM-TRACE-001` promoted to `verified_complete`,
along with the three Phase 23 traceability rows. `REM-PERM-002` and `REM-EXP-001` stay open.

**External Gate W re-checked and remains CLOSED** — `docs/integrations/wallet/` does not exist and
neither gate-evidence file is present. Phases **20D-W**, **21R-B** and **21N** stay truthfully
blocked; Phase 24 benchmarks only shipped code and creates no blocked runtime. The §80.1 launch rule
binding 20D-W and 21R-B applies at **Phase 25 exit**, so Phase 24 is executable now.

#### Performance — deterministic dataset harness (Increment 2)

`database/seeders/Performance/PerformanceDatasetSeeder.php` builds a tenant-separated, multi-branch
dataset from the repository's own factories in three documented tiers (`baseline` / `representative`
/ `stress`), selected by the new `config/servana.php → performance.tier`. It refuses to run outside
`local`/`testing` and refuses any database whose name is not disposable, and is deliberately not
wired into `DatabaseSeeder`. Proven on a disposable PostgreSQL 16.14 database `servana_p24_perf`
(118 migrations from zero → seed → measure → dropped; dev database untouched); the `baseline` tier
generated **933 rows**.

#### Performance — queue wait estimator (Increment 4)

**PH24-QUEUE-002 (correctness).** `QueueWaitEstimator` counted personnel who were mid-session as
free capacity, so the advertised wait was **under-estimated**: with one of two eligible personnel in
an `in_progress` session the estimate stayed **45** instead of 90, and with both busy **30** instead
of 60. Capacity was derived from the schedule-only `AvailabilityResolver`, which documents that
"`busy` is NOT computed here"; the authoritative `PersonnelStateProjector` — already used by the
availability read — was never consulted. The estimator now excludes busy personnel from
`active_capacity`. `busy` remains derived and never stored, completing a session restores capacity
automatically, and the deterministic formula, the "Estimate" label, the branch/service/eligibility/
lifecycle constraints and the divide-by-zero floor are unchanged. No state-machine change.

**PH24-QUEUE-001 (N+1).** Measured before the fix: `estimateFor()` **14 queries**;
`recalculateBranch()` **60 queries** for 4 entries and **252** for 16. Capacity was re-resolved per
entry, and `AvailabilityResolver::currentState()` issued one availability query per personnel
because the `$rows` argument it already supports was never passed. Added
`AvailabilityResolver::rowsForMany()` and `PersonnelStateProjector::busyAmong()` — each rule stays
owned by its own service — so capacity costs a **constant four queries** regardless of the eligible
set; `recalculateBranch()` resolves capacity once per distinct service and computes work-ahead by an
in-memory prefix scan over one ordered load. `estimateFor()` **14 → ≤6**.

**PH24-QUEUE-003 (newly discovered).** A statement-level capture then showed three extra SELECTs per
saved entry: Phase 22 made `QueueEntry` searchable, and Scout indexes one model per save,
eager-loading that document's index relations each time. Changed entries are now persisted inside
`QueueEntry::withoutSyncingToSearch()` and the whole set is re-indexed **once**. Search indexing is
not disabled and the index ends in exactly the same state. A 5-entry recalculation went from **22 to
13 statements**; the cost is now `9 + C` for `C` changed entries.

New guards in `tests/Feature/Performance/QueueWaitEstimatorQueryBudgetTest.php` (6 cases): query
count flat in eligible-personnel count, marginal cost ≤1 query per extra entry, search index synced
once per recalculation, constant single-estimate budget, busy exclusion with restoration on
completion, and a finite estimate when every eligible member is busy. Regression: `Scheduling`
**176 passed**, `Search` **173 passed**, Pint **PASS (1684)**, Larastan L8 **no errors (1303)**.

#### Performance — query, index, pagination and N+1 review (Increment 3)

All 70 parameterless `api/v1` collection endpoints were inventoried and grouped by query pattern,
and five `EXPLAIN (ANALYZE, BUFFERS)` plans were captured against a 15 360-row representative
PostgreSQL 16.14 database. Worst query execution **3.025 ms** (merchant-wide client list at deep
offset 400); no disk sort anywhere.

**No index was added and no migration was written.** Every measured filter and sort is already
index-backed or trivially bounded, and the one sequential scan is on a 90-row table where it is the
cheaper plan. A `(branch_id, full_name)` covering index would have saved roughly 0.3 ms per read
while adding write amplification to every client write, so it was rejected on the evidence.

Pagination was proven bounded on every collection: 23 of 44 paginating files use the shared
`ApiPagination` contract (default 25, maximum 100, allowlisted sorts, stable tiebreaker) and the
remaining 21 apply the same bounds via a duplicated clamp. Recorded but deliberately not changed:
the shared contract rejects an over-limit `per_page` with 422 while the duplicated clamp silently
clamps — an API-contract inconsistency rather than a performance defect. Offset pagination is
retained; cursor pagination was not introduced because nothing measured needs it.

New guard `CollectionQueryBudgetTest` asserts query-count **equality** across two result
cardinalities for clients, queue entries, service sessions and appointments, so an N+1 fails on any
hardware.

#### Performance — cache scope (Increment 5)

Re-verified that Servana performs **no application data caching**: the only cache/Redis call sites
in `app/` are the three in `HealthController`, and all 11 named rate limiters are keyed by principal
or IP rather than sharing a global bucket. No cache was introduced. New `CacheScopeGuardTest` fails
if any future phase adds a cache call site without declaring and justifying it, and records the key
dimensions Plan §69 requires.

#### Frontend — per-role content is no longer bundled for every role (PH24-BUNDLE-001)

`content/roleContent.ts` statically imported all sixteen role landing and FAQ documents, so every
importer — including two components that only needed the `LEGAL_DOCS` constant — shipped all eight
roles' copy. Landing and FAQ text now loads lazily per role from the new `content/roleDocuments.ts`
via `import.meta.glob`, the same pattern `content/legalContent.ts` already used for the legal
documents; `roleContent.ts` keeps only constants and image helpers.

A signed-in role now downloads **2** documents instead of 16: **484.3 KB raw / 144.7 KB gzip →
54.8 KB raw / 16.5 KB gzip, a 88.6 % gzip reduction**, with the shared `roleContent` chunk falling
to 0.2 KB. Content is byte-identical and still sourced verbatim from `docs/**`; no legal copy,
branding, navigation or permission changed. `RoleLandingScaffold.vue` gained loading and error
states plus a stale-response guard so a slower request for one role can never overwrite another's.

#### Runtime — production OPcache preloading now actually happens (PH24-OPCACHE-001, -002)

The Dockerfile and `opcache.ini` both claimed production preloading while no `opcache.preload`
directive existed anywhere — `php -i` reported `opcache.preload => no value`. The production image
now preloads via the new deterministic `docker/php/preload.php`, which uses `opcache_compile_file()`
(never `require`) so no top-level application code runs at pool start, sorts its file list for
reproducibility, excludes test/migration/seeder/factory/console code, reads no environment value,
opens no connection, and fails loudly on a broken image. Development is unchanged: preloading is
disabled there so bind-mounted edits stay live.

Verified by running the built image: non-root `uid=1000(servana)`, `validate_timestamps => Off`,
preload file readable, php-fpm reaching `ready to handle connections`, and the pool logging
`compiled 2522 files, skipped 0`.

A second defect was found only by booting that image: the first implementation logged through
`fwrite(STDERR, …)`, but `STDERR` exists only in the CLI SAPI, so under php-fpm the script fataled
and preloaded nothing while still appearing correctly configured. Fixed with `error_log()`, and a
guard now rejects CLI-only constructs in that script. Cold-start timing on this host is reported as
**inconclusive** rather than as an improvement — container boot is dominated by host contention and
the paired runs contradicted each other.

#### Performance — Section 72 verification

Worst-case p95 across three complete runs on the documented representative profile: **reads
120.31 ms against the ≤500 ms target, writes 58.22 ms against the ≤800 ms target**, with a **0 %
error rate over 630 measured requests**. Percentiles are reported per run plus the conservative
worst-run figure, never averaged. Wallet targets remain `blocked_external_gate` and the
availability/RPO/RTO targets remain deferred to Phase 25; none is recorded as a pass, and no Plan
target was lowered.

The latency harness is opt-in (`SERVANA_RUN_BENCHMARK=1`) so shared CI never gates on laptop
wall-clock. CI instead gained a Backend step running the deterministic performance guards
(query-count/N+1 budgets, cache scope, OPcache/preload configuration). No existing required job was
removed or weakened.

**Traceability guard retargeted.** `tests/Feature/Traceability/Phase23TraceabilityTest.php` moved
`23` into `P23_VERIFIED_PHASES` and introduced `P23_IN_FLIGHT_PHASE = '24'`, so the "never
`verified_complete` before the PR merges" invariant now guards Phase 24 instead of the merged Phase
23, plus a new case asserting the in-flight phase is never listed as verified. 14 → 15 cases.

### Phase 23 — Security hardening, responsive/dark/a11y release audit, threat model, traceability (`phase-23-release-hardening-audit`) — verified_complete

Off `main` = `d010ec50f412dfe97ee1c412362e16bf263c2a4d` (the Phase 22 PR #47 squash-merge).
Proof: `docs/proof/phase-23.md`. **PR #48 MERGED** as squash
`13f54a4df54a46abb2928783373383a87ba301d2`; final CI run `30296509464`, five required checks
SUCCESS; governance comment `5095716132`; `reviewDecision` blank, 0 submitted reviews (**not**
independent approval); branches deleted. (The entry below was written in flight; its
"no PR yet" phrasing is superseded by these merge facts.)

**Phase 22 reconciled to `verified_complete`** from live Git/GitHub evidence: PR #47 MERGED,
final head `8dbb2740c9603a75392a32139270f518eb789839`, squash-merge
`d010ec50f412dfe97ee1c412362e16bf263c2a4d`, single squash parent
`1e1b0fd3c9ed76a50e9d47adf1cea0c0222c1408` (the REM-DEP-002 merge), merged 2026-07-26T20:39:50Z,
final CI run `30218560304` with Backend/Frontend/Docker/Security/E2E all SUCCESS, governance
comment `5085264996`, `reviewDecision` blank under the PR-specific solo-maintainer exception
(**not** independent reviewer approval), `0` submitted reviews, both branches deleted.

**External Gate W re-checked and remains CLOSED** — `docs/integrations/wallet/` does not exist and
neither gate-evidence file is present. Phases **20D-W**, **21R-B** and **21N** stay truthfully
blocked; nothing they own is stubbed or simulated here.

#### Security — PH23-SEC-001: `GET /api/v1/staff` had no authorization boundary

`staff.index` carried **no** `EnsurePermission` middleware and `StaffController::index()` made **no**
`authorize()` call, while `StaffProfileResource` returns an **unmasked `phone`** from a plaintext
column. Every authenticated merchant member — Front Office, Personnel, the read-only **Audit** role,
Finance and Branch Manager — could enumerate the branch staff roster **with personnel phone numbers**
(Plan §9.1 personnel-contact extraction; RK-05; §9 rule 17). Root cause: Phase 20F completed without
performing the `staff.view` activation it owned, so the canonical key stayed `implementation_status:
planned` with `owning_phase: Phase 20F` and could not be referenced by middleware; the route, the Form
Request and the policy each deferred authorization to one of the others and none performed it.

Resolved per the **product-owner decision (narrow options endpoint, Phase 20G precedent)**:

- **Activated `staff.view`** across `docs/auth/permission-matrix.yaml` → `PermissionRegistry` → DB
  projection → generated `permissions.ts`, granted to **`hr` only** exactly as Plan §19.3:1481
  specifies (`B|-|A|n/a|-|-|info|-`). `owning_phase` becomes `null` because the schema requires an
  active canonical key to carry none — the historical Phase 20F ownership is recorded here and in the
  proof, not erased. Active **130 → 131**, planned **38 → 37**, catalogue size **168 unchanged**.
- **`StaffProfilePolicy`** gained `viewAny(User)`; `view(User, StaffProfile)` now requires
  `staff.view` + same merchant + accessible branch. `manage()` is **unchanged** — a read key never
  became a management key, and mutations still require `staff.suspend` /
  `branches.manage_users_lifecycle`.
- **New `GET /api/v1/branch/personnel-options`** (`branch.personnel-options.index`), inside the
  existing `EnsureBranchScope` group, gated by the `branch.dashboard.view` the Branch Manager already
  holds — the same key `PersonnelAvailabilityPolicy::view` accepts. Returns **only**
  `{id, display_name}` via a dedicated `BranchPersonnelOptionResource`. **No permission key was
  created and no role grant was widened.**
- **`PersonnelSchedule.vue`** migrated off the HR roster; it now clears options *and* the selection
  when branch context changes. Branch Manager data exposure shrank from the full `StaffProfileResource`
  (with `phone`, `role`, `status`, `primary_branch_id`) to two fields.
- **Search anchor corrected.** `StaffSearchDefinition::canSearch()` moved from
  `branches.manage_users_lifecycle` OR `staff.suspend` to **`staff.view`**, so the type gate and the
  per-record `passesRecheck()` are provably the same authority. A Merchant Admin can no longer open
  `hr.staff-profile` and therefore no longer receives staff results — **search is never a wider
  surface than the page its results link to**. Caught as a real regression (the isolation test passed
  on the pristine base under `git stash` and failed with the change), root-caused, and fixed at the
  source rather than in the test.

Gates on this change: Pint PASS (1 660 files) · Larastan level 8 **[OK] No errors** ·
affected-group backend run **616 passed / 4 skipped / 0 failed** (6 486 assertions) ·
`tests/Feature/Search/` **173 passed** · Vitest **522 passed / 98 files** · ESLint **0 errors,
138 warnings** (exact documented baseline, no new warning) · `vue-tsc` clean ·
`servana:permission-types --check` up to date · `api:contract:check` OK (244 paths, 290 operations) ·
`npm audit` **0 vulnerabilities**.

#### Documentation corrections

- `StaffProfile::$profile_photo_path` is no longer described as "a Phase 23 upload seam": the
  `profile_photo` upload pipeline (magic-byte MIME, ClamAV, private signed download) is **owned and
  already delivered by Phase 10F** (`FilePurposeRegistry`). The note dated from the pre-v4 phase
  numbering; the v4 Phase 23 is a release-audit phase owning no upload workflow.
- `docs/architecture/search/search-catalogue.md` staff row and notes updated to the resolved authority.

#### Security — PH23-EXP-001: export revocation and expiry never reached the file domain

Revoking (or expiring) a finance or audit export set the **export aggregate's** status only. The
generated CSV's `uploaded_files` row stayed `available`/`clean`, and the Phase 10F file routes
authorize on the **file's** lifecycle — so `POST /api/v1/files/{ulid}/download-link` re-issued a
fresh short-lived signed URL for a **revoked** export indefinitely, and an in-flight signed URL kept
streaming it. No guessing is involved: `issueSignedUrl()` returns
`…/files/{uploadedFile}/download?signature=…`, so the caller learns the file ULID from the very link
it was legitimately issued, and the purpose permission it must hold (`finance_export.download`,
`audit.export`) is the one it already used to request the export. Plan §74 requires finance/audit
exports to be revocable; §65 makes "available status" part of download authorization.

Root cause: revocation/expiry was modelled purely on the export aggregate, but the file domain is a
**separate authorization boundary with its own routes** that decides on the file's lifecycle. The
`FileLifecycleStatus::Revoked`/`Expired` states exist for exactly this and nothing wired the export
lifecycle into them — a repository-wide search found one production writer,
`GenerateSubscriptionInvoicePdf` (superseding an old PDF).

Fixed by propagating the terminal state onto the file **inside the same transaction** as the export
transition — `RevokeFinanceExport`, `ExpireFinanceExport`, `RevokeAuditExport`, `ExpireAuditExport`
now call `markLifecycle(Revoked|Expired)` on the attached file, following the existing
`GenerateSubscriptionInvoicePdf` pattern. `ExpireSignedExport` additionally sweeps `revoked` rows past
their retention window so byte cleanup is **not** regressed (revoked rows converge to `expired`, so
the sweep stays bounded). Byte deletion remains solely in the file domain per the §65 storage
boundary. Residual: **REM-EXP-001** — a domain-triggered expiry marks the file `expired`, which the
sweep does not re-select; inert today because neither expiry action is scheduled and the hourly sweep
fires at the same retention instant. Owner **Phase 21N** (§67).

#### Security — PH23-EXP-002: the billing invoice PDF purpose declared no resource permission

`FilePurpose::BillingInvoicePdf` was registered with `permission => null`, `requiresBranch => false`
and `requiresOwner => false`, so `FileAccessService::authorizeView` skipped the permission check
entirely and **tenant membership alone** authorized it. **Front Office and Personnel could download
the merchant's platform subscription invoice PDF** through the generic file routes, bypassing the
Merchant-Administrator-only `merchant.subscription.invoice.download` that guards the domain route.
Every comparable financial purpose declares one (`InvoicePdf → invoice.view`,
`ReceiptPdf → receipt.view`, `FinanceExport → finance_export.download`, `AuditExport → audit.export`,
`DayCloseReport`/`CashUpReport → reports.view`), and Plan §65 lists "resource permission" as a
required component of download authorization.

Root cause: Phase 20B attached the PDF generator and gated the **domain** route but left the registry
entry at its Phase 10F `null` placeholder, and nothing mechanically required a generated purpose to
declare a download authority. Fixed by declaring the **existing** key on the purpose — no permission
was invented and no grant was widened — plus a new guard that fails for **any** generated
(non-uploadable) purpose with neither a resource permission nor owner scope. `EarningsStatement`
passes it legitimately, since `requiresOwner` is its authority.

Three `SubscriptionInvoicePdfDownloadTest` cases then failed. That was a **test-fixture** artefact,
not a product defect: they called `FileAccessService` directly under `TenantContext::bindForJob()`,
which by design carries **no permissions**, with a bare `User::factory()` holding no membership — a
context no download request can have, since every caller of `authorizeDownload` is a controller behind
`ResolveTenantContext`. The fixture now builds a real Merchant Administrator via `activeAdmin()` and
binds through `TenantContextResolver::populate()`, exactly as the middleware does. This strengthens
the tests; no assertion was weakened.

#### Export hardening matrix (Increment 4)

`docs/security/phase-23-export-hardening.md` renders the machine-checked matrix whose source of truth
is `P23_EXPORT_SURFACES` / `P23_NON_DOCUMENT_ROUTES` in
`tests/Feature/Security/Phase23ExportHardeningTest.php`. **22 document surfaces** classified with
their controls, **13 shaped-but-not-document routes** recorded with reasons rather than ignored, and
exactly **2** byte-serving routes — both signature-gated, authenticated, and re-authorized at stream
time. No report-download route exists: `DayCloseReport`/`CashUpReport` generators belong to Phase 21N
(Plan §69), recorded as truthful absence. All 22 required controls carry automated evidence.

Gates on this change: export-hardening guard **12 passed** (59 assertions) ·
export/file/finance/audit/billing/receipt/isolation directories **714 passed / 7 skipped / 0 failed**
(3 287 assertions) · combined 14-group regression **898 passed / 7 skipped / 0 failed**
(8 455 assertions) · Pint PASS (1 666 files) · Larastan level 8 **[OK] No errors** ·
`git diff --check` clean.

#### Traceability — REM-TRACE-001 closed locally; the requirement matrix is now a checked contract

`docs/traceability/servana-requirements.csv` was hand-maintained with no gate, so it recorded intent
at drafting time and was never reconciled. Five distinct drifts were found and fixed against **live**
evidence (routes, policies, tests, proof files, merge commits) rather than historical prose:

- **18 rows** sat at `implemented` although every owning phase (3–9, R2–R4) is merged **and** verified —
  PRs #3–#9/#14–#16 with green CI, a proof file each, Phase V as-built verification (PR #12,
  `c58b64a`) and pre-feature gate closure (PR #20, `7ac20a5`); `docs/PROGRESS.md` records R2/R3/R4 as
  `verified_complete` verbatim.
- **4 rows** were stale against a merged owner: `SRV-PERM-002` and `SRV-AUDIT-005` (Phase 19 PR #32
  `7ef259e2`), `SRV-COMPENSATION-001` (20F PR #39 `f4bc664`), `SRV-COMPENSATION-002` (20G PR #41
  `dcdbfb6`).
- **`SRV-AUDIT-003`** was `partially_implemented` for outstanding Wallet audit emissions, but Plan §70
  states *"integration audit events land with their owning phases (20D-W, 21R-A, 21R-B)"* — they are
  not in this row's scope, and `AuditMutationCoverageTest` mechanically proves every live mutating
  route emits a typed event. **`SRV-AUDIT-004`** claimed `not_implemented` under Phase 25 while the
  scheduled chain verification *and* its bounded redacted failure signal had actually shipped in Phase
  19 Increment 7 (`routes/console.php` registers `audit:verify-chain`
  `->daily()->withoutOverlapping()->onOneServer()`, proven by `AuditChainScheduleTest` and
  `AuditChainFailureSignalTest`). Only the centralized alert transport is Phase 25 — split out as the
  new `SRV-AUDIT-006` rather than left overstating absence.
- **`SRV-PAYMENT-001/002`** carried whole CI histories as narrative prose *inside the `status` cell*;
  moved verbatim into `evidence`.
- **41 references in `automated_tests` named test suites that do not exist** across 6 rows
  (`PayoutRunStateMachineTest`, `PromotionStateMachineTest`, `LargestRemainderAllocationTest`,
  `SalaryProrationTest`, `CommissionCalculationTest`, …) — aspirational names never reconciled to the
  suites that shipped. Each was replaced with the real per-domain suite list. A requirement claiming
  coverage from a non-existent suite is worse than an empty cell.

A **closed seven-value vocabulary** now applies — `verified_complete`, `local_complete`,
`implemented`, `architecture_adopted`, `blocked_external_gate`, `deferred_future_phase`,
`not_applicable` — reusing the lifecycle names the remediation register already uses instead of
inventing wording. `not_implemented`, `partially_implemented` and any prose or multiline status are
rejected. Five new rows model deliberately-absent work with a **named gate and a named absence test**:
`SRV-WAL-002` (20D-W), `SRV-RE-002` (21R-B), `SRV-REPORT-001` (21N), plus `SRV-PERF-001` (24) and
`SRV-DEPLOY-001` (25) as future deferrals and `SRV-SEC-001` for Phase 23 itself. CSV **53 → 60 rows**.

Enforced by new `tests/Feature/Traceability/Phase23TraceabilityTest.php` (14 cases) and the extended
`resources/spa/src/screens/screenInventory.spec.ts` (8 → 13 cases), both added to CI as **named steps**
in the existing Backend and Frontend jobs — no job removed, no check made optional, no network call.
Vocabulary and rules documented in `docs/traceability/README.md`.

#### Security-evidence integrity — PH23-SCAN-001: five static guards were scanning ~89% of the code

`RecursiveIteratorIterator(RecursiveDirectoryIterator(...))` **truncates directory listings** on the
Docker Desktop bind mount this project develops against. Measured in-container: it returned **970 of
1 087** PHP files under `app/` — **117 files, 10.8%, never opened** — and in `tests/Feature/Auth/` it
returned 15 of ~40 starting mid-alphabet, so `PermissionMatrixTest` was invisible while
`file_exists()` returned true for it. `scandir()` recursion and Symfony Finder both enumerate
correctly, which is how the discrepancy was isolated.

Five static-analysis guards were built on it and therefore reported clean results while never reading
part of the code they claimed to cover: the **TM-29 SSRF absence proof** (which asserts it walks every
PHP file under `app/`), `NoDirectProviderIntegrationTest` (Plan §9 rule 20), `FileStorageBoundaryTest`
(Plan §65 storage boundary), the forbidden-capability SPA credential scan, and
`ReferEarnScopePurityTest`. No production code is affected — the defect is in the *evidence*.

Fixed with one shared, deterministic enumeration, `sourceFilesUnder()` in `tests/Pest.php` (scandir
recursion, sorted), adopted by all five guards, **plus a coverage self-check**: the SSRF absence proof
now asserts its own walked count equals an independent Symfony Finder count, so a truncated scan can
never again pass as a clean result. All five guards still pass with 117 more files in scope.

#### Screen inventory and §27.1 specifications

Three metadata defects proven from live evidence and fixed (inventory **124 → 123** entries; **116**
specs on disk = 116 referenced, **0 orphans**, 0 missing):

- **deleted** the orphan generated spec `docs/frontend/screens/finance/finance-dashboard.md` — proven
  stale rather than merely unreferenced: a Phase 11 stub (PR #23, `d098f37`) whose inventory key was
  **renamed** to `finance-task-inbox` by Phase 18B (PR #31, `64bd0a1`), which generated the replacement
  for the same route/layout/roles and left the superseded file behind;
- **removed** the duplicate planned entry `hr-eligibility` — identical domain, layout, roles and
  permissions to the **implemented** `service-eligibility`, which already owns the route name
  `hr.eligibility`; the "availability" half of its title is the implemented `personnel-schedule` (15B);
- **re-attributed** `platform-audit-reports` from Phase 19 to **Phase 21N** — Plan §69 places the whole
  reporting catalogue in 21N, and every Plan §27.3 Audit-role screen is already implemented by Phase 19.

New guard cases: no orphan spec · no **unregistered** planned screen owned by a verified-complete phase ·
the registered release-gap list is **exact** (it fails when the owning phase delivers, forcing removal) ·
every other planned screen names a genuinely unshipped phase · a route-less live screen only for the
declared access-state boundaries.

#### REM-SCR-002 RESOLVED — the two omitted Plan §27.3 launch screens were built

**Product-owner decision 2026-07-27: Option A.** Accepting the gap and closing Phase 23 (Option B) was
declined, and Plan §27.3 was **not** amended. Both screens were delivered on this branch as bounded
corrective remediation for omitted owning-phase deliverables, deliberately **before** the release-wide
responsive / dark-mode / accessibility / E2E audits so those audits cover them rather than an absent
surface. **No migration was added** — both write existing as-built tables.

**Merchant business profile (REM-SCR-002A).** Activated the canonical Plan §19.3 pair
`merchant.profile.view` (`M|-|A|n/a|Y|-|info`) and `merchant.profile.update` (`M|-|R|n/a|Y|-|high`),
Merchant Administrator only, and **retired the legacy duplicate `merchant.profile.manage`**: the matrix
invariant (`PermissionLegacyKeyReconciliationTest`) forbids a legacy key whose canonical successor is
already active, and retirement-on-activation is the precedent Phases 20A, 20B, 20E and 20F each applied
(legacy keys 8 → **7**). Its `merchant_logo` file purpose moved to the canonical write key, and the
dead `MerchantPolicy::manageProfile` — which had no caller anywhere — was deleted.
`GET|PATCH /api/v1/merchant/profile` carry **no `{merchant}` binding**: the tenant is resolved from the
caller's membership, so no request can name another. `UpdateMerchantProfile` locks the row, writes a
7-field allowlist (the same fields first-time setup supplies), and audits `merchant.profile_updated`
(high) with the changed **field names only — never the values**, since the profile carries the
merchant's contact of record. `MerchantProfileResource` exposes ULIDs only and surfaces the logo as
`{id, filename}` — never a path, URL or signature. Uploading continues to use the **existing Phase 10F
scanned pipeline** (`POST /api/v1/files`, purpose `merchant_logo`); no second, unscanned path was
created, and the legacy never-written `merchant_profiles.logo_path` column was deliberately left alone.

**Branch calendar (REM-SCR-002B).** **No permission was activated or invented** —
`branch.calendar.manage` was already active, and was one of only two active keys in the whole matrix
with no consumer anywhere. Four routes inside `EnsureBranchScope`
(`GET|POST /api/v1/branches/{branch}/calendar-exceptions`,
`PATCH|DELETE /api/v1/branches/{branch}/calendar-exceptions/{date}`), each gated by that key, with
`EnsureBillingMutable` on every write and `BranchMutation` classification. `(branch, date)` is the
row's public identity — it has no ULID — and **exactly one exception per date** is permitted. That last
rule is substantive, not cosmetic: `AppointmentBranchScheduleValidator::openWindowFor()` resolves a
date with `whereDate('date', …)->first()`, so two exceptions on one date (which
`UNIQUE(branch_id, date, type)` would permit) would have made the scheduling decision
**order-dependent**; constraining the only surface able to create one keeps that pre-existing latent
ambiguity unreachable. Closure types normalise to a null window and reject supplied times, while
`modified_hours` requires an ordered window — because the validator treats a windowless modified-hours
row as fully **closed**, which would silently contradict the operator.

Nineteen backend cases cover the calendar, including **five runtime-integration cases** proving the new
surface drives the already-shipped scheduling gate (closure blocks, modified hours are honoured
exactly, removal stops blocking, a closure is confined to its own branch and tenant) and one that pins
resolution to the **Nairobi business date rather than the UTC date**, guarding against a
PH23-DET-001-style regression.

Counts: permissions active 131 → **132**, planned 37 → **35**, catalogue 168 → **167** (shrank only by
the retired legacy duplicate), legacy 8 → **7**. Routes 295 → **301**; OpenAPI **247 paths / 296
operations**. Screens `implemented` 98 → **100**, `planned` 7 → **5**, specs 116 → **118**, 0 orphans;
the screen guard's registered-release-gap list is now **empty** and asserted exact, so it fails if
either screen regresses.

Gates: `tests/Feature/Merchants/` + `tests/Feature/Branches/` **67 passed** (301 assertions) · the two
component specs **17 passed** · combined 16-group backend regression **680 passed, 7 skipped, 0
failed** (7 824 assertions) · Vitest **544 passed / 100 files** · ESLint **0 errors, 138 warnings**
(exact baseline) · vue-tsc clean · production build OK · Pint PASS (1 682 files) · Larastan level 8
**[OK] No errors** · `api:contract:check` OK · `git diff --check` clean.

#### REM-SCR-002 as originally opened — two Plan §27.3 launch screens did not exist

Plan §27.3 lists *"merchant profile"* among the Merchant Administrator launch screens and
*"branch profile/**calendar**"* among the Branch Manager launch screens. Neither exists:
`merchant-profile` (owner **Phase 15A**, `verified_complete`) and `branch-calendar` (owner **Phase
16A**, `verified_complete`) are both `planned` with `route: null` and no spec.
`merchant.profile.manage` is an **active** permission key whose only consumer anywhere is the
`merchant_logo` file purpose, and `branch.calendar.manage` is an **active canonical** key with a
**live `branch_calendar_exceptions` table** and zero route, controller, policy call or screen — a
shipped-schema, unshipped-feature gap. No vulnerability and no data exposure: the capability is absent,
not unguarded, and both keys are `revocable_only`. The impact is release completeness — a Merchant
Administrator cannot maintain the merchant profile, and a Branch Manager has no operator-facing path
for branch closures / special hours, which `BranchClosureGuard` and day-open logic depend on.

Building either is Phase 15A/16A feature scope, not release hardening, so **Phase 23 does not invent
it**. Both are registered in the screen guard keyed to REM-SCR-002 so the gap cannot be overlooked, and
Phase 23 remains `in_progress` pending a product-owner decision.

### REM-DEP-002 — npm audit high-severity remediation (`remediation/rem-dep-002-npm-audit`) — verified_complete (PR #46 merged)

Off `main` = `d8a7a15603c22e41354e570f4d2735935468d973` (the Phase 21S PR #45 merge commit).
A **dependency remediation**, not a Plan §80 feature phase, carried on its own branch so the
Phase 22 PR is never asked to absorb an unrelated fix and the audit gate is never weakened.
Register item **REM-DEP-002** is closed. Proof: `docs/proof/rem-dep-002.md`. Governance:
`docs/governance/solo-maintainer-review-exception-pr-46.md`. PR #46
**"REM-DEP-002: Fix npm audit dependency chain"** merged into `main` on 2026-07-26 as squash
commit `1e1b0fd3c9ed76a50e9d47adf1cea0c0222c1408` from final PR head
`b97340802ff8d142f0f7b0d8c0d7e4e65f28ea3d`. Backend, Frontend, Docker, Security and E2E
checks passed. `reviewDecision` remained intentionally blank under the PR-specific
solo-maintainer governance exception; this is not independent reviewer approval. The local and
remote `remediation/rem-dep-002-npm-audit` branches were deleted.

CI's Frontend job ends with `npm audit --audit-level=high` (`.github/workflows/ci.yml:184`),
which exited 1 on `main` with **15 high-severity findings**, failing the Frontend check on every
branch cut from `main`. There were only **two** published advisories —
[GHSA-mh99-v99m-4gvg](https://github.com/advisories/GHSA-mh99-v99m-4gvg) (`brace-expansion <=5.0.7`)
and [GHSA-r28c-9q8g-f849](https://github.com/advisories/GHSA-r28c-9q8g-f849) (`postcss <=8.5.17`);
the remaining 13 entries were transitive propagation through `minimatch`. Exposure was
**devDependencies only** (`axios`, `pinia`, `vue`, `vue-router` are the sole production
dependencies and appear in neither chain); the material impact was CI integrity.

#### Changed

- **ESLint stack upgraded to v10** — the one chain no override can fix, because ESLint 9 pins
  `minimatch@^3.1.5` and `@eslint/eslintrc`, which default-imports it:
  `eslint` `^9.13.0 → ^10.8.0`, `@eslint/js` `^9.13.0 → ^10.0.1`,
  `eslint-plugin-vue` `^9.30.0 → ^10.10.0`, `typescript-eslint` `^8.12.0 → ^8.65.0`.
- **`postcss`** resolved `8.5.15 → 8.5.23` by lockfile refresh; the declared `^8.4.47` range
  already admitted the patched release and is unchanged.
- **`package-lock.json` regenerated** — npm could not transition `eslint-plugin-vue` 9 → 10 in
  place (`ERESOLVE`). Nine further packages re-resolved **within ranges already declared in
  `package.json`**; no range was widened. Full before/after table in the proof.
- **`eslint.config.js`** now declares `globals.browser` explicitly. `eslint-plugin-vue@9`
  supplied it implicitly from its flat base config and v10 does not, which surfaced 74
  `no-undef` errors for `document`, `window`, `HTMLElement`, … This restores the previous
  semantics; `no-undef` remains enabled everywhere.
- **`BillingSettings.vue`** — `let next = index` → `let next: number` in `onKeydown`, where the
  initialiser was dead (every branch reassigns or returns). ESLint 10 promotes
  `no-useless-assignment` into `js.configs.recommended`. Behaviour unchanged.

#### Added

- `vue-eslint-parser` `^10.4.1` — a **peer** of `eslint-plugin-vue@10`, so it must be declared.
- `globals` `^17.7.0` — promoted from transitive (14.0.0) to a direct devDependency.
- Scoped `minimatch: ^10.2.5` **overrides** for `@redocly/openapi-core`, `@vue/language-core`,
  `editorconfig` and `glob` — each verified to use minimatch's *named* exports. These avoid four
  otherwise-forced majors: **`vue-tsc` (2.2.12), `openapi-typescript` (7.4.4), `@vue/test-utils`
  (2.4.11) and `glob` are all unchanged.**
- `docs/proof/rem-dep-002.md`; `REM-DEP-002` in `docs/remediation/register.yaml`.

#### Rejected (with evidence, recorded in the proof)

- `npm audit fix --force` — **downgrades** contract-critical tooling
  (`openapi-typescript@6.7.6`, `@vue/test-utils@2.4.0`).
- Overriding `@redocly/openapi-core` to `^2.40.0` — breaks every `openapi-typescript@7.x`
  with `ERR_PACKAGE_PATH_NOT_EXPORTED: './lib/ref-utils.js'`.
- `vue-tsc` 2 → 3 — surfaces a new `TS6133` in Phase 21S `ClientSms.vue`; the scoped override
  achieves the same audit result with zero feature-code change.

#### Verification

`npm audit --audit-level=high` → **0 vulnerabilities** (exit 0), and 0 at every severity.
ESLint **0 errors / 138 warnings**, *rule-for-rule identical* to the ESLint 9 baseline measured
in a throwaway worktree — the upgrade adds no new error or warning. `vue-tsc` clean;
`api:contract:check` **OK — 242 paths / 288 operations** (byte-identical contract);
Vitest **501/501**; Vite build OK; Playwright **453 passed**; gitleaks no leaks;
`git diff --check` clean; `composer validate --strict` OK; Pint 1611 files; Larastan L8 clean
(1257 files). Vitest and Playwright match the Phase 21S baseline exactly — no test was
changed, skipped or weakened, and **`.github/workflows/ci.yml` is not in the diff**: the audit
step and its `--audit-level=high` threshold are untouched.

**The backend suite is not green, and this change is not the cause.** `php artisan test` reports
**24 failed / 7 skipped / 1982 passed**. Proven pre-existing: `git diff origin/main` contains
**zero** backend files (no PHP, migration, test or composer manifest), and re-running the failing
file against a stashed, byte-identical `origin/main` checkout reproduces **the same 6 failed /
1 passed**. Proximate cause is the `tests/Pest.php:444` helper calling
`POST /queue-entries/{id}/call` on an entry still in `waiting` — a transition
`QueueEntryStatus::allowedTransitions()` forbids by design (`waiting → assigned → called`). The
trigger appears environmental (likely time-of-day personnel availability; these runs executed
23:00–00:00 `Africa/Nairobi`), since Phase 21S recorded 2006 passed / 0 failed on the same
unchanged code days earlier. Flagged for separate investigation and deliberately **not** fixed
here; it does not affect the Frontend job this remediation exists to unblock.

**Residual risk.** `@redocly/openapi-core@1.34.17` is the one consumer left on a `minimatch`
call style incompatible with v10. Its only call site (`readFileFromUrl` → per-URL header
matching) is reachable only for remote HTTP `$ref`s; `docs/api/openapi.json` has **0** remote
`$ref`s and there is no `redocly.yaml`, and it would fail loudly rather than match incorrectly.
Drop the override once `openapi-typescript` supports `@redocly/openapi-core` v2 upstream.

**Follow-on.** REM-DEP-002 no longer blocks Phase 22. The original Phase 22 implementation
commit `edff8c059671b551eec1e6f9617ea3ae6add0d7b` remains preserved while `origin/main` is merged
into `phase-22-search`. The complete Phase 22 gates, including
`npm audit --audit-level=high`, must pass on the refreshed head before push and before the
Phase 22 pull request is created.

#### Increments 6–9 — whole-product responsive, dark-mode, accessibility and determinism release audit

One data-driven matrix — `tests/e2e/phase-23-release-audit.spec.ts` with
`tests/e2e/support/releaseAudit.ts` — audits **every live screen in the inventory**: 100
`implemented` + 18 `phase_11` = **118 screens**, including both REM-SCR-002 screens. The matrix is
derived from `docs/frontend/screens/inventory.json` at run time and a coverage guard fails in both
directions, so a screen delivered later cannot escape the audit and no invented key can pass. The
5 `planned` screens are owned by phases that genuinely have not shipped and are not audited.

Determinism is built in, not retrofitted: a pinned `2026-07-15T09:00:00Z` (12:00 Africa/Nairobi)
clock, fixed 26-character identifiers, and stubbed responses that are pure functions of the
request. No wall-clock date, random value or ambient database state reaches a screen, and
`retries` stays `0` locally so a pass is never retry-masked.

**Responsive (Increment 6)** — 118 screens at 360 / 768 / 1280, navigating once and then resizing
so a live re-layout is proven too. Two defects found and fixed:

- **PH23-RSP-001** — `MerchantProfile.vue` and `BranchCalendar.vue` hand-rolled their inputs and
  omitted the `w-full` the shared `SvInput` carries. A 241 px intrinsic input width propagated up
  `form → SvCard → section → main` and scrolled the whole page at 360 px. Fixed with `w-full` on all
  15 inputs/selects plus `min-w-[8rem] flex-1` on the wrappers of the `flex-wrap` time/reason rows.
- **PH23-RSP-002 (pre-existing)** — `main#main-content` is a flex item with the default
  `min-width: auto`, so it could not shrink below its content and one wide child widened the whole
  document; the audit action heading `branch.calendar_exception_set` is 376 px of unbreakable
  machine token. Fixed with `min-w-0` on `main` in `AppShell.vue` **and** `break-words` on the
  heading in `AuditEventDetail.vue` — `overflow-wrap: break-word` does not reduce min-content width,
  so neither fix works alone.

**Dark mode (Increment 7)** — 118 screens in light and dark; the theme is proven to have actually
applied, no text is transparent or equal to its composited backdrop, and neither theme introduces
overflow. **No product theme defect was found**; no brand token was replaced.

**Accessibility (Increment 8)** — 118 screens × {mobile, desktop} × {light, dark} = **472 axe
analyses under `wcag2a` + `wcag2aa`: 0 serious, 0 critical**, with no rule suppressed anywhere. One
defect found and fixed:

- **PH23-A11Y-001** — on `RegistrationMonitoring.vue` both `role="tabpanel"` elements lived inside
  `SvStateBoundary`, which renders its slot only in the `success` state, so in the loading, empty
  and error states the tabs' `aria-controls` referenced nothing (axe `aria-valid-attr-value`,
  critical). Both panels now always exist with the inactive one `hidden`, the boundary renders
  inside each, and the directory grid moved to an inner wrapper because a `display: grid` class
  outranks the `hidden` attribute.

Behavioural coverage: skip link first and functional, unique landmarks, drawer initial focus /
`Escape` / focus restoration, a visible indicator at every real `Tab` stop, 200 % zoom with no
overflow, and `prefers-reduced-motion` honoured.

**Determinism (Increment 9)** — the audit passes repeated serially, passes concurrently, and the
whole Playwright suite passes. Merchant Profile proves update → save → reload → persisted value;
Branch Calendar proves a future full-day closure and a modified-hours exception survive a reload
with normalized hours, on the pinned Nairobi clock. No sleep, no raised timeout, no retry and no
weakened assertion was added anywhere.

Two findings were **defects in the new audit harness, not in the product**, and were corrected there
with no product change: a contrast probe that read `bg-white/15` over the dark brand header as solid
white, and a focus-ring probe that used programmatic `element.focus()` (which never matches
`:focus-visible`) instead of a real `Tab` traversal.

### Phase 22 — Search (`phase-22-search`) — in_progress

Off `main` = `d8a7a15603c22e41354e570f4d2735935468d973` (the Phase 21S PR #45 merge commit).
Implements Plan **§68** and **§80 Phase 22** under the **§64 / §73 RK-05 / §74 / ADR-010**
contact-protection invariants. **External Gate W re-verified CLOSED before branch creation**, so
20D-W, 21R-B and 21N all remain blocked and Phase 22 is the next executable non-Wallet phase.
Proof: `docs/proof/phase-22.md`.

**D-22-01 — the search gate adds no permission.** The live matrix holds 130 active / 38 planned
keys and **not one is owned by Phase 22**; no `search.*` key exists anywhere. Rather than invent
`search.global.view` or broaden the front-office-only `front_office.search`, Phase 22 resolves the
missing-key question by treating Search as an **aggregator over existing authorities, not as an
independent data authority**. `GET /api/v1/search` is authenticated, tenant-scoped, active-
membership-gated and rate-limited; every result type is admitted only after the server proves the
caller already holds the authority governing that type's own list/detail route, and a caller with
no searchable authority receives a 200 empty collection rather than a 403 (a 403 would be an
existence oracle for the search catalogue). Consequently no permission-matrix key, no
`PermissionRegistry` key, no database projection row and no generated `permissions.ts` entry is
added for search, and no route result depends on frontend authorization.

**Source-of-truth note.** The live Plan's only Search text is **§68** (one sentence) and the
**Phase 22 roadmap entry**; the richer "Search Strategy" detail cited in the phase directive
(`GET /api/v1/search`, TenantContext-injected mandatory filters, SPA never holding a search key,
queued Scout jobs, a `scout:verify-counts` drift check, Front-Office speed search) appears nowhere
in the Plan — live §21 is *Merchant Operational-Status Enforcement*, and the `AS-8` reference in
`.env.example` does not exist either. That detail is therefore adopted as product-owner design
intent (hierarchy rank 12), recorded as such in the proof, and never cited as a Plan section.

#### Added
- **`GET /api/v1/search`** — one read route, five published query parameters (`q`, `types[]`,
  `branch_ulids[]`, `sort`, `limit`) and nothing else. Authenticated, tenant-scoped,
  active-membership-gated, and wired to the **pre-existing** `search` rate limiter (60/min per
  principal, defined since Phase 10 and unused until now). No `EnsurePermission` and no
  `RouteClass`: `RouteSecurityContractTest` classifies non-GET routes only, so this follows the
  same house convention as `clients.index` / `appointments.index` / `staff.index`, which likewise
  authorize in their controllers.
- **Bounded context `app/Domain/Search/`** — 2 enums, 2 DTOs, 1 contract, 9 catalogue definitions
  (8 live types + the shared abstract flow), 6 services, 3 support classes, 1 model trait.
- **Launch catalogue (8 types).** `client`, `staff`, `appointment`, `queue_entry`,
  `service_session`, `invoice`, `receipt` are Meilisearch-indexed; **`served_client`** is Personnel
  own-scope and **never indexed** (D-22-06) — it delegates to the Phase 21S `ServedClientSelector`,
  because indexing a derived "served by" relation would make own-scope correctness depend on index
  freshness, and a stale document there would be a cross-personnel disclosure.
- **Two commands.** `servana:search-reindex` (idempotent upsert, chunked with `chunkById`,
  forward-only — no `--fresh`, no `--flush`, no index deletion — and it syncs index settings FIRST)
  and `servana:search-verify-counts` (read-only drift check that waits for the index to settle, then
  exits non-zero on real drift).
- **Search screen** at `/search`, reachable from all seven merchant-side role navigations, with
  loading / idle / empty / rate-limited / forbidden / error states, a live region, and full keyboard
  operation.

#### Security
- **Three independent layers must agree before a row is returned:** the Meilisearch query carries
  `merchant_id = … AND branch_id IN […]` built server-side from integers only; the candidate ids are
  re-resolved through the model's own tenant-scoped Eloquent query with `BelongsToMerchant` /
  `BelongsToBranch` still applied; and every surviving record re-passes `Gate::allows('view')` — the
  *same* policy call its own detail route makes. Security therefore never depends on the search
  engine being correctly filtered, and a **deliberately poisoned index** (a foreign row written with
  this tenant's `merchant_id`/`branch_id`) is proven to return nothing.
- **The response schema has no contact field at all** (D-22-03) — no `phone`, `phone_masked`,
  `phone_last_four`, `email` or `email_masked` — even though `AppointmentResource`,
  `QueueEntryResource`, `ServiceSessionResource` and `InvoiceResource` all return masked client
  contact today. Making the absence a property of the *type* rather than a per-branch condition is
  what lets one assertion cover every result type at once. `receipt` carries no client name either,
  because `ReceiptResource` exposes no client.
- **The index holds only what it needs to match:** `{id, merchant_id, branch_id, allowlisted text}`.
  `displayedAttributes` is `id` alone, so even a misconfigured index cannot surface a field, and
  `sortableAttributes` is empty on every index so no caller-supplied token can reach an engine sort.
  Every displayed value is read from PostgreSQL during the authorization pass.
- **Exact phone lookup is narrow and non-enumerating.** Only a *complete* number is phone-like
  (`SearchPhoneCandidate`); a partial fragment is not searchable anywhere, because no phone digit is
  indexed. A phone-like term **never reaches Meilisearch**, is resolved through the existing keyed
  HMAC blind index under `client.view` + `front_office.search`, returns the client's name only, and
  is **redacted out of `meta.query`** rather than echoed back.
- **The 21 scope/permission/engine forgery fields are rejected with 422**, not silently ignored — a
  422 is positive evidence that the field has no effect. They are validated in an `after()` callback
  rather than as `prohibited` rules, because per-field rules would make the generator publish all 21
  as *accepted* query parameters (the same generator trap as the Phase 21S F2 finding).
- **`front_office.search` was not broadened and no `search.*` key was created.**
  `docs/auth/permission-matrix.yaml`, `PermissionRegistry`, `docs/proof/phase8-matrix.txt` and the
  generated `permissions.ts` are all **unmodified** by this phase, and `Phase22SearchGateTest` is the
  standing guard on that.
- **Integration payload tables are never indexed** — asserted structurally over the catalogue's
  model classes rather than by convention.
- The search term is **never logged** (a phone-like term would put a phone number in a log line),
  Scout's `identify` is explicitly `false` (it would forward caller IP/id to the engine), and the
  engine host/key never reach a Resource, the OpenAPI document, `api.ts`, or the SPA bundle.

#### Fixed (found by this phase's own tests, before review)
- `ClientSearchDefinition` linked results at `front-office.client-detail`, a route that does not
  exist; the SPA route is `front-office.clients.detail`. The test now asserts the exact route name, so
  a broken result link fails.
- `meta.query` echoed a phone number straight back into the response body. A phone-like term is now
  redacted to `•••`; a non-phone term is still echoed.
- Scout composed a **second** identifier attribute into every real index document (`ulid` alongside
  the builders' `id`), quietly breaking the "a document contains exactly its declared keys"
  invariant. `getScoutKeyName()` now returns `id`, and the invariant is asserted against the **real**
  engine, not only the builder.
- An index with documents but no synced settings made search **silently return nothing** (Meilisearch
  rejects a filter on a non-filterable attribute, and the resolver correctly degrades to "no
  candidates"). `servana:search-reindex` now syncs index settings **first**, making that state
  unreachable through the command; both the failure mode and the fix are covered by tests.
- `servana:search-reindex` reported success while documents were still queued, and
  `servana:search-verify-counts` reported drift that did not exist for the same reason. Both now
  settle the index first through a shared, bounded `SearchEngineTasks::settle()`, so a backfill that
  reports success is queryable and a reported difference is real drift.
- The `search-index` queue had **no consumer**, so observer-driven index updates would never have
  applied. `search-index` is now last in the dev worker's queue list — the minimum wiring Search
  itself requires. `docker-compose.prod.yml` is deliberately untouched (Phase 25 owns deployment; full
  per-queue topology is Phase 21N), and the gap is recorded as a residual risk with
  `servana:search-reindex` as the interim path.

#### Gates
composer validate OK; Pint **1655 files PASS**; Larastan L8 **0 errors (1287 files)**; full backend
**serial 2229 passed / 7 skipped / 0 failed / 13336 assertions** (2006/7/0 at Phase 21S → +223) and
`--parallel` identical; **27 real-Meilisearch tests** against the live `getmeili/meilisearch:v1.10`
service, including the poisoned-index and settings-not-synced cases; OpenAPI **243 paths / 289
operations** (242/288 → +1/+1) with generators proven **byte-identical across the baseline and two
regeneration passes** and `permissions.ts` showing **no diff at all**; ESLint 0 errors / 138 baseline
warnings (no new warning); vue-tsc clean; Vitest **519/519** (501 → +18); build OK; Playwright
**479 passed** (453 → +26) with axe serious/critical **0** at 360/768/1280 × light/dark and at 200%
zoom; `composer audit` no advisories; `gitleaks` no leaks; Docker dev app + prod app + prod nginx all
built. The 7 skips are the pre-existing baseline (3 ClamAV opt-in-profile + 4 threat-model
placeholders); Phase 22 adds none. **No migration and no table.**

#### Dependency gate resolved; post-refresh verification pending (`REM-DEP-002`)

REM-DEP-002 is `verified_complete`. PR #46 merged into `main` on 2026-07-26 as squash
commit `1e1b0fd3c9ed76a50e9d47adf1cea0c0222c1408` from final PR head
`b97340802ff8d142f0f7b0d8c0d7e4e65f28ea3d`. The remediation branches were deleted and
`reviewDecision` remained intentionally blank under the PR-specific solo-maintainer
governance exception. This is not independent reviewer approval.

The Phase 22 implementation commit `edff8c059671b551eec1e6f9617ea3ae6add0d7b` remains
preserved. All Phase 22 gates, including `npm audit --audit-level=high`, must pass on the
refreshed merge head before push and before the Phase 22 pull request is created.

### Phase 21S — Personnel Bulk SMS to Personally Served Clients (`phase-21s-personnel-bulk-sms`) — verified_complete

**Merged.** PR [#45](https://github.com/ikrome002-design/servana/pull/45) "Phase 21S: Implement
personnel bulk SMS" merged into `main` as `d8a7a15603c22e41354e570f4d2735935468d973`
(== `origin/main`) on `2026-07-23T09:13:10Z`. Implementation commit
`9d2c547a4a8e8af76a80bc138ae0b608e448dfe7`; CI-fix commit
`34a5921ca5b2f4502e20172c10ed472d7d416954`; final PR head `dc48d095529757dd1282ad5a8659e8e087cbc2a8`.
Final CI run [29992575586](https://github.com/ikrome002-design/servana/actions/runs/29992575586) —
`pull_request` on the final head, conclusion `success`, all five required jobs SUCCESS (Backend,
Frontend, Docker, Security, E2E — Playwright). `reviewDecision` **blank** under the PR-specific
solo-maintainer governance exception
([comment 5056479540](https://github.com/ikrome002-design/servana/pull/45#issuecomment-5056479540)) —
**not** independent reviewer approval. Local and remote `phase-21s-personnel-bulk-sms` branches
deleted. **REM-SMS-001 → `verified_complete`** on the merge; **REM-SMS-002** stays open (deferred
live SMS provider/callback verification, before Phase 25). Reconciled from `local_complete` on the
`phase-22-search` branch.

Off `main` = `b5a8733616a4603996e18695db31528299cdf8d7` (the Phase 21R-A PR #44 merge commit).
Implements Plan **§64**, **§80 Phase 21S**, **§13.13** canonical DDL, **§19.3/§19.4**, **§20**,
**§22**, **§24.5**, **§70**, **§73**, **§74**; **ADR-010**, **ADR-005**. Closes **REM-SMS-001**
(final closure on merge) and opens **REM-SMS-002** (deferred live-provider verification, before
Phase 25). Proof: `docs/proof/phase-21s.md`. Single completion commit created and pushed;
`origin/main…HEAD = 0 1` at local completion; subsequently raised as PR #45 and merged — see the
`verified_complete` closure evidence above.
Final local gates all green (new IDE session, reran from the final tree): full backend serial
**2006 / 7 skipped / 0 failed / 12414 assertions** and `--parallel` identical; disposable PG16.14
proof (0 forbidden tables, dev DB untouched); OpenAPI **242 paths / 288 operations** deterministic;
Vitest **501/501**; Playwright **453 passed**; Pint / Larastan L8 / npm audit / composer audit /
gitleaks all clean; Docker dev + prod (app, nginx) built. Closure fixes: F1 Pint style on two 21S
test files; F2 stale committed OpenAPI carried `phone_encrypted` after the SMS Form Requests moved
denylist→allowlist (regenerated — `phone_encrypted`/`phone_index` gone, counts unchanged); F3
unrelated Playwright load-flake, reran clean.

**Contact protection is the phase-defining invariant.** ADR-010 and Plan §19.4 make personnel
contact export non-existent, not merely unauthorised — no schema field, no endpoint, no permission,
no UI control, and no response, log or audit row from which a phone list could be reconstructed.

#### Added
- **Four additive tables** (`personnel_sms_campaigns`, `personnel_sms_recipients`,
  `sms_delivery_attempts`, `sms_billing_entries`) with five database triggers: campaign
  snapshot-immutability past `draft` + terminal finality; recipient snapshot-immutability at all
  times + terminal finality; recipient no-delete; attempt append-only; billing-entry
  monetary immutability + terminal finality.
- **Bounded context `app/Domain/Messaging/Sms/`** (Plan §10.1): 9 actions, 3 clients + 1 DTO,
  7 enums, 3 exceptions, 1 job, 4 models, 4 services, 7 support classes, 4 value objects.
- **Own-scope served clients** — `ServedClientSelector` defines "personally served" as *at least
  one COMPLETED service session performed by this staff profile*, with the merchant and branch
  pinned explicitly in the `EXISTS` sub-query (a raw sub-query does not inherit the model global
  scopes). Search is allowlisted to the client NAME with LIKE metacharacters escaped; there is no
  phone or email search path, because either would confirm whether a guessed number belongs to a
  client.
- **Advisory preview / authoritative confirm** — the SAME evaluator runs at both, so a consent
  withdrawal, an archival or a lost session between them changes the outcome and confirm always
  wins. Confirm re-prices from the survivors, refuses entirely when none survive
  (422 `no_eligible_recipients`), snapshots consent, creates the single provisional charge, and
  queues delivery only in `DB::afterCommit`.
- **Duplicate confirm sends once, three ways over:** `EnsureIdempotentRequest` replays a repeated
  key; the action is an idempotent no-op past `confirmed`; and
  `sms_billing_entries_live_campaign_unique` makes a second live charge impossible under
  concurrency.
- **Provider adapter** — `SmsProviderClientInterface` + `FakeSmsProviderClient` (bound whenever the
  integration is disabled or incompletely configured, and **unconditionally in `testing`**) +
  `HttpSmsProviderClient` (fails closed on any missing base URL, API key, sender id or contract
  version). CI physically cannot reach a live provider. The fake records destinations as SHA-256
  digests only, so no plaintext number enters a test artefact or a failure diff.
- **Retry policy stored, not inferred** — `sms_delivery_attempts.result_class` is the decision
  input, so transient-vs-permanent is provable from the database without a partner.
  `invalid_recipient` and a provider-reported `opted_out` are PERMANENT and never retried (retrying
  an opt-out would be a consent violation); everything else retries with capped exponential backoff
  and dead-letters at HIGH severity.
- **Ten typed audit events** (`personnel.sms.*`) carrying campaign ULIDs, counts, safe exclusion
  reason codes, money in minor units and the provider result class — never a phone, never a client
  identity, never the message body. Suppression is ONE aggregate event per campaign, because a
  per-client audit row would itself be a record of who was contacted.
- **Minimal Plan §20 entitlement runtime** — see *Fixed* below.

#### Changed
- **Two canonical permissions activated** (128 → 130 active, 40 → 38 planned):
  `personnel.my_served_clients.view` (own scope, `allow_read` in billing read-only, no entitlement)
  and `personnel.my_sms.send` (own scope, entitlement `sms`, blocked in billing read-only, `warn`
  severity). Both are `non_overridable` and granted to **Personnel only**. No legacy key retired,
  no contact-export key created.
- **Frontend:** new `personnel.sms` screen (`ClientSms.vue` + `personnelSmsStore.ts`), and the two
  previously-`planned` Personnel navigation rows are now `live` and point at it.
- **OpenAPI 235 → 242 paths / 280 → 288 operations** — exactly the eight new personnel own-scope
  routes. No export/download/print/copy route exists, and no provider receipt route ships.

#### Fixed
- **The Plan §20 entitlement gate had no runtime.** Phase 20A shipped `PlanContextResolver` +
  `ResolvePlanEntitlement` and bound the interface to `UnboundPlanContextResolver` ("Phase 20B
  provides the real implementation"); Phase 20B shipped `merchant_subscriptions` but never replaced
  the binding, so `resolveActivePlan()` returned `null` for every merchant and **no entitlement
  could ever resolve**. Phase 21S is the first phase with an entitlement-gated permission, so the
  gap became load-bearing. Added `SubscriptionPlanContextResolver` (reads the single non-terminal
  subscription; terminal records are history, never an entitlement source) and the opt-in
  `EnsureEntitlement` middleware. Blast radius is exactly Phase 21S: nothing else consumed the
  resolver, and a test asserts the gate is attached to the four SMS composition routes and no
  others.
- **`personnel.my_served_clients.view` owning phase corrected.** The matrix said `Phase 21N` and
  the navigation YAML said `Phase 15A`, but Plan §64 and the §80 Phase 21S entry both place the
  served-clients view inside 21S, and the §80 Phase 21N entry covers only queues/notifications/
  scheduled reports. The Plan is authoritative; the row's ATTRIBUTES are unchanged.

#### Security
- **No endpoint returns bulk full phone numbers.** The only column holding a full number is
  `personnel_sms_recipients.phone_encrypted` — encrypted at rest, `$hidden`, referenced by exactly
  one class immediately before the provider call, and **NULL** for any recipient excluded at
  composition (Plan §74 data minimization).
- **Redaction is defence in depth, three layers:** `SmsProviderPayloadRedactor` strips labelled
  credentials/senders/bodies/emails; `stripDigitRuns()` removes ANY run of 7+ digits however
  punctuated; and `sms_delivery_attempts_redaction_check` rejects the row outright if one survives.
  A provider that echoes the destination MSISDN in an error cannot leak it into Servana.
- **Guessed export-shaped routes** (`/export`, `/download`, `/print`, `/copy`, `/csv`, `/contacts`,
  `/phones`, …) 404 exactly like any unknown path **and** record
  `personnel.sms.export_attempt_blocked` at HIGH severity. The detector is scoped to the SMS /
  served-client surface, so a mistyped legitimate download is not misreported as contact
  extraction.
- **Anti-enumeration:** a foreign client, an absent ULID and another branch's client all report the
  same `unknown_client` code, and exclusions are returned as reason-code → count maps, never as a
  per-client list.

#### Deferred / Not in scope
- Wallet payment runtime, Integrations Health screen, R&E qualification/inbound reconciliation
  (21R-B), notifications / queue topology / scheduled reports (21N), search (22), release-wide
  audits (23), performance (24), deployment (25). Owner phases are listed in `docs/PROGRESS.md`.
- **Live SMS provider verification is deferred (`REM-SMS-002`)**: the Plan pins no provider, so no
  credentials, no result-code map, no per-segment tariff and no authenticated delivery-receipt
  contract exist. **No receipt endpoint ships** — Plan §24.1 forbids an unverifiable provider
  webhook. Must close before Phase 25 exit.
- **Scheduled retention purge** of aged delivery snapshots (Plan §74 "retained per policy then
  purged") is scheduler work owned by **21N**; `personnel_sms_recipients_no_delete` means that
  purge must be an explicit, audited job rather than an ad-hoc DELETE.
- **Rolling a `billable` entry into a subscription invoice line** is owned by the billing phase that
  aggregates SMS charges; the nullable FK to `subscription_invoice_items` is the waiting seam.

#### Changed (predecessor reconciliation)
- **Phase 21R-A reconciled `local_complete pending PR CI/review/merge` → `verified_complete`.**
  PR #44 MERGED into `main` as merge commit `b5a8733616a4603996e18695db31528299cdf8d7` (GitHub
  **merge-commit** strategy, not squash) at `2026-07-22T10:17:57Z`; base before 21R-A
  `6047835b3a388fff5cc92a13370963635700f5e3`; implementation head
  `a9ee4445d56be29217c9db146d585228bf3f27ed`; final patched head
  `7b7cdb342ffa37df09ac91a030d8417746266710`. Final CI run `29909918754` — Backend, Frontend,
  Docker, Security and E2E — Playwright all SUCCESS. `reviewDecision` blank under the
  solo-maintainer governance exception (**not** independent approval); governance evidence posted
  as PR comment `#issuecomment-5044610118`. Remote branch deleted by the merge; stale local branch
  deleted. `REM-RE-002` stays **open** (no R&E sandbox credentials; fixture-verified only) and must
  close before Phase 25.

### Phase 21R-A — Citrus Refer & Earn Referral Capture, Outbox, Signed Delivery (`phase-21r-a-referral-capture-outbox`) — verified_complete (PR #44 merged as `b5a8733`)

Off `main` = `6047835b3a388fff5cc92a13370963635700f5e3` (the Phase 20H PR #43 squash merge). Implements
**Servana's own side** of the Citrus Refer & Earn source-product contract (Plan §58A, §58B.1
`merchant.*` rows only, §58B.2, §13.17, §25.6, §17.1, §9 rules 22–24, §10.1, §12.1 item 5, §80 Phase
21R-A; ADR-013, ADR-015). Servana owns referral capture, the local immutable snapshot, its own
merchant lifecycle facts, the transactional outbox, signed delivery and delivery evidence. **Citrus
Refer & Earn owns** referrer accounts, referral codes as system of record, campaigns, reward rules,
reward calculation, the reward ledger, referrer payouts and reward statements — **none of which is
built here**. Proof: `docs/proof/phase-21r-a.md`.

#### Added
- **Three additive tables** (`referral_snapshots`, `re_outbound_events`, `re_event_deliveries`) with
  four database triggers: capture-evidence + terminal-status immutability on the snapshot, append-only
  and no-delete on the outbox, append-only on the delivery log. The outbox `event_type` CHECK admits
  **only** the five Phase 21R-A `merchant.*` types, so a 21R-B catalogue row is rejected by the
  database itself.
- **Bounded context `app/Domain/Integrations/ReferEarn/`** (Plan §10.1): 6 actions, 3 clients + 3 DTOs,
  6 enums, 2 exceptions, 3 jobs, 3 models, 1 observer, 6 support classes.
- **Referral capture at self-registration** — `?ref=`, central-redirect and manual entry; deterministic
  normalization; encrypted raw code; allowlisted non-PII landing metadata; at most one snapshot per
  merchant; malformed codes stored as `invalid_format` evidence and **never** sent to R&E.
- **Transactional outbox** — `EnqueueProductEvent` refuses to run outside its source fact's
  transaction, applies the §58B.1 emission-scope rule, allocates a per-merchant monotonic
  `sequence_no` under a transaction-scoped advisory lock, and computes `content_sha256` over canonical
  JSON so every retry signs byte-identical content.
- **Signed delivery** — `CitrusEventSigner` implements the Plan §9 rule 22 canonical string verbatim
  and the full `X-Citrus-*` header set with `Idempotency-Key = event_id`; `DeliverProductEvent`
  claims under a row lock, preserves per-merchant ordering, routes responses per §58A.2
  (202 → delivered; 409 → dead-letter + high-severity audit; 422 → dead-letter; 401/403 → retriable +
  alert; 429/5xx/timeout → backoff), and records every attempt with a redacted, 512-char-bounded body.
- **Five `merchant.*` event types** with committed JSON Schemas
  (`docs/integrations/refer-earn/schemas/*.v1.json`, all `additionalProperties: false`).
  `merchant.status_changed` carries a reason **category** only; `merchant.identity_snapshot_changed`
  carries a SHA-256 digest and a changed-field **count**, never a raw identity value.
- **Four audit events** — `re.referral_captured`, `re.attribution_confirmed`,
  `re.attribution_rejected` (info) and `re.event_dead_lettered` (high).
- **Registration UI** — optional referral field, `?ref=` pre-fill, dismissible "applied" notice,
  advisory (never blocking) format hint. No referrer identity is displayed, because Servana holds none.
- **Documentation** — data dictionary rewritten; two state-machine specifications;
  `credentials-receipt.md` and `contract-pins.md` recording exactly what is and is not pinned.

#### Changed
- **Phase 20H reconciled `in_progress → verified_complete`** (PROGRESS roadmap row + Phase 20H section
  + this file), recording PR #43 squash merge `6047835…`, implementation head `309057c…`, test-only CI
  repair `16c368a…`, governance head `9824e46…`, final CI run `29890786464` (Backend, Frontend, Docker,
  Security, E2E — Playwright all SUCCESS), merged `2026-07-22T04:27:01Z`, `reviewDecision` blank under
  the documented PR-specific solo-maintainer governance exception (**not** independent reviewer
  approval), and local + remote Phase 20H branch deletion.
- **`RegisterMerchant`** takes an optional referral intent and performs capture + the two registration
  events **inside** its existing transaction; the validation job is dispatched only **after** commit.
- **`CompleteFirstTimeSetup`** and the three merchant status-governance actions each enqueue their
  event inside their existing transaction. The governance actions gained an optional
  `MerchantStatusReasonCategory` (default `manual`); no as-built request supplies one, so every 21R-A
  emission is `manual` — a conservative default rather than an inference from operator prose.
- **`docs/architecture/data-dictionary/refer-earn-integration.md`** rewritten against §13.17, and a
  drift corrected: `re_inbound_requests` was labelled Phase 21R-A; Plan §13.17, §12 and §80 all place
  it in **21R-B**. Documentation only — the table does not exist.
- **`docs/traceability/servana-requirements.csv`** — new `SRV-REFERRAL-001` row; the Phase 20H row
  reconciled to `verified_complete` (and its missing `evidence` column, a pre-existing defect,
  filled in).
- **`docs/remediation/register.yaml`** — `REM-RE-001` `not_started → in_progress`; new **`REM-RE-002`**
  deferred-verification item for the absent R&E sandbox credentials.

#### Fixed
- No pre-existing product defect is fixed here; the only corrections to shipped material are the two
  documentation inaccuracies recorded above (the data-dictionary phase label and the truncated
  traceability row).
- Two defects **in this phase's own work** were caught before commit and are recorded rather than
  quietly amended: (1) `EnqueueProductEvent` wrote the outbox row but nothing dispatched
  `DeliverReOutboxJob`, so the outbox would never have delivered — now dispatched `afterCommit`;
  (2) the first test for that dispatch asserted "nothing pushed during a rolled-back transaction",
  which `Queue::fake()` cannot express because it records pushes immediately and ignores
  `afterCommit` — the assertion was testing the fake, and was rewritten to assert the dispatch flag.

#### Tests
- 11 new backend feature files, 1 unit file, 1 Playwright spec, 1 test-support class, and 9 added
  Vitest cases. Highlights: transactional atomicity (rollback ⇒ no snapshot, no event); a **real
  fault injected** into the capture step proving registration still succeeds (Plan A-19); exhaustive
  state-machine transition sets; canonical-hash stability; retry with the same event id **and** the
  same body hash; 409/422 dead-lettering; per-merchant ordering; schema validation of every emitted
  payload; a forbidden-field scan of the payload builder's tokenized source; and a scope-purity guard
  that fails the moment 21R-B, Wallet runtime, or R&E reward logic appears.

#### Security
- **Gate W recorded CLOSED** before branch creation: `docs/integrations/`,
  `docs/integrations/wallet/` and `gate-w-evidence.md` are absent, so Phase 20D-W remains blocked and
  **no Wallet runtime is introduced by 21R-A**.
- **Signing fails closed** (ADR-015). The algorithm identifier is deliberately **unset** — hardcoding
  HMAC-SHA-256 without an authoritative contract pin is what ADR-015 forbids — and
  `CitrusEventSigner` raises on a missing or unknown algorithm, key id or secret rather than guessing.
  It also refuses to sign a body whose hash does not match the stored `content_sha256`.
- **The transport itself fails closed.** `HttpReferEarnClient` is bound only when the integration is
  enabled **and** base URL, algorithm, key id and secret are all present; anything less binds the
  deterministic `FakeReferEarnClient`, so CI and local runs physically cannot reach a live partner
  (Plan §81 rule 21).
- **No secret has a default and none is committed.** Every credential is `env()` with a `null`
  default; `.env.example` carries empty placeholders; `gitleaks` reports no leaks.
- **Redaction (Plan §24.5).** The decrypted referral code is `$hidden` on the model and never audited
  or logged; partner response bodies pass through `DeliveryResponseRedactor` (key-shaped values,
  emails, MSISDNs, referral codes and long hex runs redacted **before** truncation, so a secret cannot
  survive by sitting past the cut); signatures, nonces and key ids are never stored or logged.
- **Data minimization (Plan §9 rule 23).** No referrer identity column exists anywhere; payloads are
  built from an explicit per-type allowlist, never a model spread; unreferred, `invalid_format` and
  `rejected` merchants stream nothing at all.

#### Documentation
- `docs/proof/phase-21r-a.md` — full phase proof (preflight, Gate W decision, entry criteria, inventory,
  schema/state-machine/capture/outbox/signing/redaction/isolation evidence, scope-purity audit).
- `docs/architecture/state-machines/referral-snapshot.md` and `…/re-outbound-event.md` — the two named
  mandatory state-machine specifications (Plan §25.1).
- `docs/architecture/data-dictionary/refer-earn-integration.md` — rewritten against §13.17, with the
  Phase 21R-B tables clearly marked specification-only.
- `docs/architecture/migrations/manifest.yaml` — three `owner_phase: "21R-A"` entries.
- `docs/integrations/refer-earn/credentials-receipt.md` — records truthfully that **no** credential,
  product code or algorithm was issued, and the custody rules that bind when they are.
- `docs/integrations/refer-earn/contract-pins.md` — what is pinned from the Plan versus what is
  explicitly **UNPINNED** and fails closed (Plan §81 rule 23).
- `docs/integrations/refer-earn/schemas/` — five event schemas plus a shared envelope reference.

#### Deferred / Not in scope
- Wallet payment runtime, subscription payment events, qualification engine, inbound R&E reconciliation
  surface, `re_activity_rule_versions` / `re_qualification_periods` / `re_qualification_decisions` /
  `re_inbound_requests`, R&E reward/referrer/campaign/payout/statement logic, personnel SMS,
  notifications/reports, search, release-wide audits, performance, deployment. Owner phases are listed
  in `docs/PROGRESS.md`.
- **The shared Integrations Health screen (§12.1 item 4) is deferred to Phase 20D-W**, which owns both
  the screen and its `platform.integrations.health.view` permission. Its Wallet panels cannot be built
  while Gate W is closed, and Plan §0 forbids stubbing a Wallet capability; building only the R&E panel
  would activate a 20D-W-owned permission and ship a half-populated shared screen.
- **Live R&E sandbox verification is deferred (`REM-RE-002`)** under the Plan §80 Phase 21R-A
  entry-criteria fallback, and must close before Phase 25 exit.

**Closed:** PR #44 MERGED into `main` as **merge commit** `b5a8733616a4603996e18695db31528299cdf8d7`
(GitHub merge-commit strategy, **not** squash; implementation `a9ee4445d56be29217c9db146d585228bf3f27ed`;
CI-stabilization / final PR head `7b7cdb342ffa37df09ac91a030d8417746266710`; merged
`2026-07-22T10:17:57Z`; final CI run `29909918754` — Backend, Frontend, Docker, Security,
E2E — Playwright all SUCCESS; `reviewDecision` blank under the solo-maintainer governance exception,
**not** independent approval, with governance evidence posted as PR comment
`#issuecomment-5044610118`; remote branch deleted by the merge and the stale local branch deleted).
Reconciled to `verified_complete` during Phase 21S Increment 1.

### Phase 20H — Payout Runs and Earnings (`phase-20h-payout-runs-earnings`) — verified_complete (PR #43 merged)

Off `main` = `1879110de6cb1d73ef82403dd7007cca447f8c5c` (the PR #42 dependency-remediation squash merge;
originally branched from the Phase 20G PR #41 squash merge `dcdbfb6…` and **refreshed** onto the
remediated `main` with `git reset --keep origin/main` during Increment 7 — no code churn). Financial
phase (Plan §62/§63/§13.12/§25.4/§25.5/§65/§80; Correction 19.6–19.9). **Consumes** the 20G ledgers
(`salary_ledger`, `commission_ledger`, `compensation_adjustments`) into internal payout workflow +
personnel earnings surfaces. **Servana moves no money** — no Wallet/provider runtime, no
STK/PayBill/Till/C2B/Daraja/callbacks, no settlement; mark-paid records an **external** payment and
never depends on Gate W (CLOSED). Specification-first: H1–H18 resolved before any migration
(`docs/proof/phase-20h.md`).

**Closed:** PR #43 MERGED into `main` as squash commit `6047835b3a388fff5cc92a13370963635700f5e3`
(implementation `309057c2f29e492bbc2602714d9c7e52ea1014b4`; governance / final head
`9824e463273ffb6d8b089c6cef683b165cdc8c25`; merged `2026-07-22T04:27:01Z`; final CI run `29890786464`
— Backend, Frontend, Docker, Security, E2E — Playwright all SUCCESS; `reviewDecision` blank under
`docs/governance/solo-maintainer-review-exception-pr-43.md`, **not** independent approval; local +
remote branches deleted). The initial PR #43 Backend failure was repaired **test-only** in
`16c368a96dbd3d53a5bb7fda8a3b39e55ac46b92` ("test: update permission expectations for phase 20h"),
touching only `tests/Feature/Auth/PermissionMatrixTest.php` (added the 16 grants 20H activated) and
`tests/Feature/Auth/PermissionDatabaseProjectionTest.php` (swapped the now-active
`payout_run.mark_paid` fixture for the still-planned `personnel.my_sms.send`, Phase 21S). No
implementation permission truth changed; no test weakened or skipped.

- **Increment 1 (verification + reconciliation + specification) — in progress.** Verified PR #41
  MERGED (`dcdbfb6` == `origin/main`; five CI checks SUCCESS; solo-maintainer exception, not
  independent approval); **reconciled Phase 20G `local_complete pending PR → verified_complete`**
  (PROGRESS + roadmap row + this file), preserving the governance truth. Gate W confirmed **CLOSED**
  → 20H is the next executable phase. Created branch `phase-20h-payout-runs-earnings` off the verified
  20G merge.
- **Key resolutions:** H6 high-value threshold = existing `merchant_subscriptions.high_value_payout_threshold_minor`
  (Phase 20A) — snapshot source, no new substrate, nothing hardcoded (null ⇒ ordinary approval).
  Tables `personnel_payout_runs`/`personnel_payout_items`/`earnings_queries` (Plan §13.12) + three
  **expand** FKs adding `payout_item_id → personnel_payout_items` to the 20G ledgers. Schema-completion
  D-H3-1 adds `currency` to runs/items (single-currency run) to honour the no-cross-currency
  invariant. Ledger claim at **submit/freeze** (D-H3-2), released on reject/cancel, `paid` at
  mark-paid. Earnings statements reuse the existing 10F `earnings_statement` file purpose (no schema
  change). Earnings-query **respond = Finance** per the authoritative matrix (D-H12-1). 16 planned
  Phase 20H permission keys activate in Increment 5 (active 112→128, planned 56→40 — live count).
- **No blocking conflict; no product-owner decision required.** No migration, no commit, no push, no
  PR yet.
- **Increments 2–4 COMPLETE + green (backend):** schema (6 migrations + 3 expand FKs), enums, models,
  factories, state machines, freeze guard; payout domain (10 actions + eligibility selector + snapshotter
  + 14 audit events; reversal netting verified; no money movement); earnings domain (`PersonnelEarningsReadModel`
  own-scope overview/tabs/history/terms; on-demand idempotent immutable earnings statements via the 10F
  file subsystem; earnings queries with correction-via-`compensation_adjustment` only + `…000007`
  statement-link migration). Pint clean; **Larastan L8 0 errors** throughout; targeted + affected
  regressions green.
- **Increment 5 COMPLETE + green (API surface + generated contracts; no commit):** 16 canonical keys
  activated across YAML/PHP registry/DB/`permissions.ts`/`phase8-matrix.txt` — **active 112→128, planned
  56→40, no legacy retirement** (the Inc1 estimate 113→129 reconciled to the authoritative live count).
  2 new `StepUpAction` cases (`PayoutVerify`, `PayoutHighValueApprove`); `PersonnelPayoutRunPolicy` +
  `EarningsQueryPolicy`; 16 Form Requests (server-owned fields prohibited; `paid_date` not future;
  correction only on resolve); masked Resources (presence-only external ref, source counts not ledger ids,
  integer minor money); 6 thin controllers + `MerchantCompensationSummaryReadModel`; **25 routes** (HR
  branch-mutation draft workflow; Finance/MA financial-mutation verify/approve/reject/mark-paid/high-value +
  query-respond, MFA group + fresh step-up on verify/approve/mark-paid/high-value + Idempotency-Key on
  every financial route; Personnel own-scope reads + statement generation `tenant_mutation` +
  `EnsureBillingMutable`, download via the existing 10F `files.*` endpoints). Audit map extended (12
  mutation routes). OpenAPI **235 paths / 280 operations** (23 new); generated `api.ts`/`permissions.ts`
  regenerated; contract + permission-type checks green; **deterministic (hash-verified) second
  generation.** Gates: Phase20H API 14+11+6; `--group=auth` 76, `--group=compensation` 478,
  `--group=security --group=audit` 205, file/receipt/manifest/tenancy 30; OpenApiContract byte-current.
  Pint clean; **Larastan L8 0 errors (1145 files)**; git diff --check clean. **No frontend, no Wallet/
  provider, no money movement, no notification center, no scheduled report delivery.**
- **Increment 6 COMPLETE + green (frontend; no commit):** 5 screens (HR/Finance payout runs, Merchant
  compensation summary + high-value approval, Personnel earnings/statements/queries, Finance earnings-query
  responder) + 4 Pinia stores typed from generated `api.ts`; routes + 4 nav placeholders flipped live +
  `finance.earnings-queries` added; 4 inventory entries flipped implemented + 1 added; §27.1 specs +
  `inventory.yaml`/`role-navigation.yaml` regenerated. Financial UX: Idempotency-Key mint/reuse/remint;
  step-up-required safe states; float-free money parser; HR never verifies/approves/marks-paid; Finance
  mark-paid records an EXTERNAL payment (moves no money; raw ref never re-displayed); MA never marks-paid;
  Personnel own-scope (no staff selector; authorised signed statement link); responder additive-correction
  only; no Wallet/provider wording. **DEF-20H-001** (authorized contract-truth fix): `paid_at`/
  `responded_at` made genuinely nullable in api.ts (JSON byte-identical; OpenAPI unchanged 235/280).
  Gates: **Vitest 435→481**, ESLint 0 / vue-tsc clean / build PASS; **Playwright 397→416** (responsive
  360/768/1280, 200% zoom, keyboard+Escape, axe serious/critical 0 light+dark; role denial); backend
  contract reruns 76 passed (OpenApiContract byte-current; Phase20H API; route-security; idempotency;
  audit; permission parity; NoDirectProvider; file download); **Pint clean; Larastan L8 0 errors**. No
  frontend Wallet/provider/money-movement/notification/scheduled-report. Lifecycle **in_progress**.
- **Increment 7 gates RUN + green; completion HELD (no commit):** composer validate; Pint 1474; Larastan
  L8 0; backend serial 1663/7skip/0fail + parallel 1663/7/0; disposable PG16.14 proof (90 tables/111
  migrations; all 20H tables/triggers/FKs; no forbidden provider/wallet/notification tables; dropped; dev
  DB intact); contract determinism (byte-stable; checks green 235/280); ESLint 0, vue-tsc clean, Vitest
  481, build PASS; Playwright 416 (axe 0); gitleaks clean (one proof false-positive reworded); Docker
  dev+prod app+prod nginx built. **BLOCKER (product-owner Option 1):** `npm audit --audit-level=high`
  fails on **inherited** advisories (`axios` HIGH GHSA-gcfj-64vw-6mp9 fixed ≥1.18.0 + transitive
  `brace-expansion`/`js-yaml`; composer guzzle medium-only) — `package-lock.json`+`composer.lock`
  byte-identical to origin/main, so origin/main fails the same gate. Per CLAUDE.md §7 the prod axios HIGH
  blocks the commit; remediation is isolated to a separate branch off origin/main. **Phase 20H not
  committed/pushed; dirty tree preserved; lifecycle in_progress.**
- **Increment 7 (resumed) — dependency remediation merged, branch refreshed, closure gates re-run:**
  **PR #42** ("Security: Remediate inherited dependency audit advisories") **MERGED** into `main`
  (squash merge `1879110de6cb1d73ef82403dd7007cca447f8c5c`; head-before-squash `caa7161…`; final CI run
  **29838903181** all SUCCESS; `reviewDecision` blank under
  `docs/governance/solo-maintainer-review-exception-pr-42.md`; changed only `composer.lock`,
  `package-lock.json`, `package.json`, that governance file). Remediation branch deleted local+remote.
  Phase 20H branch **refreshed `dcdbfb6…` → `1879110…`** via `git reset --keep origin/main` (all 139
  Phase 20H dirty entries preserved; PR #42 files absent from the Phase 20H diff). Post-refresh:
  `npm audit --audit-level=high` → **0 vulnerabilities**; `composer audit --locked` → **no advisories**.
  All Increment 7 closure gates **re-ran GREEN** (in-container Composer deps resynced first — guzzle
  7.12.1→7.15.1): composer validate valid; Pint 1474; Larastan L8 0; **backend serial 1663/7/0 +
  parallel 1663/7/0**; disposable **PG16.14** proof (111 migrations/90 tables; all 20H tables/triggers/
  FKs; forbidden-table scan empty; dev DB intact); contracts byte-stable **235 paths/280 operations**
  (permission-types --check + api:contract:check green); ESLint 0; vue-tsc clean; **Vitest 481**; build
  PASS; **Playwright 416/0** (axe serious/critical 0); gitleaks clean; Docker dev+prod app+prod nginx
  built. Two CPU-contention flakes (Vitest forks worker-start; one Phase-18A `payment.spec.ts` load
  timeout) cleared on isolated re-run — no code change. Lifecycle remains **in_progress**; single
  completion commit + branch push follow; no Phase 20H PR yet.
- **Excluded (owners):** Wallet/provider/settlement → 20D-W; scheduled report delivery + notification
  center → 21N; bulk SMS → 21S; search → 22; release-wide audits → 23; performance → 24;
  deployment/alerting/runbooks → 25.

### Phase 20G — Salary Accrual and Commission Processing (`phase-20g-salary-commission-ledgers`) — ✅ verified_complete (PR #41 merged `dcdbfb6`, 2026-07-20; reconciled during Phase 20H Increment 1)

Off `main` = `57dce1031ce10c37977540a0e63b1491d444b877` (the post-20F hardening PR #40 merge). Financial
phase (Plan §60/§61/§13.12/§80; Correction 19). Creates the earned/accrued facts 20F configured:
`salary_ledger`, `commission_ledger`, `compensation_adjustments`, plus the `commission_rule_services`
selected-services substrate (§9.1, product-owner decision). Specification-first: G1–G12 resolved before
any migration (`docs/proof/phase-20g.md`). Two product-owner decisions of record: **Actual/Actual
calendar-day salary proration** (G8) and **build the `commission_rule_services` substrate** (§9.1).
Commission is earned **only** at Finance validation via the pre-built durable idempotent
`commission_handoff_events` outbox; reversals are exact-negative append-only rows; already-paid
reversals become negative compensation adjustments; salary_only plans never earn commission;
daily/hourly/per_shift salary fails closed (no approved attendance source exists). **No Wallet/provider
runtime, no payout runs/items, no earnings/mark-paid — those are 20D-W/20H.** Increments 1–3 complete:
schema (4 migrations + the `suspension_salary_policy` expand `2026_07_17_000005` that shipped 20F
omitted), enums/models/factories/tenancy; and the full domain layer — salary segmenter + proration +
accrual action + `compensation:accrue-salary` scheduler; commission basis resolver + earning consumer of
the `commission_handoff_events` outbox + exact-negative reversals + additive/already-paid adjustments + 2
ledger state machines + 7 typed audit events. Increment-3 tests green (SalaryAccrual 10, SalaryProration 7,
CommissionEarning 10, CommissionReversal 5, CompensationAdjustment 3, StateMachine 2, TenantIsolation 4,
Schema 16, EnumParity 7). **Increment 4 complete: Finance-source integration + reversal semantics.** A
Plan-vs-continuation-prompt conflict on partial-refund reversal was surfaced and resolved **in favour of
the Plan** (ADR-005 / §61 / data-dictionary / state-machine spec): a reversal is the **exact negative of
the original (never recomputed), one reversal per original** — the proportional-partial-recompute
language was withdrawn and is NOT implemented (no schema change). Because there is no immutable item-level
refund attribution, `CommissionHandoffConsumer` reverses a validation event's earned rows **only once the
whole validated allocation is refunded** (cumulative finalized refunds = validated amount, derived from
immutable rows); a partial refund is a valid no-effect consumed event; an impossible over-refund fails
closed (`cumulativeReversalExceedsValidatedAllocation`). Invoice void does **not** invalidate the
validated allocation → no commission reversal (proven, not assumed); pre-validation reject/correction earn
nothing. Increment-4 tests green (CommissionRefundReversal 10, CommissionReversalSeam 2; CommissionEarning
full-refund case updated to a finalized refund). Two committed Phase 20F guards
(`CompensationPlanApiTest`, `CompensationPlanActionTest`) reconciled: the 20G ledger tables now exist, so
they assert **zero rows** written by a 20F flow (20H payout/earnings tables still asserted absent).
Compensation group 362 passed; Payments+Refunds 98; NoDirectProvider+Invoice+20G schema/enum/isolation 95;
manifest+tenancy 15; Pint clean; Larastan L8 0 errors. **Increment 5 complete: permission activation +
Finance liability/adjustment API.** Activated the canonical Finance keys `compensation.liability.view` +
`compensation.adjustment.create` (planned→active across matrix/registry/DB/permissions.ts/phase8-matrix;
active 110→112, planned 58→56; legacy retirement none; Finance-only). New `StepUpAction
::CompensationAdjustmentCreate`. `CompensationLiabilityReadModel` derives per-currency net liabilities
(earned-unpaid balance; salary net = status≠paid, commission net = status∉{paid,cancelled}, + adjustments;
never combines currencies). Route family `compensation/*`: masked liability summary + entries + adjustments
reads (`compensation.liability.view`); `POST compensation/adjustments` is a financial mutation
(`compensation.adjustment.create` + fresh step-up + Idempotency-Key + high-severity `compensation
.adjustment.created` audit; append-only standalone `manual` — the schema forbids a Finance source-linked
row; branch server-derived from the staff). 3 policies, 3 Form Requests (server-owned fields rejected),
2 masked Resources, 2 thin controllers. OpenAPI 211 paths/253 ops (deterministic); api.ts + permissions.ts
regenerated (`--check` green); `api:contract:check` OK; vue-tsc clean. Report definitions seeded in
`docs/reporting/report-catalogue.md` (delivery = 21N). Tests: Phase20GCompensationApiTest 13; auth 196;
route-security/idempotency/audit-coverage/OpenAPI 30; full compensation group 375; Pint clean; Larastan L8
0 errors. **Increment 6 complete: Finance compensation-liability frontend.** ONE new Finance screen —
**Compensation liabilities** (`finance.liabilities` → `/finance/liabilities`, `FinanceLayout`, Finance,
`compensation.liability.view`) reusing the roadmap's reserved nav slot (`planned → live`); it consumes the
**existing** Increment-5 generated contract only — **no backend/route/permission/contract change**
(`OpenApiContractTest` re-run confirms `openapi.json` byte-current). `compensationLiabilityStore` (Pinia,
typed from generated `api.ts`; summary/entries/adjustments/detail reads + `createAdjustment`; filters send
only non-empty declared keys; 403 → forbidden state; **Idempotency-Key minted-on-submit / reused-on-retry /
re-minted-on-change / retired-on-success**; local state written only from server responses; no authoritative
money computed). `CompensationLiabilities.vue` — per-currency summary cards (never combined), filter bar,
paginated liability-entry + adjustment lists with safe detail modals, and a capability-gated Record-adjustment
dialog (**direction selector + positive amount → signed `amount_minor` via a float-free parser**; live
"not a payment" preview; only the four contract fields sent; safe `step_up_required`/period-lock/validation/
forbidden copy; focus restore + status announce). Nav + inventory flipped in **source** files with
`role-navigation.yaml`, `inventory.yaml` and the §27.1 screen spec regenerated by their own tests/generator.
**Selected-services HR UX = State C (§8): the §9.1 `commission_rule_services` API/Resource/OpenAPI contract
was never wired** (substrate exists, earning path consumes it) → **stopped and reported per §8; no
client-only list built**; smallest correction recorded as a tracked follow-up. Gates: ESLint 0 errors,
vue-tsc clean, Vitest **404 → 428** (+24: store 12, component 12), build PASS, affected Playwright
`phase-20g.spec.ts` **18 passed** (axe serious/critical = 0, page + dialog, light + dark; 360/768/1280;
200% zoom; keyboard). Backend contract reruns serial (Phase20GCompensationApiTest 13; permission parity;
RouteSecurity; idempotency; audit mutation + severity; OpenAPI byte-current; NoDirectProvider) **55 passed /
0 failed**. **Increment 6A complete: selected-services contract + HR UX closure** (product-owner authorized
to close the State-C gap before 20G local completion). Wired `selected_service_ulids` into the HR
commission-rule draft API: Store/Update requests (required + ≥1 + distinct for `selected_services`,
prohibited otherwise); `CommissionRuleController` resolves the ULIDs to services **inside the acting
merchant+branch** (foreign/cross-branch → 404 no-leak; archived → 422); `CreateCommissionRuleDraft` /
`UpdateCommissionRuleDraft` persist/replace `CommissionRuleService` memberships **transactionally, draft-only**
(the DB triggers freeze them once the rule leaves draft); `CommissionRule::selectedServices()` relationship;
`CommissionRuleResource` returns `selected_service_ulids: string[]` + `selected_services:[{ulid,name}]`;
`CompensationAdjustmentResource.has_source` cast to a truthful `boolean`. **Product-owner service-options
decision:** HR cannot hold `service.view` (Branch-Manager-only, not grantable — verified), so a NARROW
read-only `GET /commission-rule-service-options` was added, gated by the existing `compensation.plan.view`
(never `service.view`), returning only the acting branch's ACTIVE services as `{ulid,name}` — thin
`CommissionRuleServiceOptionController` + `CompensationSelectableServiceResource`; no new permission, no
matrix change. HR `Compensation.vue` gains a branch-scoped checkbox multi-select (options from that endpoint,
**never** `/services`; ≥1 required; removable named chips; server hydration on edit; clears stale + hides on
`applies_to` change; non-draft read-only line) via `compensationStore.fetchServiceOptions`. Observed but NOT
changed: the Phase-15A HR Service Eligibility page references `/services` though HR lacks `service.view` —
recorded as a separate pre-existing mismatch (no widening). OpenAPI **211/253 → 212/254** (+1 route;
deterministic 2×; `permissions.ts` unchanged). Tests: backend affected **198 passed / 0 failed** serial
(CommissionRuleSelectedServices 17; CommissionRuleServiceOptions 7 incl. Branch-Manager-with-service.view
denied; CommissionRuleApi 36; CommissionEarning; Phase20GSchema/Enum/TenantIsolation; Phase20GCompensationApi
13; OpenApiContract byte-current; RouteSecurity; idempotency; audit; parity) + manifest/tenancy 15; Pint
clean; Larastan L8 0; ESLint 0 errors; vue-tsc clean; **Vitest 435/87** (+7); build PASS; **full Playwright
397 passed** (+11 HR selected-services; axe 0 light+dark; responsive; 200% zoom; keyboard). No new permission,
no `service.view` grant, no new screen, no migration. **Increment 7 complete: full local acceptance + closure.**
composer validate; Pint 1398 clean; Larastan L8 0; **full backend serial 1578 passed / 0 failed / 7 skipped**
and **`--parallel` identical 1578/0/7 (4 processes, isolated worker DBs)**; ESLint 0 errors; vue-tsc clean;
Vitest 435/87; build PASS; **full Playwright 397 passed** (axe 0 light+dark); OpenAPI **212/254** deterministic
(`openapi.json`/`api.ts`/`permissions.ts` byte-identical on 2nd generation); `permission-types --check` +
`api:contract:check` green; composer audit clean; npm audit 2 moderate (below high gate); gitleaks no leaks;
Docker dev app + prod app + prod nginx built. **Disposable PostgreSQL 16.14 proof:** `servana_p20g_i7_proof_*`
— 104 migrations from zero, 87 tables, all 4 Phase 20G tables + `suspension_salary_policy`, append-only +
immutability + selected-services-membership triggers, idempotency uniques, composite-consistency FKs, **0
forbidden payout/earnings/Wallet tables**, dropped, dev DB untouched. One reconciliation fix:
`ServiceSessionCouplingTest.php` stale cross-phase guard (`commission_ledger` table-absence → zero-rows; the
same fix Increment 4 applied to two compensation guards) — test-only, no product change. Scope-purity audit
clean. Phase 20G lifecycle → **local_complete pending PR CI/review/merge** at one Phase 20G completion commit
+ push (no PR created; branch retained; Phase 20H / 20D-W not started).

### Post-Phase-20F Deferred Hardening (`hardening/resource-contracts-and-accessibility-tokens`) — verified_complete (PR #40 merged)

Merged via **PR #40** "Hardening: Fix resource contracts and accessibility tokens" (implementation
`cdcb83fc89d89b2139063ce0c099ec1a84ee7748`; governance/final head `53a595bba86e94521279a2c9258bc349a54bfcfc`;
merge commit `57dce1031ce10c37977540a0e63b1491d444b877` == `origin/main`; merged 2026-07-17T14:43:17Z;
required CI Backend/Frontend/Docker/Security/E2E all SUCCESS; `reviewDecision` blank under the documented
solo-maintainer governance exception, not independent approval; local + remote branches deleted).
Started off `main` = `f4bc664b7ba77476f9db01dcb0ec1a526dc20538` (the Phase 20F PR #39 **squash** merge —
which is why the Phase 20F implementation commit `a42e13e6…` is not an ancestor of `main`). Discharges
the two follow-ups Phase 20F recorded as deferred. **Not a feature phase:** no migrations, no new
permissions, no new API routes, no new money/billing logic, no Phase 20D-W / 20G / 20H work.

**A. Repo-wide nullable Resource/OpenAPI truth sweep.** The audit was re-run rather than inherited:
124 non-comment `?->` lines across 38 of 56 Resources, 110 field assignments published non-null.
**104 confirmed defects fixed across 34 Resource files**; **20 deliberately kept** where null is
unreachable (relations on non-null FKs; `QueueEntryResource`'s `(string)` cast, which yields `''`).
A post-fix audit re-run reports **0** remaining genuine defects.
Every candidate was decided against the model's own `@property` docblock (attributes) or the FK
column's nullability (relations) — no blanket rewrite, and no nullability invented where the
database and resource cannot emit null. The Phase 20E `PlatformFeeConfigurationResource` drift that
20F recorded out of scope is fixed here, as are `FreePeriodOffer`/`PromotionalDiscount`
`targets[]` (a target names exactly one of merchant/plan/billing_mode, so two are always null yet
all three were published required non-null). **Runtime JSON is byte-identical** — `$x?->m()` and
`$x === null ? null : $x->m()` are semantically identical; only the published contract changed, from
a lie to the truth. OpenAPI stays at **207 paths / 248 operations**; generator determinism proven by
three byte-identical passes. New finding beyond 20F's note: a `fn (): ?string` closure **return type
hint does not create nullability** — the explicit ternary must sit inside the closure. The truthful
types exposed exactly **3** `vue-tsc` errors, each a genuine latent bug: `platformFee.ts` pushed
`null` into a terms label (would render a literal "null"), and `PlatformFeeConfigSection.prefill()`
assigned a nullable tier/basis into a `string` form field — now prefilled blank so a legacy null
cannot silently propose a different fee behaviour on edit. Fixed with real null handling: no
non-null assertions, no casts, no null→`''` in any API Resource.

**B. Repo-wide dark-mode heading / warning-badge contrast sweep.** `--color-brand-deep` and
`--color-warning` are deliberately not dark-overridden, so `text-brand-deep` headings on adaptive
surfaces rendered at ~1.07–1.28:1 and `bg-warning/15 text-warning` at ~2.14:1. Of **128**
`text-brand-deep` occurrences, **105 changed** to the adaptive `text-heading` and **23 kept**: 16 sit
on non-adaptive orange/cream backgrounds where brand-deep is the correct CTA/badge foreground
(ADR-009), 3 are comments, and 4 already carry their own `dark:text-text` override and are therefore
proven safe rather than failing. Four occurrences a background heuristic flagged as "probably on
cream" were read individually and **all four proved to be failures** — the `bg-cream` belonged to a
sibling icon div or badge, not the heading. `text-warning` exists **twice in the whole repo**, both
in `StaffList.vue`, fixed to `bg-warning/15 text-text` (the pair 20F proved). `success`/`error`
badges are untouched: their tokens *are* dark-overridden. **`StaffList` had no e2e coverage at
all** — exactly how its warning badges stayed invisible to every axe run; new
`tests/e2e/hardening-accessibility.spec.ts` renders all four membership statuses in light and dark
with axe serious/critical = 0, and a **negative control proves the spec fails on the pre-fix
classes**. No axe rule suppressed or narrowed.

Phase 20F is reconciled to `verified_complete` in this branch, per the established convention that
the next branch reconciles the previous phase. Proof: `docs/proof/post-20f-deferred-hardening.md`.

### Phase 20F — Compensation Plan Setup and Commission Rules (`phase-20f-compensation-plan-commission-rules`) — verified_complete (PR #39 MERGED, squash merge `f4bc664…`, 2026-07-17)

Started off `main` = `c0881993ae0c59536013c9b84e182e5000fa1e11` (the Phase 20E PR #38 merge commit).
**Gate W remains CLOSED** — `docs/integrations/wallet/gate-w-evidence.md`, `docs/integrations/wallet/`,
and `docs/integrations/` are absent (no Collections Slice evidence, sandbox credentials, pinned Wallet
OpenAPI hash, contract suite, STK/C2B/webhook/reconciliation transcripts, or PASS status) ⇒ **20D-W stays
blocked** and Phase 20F, which depends only on merged HR/staff (Phase 8/15B) and Phase 20A
preferred-personnel-fee substrate, is the next executable phase per the v4 dependency graph. No pivot to
20D-W; **no Wallet runtime is introduced**.

Phase 20F implements Plan §59 + §80 (Correction 19; HR) and Scope §12.1–§12.9/§18.3 as **HR/admin
configuration only**: it defines *how personnel will earn* and creates **none** of the earned financial
facts owned by Phase 20G (`salary_ledger`, `commission_ledger`, `compensation_adjustments`, earning at
Finance validation) or Phase 20H (payout runs/items, earnings statements/queries, mark-paid, the Merchant
Administrator compensation summary).

**Increment 1 (specification-first):** Phase 20E reconciled to `verified_complete` (PR #38 MERGED, merge
`c088199…`, implementation `f6e208a…`, governance head `24d1cad…`, merged `2026-07-14T06:19:43Z`, final CI
run `29310753740` five required jobs SUCCESS, `reviewDecision` blank under the documented solo-maintainer
governance exception — **not** independent approval; both 20E branches deleted). Gate W CLOSED recorded.
Specification gates **F1–F10** resolved in `docs/proof/phase-20f.md` before any migration:
**F1** `compensation_model` ∈ `commission_only`/`salary_plus_commission`/`salary_only`, kept separate from
`staff_profiles.employment_type` (Scope §12.2 forbids overloading);
**F2** branch-owned (`merchant_id`+`branch_id`+`staff_profile_id`), one active plan per personnel per branch;
**F3** `effective_from`/nullable `effective_to`, half-open `[from,to)`, gist EXCLUDE partial on
`active`/`scheduled` (adjacent windows legal; draft/superseded/expired/rejected/cancelled never block);
**F4** integer minor units, `percentage_basis_points` XOR `fixed_amount_minor`+`currency`, bp bound 0–10000;
**F5** `commission_rules` is a **sibling** table referenced by `personnel_compensation_plans.commission_rule_id`
(Scope §18.3 decisive) — configuration only, no earned commission;
**F6** `applies_to_preferred_personnel_fee` boolean default `false` = basis-inclusion flag consumed by 20G;
**F7** active/effective monetary terms immutable → supersede-not-edit + history row + audit, prior rules
ended not deleted; **F8** backdated ⇔ `effective_from` < current `Africa/Nairobi` business date → submit →
approve with mandatory reason, impact preview, maker/checker, fresh step-up, **critical** audit;
**F9** activate 8 `compensation.*` keys (HR, branch) and retire legacy `commissions.manage` →
`compensation.plan.update_draft` / `commissions.view` → `compensation.history.view`;
**F10** exactly one Phase 20F frontend surface — **HR Compensation** (`hr.compensation`).

Added the data-dictionary entries for `commission_rules`, `personnel_compensation_plans`, and
`compensation_plan_history`; the `personnel-compensation-plan` state-machine spec (Scope §12.9 statuses
`draft`/`pending_approval`/`scheduled`/`active`/`expired`/`superseded`/`rejected`/`cancelled`); the
traceability row `SRV-COMPENSATION-001`; and the migration plan (manifest entries land in Increment 2 with
the migration files, since `MigrationManifestTest` forbids entries without on-disk files — the Phase 20E
precedent). **No migration in Increment 1.**

**F4 residual (non-blocking):** Scope §12.7 mentions a "configured merchant/platform maximum" commission
percentage, but no such configuration exists in the repository, Plan, or elsewhere in the Scope, and Plan §59
(higher authority) does not require one. Phase 20F enforces the structural bound
`percentage_basis_points BETWEEN 0 AND 10000` per the merged `preferred_personnel_fee_rules` precedent
rather than inventing a settings surface (Phase 20A scope creep). Recorded as a residual.

**Documentation corrections:** `merchant.compensation-summary` was tagged Phase 20F, but its permission
`merchant.compensation_summary.view` is `owning_phase: Phase 20H` in the plan-parity-tested permission
matrix and Plan §80/§63 place that screen in 20H — retagged to **Phase 20H** and **not** built in 20F
(same class of inventory mistag recorded in Phase 20A). The retag was applied at the **sources**
(`resources/spa/src/navigation/roleNavigation.ts` and `docs/frontend/screens/inventory.json`) and
propagated into the generated vitest file snapshots `docs/frontend/navigation/role-navigation.yaml` and
`docs/frontend/screens/inventory.yaml` via `vitest -u`; both fixtures then pass without `-u`. **No
generated file was hand-edited.** The stale `## Phase 20C … (in_progress)` PROGRESS heading was corrected
to `verified_complete` to match the roadmap table and PR #37 evidence.
**Increment 2 (schema):** three forward-only migrations in FK order — `commission_rules` →
`personnel_compensation_plans` → `compensation_plan_history` (`2026_07_14_000001..000003`) — plus 7 enums,
3 models, 3 factories, and `TenantOwnership` registration (all three **branch-owned**:
`BRANCH_OWNED` + `MODELS` + `COMPOSITE_CONSISTENCY`). PostgreSQL is the authority, not the application:
F1 model-shape CHECK (`commission_only` ⇒ no salary + rule required; `salary_only` ⇒ salary required +
`commission_rule_id` NULL — the DB guarantee behind Plan §80's named "salary-only has no commission rule"
test; `salary_plus_commission` ⇒ both), F4 value-shape CHECK (percentage XOR fixed, integer minor units,
`0..10000` bp), F8 maker/checker CHECK (`approved_by <> submitted_by`) + approval/status CHECK so an
unapproved backdated change can never reach an effective state, composite FKs to `merchant_branches` /
`staff_profiles` / `commission_rules` / `personnel_compensation_plans` (ADR-002), an F3 partial
`EXCLUDE USING gist (branch_id, staff_profile_id, daterange(effective_from, effective_to, '[)'))
WHERE status IN ('active','scheduled')` (one active plan per personnel per branch; adjacent windows legal;
draft/pending/terminal never block), 2 supersede-aware immutability triggers (only `active → superseded`
may close an OPEN-ENDED window; every other non-draft term edit raises) and 2 append-only history triggers.
Gates: `Phase20FSchemaTest` 73, `Phase20FEnumParityTest` 15, manifest 9, tenancy 23, **full suite 1269
passed / 7 skipped / 0 failed**, Pint 1285, Larastan L8 clean, disposable PG16 proof (`servana_p20f_proof`,
16.14, 99 migrations, 3/3 tables, 0 forbidden ledger/payout tables, 0/0/0 rows, dropped).
**F1 finding:** `staff_profiles.employment_type` already contains `commission_only` — identical to
`CompensationModel::CommissionOnly`. This is exactly the collision F1 anticipates: the shared label does
**not** make the fields interchangeable. The parity test now pins the overlap to exactly
`['commission_only']` and proves neither column's CHECK accepts the other's exclusive values.

**Increment 3 (domain):** `PersonnelCompensationPlanStateMachine` + `CommissionRuleStateMachine`
(each implements **exactly** the nine accepted arrows; all 55 other pairs of the 8×8 matrix are rejected →
`422 invalid_state_transition`), 12 domain actions, 3 resolvers, a deterministic impact preview, 6 typed
exceptions, an append-only history writer, and **19 typed audit events** that populate the previously
empty `AuditDomain::Compensation` (`audit.compensation.view`) read segment reserved by Phase 19.
Backdated approval (F8) requires fresh step-up + maker/checker + reason + impact preview and emits
**CRITICAL** `compensation.plan.backdated_change_approved`; ordinary approval is **high**. **Supersede is
a consequence, not a permission**: approving/activating a successor closes the incumbent
(`active → superseded`, `effective_to` := successor's `effective_from`) in the SAME transaction, adjacent
not overlapping, with the incumbent's terms byte-identical afterwards; a previously active rule is
**ended, not deleted**. Commission rules have **no independent lifecycle** — every non-draft transition is
driven by the referencing plan inside that plan's transaction, and is skipped when another non-terminal
plan still depends on the rule. Resolvers return configuration only and **fail closed**
(`effective_plan_conflict` rather than guessing; `salary_only` → **null always**;
`effective_commission_rule_missing` rather than a silent "no commission").

**Activation history-event correction (product-owner authorized):** the accepted data dictionary omitted
`activated` from the `compensation_plan_history.event` CHECK while the accepted state machine defines
`scheduled → active` and already lists the symmetric `expired` — a **documentation omission** that
propagated into the Increment 2 CHECK. Resolved by editing the **still-uncommitted** Increment 2 migration
(`git log --all` proves it was never committed on any branch; Guardrail 12 and the manifest header scope
forward-only to **shipped** migrations, and a create-then-expand pair inside one never-merged PR would
permanently pollute `main`), with the **full Increment 2 schema proof + disposable PG16 proof rerun**.
Enum, DB CHECK, both state-machine specs and the data dictionary are now in parity.

Increment 3 gates: state machines 18, actions 50, resolvers 24, audit/scope/parity 37, schema+manifest+
provider+tenancy 97, Pint 1317 clean, Larastan L8 clean (1014 files), disposable PG16 rerun green with
`activated` in the CHECK. `docs/api/openapi.json` was regenerated because the **pre-existing** Phase 19
audit-read endpoints document the `AuditEvent` action enum — paths/operations stay at **196/235**
(identical to the 20E baseline) and the only compensation path remains the pre-existing
`/api/v1/audit-logs/compensation`. **No Phase 20F route, controller, Form Request, Resource, policy, or
frontend exists yet** (Increments 4–5).

**Pre-existing defect surfaced and fixed (not a Phase 20F regression): `CashUpWorkflowTest` had a
~3-hour-per-day red window in CI.** The Phase 18B test helper `cashUpComponent()` set
`paid_at => CarbonImmutable::now('Africa/Nairobi')` — a Nairobi **wall-clock**. `paid_at` is cast
`datetime`, so Laravel drops the `+03:00` offset and PostgreSQL reads the naive string in the UTC
session; `CashUpExpectedTotalCalculator`'s `(paid_at AT TIME ZONE 'Africa/Nairobi')::date` then adds
+03:00 **again**, landing the row on tomorrow's business date and collapsing `expected_minor` to 0.
It fires only when the suite runs between **21:00–23:59 Nairobi (18:00–20:59 UTC)**, which is why the
Increment 2 suite was green (1269/0) earlier the same day and the Increment 3 runs were not. A direct
probe proved the double conversion. **Production is correct and untouched** — the real recording path
(`PaymentRecordingGroupController` → `CarbonImmutable::now()`) stores the instant; only the helper and
one refund `finalized_at` (whose neighbouring `approved_at` already used `now()`) passed a wall-clock.
Both now use `CarbonImmutable::now()`, matching production and making the tests time-independent. **No
production financial calculation, constraint, or timezone rule was changed.**

**Increment 4 (permissions, API, security wiring, contracts):** the Phase 20F permission flip landed
atomically — **8 canonical keys activated** (`compensation.plan.view/create/update_draft/submit/
approve/reject/cancel` + `compensation.history.view`; HR-only, branch scope) and the **2 legacy keys
retired outright** (`commissions.manage → compensation.plan.update_draft`;
`commissions.view → compensation.history.view`) with no alias and no compatibility grant, the Phase 19
`audit.view_full` precedent. Counts moved **active 104 → 110, planned 66 → 58, legacy-active ratchet
10 → 8** (arithmetic proven from the repository, not asserted). Because the successor of
`commissions.view` is HR-only, its old **merchant_admin / branch_manager / personnel / audit** grants
and the **finance** grantable override are all retired rather than carried over (Plan §10.2: the
Merchant Administrator never configures commissions); no broad replacement key was added — Finance's
`compensation.liability.view` (20G), the Merchant Administrator's `merchant.compensation_summary.view`
(20H) and Personnel's `earnings.*` (20H) stay PLANNED, and Audit keeps reading the domain through the
masked `audit.compensation.view` that 20F now populates. `phase8-matrix.txt` (regenerated by
`PermissionMatrixTest`) shows a single ✓ in the `hr` column for all 8 keys.

**API (11 new paths / 13 new operations, all `branch_mutation`, HR-only):** `commission-rules`
index/store/show + `/draft` PATCH; `compensation-plans` index/store/show + `/draft` PATCH +
`/submit`, `/approve`, `/reject`, `/cancel` POST + `/history` GET. **No DELETE, no generic status
route, no manual supersede route** (supersede stays a consequence of approval), no ledger/payout/
earnings/summary route, no platform or provider context. Approve carries
`RequireFreshMfa:compensation_backdated_change` — the §18 designated *compensation* step-up action
that already existed, now a live route (removed from the harness `businessActions()` per the
BillingConfiguration/InvoiceVoid precedent and proven on the real route instead). Missing AND stale
assertions both 403 `step_up_required`; the submitter approving their own plan gets 403
`maker_checker_violation`; a backdated approval without an acknowledged, SERVER-BUILT impact preview
fails closed with 422 `backdated_approval_requires_impact_preview`. The preview is never accepted
from the client. Server-owned fields (status, is_backdated, merchant/branch, actors, timestamps,
ulid, supersedes_plan_id) are all proven to come from the server.

**Idempotency (reasoned, recorded):** these are configuration mutations that create no money fact, so
they are `branch_mutation` and carry no idempotency key — the repository only requires it for
`financial_mutation`. Replay is safe by construction: `pending_approval` is the only legal source for
approve, so a replayed approve is `422 invalid_state_transition`, never a duplicate history/audit row,
and the DB EXCLUDE blocks a duplicate active window regardless.

**Audit:** all 8 mutating routes mapped in `AuditMutationCoverage`, including the same-transaction
rule events and the incumbent supersede (approve maps to five events). The matrix `audit_event`
metadata is **re-derived from the live route table** by `PermissionMatrixPlanMetadataParityTest`, so
it is repository evidence rather than a hand-written claim. Backdated approval proven **critical** at
the API level; a denied approval writes no success audit.

**Contracts:** OpenAPI **196 → 207 paths / 235 → 248 operations**; `api:contract:check` OK;
`permissions.ts` + `api.ts` regenerated through their generators only (never hand-edited); a second
regeneration of all three produced **identical hashes** (determinism proven). Gates: Phase 20F suite
**290 passed**, full backend **1469 passed / 7 skipped / 0 failed**, Vitest **352/352**, vue-tsc clean,
Pint 1334, Larastan L8 clean (1029 files). **No frontend view, Pinia store, Vitest UI spec or
Playwright spec was written — those are Increment 5.**

**Increment 5 (HR Compensation frontend, generated-contract integration, browser proof):** exactly one
Phase 20F screen — **HR Compensation** (`hr.compensation` → `/hr/compensation`, `BranchLayout`,
`compensation.plan.view`, HR, branch-scoped), hosted under the existing HR/branch shell. The nav item
flipped `planned → live` in `roleNavigation.ts` and the inventory entry flipped `planned → implemented`
in `inventory.json`; `role-navigation.yaml`, `inventory.yaml` and the §27.1 screen spec
(`docs/frontend/screens/hr/hr-compensation.md`) were regenerated through their own generators/tests —
**no generated file was hand-edited**. The nav-fixture regeneration also flushed a pre-existing
Increment-1 drift (`merchant.compensation-summary` fixture said `Phase 20F`; the source already said
`Phase 20H`). `router/guards.ts::requiresPermission` had **no caller** in the SPA before this increment;
`hr.compensation` is its first use — UX only, the API stays the security boundary.

`stores/compensationStore.ts` (Pinia) types every response from the **generated** `api.ts` and exposes
one named transition per verb (`submit`/`approve`/`reject`/`cancel`) — **no generic status setter and no
supersede action**; a test proves no `supersede` URL is ever constructed. Local state is written **only**
from the server's response, so a refused submit/approve (validation, forbidden, `step_up_required`,
`maker_checker_violation`, `invalid_state_transition`, `compensation_plan_overlap`) can never leave the
screen showing a state the backend did not grant. `$reset()` + a `branchIds` watch drop stale
branch/tenant data. **No authoritative money is computed in JavaScript** — integer minor units in,
display formatting out.

The screen provides list (+status/staff/model filters), detail with the append-only history rendered
verbatim, the commission-rule draft form (percentage XOR fixed+currency, 0–10000 bp, category only when
`applies_to = service_category`, preferred-fee **basis-inclusion** toggle), the plan draft form (F1 model
shape: `salary_only` forbids a rule, `commission_only` forbids salary, `salary_plus_commission` requires
both), and the four transitions each behind a mandatory reason. Approval states the fresh-step-up
requirement and surfaces a stale step-up without faking success or storing any step-up secret; submit
states the maker/checker rule up front; a **backdated** plan shows a warning + impact-preview summary and
blocks approval until the acknowledgement is ticked, sending `acknowledge_impact_preview: true` so the
**server** builds and records the authoritative preview (never composed or sent client-side).

**Contract-truth fix (DEF-20F-015):** `vue-tsc` proved the published contract lied — the OpenAPI
generator infers nullability from an explicit `=== null ? null : …` ternary but **not** through the
nullsafe `?->` operator, so `effective_to`, `approved_at`, `submitted_at`, `rejected_at`,
`salary_period`, `from_status` and `occurred_at` were published as non-nullable `string` while the
server genuinely returns `null` (`PreferredPersonnelFeeRuleResource` writes the same fields with the
ternary and was already correct). Converted only the genuinely-nullable Phase 20F resource fields —
**no runtime behaviour change, the emitted JSON is byte-identical** — and regenerated; path/operation
counts unchanged at **207/248**, confirming a schema-nullability-only change. The identical Phase 20E
drift in `PlatformFeeConfigurationResource` is recorded as **out of scope, not fixed here**.

**No Merchant-Administrator compensation summary, no Branch-Manager compensation configuration, no
Personnel earnings statement, no Finance liability screen, no commission/salary ledger UI, no payout UI
and no Wallet/provider UI was built** — and this is enforced rather than asserted: the store test fails
on any action key matching `earning|payout|ledger|liability|settle|wallet|accrual`, the component test
fails if the rendered screen contains `earned|payout|ledger|payable|settled|wallet|settlement`, and the
E2E fails if a `Supersede`/`Payout`/`Earnings`/`Ledger`/`Liability`/`Wallet` control exists. Gates:
ESLint **0 errors** (new files add no warning), vue-tsc **clean** (strictness not lowered, no ignores),
Vitest **352 → 404** (+52; `compensationStore` 20, `Compensation` 32), `api:contract:check` **OK
207/248**, `npm run build` PASS.

**Accessibility corrections (DEF-20F-019, serious / WCAG 2 AA 1.4.3).** `--color-brand-deep` and
`--color-warning` are deliberately **not** dark-overridden (brand-deep is the CTA-text-on-orange
colour, ADR-009), so using them as foregrounds on backgrounds that *do* adapt renders dark-on-dark
(1.07–1.28:1) or amber-on-white (2.14:1). Fixed HR Compensation's own headings and status badges, and
the shared `SvModal` title — the latter a **pre-existing** defect that Phase 20F's dialogs are simply
the first to axe-scan in dark mode, fixed here only because §16 forbids suppressing the rule and the
**full** Playwright suite (364) proves no regression to any other dialog. The `draft` badge correctly
**keeps** `bg-cream text-brand-deep` (cream has no dark override either). The axe *coverage* gap that
hid this was fixed too: the suite now renders all five status badges and scans all three dialogs in
both themes — which caught the `Scheduled` badge on the next run. **No axe rule was suppressed.**

**Increment 6 (full local gates, documentation finalization, scope-purity audit, completion commit):**
no new feature work. Two real defects discovered during Phase 20F are recorded as **deferred
follow-ups** rather than executed here — each is repo-wide, touches unrelated domains, and would fold
foreign cleanup into the Phase 20F completion commit, breaking one-phase/one-reviewed-branch
(CLAUDE.md §5) and this diff's reviewability. Each needs its own product-owner-authorized branch/PR
after Phase 20F local completion.

1. **Repo-wide nullable Resource/OpenAPI truth sweep — deferred.** Phase 20F corrected the Phase 20F
   Resources required for HR Compensation; a broader sweep affects many Resources and generated
   frontend consumers across unrelated domains. Evidence: the generator infers nullability from an
   explicit `$x === null ? null : …` ternary but **not** reliably from `?->`. Known example:
   `PlatformFeeConfigurationResource` (Phase 20E). A read-only Increment 6 audit measured the blast
   radius — **92 nullable Resource expressions across 29 Resources**, every one declared
   `"type": "string"` *and* `required: true` while the server can emit `null`; correcting them would
   change `api.ts` for unrelated SPA consumers and likely cascade into `vue-tsc` failures elsewhere.
   **0 of 92 were fixed in this branch**, `PlatformFeeConfigurationResource` explicitly included —
   fixing only it would still fold a Phase 20E change into the Phase 20F commit while leaving the
   other 88 wrong. **Not a Phase 20F blocker:** the Phase 20F screen, OpenAPI, `api.ts`, vue-tsc and
   contract gates are green.
2. **Repo-wide dark-mode heading/warning-badge contrast sweep — deferred.** Phase 20F corrected HR
   Compensation and the shared `SvModal` issue its dialogs depended on; a broader token audit affects
   unrelated screens and needs dedicated axe coverage. Evidence: `text-brand-deep` fails on adaptive
   dark surfaces; `text-warning` fails as a small badge foreground on light surfaces; some existing
   tests never render every badge/dialog state. A blanket replace would be **wrong** — `text-brand-deep`
   is correct on orange/cream backgrounds. **Not a Phase 20F blocker:** HR Compensation has axe
   serious/critical = 0 and the full Playwright suite passed.

**Increment 6 gates (every gate re-run, none inherited):** composer validate OK; Pint **1334 PASS**;
Larastan L8 **no errors** (1029 files); **full backend serial 1469 passed / 7 skipped / 0 failed /
8644 assertions** and **`--parallel` (4 processes) identical 1469/7/0**; ESLint **0 errors**; vue-tsc
clean; Vitest **404/84 files**; `npm run build` PASS; **full Playwright 364 passed**; axe
serious/critical **0** across the list and all three dialogs in light + dark; OpenAPI **207 paths /
248 operations**, `api:contract:check` OK, `servana:permission-types --check` up to date, and
**generator determinism proven by identical SHA-256 hashes across the baseline plus two full
regeneration passes** (openapi.json / api.ts / permissions.ts); `composer audit --locked` clean;
`npm audit --audit-level=high` 2 moderate (exit 0, below gate); gitleaks **no leaks** (16.88 MB);
Docker dev app + prod app + prod nginx all built. **Disposable PostgreSQL 16 proof re-run** on a
throwaway database (`servana_p20f_i6_proof`, PG 16.14): 99 migrations, 3 Phase 20F migrations, 3/3
tables, 1 EXCLUDE constraint, 4 triggers, 0/0/0 rows after seed, **0 forbidden 20G/20H tables**,
database dropped and the dev database untouched. **Scope-purity audit:** every changed path maps to an
authorized category, and `PlatformFeeConfigurationResource.php`, `StaffList.vue`, every other
unrelated Resource, all ledger/payout/earnings/Wallet surfaces and all build artifacts are verified
**absent** from the diff. One Phase 20F completion commit on top of `c088199…`; branch pushed. **No PR
created, no merge, branch retained.**

### Phase 20E — Percentage Platform-Fee Engine (`phase-20e-percentage-platform-fees`) — verified_complete (PR #38 MERGED, merge `c088199…`, 2026-07-14)

Started off `main` = `735f419…` (Phase 20C PR #37 squash merge); Gate W CLOSED (evidence absent) ⇒ 20E
is the next executable phase per the v4 dependency graph. Increment 1 (specification-first): Phase 20C
reconciled to `verified_complete`; Gate W status recorded; specification gates E1–E9 resolved in
`docs/proof/phase-20e.md` (ledger lifecycle = Plan §13.10 canonical `earned`/`pending`→`aggregated`→
`invoiced` with additive reversal/adjustment and `settled` excluded to 20D-W; fee created at Finance
validation; fee-basis vocabulary fixed; `split_tier→shared` tier mapping; legacy `platform_fees.*`
reconciliation planned). Increments 2–4 delivered the four tables + enums/models/factories/DB guards,
the config state machine + resolvers + integer arithmetic engine, and the P17 finalization + P18B
validation-billability integration. **Increment 5** adds: (5A) `AggregatePlatformFeesIntoSubscriptionInvoice`
folding the earned/pending rollup into the P20B `IssueSubscriptionInvoice` transaction as a single
`platform_fee_rollup` line (no second invoice aggregate; folded at issuance because the subscription
invoice requires a plan/price and is immutable once issued), with a forward-only DB cycle guard
(`2026_07_13_000008` partial-unique rollup-per-invoice), Africa/Nairobi period `[start,end)`, deterministic
`billable_at,ulid` order, and `pending→aggregated→invoiced` via a new `PlatformFeeLedgerEntryStateMachine`;
(5B) additive `RecordPlatformFeeReversal` / `RecordPlatformFeeAdjustment` hooked into `ExecuteInvoiceVoid`
and `FinalizeRefund` — append-only ledger + signed `platform_fee_adjustments` evidence, the original
earned amount never edited, 409 over-reversal, source-event idempotency, period-lock + maker/checker
inherited from the host actions; (5C) the canonical dispute workflow (`Create/Start/Resolve/Reject`
actions on `open→under_review→resolved|rejected`; a money-changing resolution creates a
`dispute_resolution` adjustment and never rewrites the ledger amount or the issued subscription invoice);
and 8 Finance audit events (`platform_fee.aggregated/invoiced/reversed/adjusted/dispute_*`). No
Wallet/provider/payment runtime is introduced. **Increment 6** adds the HTTP surface + canonical permission
reconciliation (recovered without file loss after a 2026-07-13 desktop reboot — 104 recovery files
hash-match the external backup): 16 routes (7 Super-Admin platform-fee configuration actions
`create/update-draft/approve/supersede/cancel/list/show`; 3 merchant masked scoped reads
`platform-fees[/summary/{entry}]`; 6 disputes `create/list/show/review/resolve/reject`) — each thin
controller → Form Request → policy → platform/tenant context → MFA/fresh step-up/period-lock/idempotency →
existing transactional action → masked ULID-only Resource; no reversal/adjustment/aggregation/status/DELETE
or Wallet/provider routes. Five configuration audit events
(`platform_fee.configuration_created/updated/approved/superseded/cancelled`, High severity). **Permission
reconciliation (Gate E9; product-owner decision Option A, 2026-07-13):** the legacy plural
`platform_fees.view`/`platform_fees.dispute` are retired and their canonical successors —
`platform_fee.view`, `platform_fee.dispute`, `platform_fee.dispute.review`, `platform.platform_fee.configure`
— are authorized into the Plan §19.2 canonical catalogue **and** §19.3 populated matrix (156→160 keys),
reconciled atomically across YAML/`PermissionRegistry`/DB projection/generated `permissions.ts`/policies/
routes/`PermissionMatrixTest`/`phase8-matrix.txt`. The merchant-side dispute model is retained (NOT moved to
the Phase 20D-W `platform.billing_reconciliation.*` Wallet domain). Legacy-active ratchet 12→**10**
(`PermissionLegacyKeyReconciliationTest`, not weakened). OpenAPI (235 operations) + generated TypeScript API
+ permission metadata regenerated deterministically. `REM-PERM-001` remains open (Phase 19-owned). Gates:
Increment-6 API 30, full Billing 455, auth/matrix 19, security/audit/tenancy/boundary 53, affected
regression 167, frontend vue-tsc/ESLint(0 err)/Vitest 321/build ✓, Pint + Larastan L8 clean. Frontend
screens + E2E are Increment 7.

**Backend closure — future-cycle correction aggregation** completes the one remaining Phase 20E financial
gap after Increment 6: a pending `reversal`/`adjustment` correction of an already-billed platform fee is now
swept into a single signed `subscription_invoice_items.type='adjustment'` line on the merchant's next issued
subscription invoice, so the append-only ledger and the subscription-billing projection stay consistent.
`AggregatePlatformFeesIntoSubscriptionInvoice` gains `collectApplicableCorrections()` + `writeCorrectionLine()`
(new value object `PlatformFeeCorrectionSelection`), wired into the existing `IssueSubscriptionInvoice`
transaction. Each correction's signed contribution is its paired `platform_fee_adjustments.amount_minor`
(never recomputed); consumed corrections transition `pending → aggregated → invoiced`. A correction is swept
only when its ORIGINAL earned entry was already invoiced (a correction of a never-invoiced original is
skipped — no spurious credit). The applied negative net is capped so the invoice total can never go negative
(DB `subscription_invoices.total_minor >= 0`); any un-applied correction stays `pending` and carries to a
later cycle (whole-entry carry-forward — an immutable row is never split; no Wallet credit — that is Phase
20D-W). No migration, no route or OpenAPI change; audit reuses `platform_fee.aggregated`/`platform_fee.invoiced`.
Gates: `PlatformFeeCorrectionAggregationTest` 8/46; full Billing 463; Invoicing+Refunds+Audit+NoDirectProvider+
Tenancy 83; Pint clean; Larastan L8 clean; `composer validate --strict` valid.

**Increment 7** delivers the Vue 3 + Pinia frontend for all six roles (backend stays authoritative — every
control is UX-gated by `useCan()` only; amounts are server-formatted, never recomputed in the browser; the
canonical `shared` tier label is shown, never `split_tier`; no Wallet/settlement UI). Three typed stores
(`platformFeeConfigStore`, `platformFeeStore`, `platformFeeDisputeStore`). Super-Administrator configuration
is a new **Platform fees** tab in `BillingSettings.vue` (`PlatformFeeConfigSection.vue`): list + create /
edit-draft / approve / supersede / cancel, with approved terms rendered read-only (supersede offered, no
edit control) and client validation mirroring the server (integer basis points, shared-split-required,
`validated_paid_amount` customer-centric-only, effective coherence, required change reason). Merchant
Administrator, Branch Manager, Finance and Audit share one server-scoped `pages/billing/PlatformFees.vue`
(summary cards, fee-entry list/detail, disputes): Merchant/Finance raise disputes, Finance-only start-review
/ resolve (optional signed money change → additive adjustment) / reject, Branch/Audit read-only. Front
Office sees a client-facing platform-fee line in `InvoiceDetail.vue` when the server returns a positive
`platform_fee_client_shifted`. A §23 contract fix added that masked field to the merchant-client
`InvoiceResource` (OpenAPI + `api.ts` regenerated; Invoicing Feature tests green); the shared `SvModal`
gained internal scrolling for tall dialogs. Screen inventory + navigation updated and regenerated. Gates:
Vitest 352 (18 new specs); Playwright `phase-20e` 14 (responsive 360/768/1280, 200% zoom, keyboard/focus,
axe serious/critical = 0 in light and dark); vue-tsc clean; ESLint 0 errors; production build ✓;
`api:contract:check` OK; `permission-types --check` clean; backend platform-fee API 30. Frontend only — no
backend financial logic or migration changed beyond the read-only Resource field.

**Increment 8** is the whole-phase local acceptance sweep and the single completion commit `phase-20e:
implement percentage platform fee engine` (on top of `735f419…`; pushed, **not** PR'd/merged). All gates
green on PostgreSQL 16 / PHP 8.3.32 / Laravel 12.62.0: `composer validate` valid, Pint 1266 files, Larastan
**level 8** no errors; isolated disposable-DB `migrate:fresh --seed` (96 migrations, 8 Phase 20E, 4 tables,
dropped after verification); backend serial **1181 pass / 7 skip / 7396 assertions** and parallel identical
(4 processes); Phase 20E targeted 138; permission catalogue **§19.2 = 160 / §19.3 = 160 / legacy-active =
10** (plural `platform_fees.*` retired, four canonical singular keys authorized); OpenAPI/`api.ts`/
`permissions.ts` deterministic (identical SHA-256 across two regen runs, no git diff), `api:contract:check`
OK — **196 paths / 235 operations**; ESLint 0 errors, vue-tsc clean, Vitest **352 / 82 files**, production
build ✓; Playwright affected 77 + full **324 / 0 fail** (Phase 20E 360/768/1280 + 200% zoom + keyboard/focus
+ axe serious/critical = 0 light and dark); `composer audit --locked` no advisories, `npm audit
--audit-level=high` exit 0 (2 moderate dev-only `js-yaml`@`@redocly/openapi-core`, disclosed), gitleaks no
leaks; Docker `servana-app:dev` + `servana-app:prod` + `servana-nginx:prod` all built. Scope-purity clean —
no Wallet/provider runtime introduced. No gate failed on first execution; nothing disabled, loosened, or
suppressed. Lifecycle: ✅ `verified_complete` — reconciled during Phase 20F Increment 1. **PR #38**
"Phase 20E: Implement percentage platform fee engine" MERGED into `main`: merge commit
`c0881993ae0c59536013c9b84e182e5000fa1e11`, implementation commit `f6e208a90513bf5ca1c219c456b263ea0d111c5c`,
governance / final PR head `24d1cad60539fe40596125240391c48a1b821246`, merged `2026-07-14T06:19:43Z`.
Final CI run `29310753740` — five required jobs (Backend, Frontend, Docker, Security, E2E — Playwright) all
SUCCESS. `reviewDecision` **blank** under the documented solo-maintainer governance exception — **not**
independent reviewer approval. Local + remote `phase-20e-percentage-platform-fees` branches deleted.

### Phase 20C — Promotions and Free-Period Offers (`phase-20c-promotions-free-periods`) — verified_complete (PR #37 merged `735f419…`, 2026-07-12)

Platform-governed promotional discounts and free-period (trial-length) offers (Plan §53; Correction 2).
Four platform-scoped tables (`promotional_discounts`, `promotional_discount_targets`,
`free_period_offers`, `free_period_offer_targets`) with **explicit normalized target rows** (no JSON),
immutable target ULIDs (deterministic tie-break), value/currency + scope↔target + approval/status DB
CHECKs, and forward-only snapshot expands on the Phase 20B `subscription_invoices` +
`merchant_subscriptions` tables (shipped 20B migrations untouched). Two backed state machines
(promotion allows `draft→active`; free-period does not — approval yields `scheduled`), a daily
`billing:process-promotion-lifecycle` scheduler (activate/expire, idempotent, row-locked), deterministic
resolvers (precedence merchant > plan > billing_mode > global, ties by latest `effective_from` then
target ULID), and `CalculatePromotionalDiscount` (percentage basis points + ADR-005 round-half-up;
fixed **capped at subtotal** — Gate C5 product-owner decision — never negative, never a credit). The
resolvers + calculator are wired into `CreateTrialSubscription` (free-period days snapshot at the
founding-admin anchor) and `IssueSubscriptionInvoice` (promotion snapshot on new invoices only); existing
trials and issued invoices are never re-resolved or recalculated. Super-Administrator platform API (16
routes) under `ResolvePlatformContext` + MFA + fresh step-up + `platform_mutation`, activated
`platform.promotion.manage` + `platform.free_period_offer.manage` (four-way parity), high-severity audit
for every mutation, a consolidated Super-Administrator promotions screen, and merchant read-only applied
snapshots. Gate decisions C1–C6 recorded in `docs/proof/phase-20c.md` (C5 by the narrow cap-vs-reject
product-owner question). No Wallet/provider/payment runtime, no percentage-fee ledger, no destructive
edits — those remain Phase 20D-W/20E and beyond.

### Phase 20B — Subscription Lifecycle and Subscription Invoices (`phase-20b-subscription-lifecycle-invoices`) — verified_complete

_Reconciled to `verified_complete` during Phase 20C Increment 1: **PR #36** "Phase 20B: Implement
subscription lifecycle and invoices" MERGED into `main` (squash merge
`3dd528a2779a44d13b9fe105ac9ee49e688e84c6`, implementation head
`6790081bace7efb2a659ec8254e6eda53d3d5935`, governance/final PR head
`4a998dc6e4c0f8259c8d6c179c076f8b8496aec9`, merged 2026-07-12T06:57:28Z); CI initial `29183137798`
+ final `29183286205` — five required jobs (Backend, Frontend, Docker, Security, E2E — Playwright)
all SUCCESS; `reviewDecision` blank under the documented solo-maintainer governance exception — **not**
independent approval; local + remote branches deleted after merge._

_**Increment 7 (E2E + full local gates — green):** `tests/e2e/phase-20b.spec.ts` (23 tests) drives the
real frontend against stubbed `/me` + `/api/v1` across the subscription/billing states, no-proration
plan change + cancel, invoice detail + payment-reference-pending, new-PDF-blocked-in-read-only vs
existing-PDF-downloadable, registration monitoring, merchant governance with mandatory reason + fresh
step-up, reactivation that never clears a billing suspension, forbidden-UI absence, and the merchant
role denied the platform route — with axe serious/critical = 0 (light + dark) on the dashboard and the
governance dialog, no page-level horizontal overflow at 360/768/1280, and dialog focus management +
restoration. Full local gate battery green: contracts (OpenAPI 203 operations, api.ts, permissions.ts,
contract check) clean; `composer validate --strict` valid; Pint + Larastan L8 clean; backend
`php artisan test` 1348 pass / 7 skip / 0 fail (serial and parallel); frontend ESLint 0 errors, vue-tsc
clean, 308 Vitest tests, production build, full Playwright 292 pass; `composer audit` no advisories,
`npm audit` clean at the high gate (two moderate dev-dependency advisories reported truthfully),
gitleaks no leaks; Docker dev + prod images build. Phase 20B is local_complete pending PR CI/review/
merge — not verified_complete._


_**Increment 1 (specs):** Phase 20A reconciled to `verified_complete`; specification-gate decision table
(B1–B5) with the Gate B2 product-owner decision (terminal `cancelled`/`expired` → `suspended_billing`,
distinct reasons); column-level data-dictionary entries for the five 20B tables; five state-machine specs;
traceability rows `SRV-SUBSCRIPTION-001` + `SRV-PLATFORM-GOVERNANCE-001`._

_**Increment 6 (frontend — green):** four Phase 20B screens on the existing layouts/router/Pinia/
design-system, driven by the regenerated generated API + permission types, server `can` maps and
structured errors (UX only; the backend remains authoritative). Merchant Administrator:
`SubscriptionDashboard` (subscription status + INDEPENDENT billing status, current plan/price, billing
interval, trial + current-period dates, scheduled-change + latest-invoice summaries, billing read-only
explanation); `PlanManagement` (available plans + effective prices, schedule/cancel a NO-PRORATION
next-cycle change with a server-computed effective date — no client-supplied/immediate change; mutation
controls removed in billing read-only; structured 409/422 surfaced); `SubscriptionInvoices` (list/detail
with the exact payment-reference-pending copy, Generate PDF as a mutation blocked in billing read-only vs
Download existing PDF as a read allowed in read-only; no Wallet/STK/PayBill-Till/provider/payment UI).
Super Administrator: `RegistrationMonitoring` (consolidated tabs — registration monitoring + merchant
directory/detail with operational and billing status shown separately + suspend/reactivate/deactivate via
a mandatory-reason modal with confirmation, fresh-step-up surfacing, and focus restoration; governance
controls gated by the server `can` map; no merchant-create/first-admin/impersonation/payment/Wallet UI).
Three generated-typed Pinia stores; navigation (`roleNavigation.ts` + `role-navigation.yaml`) five items
planned→live; inventory (`inventory.json` + `.yaml`) four screens planned→implemented + four regenerated
§27.1 specs. Gates: ESLint 0 errors, vue-tsc clean, 308 Vitest tests pass (7 new specs), production
build green._

_**Increment 5 (permissions + merchant & platform-governance APIs, atomic — green):** activated the nine
canonical §19.2 keys — merchant self-service `merchant.subscription.{view,plan_change,invoice.view,
invoice.download}` (merchant_admin) and platform governance `platform.{registration_monitor.view,
merchant.view,merchant.suspend,merchant.reactivate,merchant.deactivate}` (super_admin) — and RETIRED the
two dead legacy keys: `merchant.tier.update` (successor `merchant.subscription.plan_change`; the unused
`MerchantPolicy::updateTier()` deleted) and `platform.merchants.govern`, whose blunt single authority is
**truthfully split** (no 1:1 successor) into suspend/reactivate/deactivate. Verified counts: active
93→100, planned 77→68, legacy-active 14→12 (four-way YAML↔PHP↔DB↔TS parity re-proven). New merchant
subscription API (subscription dashboard, plan options with effective prices, scheduled-change read +
schedule/cancel with `EnsureBillingMutable` + server-computed `effective_at` + no proration, invoice
list/detail, new-PDF generation blocked in billing read-only, existing-PDF download-link allowed in
read-only via the Phase 10F `FileAccessService`). New platform merchant-governance API (registration
monitoring, merchant list/detail, and `SuspendMerchant`/`ReactivateMerchant`/`DeactivateMerchant` under
`ResolvePlatformContext` + mandatory MFA + fresh `merchant_governance` step-up + mandatory reason). The
governance mutations change `merchants.status` only — never `merchants.billing_status`, never a
subscription/payment row — and operational reactivation is not a billing-recovery path. Three typed audit
events `merchant.{suspended,reactivated,deactivated}` (high/high/critical) with redacted platform-chain
context; `AuditMutationCoverage`/`AuditSeverityCoverage`/`RouteSecurityContract`/`FinancialRouteIdempotency`
guards extended and green. OpenAPI (203 operations) + `api.ts` + `permissions.ts` regenerated (contract
checks clean; generated files never hand-edited). Full backend suite 1350 pass / 7 skip / 0 fail; Pint +
Larastan L8 clean. No merchant-create/first-admin/impersonation/payment/Wallet route._

_**Increment 3 (lifecycle domain core, green on PG16):** canonical `Africa/Nairobi` `BillingIntervalCalculator`
(five intervals, drift-free end-of-month/leap clamping — the sole subscription date-math source); merchant-
subscription state machine + `ProjectMerchantBillingStatus` (the sole transactional subscription→
`merchants.billing_status` projection, Gate B2 terminal mapping to `suspended_billing` with distinct
`subscription_cancelled`/`subscription_expired` reasons, atomic rollback); eleven named lifecycle/scheduled
actions (`CreateTrialSubscription` with the Gate B1 founding-admin trial anchor + idempotent replay …
`ApplyScheduledPlanChange` with exactly-once, no-proration cycle advance); `EnsureBillingMutable` gate
(403 `billing_read_only`, reads only `merchants.billing_status`, replacing the temporary Phase 17/10F seam
intent); thirteen typed subscription/billing audit events. 114 Phase 20B tests pass; Pint + Larastan L8 clean.
First-time-setup now selects an active plan + effective price (`subscription_plan_ulid`/
`subscription_plan_price_ulid`; `ResolveSetupPlanPrice` validates active/belongs/effective) and binds the
trial subscription atomically as part of completed onboarding (rollback on failure; no completed merchant
without a subscription). A daily `Africa/Nairobi` `billing:process-subscription-lifecycle` scheduler
(withoutOverlapping/onOneServer; bounded scope-free scan + per-item tenant context + row lock + redacted
failure) drives trial-expiry → read-only-grace/expiry, trial-grace expiry → suspension, and due scheduled
plan-change application via the existing named actions. 245 onboarding+billing tests pass; Pint + Larastan
L8 clean._

_**Increment 2 (schema, green on PG16):** eight forward-only migrations — five merchant-owned tables
(`merchant_subscriptions`, `scheduled_plan_changes`, `subscription_invoices`, `subscription_invoice_items`,
`billing_escalation_events`) plus three additive expands (`subscription_plan_prices` composite-key unique
for DB-level price↔plan consistency; `merchants.billing_status`/`billing_status_reason`; `invoice_number_
sequences` scope `subscription_invoice`). Seven backed enums with DB-CHECK parity. Five models + factories;
`TenantOwnership` registration (merchant-owned, not platform-exempt). Gate B3 numbering, Gate B4 escalation
idempotency (`UNIQUE(merchant_subscription_id, event_type, period_boundary)`), Gate B5 fail-closed and
ADR-014 Wallet-null coherence enforced in the schema. Ships nullable Wallet projection columns only — no
Wallet runtime, outbox, client, or table. Tests: schema 46, enum-parity 9, coverage guards 18, no billing/
phase20a regression (142). Disposable `migrate:fresh --seed` green; Pint + Larastan L8 clean._

_**Increment 4 (invoice financial core, green on PG16):** subscription-invoice state machine (`void`-only
terminal); `AllocateSubscriptionInvoiceNumber` (row-locked independent `subscription_invoice` sequence
scope, Gate B3); `IssueSubscriptionInvoice` (Gate B5 fail-closed for non-fixed billing modes — no invoice/
item/sequence/audit; single immutable `plan_fee` line = captured price; discount 0; Wallet columns null/
unregistered — no Wallet runtime; idempotent per period); `VoidSubscriptionInvoice`,
`MarkSubscriptionInvoiceOverdue`, and append-only `RecordBillingEscalationEvent` (idempotent per
subscription/event/period-boundary, Gate B4). Invoice + line-item immutability guards; nine new
invoice/escalation audit events. **Invoice PDF:** `GenerateSubscriptionInvoicePdf` renders via the
dependency-free `MinimalPdf` writer (no library added to the pinned stack) into the Phase 10F private-file
domain (purpose `billing_invoice_pdf`; migration adds `subscription_invoices.file_id`/`pdf_version`);
new generation is blocked in `read_only_grace`/`suspended_billing` (403 `billing_read_only`, driven by
`Merchant::billingBlocksMutations()`) while existing PDFs stay downloadable; unregistered invoices render
exactly "Payment reference pending — see your billing dashboard" (no fabricated reference); regeneration
writes a new file version and revokes the prior; one `subscription_invoice.pdf_generated` audit per
version. Reaffirmed Plan §49 + ADR-014: Phase 20B ships only nullable Wallet projection columns — no
Wallet outbox intent/table/consumer, `RegisterInvoicePayment` action, or Wallet API call. 253 billing
tests pass; Pint + Larastan L8 clean; disposable PG16 fresh-build (82 migrations) green._

### Phase 20A — Plan Catalogue, Prices, Entitlements, Billing Settings (`phase-20a-billing-catalogue-settings`) — verified_complete (PR #35 merged)

_Reconciled to `verified_complete` during Phase 20B Increment 1: **PR #35** MERGED into `main` (squash
merge `6813690ef5fa9f7d782532b49e2bca43c2afc112`, impl head `a31cd00…`, final PR head `56a81bd…`,
merged 2026-07-11 07:56:09Z); five-gate CI (Backend/Frontend/Docker/Security/E2E—Playwright) all
SUCCESS; `reviewDecision` blank under the documented solo-maintainer governance exception, not
independent approval._


_**Increments 5–7 complete (frontend + E2E + full gates).** Delivered the single genuine platform
screen `platform-billing-settings` (route `platform.billing-settings`, `PlatformAdminLayout`): one
coherent accessible tabbed surface for general settings, billing settings (three canonical billing
modes), subscription plans (non-price metadata; retire preserves history), effective-dated plan prices
(five intervals; overlap-rejected; only future cancellable; current/historical read-only), plan
entitlements (enable/disable/limit; no merchant-subscription binding), and preferred-personnel fee rules
(fixed⇔percentage mutually exclusive; platform-default/service scope; supersede-not-edit; approve/cancel).
Added 5 generated-type-backed Pinia stores, `Idempotency-Key` on effective-dated creates, server-enforced
MFA/step-up UX, integer-minor-unit money. Branch-Manager **effective** fee shown read-only inside the
existing `branch.services` catalogue (`BranchPreferredFeeCard`; no new top-level screen). Navigation
reconciled (four platform labels → the one live route; `platform.merchants`/`registration-monitoring`
retagged `20A→20B`, kept planned); inventory entry → `implemented` with route + full §27.1 spec
`platform-billing-settings.md`. **Contract-truth fix:** `SubscriptionPlanPriceResource.effective_to`,
`PreferredPersonnelFeeRuleResource.effective_to`/`approved_at` (+ branch resource) made explicitly
nullable so the OpenAPI generator (which does not follow `?->`) emits `["string","null"]`; regenerated
`openapi.json` + `api.ts`. **Tests:** Vitest **279** (+31: 5 store specs + host + fee-section);
Playwright `tests/e2e/phase-20a-billing.spec.ts` **17/17** + full e2e **269** (axe serious/critical=0
light+dark; no overflow 360/768/1280; keyboard tablist). **Gates:** backend serial **1164 pass / 7 skip
/ 0 fail** + parallel 1164/7; Pint 1040 clean; Larastan L8 no errors (784); OpenAPI 188 routes / 157
paths / 188 ops + TS + permission-types + contract all current; composer audit clean; npm audit 2
moderate (below high gate); gitleaks clean; php-dev + nginx-prod images build. Lifecycle:
`local_complete pending PR CI/review/merge` — **not** `verified_complete`._

_Prior increments:_

_Branch off `origin/main` `85bd3e5` (v4 adoption **PR #34** merged — Gate A satisfied). **Increment 1
(spec-first gate) complete:** `billing-and-wallet.md` data dictionary expanded with full column-level
DDL for `platform_billing_settings`, `subscription_plans`, `subscription_plan_prices`,
`plan_entitlements`, `preferred_personnel_fee_rules` (CHECKs, `btree_gist` EXCLUDE ranges, FKs RESTRICT,
ULIDs, immutability, locking, prospective legacy backfill, audit, retention, factories, tests); state
machines `preferred-personnel-fee-rule.md`, `plan-price.md`, `platform-billing-settings.md`,
`subscription-plan.md`; canonical enums `BillingMode`(3)/`BillingInterval`(5). **Source-of-truth
reconciliation:** `inventory.json`/`inventory.yaml` entries `platform-registration-monitoring` and
`plan-management` retagged **Phase 20A → 20B** to match Plan §47 + the permission matrix (their perms are
`owning_phase: Phase 20B`; both depend on `merchant_subscriptions`). **Increment 4 (backend + API) complete:** 13 typed AuditEvent cases; 2 state machines; 12 named
actions; 6 policies; 8 Form Requests; 6 masked Resources; 7 controllers; `ResolvePlatformContext`
(platform-staff-only context — `platform_mutation` forbids `ResolveTenantContext`, Plan §24.1);
`PlatformServiceLocator`; 21 platform routes + 1 branch read; `AuditMutationCoverage` +12;
`StepUpAction::BillingConfiguration` promoted to a live platform-config step-up; permissions +9
canonical −3 legacy (active 87→93, legacy-active 17→14, planned 86→77); `openapi.json` 188 ops +
`api.ts` + `permissions.ts` regenerated; `Phase20APlatformApiTest` (13). Auth suite 192, billing+
phase20a 96, RouteSecurityContract/AuditMutationCoverage/OpenApi green, Pint + Larastan clean.
Frontend/E2E/final-gates (Increments 5–7) pending. The Increment-1-time Docker/PG16
blocker (engine HTTP 500) was **resolved by a product-owner Docker Desktop + WSL restart** (external
backup taken; no HEAD/branch change, no commit, no discard) and re-verified on resume: engine + PG16
healthy, Laravel 12.62.0, `migrate:status` OK, all 11 Increment-1 paths preserved, `git diff --check`
passes, Increment 1 re-verified (enums 3/5 values, Pint 956, vue-tsc clean, screenInventory 8/8). The
fixed legacy preferred-fee cutover date is **`2026-07-10`** (product-owner decision — immutable
`DATE '2026-07-10'`, never `now()`/`today()`/`CURRENT_DATE`). Increment 2 (migrations + parity) in
progress. Nothing committed. Proof: `docs/proof/phase-20a.md`._

### v4 Plan Adoption — Architecture change (Plan §1.3; branch `docs/update-servana-development-plan`) — verified_complete (PR #34 MERGED, merge `85bd3e5`)

_Lands ADR-012–015, `billing-and-wallet.md` and `refer-earn-integration.md`, SUP-06 permission
renames (+ five Wallet/R&E planned keys → 156 canonical catalogue), `NoDirectProviderIntegrationTest`,
CLAUDE.md v4 alignment, lifecycle reconciliation (REM-WALLET-001, REM-RE-001, REM-MPESA superseded,
REM-AUDEXP-001 verified_complete), and traceability rows SRV-WAL-001 / SRV-RE-001
(`architecture_adopted`). **No Phase 20 runtime code.** Proof: `docs/proof/plan-adoption-v4.md`._

### Phase 19 — Audit Logging Completion & Flagged Events (`phase-19-audit-flagged-events`) — verified_complete (PR #32 MERGED, merge `7ef259e2`)

_PR **#32** `Phase 19: Complete audit logging and flagged events` MERGED into `main`, merge commit
`7ef259e28f51fc9bba24a16ef3945ff61ddef4ce`, merged at `2026-07-05T11:48:45Z` (head branch
`phase-19-audit-flagged-events`, base `main`; implementation `e8c70d8`, parallel-worker DB-state
isolation fix `bfba53d`, Pint import-order fix `46087fe`, governance / final PR head `d6455f3`).
CI run `28736716360`: five required checks (Backend — Pint/Larastan/Pest, Frontend —
ESLint/vue-tsc/Vitest/build, Docker — build images, Security — gitleaks, E2E — Playwright) all
**SUCCESS**. `reviewDecision` blank under the documented PR-specific solo-maintainer governance
exception (`docs/governance/solo-maintainer-review-exception-pr-32.md`) — **not** independent
reviewer approval. Local and remote Phase 19 branches deleted after merge. **REM-PERM-001** and
**REM-AUDEXP-001** promoted to `verified_complete` on this merge._

_Increments 8–9 landed and green (not committed/merged): the Finance-role finance-audit screen
(`pages/finance/FinanceAuditView.vue`, route `finance.audit`, nav live, reusing the shared
`AuditDomainEvents` panel with an MFA-required note; `finance.audit.view` + server MFA; no endpoint or
transport-contract duplication; Audit keeps `audit.finance.view`), the Playwright suite
`tests/e2e/audit.spec.ts` (25 tests — masked branch-scoped reads, immutable detail, flag→review→
resolve/dismiss→reopen with invalid-transition + required-notes, finance-audit for both roles incl.
MFA-denied, compensation empty state, and the export step-up/private-download/count-refresh/revoke/
expiry/failed-redacted/no-leak flows) with axe serious+critical = 0 (light + dark) and no page-level
overflow at 360/768/1280 plus keyboard reachability, and the full Increment-9 gate run. A link-contrast
axe failure (DEF-19-002, `text-primary`→`text-heading`) was fixed. The first full backend run surfaced
four latent failures — the audit controller signing its stream route outside the file domain (fixed via
`FileAccessService::signDownloadRoute`, preserving ADR-010 stream accounting), a Files-migration-count
assumption (updated for the Phase-19 uploaded_files ALTER), file-local audit-export test helpers invisible
to parallel workers (moved to `tests/Pest.php`), and a globally-fragile merchant-count assertion (made a
delta) — all fixed at root cause. Gates: **backend serial 1062 + parallel 1062 (0 fail)**, Vitest 60
files/248 tests, full Playwright e2e 252, OpenAPI 167 ops + TS + permission-types + contract, Pint 953
clean, Larastan L8 no errors, composer/npm audit + gitleaks clean, Docker php-dev + nginx-prod build.
**REM-PERM-001** and **REM-AUDEXP-001** were `local_complete` at this point; both were promoted to `verified_complete` when PR #32 merged (see the lifecycle entry above)._

_Increment 8 (Audit-role frontend) implementation landed and green (not committed/merged): the full
Audit SPA on the existing shell/router/Pinia/generated-types/nav/design-system — 3 Pinia stores
(`auditEventStore`, `flaggedEventStore`, `auditExportStore`) and 8 screens (branch event list +
immutable detail, flagged-event queue + gated review, finance + compensation audit reads, export
list/request + polling detail with private signed download and revoke) plus a shared
`AuditDomainEvents` panel. Controls are gated by the server-derived `can` capability map; reads are
masked and branch-scoped; source records are read-only; the export request enforces a server-side
fresh step-up and blocks unassigned/merchant-level exports; `file_id`/paths/signatures are never
exposed; compensation shows an honest empty state (no fabricated events). Eight routes added; the five
Audit nav items flipped `planned`→`live` (parity fixture regenerated); eight `implemented` screen
entries added to the inventory with regenerated §27.1 specs and `inventory.yaml`. Five new frontend
specs (22 tests) cover store routing/filters/transitions/download-link-non-persistence/polling and
component permission-denied-control-absence/no-branch/capability-and-state gating. Gates: vue-tsc
clean, full Vitest 59 files / 244 tests pass, ESLint 0 errors, `vite build` succeeds. Playwright E2E +
axe/responsive/dark/keyboard proof, the Finance-role finance-audit screen, and the Increment 9
full-gate run remain._

_Increment 7 landed and green (not committed/merged): the `audit:verify-chain` verifier is now a
scheduled daily integrity check (`routes/console.php`: `->daily()->withoutOverlapping()->onOneServer()`
— Plan §67/§1610 pin no sub-daily cadence, so the established daily cadence is used) with a bounded,
redacted failure signal. New `App\Domain\Audit\Events\AuditChainVerificationFailed` carries only safe
metadata (severity, category `broken_link`/`hash_mismatch`, safe chain identifier, correlation id,
failed-chain count, timestamp); a failing run emits it **exactly once** plus a matching
`Log::critical`, never a payload, context, full hash, PII, SQLSTATE, or stack trace. New
`AuditChainScheduleTest` + `AuditChainFailureSignalTest` (11 tests / 27 assertions with the retained
`AuditChainVerificationTest`); Pint + Larastan L8 clean. Centralized alert transport, paging,
dashboards, and runbooks remain Phase 25._

_Increment 6 landed and green (not committed/merged): the canonical permission matrix + four-way
parity contract, closing **REM-PERM-001** to `local_complete`. New `docs/auth/permission-matrix.yaml`
— the source-controlled security contract carrying **all 151 §19.2 canonical keys** (70 active +
81 `planned`) **plus** the **17** runtime keys still under a pre-canonical name (168 rows; **87
active**; each legacy row records its `canonical_successor` + `owning_phase`, reconciled in the
owning phases per §19.1 — no prior-phase key is renamed). New dependency-free
`app/Domain/Auth/Services/PermissionMatrix.php` loader (bespoke reader for the fixed YAML subset;
`symfony/yaml` deliberately **not** added) and deterministic `servana:permission-types` command
(composer `permission:types` / `permission:types:check`) generating
`resources/spa/src/types/generated/permissions.ts` (the 87 active keys only — planned keys never
reach the frontend). **Four-way parity is CI-enforced (zero mismatches):** YAML-active == PHP
`PermissionRegistry` == DB `permissions` projection == TypeScript metadata = 87; the retired
`audit.view_full` and legacy `audit.flag` are absent from every projection. **Deferred MFA/step-up
enforcement proven at the backend boundary:** `finance.audit.view` (MFA Y) is blocked at the
privileged-MFA gate for a Finance principal with no assertion (403 before the permission check) and
carries no fresh step-up; `audit.export` (SU Y) is guarded by `RequireFreshMfa` on its request
route while the audit reads are not; `platform.audit.export` stays metadata-only (planned, no
route). New tests: PermissionMatrix Schema / CatalogueCompleteness / Parity / TypeScriptParity /
DatabaseProjection / PerKeyAllow / PerKeyDeny / Override / NonOverridable / MakerChecker /
RoleBoundary / MfaCoverage / StepUpCoverage. A follow-up §2 closure removed every best-effort
placeholder: `PermissionMatrixPlanMetadataParityTest` parses Plan §19.3 independently and proves all
**151** canonical keys match the Plan on every Plan-encoded field (scope, entitlement_key, billing,
period-lock, mfa, step-up, audit_severity, maker/checker, default_roles, override_policy);
`audit_event` is now derived from the live route table + `AuditMutationCoverage` for active keys
(`none` for reads, honest `pending` for planned) and independently re-verified; `owning_phase` is
assigned for all planned + legacy keys per §80; `PermissionLegacyKeyReconciliationTest` proves the 17
legacy keys reconcile to planned successors (or null) with valid owning phases and no duplicate
authority; `PermissionPlannedKeyIsolationTest` proves all 81 planned keys stay out of the registry,
DB, TypeScript, routes, and grants. Full `tests/Feature/Auth` suite 192 passed / 1670 assertions
(PG16); Pint clean; Larastan L8 No errors._

_Increment 5 landed and green (not committed/merged): an enforced mutation→audit coverage guard.
New first-class `app/Domain/Audit/Support/AuditMutationCoverage.php` maps every implemented
mutating (non-GET) `/api/v1` route to the typed `AuditEvent`(s) it emits (100 routes, from the
actual emission sites) or to an explicit EXEMPT reason (3 non-emitting mutations). New
`AuditMutationCoverageTest` fails CI on any unmapped/stale/overlapping route or unknown event
(completeness over the live route table = 504 assertions across all 103 non-GET routes); new
`AuditSeverityCoverageTest` proves every `AuditEvent` case has a valid severity + read-segment
domain, all tiers represented, registry↔enum consistent. 10 passed / 504 assertions; Pint clean
(905 files); Larastan L8 No errors. Deferred domains (billing/compensation/notifications/SMS)
fabricate nothing._

_Increment 4 (audit export) landed and green (not committed/merged) — the prior Outcome-C blocker is
**RESOLVED** by the 2026-07-04 product-owner decision authorizing a dedicated branch-scoped
`audit_exports` table (**ADR-010**; REM-AUDEXP-001 `blocked` → `in_progress`). Plan amended narrowly
(§13 launch-table inventory + §13.5 DDL + §80 Phase-19 DB scope; Phase 23 preserved as final
release-wide export **hardening**). New forward-only migration `2026_07_04_000002_create_audit_exports_table`
+ expand/contract `..._000003` (adds `audit_export` to the `uploaded_files` purpose CHECK). New
`FilePurpose::AuditExport`; `AuditExportStatus`; `AuditExport` model + factory; `AuditExportStateMachine`
+ exception; actions `RequestAuditExport`/`RevokeAuditExport`/`ExpireAuditExport`/`RecordAuditExportDownload`;
`GenerateAuditExport` (TenantAwareJob, reports-exports, idempotent) + `AuditExportCsvBuilder` (masked via
`AuditValueMasker`, branch-scoped, **never merchant-level rows**, bounded chunks); `AuditExportPolicy`;
`RequestAuditExportRequest`+`AuditExportIndexRequest`; masked `AuditExportResource` (no `file_id`/path/
signature/internal id); `AuditExportController` + 6 routes (store = `audit.export` + fresh step-up
`StepUpAction::AuditExportCreate`; download accounting on the authorized `GET .../download` STREAM, not
link issuance). The unused `audit.exported` event is retired in favour of the Finance-convention
`audit_export.requested|generated|failed|downloaded|expired|revoked`. New `audit.export` permission
(Audit default, in-domain write). audit-exports test group **31 passed / 122 assertions**; Pint clean
(932 files); Larastan L8 No errors; OpenAPI **143 paths / 167 operations** + TS synchronized + contract
check OK._

_Increment 3 landed and green (not committed/merged): masked, domain-segmented merchant
audit reads and the **retirement of the legacy catch-all `audit.view_full`** as a
source-of-truth correction (Plan §19.1/§19.2/§19.3 controls; human-authorised — Q1 full
canonical conformance, Q2 platform-governance-only for merchant-level rows). **As-built
conflict recorded:** the legacy registry + R2 tests granted `audit.view_full` (and full
merchant-trail read including `branch_id` null rows) to Merchant Admin / Branch Manager /
HR / Finance / Audit; this conflicts with the canonical branch-scoped, domain-segmented
matrix. **Correction:** `audit.view_full` removed everywhere — registry catalogue + every
default grant, DB projection (new `PermissionSeeder::prunePermissions()`), `AuditLogPolicy`,
routes, `FilePurposeRegistry` (`AuditEvidence` → `audit.branch_events.view`),
`PermissionMatrixTest`, and the e2e admin fixture (no alias/compat/fallback). Canonical keys
activated: `audit.finance.view` + `audit.compensation.view` (Audit), `finance.audit.view`
(Finance). New `AuditDomain` enum + `AuditEvent::domain()`/`actionsIn()` classify events; new
`GET /audit-logs` (General branch events), `/audit-logs/finance` (`finance.audit.view` OR
`audit.finance.view`; `EnsurePermission` extended to a variadic OR of keys), and
`/audit-logs/compensation` (empty until 20F–20H) — all branch-scoped, `branch_id NOT NULL`
(merchant-level rows excluded), masked, ULID-only, allowlist-filtered, bounded-paginated.
**Merchant Admin / Branch Manager / HR lose all direct raw audit read** (oversight via
reports/dashboards). Merchant-level (`branch_id` null) rows have no merchant-tier surface — a
deliberate, documented limitation (no permission/route invented). OpenAPI **138 paths / 161
operations** + TS synchronized + contract check OK. Tests green on PG16: new
`AuditReadSegmentationTest` (6) + `AuditRedactionTest` (2); rewritten `AuditMaskedReadTest`
(5) + `AuditBranchScopeTest` (4); `PermissionMatrixTest` (3); audit+auth+permissions groups
**224 passed / 844 assertions**; route-security/OpenAPI/route-binding/file-purpose guards and
the flagged-event suite green; Pint clean (902), Larastan L8 No errors. `REM-PERM-001` stays
open (Increment 6 owns full matrix closure, incl. per-key MFA enforcement deferred here)._

_Increment 2 landed and green (not committed/merged): the state-machine-controlled
flagged-event review workflow — `AuditFlaggedEventStateMachine` + exception + five actions
(Flag/StartReview/Resolve/Dismiss/Reopen; `lockForUpdate`, review-metadata-only, typed
`AuditEvent`s, the immutable `audit_logs` source never touched), `AuditFlaggedEventPolicy`,
Form Requests, masked `AuditFlaggedEventResource`, thin controller, six branch-scoped
routes. Permission reconciliation: legacy `audit.flag` → canonical
`audit.flagged_event.create`/`update_status`/`resolve_metadata` + `audit.branch_events.view`.
OpenAPI regenerated to 159 operations / 136 paths + TS synchronized. Tests green on PG16:
`AuditFlaggedEventWorkflowTest` (9), `AuditFlaggedEventIsolationTest` (5),
`AuditSourceMutationDenialTest` (9); audit group 75, auth suite 142, route-security/OpenAPI
26 — all green; Pint (899) + Larastan L8 clean._

_Increment 1 landed and green (not committed/merged): specification-first gate
(`docs/architecture/data-dictionary/audit-files-notifications.md` created;
`docs/architecture/state-machines/audit-flagged-event.md` created) and the
`audit_flagged_events` schema slice — forward-only migration `2026_07_04_000001`
(branch-owned; `audit_log_id` FK ON DELETE RESTRICT to the append-only, hash-chained
`audit_logs`; status/resolution/assignment CHECKs; composite tenant FK; no soft-delete),
`AuditFlaggedEventStatus` enum, `AuditFlaggedEvent` model, factories (+ test-only
`AuditLogFactory`), `TenantOwnership` + migration-manifest wiring, and six severity-mapped
`AuditEvent` catalogue cases for the flagged-event workflow + masked export. Green on
PostgreSQL 16: `AuditFlaggedEventSchemaTest` (8), `AuditFlaggedEventStateMachineTest` (4);
`AuditEventCoverageTest`/`MigrationManifestTest`/tenant-coverage still green; Pint + Larastan
L8 clean on the new code. Remaining: flagged-event workflow HTTP, masked audit reads, async
audit export, mutation→event coverage guard, permission-matrix closure (REM-PERM-001,
`docs/auth/permission-matrix.yaml` absent), scheduled chain verification + failure signal,
and the Audit frontend. REM-PERM-001 stays **open**._

### Phase 18B — Validation, Receipts, Refunds, Disputes, Cash-Up, Period Locks, Finance Exports (`phase-18b-financial-validation-controls`) — verified_complete (PR #31 MERGED, merge `64bd0a1`)

_PR **#31** MERGED into `main`, merge commit `64bd0a117dcdc819a8baf4b9bec3c3eb09635edc` (implementation `ed07c8b`, CI-correction `a0d4dede7ce62e5dbcb7a27467b15ba592ccf6d3`, governance `a8f988b68872eb3e352bc7f70dbb362bfb320cf3`). CI: initial run `28694148176` FAILED, corrected-head run `28695121157` SUCCESS, final governance-head run `28695314469` SUCCESS. `reviewDecision` blank under the documented PR-specific solo-maintainer exception (`docs/governance/solo-maintainer-review-exception-pr-31.md`) — not independent reviewer approval. **REM-PAY-001** closed `verified_complete` on this merge; **REM-PERM-001** stays open (Phase 19)._

Completes the auditable money lifecycle on merged Phase 18A: **whole-group payment
validation** (one atomic decision → one gap-free original receipt; no partial-component
validation; maker ≠ checker), **rejection / correction / component reference correction /
resubmit** (mandatory reason, no receipt), **receipts** (immutable, automatic on
validation, reissue = new gap-free number referencing the original, authorized signed
Phase-10F download — no manual issue), **external refunds** (component-allocated,
maker/checker + fresh step-up, non-destructive/irreversible finalize, per-component 20G
reversal handoff), **finance disputes** (create/review/resolve/reject; disputed source
never mutated; private evidence), **branch cash-up + day-close guards** (server-derived
expected totals (Gate H), maker = Branch Manager / checker = Finance, day close blocked
until the cash-up is approved/locked with no pending validations and complete receipt
generation), **database-backed financial period locks + exceptional reopen**
(`DatabasePeriodLockRepository` replaces the always-open stub → `423
financial_period_locked` enforced everywhere; Finance creates + executes reopen with fresh
MFA; Merchant Administrator approves an exceptional reopen only, requester ≠ approver), and
**finance exports** (async `TenantAwareJob` on `reports-exports`, masked + scoped CSV via
the Phase-10F file domain, atomic download accounting, only invoices/payments/receipts/
cash_up/refunds/disputes; compensation/payouts/billing rejected `422
unsupported_export_type`; `PL n/a`).

Canonical permissions reconciled from the legacy placeholders (`periods.lock`,
`cashup.submit`, `cashup.review_approve`, `periods.reopen`, `exports.finance`) to
`branch.cash_up.submit`, `cash_up.view/approve/reject/request_correction`,
`period_lock.create/reopen`, `merchant.period_reopen.approve_exception`,
`finance_export.create/download`; incompatibilities `branch.cash_up.submit ⟂
cash_up.approve` and `period_lock.reopen ⟂ merchant.period_reopen.approve_exception`
enforced. `REM-PERM-001` stays open (Phase 19 owns full matrix closure).

Frontend (Phase-11 shells, Pinia + generated TypeScript contract): Finance task inbox,
pending-validations + whole-group decision detail, receipts list/detail (reissue gated),
external refunds list/detail (approve/reject/finalize with an irreversible warning),
disputes list/detail (source read-only), cash-up review list/detail (approve/reject/
request-correction/lock), financial periods (create + reopen request/execute), exports
(request/download/revoke, supported types only); Branch Manager cash-up (server expected
read-only, counted entry, variance, submit/resubmit, no approve); Merchant Administrator
exceptional-reopen approval only; Front Office receipts (view + download only). Navigation
flipped 9 planned Phase-18B items → live + added Merchant-Admin period-reopen approvals;
88 §27.1 screen specs + `role-navigation.yaml` + `inventory.yaml` regenerated.

Local gates (recorded in `docs/proof/phase-18b.md`): backend **serial 1065 passed / 7
skipped / 5175 assertions** and **parallel 1065 passed / 7 skipped / 5175 assertions** on
PostgreSQL 16; Pint clean (877 files) + Larastan L8 **No errors** (667 files);
`composer validate --strict` valid; `audit:verify-chain` clean (dev DB has no audit rows;
append-only/hash-chain invariants proven by the feature suite); OpenAPI **152 operations /
130 paths** + TypeScript regenerated + contract check OK; frontend **Vitest 222 / 54
files**, ESLint 0 errors, vue-tsc clean, `npm run build` OK. Playwright: the four Phase 18B
specs (`payment-validation-receipt`, `refund-dispute`, `cash-up-period-lock`,
`finance-export`; 360/768/1280 + light/dark + keyboard + axe serious/critical = 0) pass
**29/0**, and full `npm run e2e` is **227 passed / 0 failed**. Two defects fixed this
checkpoint: **DEF-18B-003** (360px page-overflow on the branch cash-up table → stacked
method cards ≤767px / table ≥768px) and **DEF-18B-004** (cash-up component test coupled to
the real clock → derive the business date like the component). Security: composer audit no
advisories, npm audit high-gate exit 0 (two moderate transitive `js-yaml` advisories below
the gate), gitleaks no leaks; both Docker images (php `dev`, nginx `prod`) build. Linux CI
remains the authoritative browser/Docker/gitleaks gate at merge. **REM-PAY-001** stays open
until Phase 18B merges with green CI.

### Phase 18A — Merchant-Client Payment Recording (`phase-18a-payment-recording`) — verified_complete (PR #30, merge `4a489d0`)

Merged: PR **#30** `Phase 18A: Implement payment recording` squash-merged into `main`
as `4a489d04156aec8348eda9a968f830da31668c87` (2026-07-02). Commit lineage:
implementation `baa3678` → local-completion documentation `24ae7e8` → CI-correction
`aef8d51` → governance / final PR head `0e36641`. CI: initial run `28574550657` FAILED
(Backend Pint style in `app/Http/Resources/PaymentRecordingGroupResource.php` —
formatting only, no behavior/assertion weakened; E2E payment test asserted the page
body must not contain "validate" while the correct pending-validation copy truthfully
states Finance must validate before a receipt exists — corrected to keep the copy and
assert no Validate action is available to Front Office, preserving the role boundary);
corrected-head run `28575564965` SUCCESS (Docker failed once on the same head with no
product-code change, passed on rerun); final governance-head run `28576226830` — five
required checks (Backend, Frontend, Docker, Security, E2E — Playwright) all SUCCESS.
`reviewDecision` intentionally blank under the documented PR-specific solo-maintainer
governance exception (`docs/governance/solo-maintainer-review-exception-pr-30.md`) — not
independent reviewer approval. **REM-PAY-001 remains open** (it spans Phase 18A and
Phase 18B; closes when Phase 18B merges).

### Phase 18A — Merchant-Client Payment Recording (build detail)

Merchant-client payment recording on merged Phase 17 (`6557469`, PR #29): the four
branch-owned tables `payment_recording_groups` + `payment_records` +
`payment_allocations` + `payment_reference_checks` (§13.8/§13.15/§41); the
payment-recording-group state machine (recorded → pending_validation); Front Office as
the default maker recording single and split/multi-method groups against an issued/
partially-paid invoice under the invoice row lock; method-aware evidence rules;
encrypted + masked references; durable, concurrency-safe duplicate detection (Gate C
partial unique index) with a masked `409` and a Finance override (permission + MFA +
fresh step-up + mandatory reason, original reference never edited, maker≠checker); an
overpayment guard against `(total − validated_paid) − active_pending`; group-level
idempotency (R4); period-lock (423) + billing gates reused; a masked, branch-scoped
Finance mail-notification seam; four typed audit events; and the Front Office +
Finance frontend. **No** validation, receipt, refund, dispute, cash-up, period-lock
persistence, or commission is introduced (deferred to 18B/20G). The invoice
`validated_paid_minor` and status are never changed. See
[docs/proof/phase-18a.md](proof/phase-18a.md).

- **Specification gates (resolved):** (A) record only against issued/partially_paid;
  (B) group = the split, concrete component methods, `split_payment` never a component
  method; (C) durable duplicate via partial unique index WHERE result='unique'; (D)
  masked Finance mail-notification seam (no Phase 21N table); (E) reuse
  `FinancialPeriodGuard`/`PeriodLockRepository` (no `financial_period_locks`); (F) cash
  optional-ref/no-dup-check (no cash-up table).
- **Permissions:** reconciled legacy `payments.*` → canonical `customer_payment.record`
  (Front Office) + `.view`/`.duplicate_override`/`.record_exception` (Finance); 18B
  checker keys not introduced; REM-PERM-001 stays open (Phase 19).
- **Docs:** consolidated the data dictionary to the Plan-canonical
  `invoicing-and-payments.md`; added the payment-recording-group state machine and
  `docs/proof/phase-18a.md`. Phase 17 reconciled to `verified_complete`.
- **Tests:** 62 payment backend tests (schema/api/duplicate/audit/notification); full
  parallel suite 952 pass / 7 skip / 0 fail; Pint + Larastan L8 clean; OpenAPI (110
  routes) + TS parity; Vitest `RecordPayment`; Playwright `payment.spec` (Linux CI).

### Phase 17 — Invoicing (`phase-17-invoicing`) — verified_complete (PR #29, merge `6557469`)

> Reconciled at Phase 18A start: PR **#29** MERGED into `main` (squash merge `6557469`,
> 2026-07-01; implementation `c0fdd83`, initial CI `28516753439` five checks SUCCESS;
> governance/final head `3c4e309`, final CI `28517236474` five checks SUCCESS).
> `reviewDecision` blank under the solo-maintainer governance exception — not
> independent approval. REM-PERM-001 remains open (Phase 19).

Merchant-client invoicing on merged Phase 16C (`ffe37cc`, PR #28): the branch-owned
`invoices` + `invoice_items` tables and the tenant-owned gap-free `invoice_number_
sequences` counter; the nine-state Merchant-Client Invoice machine (Plan §25.3); Front
Office draft creation/update + deterministic finalization (gap-free per-merchant number
`{branch.code}-INV-{padded}` allocated under a row lock, price/preferred-fee/percentage-
config snapshots, `financial_mutation` idempotency); Finance's additive, non-destructive
void (request → execute → reject) and adjustment workflow; and the invoice-side
period-lock enforcement contract (`423`). Money is integer minor units via the `Money`
value object. **No** payment, receipt, commission ledger, preferred-fee rule, or
percentage-fee ledger is introduced (deferred to 18A/18B/20A/20E). See
[docs/proof/phase-17.md](proof/phase-17.md).

- **Specification gates (resolved):** (A) `invoice_items.service_session_id` NOT NULL
  composite FK to `service_sessions(id,merchant_id)`; only `completed` sessions
  invoiceable; multi-session invoices (same merchant/branch/client/currency);
  `UNIQUE(service_session_id)` prevents duplicate invoicing. (B) additive `invoices`
  void/adjust columns — no new table, snapshots/number never mutated, no deletion;
  `paid → refund_pending|adjustment_required` defined+tested but Phase-18B-driven. (C)
  `FinancialPeriodGuard` + `PeriodLockRepository` contract; Phase 17 binds
  `UnlockedPeriodLockRepository`; `423` proven; Phase 18B swaps persistence. (D)
  `PreferredPersonnelFeeResolver` — legacy `services.preferred_personnel_fee_minor` when
  honoured, else none; immutable snapshot; Phase 20A replaces the binding. (E)
  `percentage_fee_config_snapshot` jsonb = null until Phase 20E. (F) `tax_minor`/
  `discount_minor` retained, integer, default 0, deferred.
- **Schema:** three forward-only migrations; nine-state + currency + non-negative +
  arithmetic + draft/finalization + void/adjust coherence CHECKs; composite-merchant
  FKs; partial `UNIQUE(merchant_id,invoice_number)`; `UNIQUE(id,merchant_id)`;
  `UNIQUE(service_session_id)`. Manifest + `TenantOwnership` updated.
- **Domain:** `InvoiceStatus`/`InvoiceStateMachine`, `InvoiceTotalsCalculator`,
  `InvoiceNumberAllocator`, `InvoiceDraftComposer`, `LegacyPreferredPersonnelFeeResolver`,
  `FinancialPeriodGuard`; actions `CreateInvoiceDraft`/`UpdateInvoiceDraft`/
  `FinalizeInvoice`/`RequestInvoiceVoid`/`ExecuteInvoiceVoid`/`RejectInvoiceVoid`/
  `AdjustInvoice`; seven `invoice.*` audit events.
- **Permissions:** reconciled the legacy placeholder `invoices.*` keys (which
  mis-granted invoice creation to Branch Manager + Merchant Admin, violating Plan §10.2)
  to the canonical `invoice.view`/`invoice.create`/`invoice.void.request_or_execute
  _as_policy`/`invoice.adjustment.manage`. Front Office: view + create; Finance: view +
  void + adjust. No other role holds an invoice key. `REM-PERM-001` stays open (Phase 19).
- **HTTP:** `InvoicePolicy`, Form Requests, thin controllers, masked `InvoiceResource`/
  `InvoiceItemResource`, `/api/v1/invoices` routes (index/store/show/update/finalize/
  void/void.execute/void.reject/adjust) with idempotency (finalize) + billing +
  period-lock + route classification; void request/execute require a fresh step-up
  (`StepUpAction::InvoiceVoid`). No DELETE / mark-paid / payment / receipt route.
- **Frontend:** Front Office `InvoiceList`/`InvoiceCreate`/`InvoiceDetail` + Finance
  list/detail (shared `pages/invoicing`); `invoiceStore` (idempotent finalize);
  navigation + get-started `Create an invoice` deep-link activated; screen inventory +
  role-navigation YAML regenerated.

### Phase 16C — Service Sessions and Preferred Personnel (`phase-16c-service-sessions`) — verified_complete

Lifecycle: PR **#28** MERGED into `main` (squash merge `ffe37cc`, 2026-06-30; implementation
`1d2aee5`; final governance head `79746bb`). Initial CI run `28445709595` FAILED E2E (ambiguous
Playwright `My sessions` text locators → multiple elements; accessibility + own-scope cases failed
with no backend/business-rule/accessibility-gate relaxation), remediated `81506da`; second CI run
`28446579933` FAILED E2E (Personnel read-only assertion counted every page button rather than the
session workflow controls), remediated `ac5751a`; corrected run `28448569188` SUCCESS; final run
`28449140384` (head `79746bb`) all five required checks (Backend, Frontend, Docker, Security,
E2E — Playwright) SUCCESS. reviewDecision blank under the solo-maintainer governance exception —
not independent approval. REM-PERM-001 remains open (Phase 19).

The service-delivery unit on merged Phase 16B (`af79b56`, PR #27): the branch-owned
`service_sessions` table, the four-state Service Session machine (Plan §25.2), the
transactional queue↔session coupling (queue `called → in_service` creates+starts one
session; `in_service → completed` completes it), PostgreSQL duplicate-active-session
protection, preferred-personnel execution enforcement (no fee), the typed NON-PAYABLE
commission preview, the `BranchClosureGuard` in-progress-session blocker, and the live
`busy` projection. Front Office owns the session lifecycle; Personnel get strict
own-scope read. **No** invoice, payment, receipt, commission ledger/rule/plan,
preferred-personnel fee, notification, report, or search is introduced (deferred to
17/18/20/21N/22). See [docs/proof/phase-16c.md](proof/phase-16c.md).

- **Specification gates (resolved):** (A) no `appointment_id` — every session links via
  `queue_entry_id`; appointment provenance via `queue_entries.appointment_id` (the
  authoritative appointment machine defers `in_service`/`completed` to the Queue Entry /
  Service Session). (B) immutable `service_id` snapshotted from the locked source
  (service identity). (C) `in_progress → cancelled` is defined + unit-tested, but the
  cancel action refuses a queue-linked in-progress session (`409
  service_session_in_progress`) because the Queue Entry machine has no `in_service →
  cancelled` — workflow in-progress abort deferred to a future queue-machine extension.
  (D) typed `CommissionPreviewResult` = `not_configured` (no compensation tables yet);
  never earned/payable/zero/ledger.
- **Schema:** `service_sessions` (branch-owned, ULID) — four-state CHECK,
  status↔timestamp coherence, partial-unique `(staff_profile_id) WHERE status IN
  (pending,in_progress)` (duplicate-active), `UNIQUE (queue_entry_id)`,
  `UNIQUE (id,merchant_id)` (Phase-17 FK target), composite-merchant FKs. One
  forward-only migration; manifest + `TenantOwnership` updated.
- **Domain:** `ServiceSession`/`ServiceSessionFactory`, `ServiceSessionStatus`,
  `ServiceSessionStateMachine`, `DuplicateActiveSessionGuard`,
  `PreferredPersonnelExecutionValidator`, `CommissionPreviewService` +
  `CommissionPreviewResult` (Compensation context); `StartQueueEntry`/`CompleteQueueEntry`
  extended into transactional orchestration; `CancelServiceSession`, `UpdateServiceNotes`.
  Reuses the 16B `QueuePersonnelAssignmentValidator` → 15B `PersonnelSchedulingValidator`
  (no duplication).
- **Permissions:** legacy `sessions.manage` reconciled to canonical
  `service_session.view/start/complete/cancel` (Front Office) + `personnel.my_sessions.view`
  (Personnel); Branch Manager session grant removed (no session authority). REM-PERM-001
  stays open (Phase 19).
- **API:** 5 new routes (`service-sessions` list/detail/cancel/notes,
  `personnel/me/sessions`) + queue start/complete now also require the session
  permission; Form Request → policy → thin controller → transactional action → masked
  Resource; `service_session.started/completed/cancelled` audit events.
- **Frontend:** Front Office `ServiceSessionList` (cancel/notes + "Preview — not earned
  or payable" wording), Personnel mobile-first `MyServiceSessions` (own-scope, no
  preview); stores, router, navigation, inventory + screen specs.
- **Tests/proof:** service-session backend group 56; full backend 812 pass / 7 skip /
  0 fail; vitest 183; Pint + Larastan L8 + vue-tsc + ESLint(0) + build +
  OpenAPI-deterministic(96) + TS parity + composer/npm audit + gitleaks clean;
  Playwright Linux-CI authoritative (local Windows not claimed); no PR/CI yet.

### Phase 16B — Walk-Ins and Queues (`phase-16b-walk-ins-queues`) — verified_complete

> **Lifecycle (reconciled):** PR **#27** MERGED into `main` (squash merge commit
> `af79b56`, 2026-06-30; original implementation `6a9fbcc`, final head `6272f080`).
> Initial CI run `28420643751` FAILED Backend (8 failed / 4 skipped / 751 passed) —
> `Call to undefined function createWalkIn()`, a file-local Pest helper not reliably
> visible to independent parallel workers — corrected by moving the helper to
> `tests/Pest.php` (parallel execution preserved). Final CI run `28425875550` — five
> required checks (Backend, Frontend, Docker, Security, E2E — Playwright) all
> SUCCESS. `reviewDecision` blank under the documented solo-maintainer governance
> exception (not independent approval). REM-PERM-001 remains open (Phase 19).

Operational queue foundation on merged Phase 16A (`404fed9`, PR #26): the
branch-owned `walk_ins` and `queue_entries` tables, the eight-state Queue Entry
machine (Plan §25.2), the forward-only appointment `checked_in → queued` expand,
atomic walk-in creation (reusing the Phase 15A client action) and atomic
appointment-to-queue conversion (one entry per source), a deterministic
`pg_advisory_xact_lock` + partial-unique active-position model, a deterministic
next-available personnel selector and wait estimator (labelled "Estimate"), Front
Office queue operations (board + walk-in wizard + entry detail), Branch Manager
read-only visibility + queue configuration, and Personnel strict own-scope
visibility (Plan §37, §19, §13.7, §69, §80). No service session, invoice, payment,
preferred-personnel fee, notification, report materialized view, or cross-domain
search is introduced (deferred to 16C/17/18/20A/21N/22). See
[docs/proof/phase-16b.md](proof/phase-16b.md).

- **Schema:** `walk_ins` + `queue_entries` (branch-owned, ULID), 13 `queue_entries`
  CHECKs (source-XOR, eight states, three assignment modes, `position > 0`,
  status↔timestamp coherence, required reasons, wait-override pairing), per-source
  UNIQUE, partial-unique `(branch_id, position) WHERE status IN
  (waiting,assigned,called)`, merchant-first + lookup indexes, composite-FK
  tenant/branch consistency; Branch Day gains `queue_is_open`/`queue_capacity`/
  `queue_default_assignment_mode`; the appointment status CHECK + `checked_in_at`
  coherence CHECK expand to include `queued` (no row loss).
- **State machine (Queue Entry):** `waiting, assigned, called, in_service,
  completed, transferred, cancelled, no_show`; invalid transitions → 422
  `invalid_state_transition`; no generic status endpoint; `in_service`/`completed`
  are queue states only (no service session in 16B).
- **Permissions:** removed the legacy `queue.operate`/`queue.transfer_entries`/
  `queue.configure`; activated Front Office `queue.view/create/assign/transfer/
  reorder` + `preferred_personnel.select` and Personnel own-scope
  `personnel.my_queue.view`. Branch Manager holds **no** operational `queue.*` —
  it configures via `branch.profile.manage` + `day.open_close` and reads via
  `branch.dashboard.view`. **REM-PERM-001 stays open** (Phase 19).
- **Backend/API:** 15 `/api/v1` routes (queue configuration, queue list/show,
  walk-in store, appointment conversion, assign/call/start/complete/transfer/
  cancel/no-show, reorder, personnel own-queue). Form Request → Policy → 11
  transactional domain actions → masked Resource; mutations `branch_mutation`;
  each authorises, acquires the per-branch advisory lock + row locks, validates
  state + capacity + (where personnel is involved) the reused Phase 15B
  `PersonnelSchedulingValidator`, recalculates estimates, and writes one coherent
  typed audit event.
- **Audit:** `queue.configuration.updated`, `walk_in.created`,
  `queue_entry.created/assigned/called/started/completed/transferred/reordered/
  cancelled/no_show/wait_estimate_overridden`, `appointment.queued` — safe context
  only (no full contact, blind index, tokens, headers, full bodies, or sequential
  ids).
- **Branch closure:** `BranchClosureGuard` now blocks branch archival **and** day
  close while any active (waiting/assigned/called/in_service/transferred) queue
  entry exists; terminal entries never block.
- **Frontend:** Front Office queue board (capability-gated actions + keyboard
  move-up/down reorder) + walk-in wizard + entry detail; Branch Manager read-only
  board + queue settings; Personnel own-queue; navigation flips (Queue/Walk-ins/My
  queue planned→live) + get-started "Start a walk-in" deep link; six §27.1 screen
  specs + regenerated inventory/navigation YAML; OpenAPI (91 routes) + TS regen.
- **Tests/gates:** queue group 62 pass; full backend 759 pass / 4 skip / 0 fail;
  Vitest 171 pass; Pint + Larastan L8 + vue-tsc + ESLint(0) + build +
  OpenAPI-deterministic + TS parity + route-security + permission-matrix +
  audit-coverage clean; Playwright `queue.spec.ts` authored (Linux CI
  authoritative); composer audit clean; npm audit 0 high/critical. Not yet
  `ci_passed`/`merged` (no PR/CI).

### Phase 16A — Appointments (`phase-16a-appointments`) — verified_complete (PR #26 MERGED `404fed9`)

Merged into `main` as **PR #26** (squash merge commit `404fed9`, 2026-06-29;
original implementation `e62da20`, CI remediation `ce04c73`, final pre-merge
governance head `794ff85`). Final CI run `28378639377` — five required checks
(Backend, Frontend, Docker, Security, E2E — Playwright) all SUCCESS. The initial
CI run `28372954922` failed on E2E (broad appointments collection mock
intercepting detail/action requests → missing check-in capability and a
non-adaptive dark-mode text token → genuine axe contrast failure); remediation
`ce04c73` let detail/action requests fall through to their mocks and used the
adaptive heading token, with the axe gate, timeouts, retries and business
behaviour preserved (not a flake). reviewDecision blank under the documented
PR-specific solo-maintainer governance exception
(`docs/governance/solo-maintainer-review-exception-pr-26.md`) — not independent
approval. **REM-PERM-001 remains open** (Phase 19).

Front Office appointment foundation on merged Phase 15B (`02f4dc5`, PR #25): the
canonical `appointments` table, the Appointment state machine (Plan §25.2), Front
Office appointment creation / assignment / transfer / rescheduling / cancellation
/ check-in / no-show, PostgreSQL prevention of overlapping active appointments for
the same personnel member, branch operating-hours + calendar-exception validation,
mandatory reuse of the Phase 15B `PersonnelSchedulingValidator`, Branch Manager
branch-scoped read-only visibility, and Personnel own-scope visibility (Plan §36,
§25, §19, §13.7, §27; Corrections 16, 17, 22). No walk-in, queue, service-session,
invoicing, payment, preferred-personnel fee, or notification subsystem is
introduced (deferred to Phases 16B/16C/17/18/20/21N). See
[docs/proof/phase-16a.md](proof/phase-16a.md).

- **Schema:** `appointments` (id, ulid, merchant_id, branch_id, client_id,
  service_id, preferred_personnel_staff_profile_id nullable,
  assigned_personnel_staff_profile_id nullable, starts_at/ends_at timestamptz,
  status, cancellation_reason, transfer_reason, checked_in_at, cancelled_at,
  no_show_at, created_by, timestamps) — branch-owned, composite-FK
  tenant/branch consistency to branch + client + service + both staff profiles;
  CHECK constraints (status set, `starts_at < ends_at`, timestamp↔status
  coherence); btree_gist EXCLUDE on assigned personnel + `tstzrange(starts_at,
  ends_at,'[)')` over active statuses → deterministic 409
  `appointment_schedule_conflict`; merchant-first/branch-date/client-date/
  assigned-date/preferred-date/status indexes.
- **State machine (Phase 16A):** states `scheduled, confirmed, checked_in,
  rescheduled, cancelled, cancelled_with_reason, no_show`; transitions
  `scheduled→confirmed|cancelled`, `confirmed→checked_in|rescheduled|cancelled|
  no_show`, `checked_in→cancelled_with_reason`, `rescheduled→scheduled|confirmed`;
  invalid transitions → 422 `invalid_state_transition`; `queued`/`in_service`
  deferred to 16B/16C.
- **Permissions:** legacy `appointments.manage` → canonical `appointment.view/
  create/reschedule/cancel/check_in/assign/transfer` (Front Office defaults,
  branch scope) + `personnel.my_appointments.view` (Personnel, own scope). Branch
  Manager keeps read-only via existing `branch.dashboard.view` — **no
  `appointment.*` on Branch Manager**. No-show authorised through
  `appointment.cancel` (no new key). **REM-PERM-001 stays open** (Phase 19).
- **Backend/API:** `/api/v1/appointments` index/store/show + assign/transfer/
  reschedule/cancel/check-in/no-show, plus `/api/v1/personnel/me/appointments`
  (own scope). Form Request → Policy → transactional action → Resource; mutations
  `branch_mutation`; each mutation authorises, row-locks, validates state +
  scheduling, writes atomically with exactly one typed audit event. Branch
  operating-hours/calendar enforced by a single
  `AppointmentBranchScheduleValidator`; eligibility/availability reuse
  `PersonnelSchedulingValidator` (no duplication).
- **Audit:** `appointment.created/assigned/transferred/rescheduled/cancelled/
  checked_in/no_show` — safe context only (masked client, no full contact, no
  blind index, no sequential id).
- **Branch closure:** `BranchClosureGuard` now blocks branch archival on active
  appointments; `CloseBranchDay` blocks on same-day active appointments (Plan
  §25.2 day-close appointment guard flipped on).
- **Frontend:** Front Office appointment list/create/detail (+ assign/transfer/
  reschedule/cancel/check-in/no-show dialogs); Branch Manager read-only
  appointments; Personnel own appointments; navigation `planned→live`;
  get-started deep link; regenerated screen/navigation fixtures + OpenAPI/TS.

### Phase 15B — Personnel Availability and Eligibility Completion (`phase-15b-personnel-availability`) — verified_complete (PR #25, squash merge `02f4dc5`)

HR-controlled personnel availability (recurring + date-specific exception
schedules: working days, split shifts, breaks, days off, temporary and emergency
unavailability), the canonical `personnel_availability` table, canonical
permission `personnel.availability.manage` (reconciled from the legacy
`availability.manage`), a single deterministic availability resolver, the reusable
`PersonnelSchedulingValidator` (eligibility + availability gate), Branch Manager
branch-scoped read-only schedule visibility, and the HR availability screen
(Plan §13.7, §80 Phase 15B; Corrections 16, 17). Built on merged Phase 15A
(`81a5866`, PR #24). No appointment/walk-in/queue/session workflow is introduced
(deferred to Phases 16A–16C). See [docs/proof/phase-15b.md](proof/phase-15b.md).

- **Schema:** `personnel_availability` (id, merchant_id, branch_id,
  staff_profile_id, weekday, date, start_time, end_time, type ∈ {recurring,
  exception}, available, timestamps) — branch-owned, composite-FK tenant/branch
  consistency, CHECK constraints (type↔weekday/date polarity, weekday range,
  start<end, no cross-midnight), GiST exclusion constraints preventing same-polarity
  recurring/exception interval overlaps; merchant-first + staff-schedule indexes.
- **Permissions:** legacy `availability.manage` → canonical
  `personnel.availability.manage` (HR-only default grant); `personnel.eligibility.manage`
  preserved (HR-only). Branch Manager read-only visibility via `branch.dashboard.view`.
  **REM-PERM-001 stays open** (Phase 19 owns full permission-matrix closure).
- **Backend/API:** 3 `/api/v1` routes — `staff.availability.show` (HR + Branch
  Manager read), `staff.availability.update` (HR atomic replace),
  `staff.availability.emergency-unavailable` (HR) — Form Request → Policy → action
  → Resource; mutations `branch_mutation` (Sanctum + ResolveTenantContext +
  EnsureBranchScope + EnsurePermission); atomic schedule replacement under row
  lock; 2 typed audit events (`personnel_availability.updated`,
  `personnel_availability.emergency_unavailable`), redacted reason.
- **Validator (Phase 16A handoff):** `PersonnelSchedulingValidator` checks
  tenant/branch/staff-lifecycle/active-assignment/service-status/eligibility/
  availability/interval and returns a typed decision. No appointment workflow
  invokes it yet — Phase 16A must invoke it on every appointment create/assign/
  transfer/reschedule and add branch-open + conflict checks around it.
- **Frontend:** HR `PersonnelAvailability.vue` (weekly editor, split shifts,
  breaks, date exceptions, day-off, emergency-unavailable, required change reason,
  unsaved-changes guard, derived state, eligible-services summary) + Pinia store;
  Branch Manager read-only availability surface; navigation `hr.availability`
  `planned→live`; get-started `set-availability` deep-linked; screen specs +
  inventory regen; OpenAPI/TS regen.

### Phase 15A — Services, Catalogue, Clients (`phase-15a-services-catalogue-clients`) — verified_complete

Branch-Manager service catalogue, HR personnel-service eligibility, and
Front-Office client records with SMS consent (Plan §13.7, §35, §39, §80 Phase
15A). Built on merged Phase 11 (`d098f37`, PR #23). **MERGED as PR #24** into
`main` (merge commit `81a5866`, 2026-06-28; foundation `73c7d26`, implementation
`23aeed1`, final PR head `1fcfa40`); CI run `28338582235` — five required checks
(Backend, Frontend, Docker, Security, E2E — Playwright) all SUCCESS; solo-maintainer
governance exception (reviewDecision blank — not independent approval). REM-CAT-CLI-001
→ `verified_complete`. See [docs/proof/phase-15a.md](proof/phase-15a.md).

- **Canonical permissions (§19.2/§19.3):** activated `service.view/create/update/
  archive` (Branch Manager), `personnel.eligibility.manage` (HR), `client.view/
  create/update` + `front_office.search` (Front Office), reconciled from the
  §10.3 baseline (`services.manage`/`eligibility.manage`/`clients.*`). 7 affected
  auth spec tests updated to canonical names without weakening. **REM-PERM-001
  stays open** (Phase 19 owns full permission-matrix closure).
- **Backend/API:** 16 `/api/v1` routes (catalogue CRUD+archive; eligibility
  assign/revoke; client CRUD+search; SMS consent) on the established Form Request
  → Policy → action → masked Resource architecture; mutations `branch_mutation`
  (Sanctum + ResolveTenantContext + EnsureBranchScope + EnsurePermission);
  deterministic 409s for duplicate client / existing eligibility; 422
  `invalid_state_transition` for re-archive; 12 typed audit events (masked).
- **Client search:** branch/tenant-scoped name + normalized-phone (HMAC blind
  index), masked-only, distinct `front_office.search` capability.
- **Frontend:** Branch Manager catalogue, HR eligibility, Front Office client
  create/search/detail screens (Phase 11 shell) + Pinia stores; navigation
  `planned→live` for `branch.services`/`hr.eligibility`/`front-office.clients`;
  get-started deep links; 5 §27.1 screen specs + inventory regen; OpenAPI/TS regen.
- **Decision:** the Plan §22 billing-status mutation gate is owned by the billing
  phases (20A–20E) and is not built at 15A; 15A mutations are `branch_mutation`
  and inherit it when it lands.

- **Schema (5 branch-owned tables):** `service_categories`, `services`,
  `service_personnel_eligibility`, `clients`, `client_consents` — composite-FK
  tenant/branch consistency, partial-unique constraints (branch-scoped category
  name; same-branch active client phone), CHECK-backed status enums, integer
  minor-unit money, legacy non-editable `services.preferred_personnel_fee_minor`
  seam.
- **Client contact protection (Plan §35, guardrail §6.4):** AES-256-GCM
  `encrypted` phone/email + masked display (`phone_last_four`) + keyed **HMAC
  blind index** (`phone_index`) for branch-scoped search/duplicate prevention
  without a plaintext index; index `$hidden`, never returned/logged;
  `CLIENT_CONTACT_INDEX_KEY` env (placeholder in `.env.example`).
- **Verified (PostgreSQL 16):** `migrate:fresh` OK; tenancy coverage 9; contact
  protection 7; coverage/contract regression 14 (none broken); Pint 447 PASS;
  Larastan level 8 clean.
- **Decisions:** canonical §19.2/19.3 keys (`service.*`, `personnel.eligibility.manage`,
  `client.*`, `front_office.search`) to be activated in the API slice —
  **REM-PERM-001 stays open (Phase 19 owns closure)**; **HR** owns eligibility
  management (not Branch Manager); `preferred_personnel_fee_rules` is Phase 20A.

### Phase 11 — UI Layout Foundation & Role Navigation (`phase-11-ui-layout-role-navigation`)

Finalizes all eight role layouts, scope-accurate role navigation, live role landing
pages, and resumable guided get-started entry surfaces (Plan §26–§31, §80 Phase 11;
REM-SCR-001 Phase 11 substrate). Built on merged Phase 10F (`9b493e6`, PR #22).
**PR #23** (base `main`) — **MERGED** 2026-06-28: implementation commit `0482e10`
+ CI remediation commit `bb04d87`; final pre-merge head `44cebdf`; five required checks
(Backend, Frontend, Docker, Security, E2E — Playwright) SUCCESS on CI run `28314638091`;
merge commit **`d098f37`**; reviewDecision blank under the solo-maintainer governance
exception (not an independent approval). REM-SCR-001 promoted to `verified_complete` on merge.

- **CI remediation (`bb04d87`, "fix: align Phase 11 Docker context and E2E routes"):**
  the first PR #23 run failed on **Docker — build images** and **E2E — Playwright**.
  Docker root cause — `.dockerignore` excluded `docs`, so the SPA build could not resolve
  the Phase 11 `@docs` documentation imports (`@docs/frontend/screens/inventory.json` +
  `@docs/**` markdown) in the Docker build context; fix removed the `docs` line. Playwright
  root cause — Phase 11 re-pathed role-entry routes (landing as each area's index;
  `branch.list`→`/branch/list`, `hr.staff`→`/hr/staff`; setup/login redirects → `*.landing`),
  so three pre-existing specs (`merchant-onboarding`, `branches-staff-invitations`,
  `auth-magic-link`) asserted stale routes; fix updated those specs (no product code changed).

- **Screen inventory & coverage guard:** `docs/frontend/screens/inventory.json`
  (source) → generated `inventory.yaml`; 44 §27.1 spec files for every implemented
  route + 16 Phase-11 screens + 2 access-state screens; future screens listed
  `planned` with truthful owner phases and no routes. `screenInventory.spec.ts` fails
  on missing specs, status/router conflicts, fake planned routes, missing owner phase,
  or duplicate keys/routes. Generator `scripts/generate-screen-specs.mjs`.
- **Eight role layouts:** `RoleShell` → `AppShell` (skip link, landmarks, current-route
  indication, focusable main, 44px targets, light/dark, mobile drawer with focus return).
- **Canonical navigation registry:** `navigation/roleNavigation.ts` + snapshot-enforced
  fixture `docs/frontend/navigation/role-navigation.yaml`; live→real routes, planned→owner
  phase (no dead links); PermissionGate-driven UX visibility.
- **Navigation placement rule:** Super Administrator primary nav in the header (mobile
  disclosure); all merchant roles use a desktop sidebar/rail + mobile drawer, header
  utility-only — enforced and tested.
- **Eight landing pages:** verbatim role hero + approved role images + role FAQ accordion
  + role legal footer + live actions + get-started progress + truthful "coming soon".
- **Eight get-started pages:** verbatim Scope §3.2 checklists + mandatory non-prefilled
  legal acknowledgement; persistence, dismissal, reopen.
- **Persistence:** `getStartedStore` — versioned localStorage keyed by user ULID + role;
  stores only item ids + completion/dismissal/acknowledgement + schema version (no
  tokens/permissions/contacts/secrets/paths/responses); isolated per user and role.
- **Legal:** rendered `/legal/:role/:doc` (verbatim, lazy per-document) + `LegalAcknowledgement`
  (mandatory cannot be bypassed; optional marketing consent kept separate; correct role docs only).
- **State boundaries:** loading/empty/error/no-permission/no-branch/unsupported-role.
- **Routing:** role-aware post-login destinations (Verify/MFA/first-time-setup); MFA
  ordering, pending-setup, active-merchant, and suspension routing preserved.
- **Content sourcing:** approved landing/FAQ/legal text imported verbatim from `docs/**`
  via `?raw`/`import.meta.glob` (single source of truth; legal never hand-copied; lazy legal).
- **Brand/a11y:** ADR-009 preserved (no white text on Savannah-Orange CTA); added adaptive
  `--color-heading` token for AA headings in dark mode; darkened light `--color-text-muted`
  to `#4b5563` for AA on surface-alt. Responsive 360/768/1280, axe light+dark clean.
- **Phase 10F deferral resolved:** role navigation + role entry/landing surfaces (deferred
  from 10F) delivered here.

### Phase 10F — File & Media Foundation (`phase-10f-file-media-foundation`)

Establishes the secure, private, reusable file domain before any feature stores,
generates, exports or downloads business files (Plan §65, §73; REM-FILE-001). Built
on merged Phase 10 (`4f761ff`, PR #21). **`verified_complete`** — merged as PR #22
(merge commit `9b493e6`); five-gate CI (Backend/Frontend/Docker/Security/E2E—Playwright)
all SUCCESS; the genuine ClamAV EICAR CI test passed without skipping (impl commit
`431dde2`, ClamAV CI correction `c54016d` preserved; local Windows Playwright timeout
not claimed as a pass — Linux CI authoritative). REM-FILE-001 → `verified_complete`
on merge (solo-maintainer governance exception, reviewDecision intentionally blank —
not independent approval).

- **Schema:** `uploaded_files` + `file_scan_events` (exact §13.13 fields, 11-purpose
  CHECK, scan/lifecycle CHECKs, required indexes, `available⇒clean+final_path` CHECK).
  No `download_count`; no global SHA-256 uniqueness (avoids a cross-tenant existence
  side channel). Data dictionary authored before migrations; manifest + TenantOwnership
  updated.
- **Purpose policy:** `FilePurpose`/`FilePurposeRegistry`/`config/files.php` — only
  `merchant_logo` and `profile_photo` uploadable; every export/PDF/report/statement
  purpose generated-only. Existing permission keys only.
- **Pipeline:** authorize→reject dangerous/spoofed pre-storage→stream to private
  quarantine→streaming SHA-256→server magic-byte MIME→pending row→202.
- **ClamAV:** `FileScanner` contract + INSTREAM `ClamAvScanner` (bounded timeouts,
  safe result mapping, version capture). Real EICAR integration test (runtime payload,
  no malware file committed).
- **Finalization:** clean files re-encoded (GD, metadata stripped) and promoted to a
  private final prefix only after verified storage; quarantine deleted post-promotion;
  infected/failed/rejected never downloadable.
- **Downloads:** `POST /files/{id}/download-link` issues a short-lived signed link;
  `GET /files/{id}/download` requires auth + a valid signature, streams from private
  storage (`nosniff`, safe Content-Disposition, no public cache). Authorization
  (tenant/branch/own-scope/permission/available/clean) is re-checked at issuance AND
  download by `FileAccessService`.
- **Jobs/scheduling:** `ScanUploadedFile`, `FinalizeCleanFile`, `ExpireSignedExport`,
  `DeleteExpiredQuarantineFile`, `VerifyOrphanedFileRecords` (report-only) on a
  dedicated `file-scanning` queue + worker (dev + prod compose); hourly/daily schedules.
- **Audit/redaction/boundary:** file `AuditEvent` cases; `Redactor` extended for
  signatures/paths/hash/filename/scanner payloads; `FileStorageBoundaryTest`
  statically forbids private-file writes/signing outside the file domain.
- **Billing seam:** `FileGenerationPolicy` denies new billing-gated generation when
  billing is read-only while keeping existing authorized files downloadable (no
  billing/finance_exports tables created).
- **Frontend:** accessible `SvFileUpload.vue` (selecting/uploading/scanning/available/
  rejected/error states, aria-live, 44px, light/dark, typed transport, no localStorage)
  + `useFileDownload`.
- **Contracts:** OpenAPI + generated TypeScript regenerated deterministically (47
  production routes incl. 4 file routes; `api:contract:check` OK).
- **Tests:** 52 backend file tests + 3 real-ClamAV EICAR + 6 frontend.
- **Deferrals:** finance_exports/audit dashboard/billing/M-Pesa/reports/UI nav → owning
  phases (11, 15A/15B, 16A–C, 17–18, 18B/23, 19, 20A–H, 20D, 20H/21N, 25).

### Phase 10 — API Foundation (`phase-10-api-foundation`)

Establishes the secure, generated, test-enforced API contract substrate every later
feature phase inherits (Plan §23, §24, §80; REM-ROUTE-001, REM-MIG-001; ADR-004).
Built on the merged gate-closure commit `7ac20a5` (PR #20). **Merged as PR #21**
(merge commit `4f761ff`, 2026-06-24; CI Backend/Frontend/Docker/Security/E2E—
Playwright all SUCCESS; reviewDecision blank under the solo-maintainer governance
exception — not independent approval). `verified_complete`; REM-ROUTE-001 and
REM-MIG-001 are `verified_complete`. (Backend CI initially failed on
nondeterministic OpenAPI generation — dedoc/scramble introspecting an un-migrated
parallel-worker schema — fixed in `a6b3e4c` without weakening stale-contract
enforcement; the subsequent complete five-job run passed.)

- **Route classification:** extended the R4 `RouteClass`/`RouteClassification` seam
  (not replaced) with the 8th class `liveness_readiness`, per-class required/forbidden
  middleware, and the `VALIDATION_EXEMPT` allowlist. Every production non-GET route
  declares exactly one class; health probes are `liveness_readiness`.
- **Security contract:** `RouteSecurityContractTest` + `ForbiddenRouteAbsenceTest`
  (SA merchant-creation and personnel contact-export proven absent);
  `FinancialRouteIdempotencyCoverageTest` preserved — financial routes cannot exist
  without idempotency.
- **Pagination/filter/sort:** reusable `App\Http\Api\ApiPagination` (default 25, max
  100, over-limit 422, allowlisted sorts + stable tiebreaker, validated filters);
  retrofitted the `branches`, `staff` and `staff-invitations` listings.
- **Resource `can` maps:** `HasCapabilities` concern (policy-derived, booleans,
  ULID ids only) on the branch/staff/invitation/audit resources.
- **OpenAPI generation:** the maintained **dedoc/scramble** generator (v0.13.28,
  declared in `composer.json` `require`) is authoritative for schema generation; a
  thin `App\Support\OpenApi\OpenApiGenerator` wrapper invokes it and applies
  determinism, full `/api/v1` paths, testing exclusion, operationId=route name,
  health probes, the §11.5 error envelope, the session security scheme and the
  financial `Idempotency-Key` header (`composer api:openapi` →
  `docs/api/openapi.json`, 43 operations, no test/future operations).
  `Scramble::ignoreDefaultRoutes()` keeps the docs UI out of the app.
- **TypeScript contract:** `npm run api:types` →
  `resources/spa/src/types/generated/api.ts` (openapi-typescript@7.4.4);
  `npm run api:contract:check` fails on stale/leaked/duplicate/missing contract and
  runs in CI (frontend job).
- **Migration governance:** ADR-004 (expand-and-contract, forward-repair, PITR) +
  `docs/architecture/migrations/{README.md,manifest.yaml}` (all 33 migrations) +
  `MigrationManifestTest` lint. No shipped migration edited.
- **Tooling deps:** `dedoc/scramble` (require, authoritative OpenAPI generator) +
  `spatie/laravel-package-tools`; `symfony/yaml` (dev, manifest lint);
  `openapi-typescript` (dev, pinned 7.4.4).
- **Parallel-suite fix (`1d25224`):** moved `committedSpec()`/`specOperationIds()`
  into `tests/Pest.php` so the OpenAPI tests are parallel-safe (an undefined-function
  fatal occurred only under `--parallel`). Full parallel suite: 485 passed / 4
  skipped / 2102 assertions / 4 processes.
- **Linux CI Playwright gate (`ci: enforce Phase 10 Playwright gate`):** added an
  explicit, separate `E2E — Playwright` job to `.github/workflows/ci.yml`
  (ubuntu-latest · Node 20 · `npm ci` · `npx playwright install --with-deps chromium`
  · `npm run build` · `npm run e2e` · `timeout-minutes: 20` so a stall fails the
  workflow · failure-only upload of `playwright-report/` + `test-results/`). The four
  existing jobs (Backend, Frontend, Docker, Security) are preserved unchanged; this is
  a fifth, independent job. The local **Windows** Playwright run **stalled without a
  completed run** — **no passing local E2E result is claimed**; the Linux
  `E2E — Playwright` job is the **authoritative Phase 10 browser gate**, and **PR #21
  must not merge unless it passes**. Existing Playwright tests are run unmodified — no
  skip, no extra retry, no suppression; `playwright.config.ts` is untouched.
- **OpenAPI contract determinism fix (`fix: make OpenAPI contract deterministic in CI`):**
  PR #21's first CI run (GitHub Actions run `28093861353`) failed only in
  `Backend — Pint, Larastan, Pest` → `Tests — Pest on PostgreSQL (parallel)` at
  `OpenApiContractTest:26` ("docs/api/openapi.json is stale") — 1 failed / 488 passed / 4
  skipped. The other four jobs (`E2E — Playwright`, Frontend, Docker, Security) had already
  passed on that run. **Root cause:** dedoc/scramble infers types by introspecting the live
  PostgreSQL schema, and `OpenApiContractTest` regenerated the document without
  `RefreshDatabase`, so a parallel worker whose database was not yet migrated read an empty
  schema and emitted fallback types (ULID ids → integer, booleans/counters → string,
  nullability lost) that diverged from the correctly-typed committed artifact — a real
  contract-determinism defect, not an external CI flake. **Fix:** `OpenApiContractTest` now
  `uses(RefreshDatabase::class)` (guaranteed migrated schema in serial Pest, parallel Pest
  and fresh CI), and `GenerateOpenApiCommand` (`composer api:openapi`) fails fast with a
  non-zero exit and no write if any core type-driving table (`merchant_branches`,
  `staff_profiles`, `staff_invitations`, `branch_operating_hours`, `audit_logs`) is absent.
  dedoc/scramble remains authoritative; the stale-contract assertion is not removed,
  skipped, weakened, mocked or bypassed; semantically-correct types are preserved (ULID/
  permission keys → string, weekday → integer, booleans → boolean, counters → integer,
  nullable → `string|null`). Regeneration is byte-deterministic (`composer api:openapi`
  twice → no diff); `docs/api/openapi.json` and `resources/spa/src/types/generated/api.ts`
  were already byte-current, so no artifact changed. Re-verified locally: full backend
  parallel suite 489 passed / 4 skipped / 2110 assertions; Pint, Larastan L8, composer
  validate, vue-tsc typecheck and `npm run api:contract:check` all clean.
- **Deferrals:** files/media → 10F; role nav → 11; business domains → owning §80
  phases; full per-table dict entries for audit/permissions/roles → 19.

### Pre-feature remediation gate closure (§5.4) (`docs/pre-feature-remediation-gate-closure`)

Documentation/evidence only — **no product code, migrations, routes, dependencies,
Dockerfiles, configuration, tests or frontend changed**.

- **Gate §5.4: CLOSED and effective** — the gate-closure PR #20 merged into
  `main` (merge commit `7ac20a5`, 2026-06-23; CI Backend/Frontend/Docker/Security
  all SUCCESS; reviewDecision blank under the solo-maintainer governance
  exception). All nine `PRE_FEATURE_REMEDIATION` items (Phase V + R1–R7) are
  `verified_complete`.
- **R7 finalized:** REM-OPS-001 → `verified_complete` — PR #19, merge commit
  `4f0d4f3`, CI Backend/Frontend/Docker/Security all SUCCESS, reviewDecision
  blank, governance exception `docs/governance/solo-maintainer-review-exception-pr-19.md`.
- **Register normalized:** REM-V-001 `merged` → `verified_complete`; register
  `meta.pre_feature_gate_closed: true`.
- **Completion report finalized** with the full §5.4 criteria matrix
  (`docs/remediation/pre-feature-completion-report.md`); gate-closure governance
  evidence recorded (`docs/governance/solo-maintainer-pre-feature-gate-closure-exception.md`,
  one eligible maintainer, no independent approval claimed).
- **Gate-closure proof:** `docs/proof/pre-feature-remediation-gate-closure.md`.
- **Phase 10 (API Foundation) has started** on branch `phase-10-api-foundation`
  now that the gate-closure PR #20 is merged. Stale gate-blocked and R7-pending
  status wording was replaced with the closed/effective state across PROGRESS.md,
  CHANGELOG.md, register.yaml and the completion report.

### Phase R7 — Production probes, CI isolation, environment parity (`phase-r7-production-probes-ci-parity`)

Closes REM-OPS-001 (`verified_complete`) — merged as PR #19 (squash `4f0d4f3`) —
makes production readiness truthful, isolates parallel/CI test infrastructure,
aligns runtime tooling, and records the accessible brand-token decision (Plan
§22, §24, §26, §76–77, §79 R7; ADR-009; Correction 7). Built on merged R6 `main`
(`57ae8db`, PR #18). CI Backend/Frontend/Docker/Security all SUCCESS;
solo-maintainer governance exception (reviewDecision intentionally blank — not
independent approval).

#### Probes
- **Liveness/readiness split.** `GET /health` is dependency-free liveness (200
  even when every dependency is down; no versions/hosts/secrets). `GET
  /health/deep` is strict readiness — **503** when any REQUIRED production
  dependency (`database`, `redis`, `cache`, `s3`) fails; optional dependencies
  (Meilisearch — Phase 22) only degrade (200). Mailpit is never a dependency.
- **Config-driven & redacted.** Required/optional sets and `require_configured`
  (production cannot silently treat a managed dependency as optional) live in
  `config/servana.php`. Probe bodies expose only safe names+statuses — no DSN,
  host, bucket, credential, SQL or exception detail.
- **Bounded timeouts.** `probe_timeout` (HTTP), Redis connection `timeout`, S3
  `http.connect_timeout`, and PG `PGCONNECT_TIMEOUT`. The prod **nginx**
  healthcheck now uses `/health/deep` (traffic eligibility); the app container
  keeps `php -v` liveness.

#### Test isolation & CI
- **Per-run + per-process namespace.** `tests/bootstrap.php` assigns a unique
  Redis + cache prefix (`servana_test_{runId}_{token}_`) from the CI run id and
  parallel-test token. Cache/session/queue already use array/sync (in-memory, per
  process — no shared store, **no FLUSHDB**); identical logical keys are isolated
  across namespaces. Proven by `RedisPrefixIsolation`/`Cache`/`RateLimit`/
  `ParallelTestIsolation` tests; three consecutive parallel backend runs are stable.

#### Runtime parity
- **PHP 8.3 / Node 20 / Composer 2** pinned across the app image, SPA/nginx build
  image, dev tooling, CI and machine-readable metadata (`package.json` `engines`
  + new `.nvmrc`). `RuntimeParityTest` fails on drift. Docker remains the
  canonical local runtime.

#### ADR-009
- Brand contrast decision recorded with **measured** ratios: dark Brand Deep on
  the Savannah-Orange CTA (≈ 4.92:1, AA) — white-on-orange (≈ 2.80:1) fails AA.
  `BrandContrastTokenTest` guards the committed tokens.

#### Tests & docs
- New: `tests/Feature/Api/{LivenessProbe,ReadinessProbe,ReadinessDependencyFailure,
  ProductionReadinessConfiguration}Test`, `tests/Feature/Security/HealthResponseRedactionTest`,
  `tests/Feature/Infrastructure/{RedisPrefixIsolation,CacheIsolation,RateLimitIsolation,
  ParallelTestIsolation,RuntimeParity}Test`, `tests/Unit/BrandContrastTokenTest`.
  Removed `tests/Feature/Api/DeepHealthTest` (migrated). ADR-009 + draft
  pre-feature completion report.
- **R6 corrected:** REM-SESS-001 = `verified_complete` (PR #18 merged, `57ae8db`,
  CI all SUCCESS, governance exception). REM-DOC-001 corrected to
  `verified_complete` (PR #12, `c58b64a`).

#### Known deferrals
- Full OpenAPI/route contract → Phase 10; file/media → Phase 10F; release-wide
  responsive/dark/a11y redesign + axe sweep → Phase 23; deployment/backups/
  alerting → Phase 25; Horizon/queue observability → Phase 21N/25. REM-OPS-001 =
  `verified_complete` (PR #19 merged, CI green).

### Phase R6 — Session & authorization revocation (`phase-r6-session-authorization-revocation`)

Closes REM-SESS-001 (`verified_complete`) — merged as PR #18 (squash
`57ae8db`) — completes credential revocation and per-request authorization
freshness so a suspension, deactivation or authority change takes effect no later
than the next authenticated request, with no stale session, token, membership,
role, branch or permission (Plan §79 R6; §9, §17–§19, §24; Correction 7). Built
on merged R5 `main` (`66aaead`, PR #17). CI Backend/Frontend/Docker/Security all
SUCCESS; solo-maintainer governance exception (reviewDecision intentionally
blank — not independent approval).

#### Added
- **Central revocation service** `app/Domain/Auth/Services/AccessRevocationService.php`
  — one idempotent, transactional domain service with `revokeForUser` /
  `revokeForMembership` / `revokeForMerchant`. Each revokes all database
  sessions, all Sanctum personal-access tokens (defence in depth — no token
  issuance surface exists; proven), all unconsumed Magic Links, and all
  applicable pending invitations. Returns a secret-free `RevocationSummary`
  (counts only) — `app/Domain/Auth/Support/RevocationSummary.php`.
- **Per-request active-principal gate** `app/Http/Middleware/EnsureActivePrincipal.php`
  — pinned after authentication and BEFORE `EnsurePrivilegedMfa` /
  `ResolveTenantContext` (bootstrap priority + route groups). A
  suspended/deactivated user (merchant or platform) is rejected 401 and its
  session torn down, even if a session survived revocation.
- **Tests** `tests/Feature/Auth/{SessionRevocation,AuthorizationFreshness,
  MagicLinkRevocation,SanctumTokenRevocation,InvitationRevocation,
  PermissionFreshness,BranchAssignmentFreshness,RevocationMiddlewareOrder}Test`,
  `tests/Feature/Security/MidSessionSuspensionTest` (real DB-backed session via
  the Magic Link login flow), `tests/Feature/Isolation/RevocationIsolationPostureTest`.

#### Changed
- **`StaffLifecycleService`** suspend/deactivate now delegate revocation to
  `AccessRevocationService` (adds Sanctum-token revocation) and attach the
  secret-free revocation counts to the existing membership lifecycle audit event
  (no new event, no duplication).
- **Logout** (`MagicLinkController`) invalidates the signed-in identity's
  unconsumed Magic Links; **Magic Link request** (`RequestMagicLink`) invalidates
  any previous unconsumed link so only the latest link is ever usable.
- **SPA** `apiClient` gains a loop-safe central 401 handler (registered in
  `main.ts`) that clears auth state and returns to login on a mid-session
  revocation — UX only; the backend remains the security boundary.

#### Security / freshness
- Membership, role, branch ids and the permission set are re-resolved from the
  database on every authenticated request (TenantContextResolver +
  PermissionResolver issue fresh queries; TenantContext caches per-request only).
  There is no cross-request authorization cache to invalidate; a second request
  re-queries authoritative state. Redis/cache/rate-limit prefix isolation is R7.
- The 404 cross-tenant / 403 same-tenant cross-branch contract is unchanged.
- No session id, token hash, Magic-Link value or invitation token is logged or
  audited; only aggregate counts. `audit:verify-chain` passes.

#### Known deferrals
- Redis/cache/rate-limit prefix isolation, liveness/readiness split, environment
  parity, ADR-009 → R7. Full route contract/OpenAPI → Phase 10. Future-domain
  revocation hooks → each owning feature phase. Release-wide browser/security
  hardening → Phase 23. REM-SESS-001 = `verified_complete` (PR #18 merged, CI
  green).

### Phase R5 — Tenant & branch schema hardening (`phase-r5-tenant-branch-schema-hardening`)

Closes REM-TEN-001 (`verified_complete`) — merged as PR #17 (squash
`66aaead`) — makes tenant/branch ownership structurally complete so every
existing branch-owned record is protected by `merchant_id` + `branch_id`, a
database consistency constraint, global scopes, scoped binding, and automated
coverage (Plan §2.1, §13.1, §79 R5; ADR-002). Built on merged R4 `main`
(`1288f48`, PR #16). CI Backend/Frontend/Security passed; the initial CI/Docker
run failed on an external Buildx/Docker Hub timeout and a rerun passed with no
product-code or Dockerfile change; solo-maintainer governance exception recorded
(`docs/governance/solo-maintainer-review-exception-pr-17.md`, reviewDecision
intentionally blank).

#### Added
- **Central registry** `app/Domain/Tenancy/TenantOwnership.php` — classifies every
  existing table (branch_owned / tenant_owned / exempt-with-reason); the single
  source of truth for the coverage tests.
- **Migrations (forward-only, expand→backfill→constrain):**
  `2026_06_23_000001` adds `UNIQUE (id, merchant_id)` to `merchant_branches`,
  `staff_profiles`, `merchant_users`; `…000002` adds `merchant_id` to the five
  branch-owned tables (`branch_user_assignments`, `branch_operating_hours`,
  `branch_calendar_exceptions`, `branch_day_records`, `branch_cash_ups`);
  `…000003` adds `merchant_id` to `staff_history` and
  `merchant_user_permission_overrides`. Each: backfill from the parent
  (parameterized, fail-safe), NOT NULL, index, `merchant_id → merchants` FK
  (RESTRICT), and a **composite consistency FK** `(fk, merchant_id) → parent(id,
  merchant_id)`.
- **Data dictionary** `docs/architecture/data-dictionary/branches-and-staff.md`
  (authored before the migrations, Plan §13.2).
- **ADR-002** (`docs/architecture/adr/0002-tenancy-enforcement-model.md`).
- **Tests** `tests/Feature/Tenancy/{TenantColumnCoverage,TenantBackfillMigration,
  TenantBranchConsistencyConstraint,ModelTenancyTraitCoverage}Test` +
  `tests/Feature/Isolation/{CrossTenantBranchOwnedModel,RouteBindingTenantSafety}Test`.

#### Changed
- **Models** gain `BelongsToMerchant` (+ `BelongsToBranch` on the four branch
  models): `BranchOperatingHour`, `BranchCalendarException`, `BranchDayRecord`,
  `BranchCashUp`, `BranchUserAssignment` (BelongsToMerchant only — BranchScope
  would be circular for the branch-assignment authority), `StaffHistory`,
  `MerchantUserPermissionOverride`. Factories derive `merchant_id` from the branch.
- **Creation sites** set `merchant_id` from the branch/parent:
  `AcceptStaffInvitation` (no tenant context — explicit), `StaffLifecycleService`,
  `OpenBranchDay`, `CloseBranchDay`, `BranchOperatingHoursController`,
  `PermissionOverrideService`.

#### Security
- Every branch-owned record now carries `merchant_id` + `branch_id` with a DB
  composite FK that **rejects** a merchant/branch mismatch (proven by inserting
  via `DB::table`, bypassing the model). Route-bound owned models resolve only
  within merchant scope (foreign ULID → 404 + `unauthorized_access` audit;
  same-tenant out-of-branch → 403 `no_branch_scope`, unchanged).
  `idempotency_keys` and `audit_logs` remain cross-cutting (nullable merchant by
  design).

#### Tests / proof
- `pint` clean, `stan` L8 0 errors, `composer validate` valid, backend **370
  passed / 4 skipped** (serial + parallel), vitest **77**, e2e **30** (after one
  documented flake + one webServer-timeout rerun), `composer audit` / `npm audit`
  / `gitleaks` clean, both Docker images build. Proof: `docs/proof/phase-r5.md`.

#### Known deferrals
- Session/token/link/invitation/cache revocation + per-request membership/role
  freshness → R6; readiness/parity → R7; migration manifest + full route contract
  → Phase 10; future tenant/branch tables → each owning feature phase; invoice/
  payment/queue/personnel isolation rows → Phases 16–19. REM-TEN-001 =
  `verified_complete` (PR #17 merged).

### Phase R4 — Idempotency & replay protection (`phase-r4-idempotency-replay-protection`)
*(Merged via PR #16, commit `1288f48`; CI Backend/Frontend/Security/Docker passed;
REM-IDEMP-001 `verified_complete` under a documented solo-maintainer governance
exception — `reviewDecision` blank, not an independent approval.)*

Closes REM-IDEMP-001 — the corrected `idempotency_keys` store + a
reusable middleware so duplicate, concurrent and recoverable-retry requests
produce exactly one durable effect, and a completed request replays its stored
(encrypted, sanitised) response (Plan §13.5, §24.4, §79 R4; ADR-003). Built on
merged R3 `main` (`c0402b2`, PR #15).

#### Added
- **Schema (forward-only, §13.5 corrected):** migration
  `2026_06_22_000003_create_idempotency_keys_table` —
  `UNIQUE(idempotency_scope, key_hash)`, indexes `(state, lock_expires_at)` +
  `(expires_at)`, `state` CHECK; `key_hash` = SHA-256(raw key); encrypted
  `response_body_encrypted`; FKs actor `SET NULL`, merchant/branch `RESTRICT`.
  Data-dictionary entry authored first (Plan §13.2).
- **Domain** `app/Domain/Idempotency/*`: `IdempotencyKey` model + `IdempotencyState`
  enum; `IdempotencyStore` (claim/complete/fail; `INSERT ON CONFLICT DO NOTHING`
  first-claim + `SELECT … FOR UPDATE` resolution); `CanonicalRequestHasher`;
  `IdempotencyScopeResolver`; `ReplayResponseSanitizer`; `ClaimResult`/`ClaimOutcome`;
  `ProviderReplayGuard` + `ProviderClaimResult`; idempotency exceptions.
- **Middleware** `EnsureIdempotentRequest` (§24.4 algorithm; key 16–255;
  replay / 409 conflict / 409 in-progress+Retry-After / reclaim; stable-4xx replay;
  redacted server failure) pinned last in `bootstrap/app.php` priority.
- **Classification seam** `RouteClass` + `RouteClassification` (`route_class`
  default) — extendable by Phase 10 without replacement.
- **Command** `idempotency:prune` (bounded; never deletes an active lock) scheduled
  daily; config in `config/servana.php` + `.env.example`.
- **ADR-003** (`docs/architecture/adr/0003-idempotency-and-replay-protection.md`).
- **Tests** `tests/Feature/Idempotency/*` (9 suites) +
  `tests/Feature/Security/FinancialRouteIdempotencyCoverageTest` (41 tests); a
  `testing`-only route harness (no production financial route ships).

#### Changed
- `bootstrap/app.php` — `EnsureIdempotentRequest` added to middleware priority
  (after authorization, immediately before the controller; §9.4 step 16).
- `routes/api.php` — `testing/idempotency/*` harness (financial-classified) +
  `RouteClassification` import. `routes/console.php` — prune schedule.

#### Security
- Only `SHA-256(raw key)` is stored; the response body is encrypted at rest; only a
  `content-type` header allowlist is persisted/replayed (never cookies, auth,
  XSRF, session, CSP, signed-URL, server, or debug headers); server failures store
  only a redacted code. PostgreSQL (unique constraint + row locks) is the
  concurrency boundary, not process memory.

#### Tests / proof
- `pint` clean, `stan` L8 0 errors, `composer validate` valid, backend **351
  passed / 4 skipped** (serial + parallel), vitest **77**, e2e **30** (after one
  documented `auth-magic-link` flake rerun), `composer audit` / `npm audit` /
  `gitleaks` clean, both Docker images build. Proof: `docs/proof/phase-r4.md`.

#### Known deferrals
- Full route-classification/OpenAPI contract → Phase 10; real invoice/payment/
  refund attachment → Phases 17–18; M-Pesa callback/inbox/receipt dedupe → Phase
  20D; billing/payout/compensation → owning Phase 20 subphases; tenant schema → R5;
  session revocation → R6; readiness → R7. REM-IDEMP-001 = `verified_complete`
  (PR #16, `1288f48`).

### Phase R3 — Privileged MFA & step-up (`phase-r3-privileged-mfa-step-up`)
*(Merged via PR #15, commit `c0402b2`; CI Backend/Frontend/Security/Docker passed;
REM-MFA-001 `verified_complete` under a documented solo-maintainer governance
exception — `reviewDecision` blank, not an independent approval.)*

Closes REM-MFA-001 — real privileged TOTP MFA, one-time recovery
codes, mandatory enforcement for Super Administrator / Merchant Administrator /
Finance, and a reusable fresh step-up control (Plan §17, §18, §79 R3). Built on
merged R2 `main` (`1df759e`, PR #14).

#### Added
- **Schema (forward-only):** `mfa_credentials` (encrypted TOTP secret;
  `UNIQUE(user_id,type)`; type `CHECK('totp')`; `last_used_timestep` replay
  guard; `user_id` FK RESTRICT) and `mfa_recovery_codes` (SHA-256 `code_hash`;
  single-use `used_at`; `UNIQUE(code_hash)`; index `(user_id, used_at)`).
  Migrations `2026_06_22_000001/000002`. Data-dictionary entry authored first
  (`docs/architecture/data-dictionary/core-identity-and-tenancy.md`, Plan §13.2).
- **TOTP** via `pragmarx/google2fa` v8.0.3 (RFC 6238, constant-time). Domain
  services `app/Domain/Auth/Mfa/*`: `TotpProvider`, `RecoveryCodeManager`,
  `MfaRequirementResolver`, `MfaSession`, `MfaManager`, `MfaStatus`,
  `MfaAuditLogger`, `StepUpAction`.
- **Models/factories** `MfaCredential`, `MfaRecoveryCode` (secret/hash hidden).
- **Middleware** `EnsurePrivilegedMfa` (mandatory-role gate, pinned after auth
  and before tenant context) and `RequireFreshMfa` (reusable step-up).
- **API** `GET /api/v1/auth/mfa` + `POST /auth/mfa/{enroll,confirm,challenge,
  recovery-challenge,recovery-codes}`; `MfaCodeRequest`; `mfa-confirm` /
  `mfa-challenge` rate limiters; MFA exceptions rendering the §11.5 envelope
  (`mfa_enrollment_required`, `mfa_challenge_required`, `mfa_invalid_code`,
  `step_up_required`, `mfa_invalid_state`).
- **8 MFA `AuditEvent` cases** (enrollment started/confirmed, challenge
  succeeded/failed, recovery code used, recovery codes regenerated, step-up
  succeeded/denied).
- **Frontend** `MfaSetup.vue`, `MfaChallenge.vue`, `authStore` MFA state +
  actions, a UX-only router guard, and the `mfa` block in the bootstrap payload.
- **Tests** 8 backend suites (`tests/Feature/Auth/Mfa*`, `tests/Feature/Security/
  MfaSecretRedactionTest`), authStore vitest cases, and `tests/e2e/mfa.spec.ts`.
  A test-only step-up harness exercises every `StepUpAction` (no fake business
  routes ship).

#### Changed
- `MfaController` — real flow replaces the `mfa_not_enabled` placeholder.
- `bootstrap/app.php` — `EnsurePrivilegedMfa` pinned between auth and
  `ResolveTenantContext` (Plan §9.4 step 2).
- `routes/api.php` — `auth/mfa` group, `EnsurePrivilegedMfa` on the authenticated
  group, and a `testing`-only step-up/privileged-probe harness.
- `AuthenticatedUserResource` — safe `mfa` state block.
- `AppServiceProvider` — MFA rate limiters. `config/servana.php` — `mfa` config
  (issuer, totp window, recovery-code count, step-up window).

#### Security
- TOTP secret encrypted at rest (`encrypted` cast); recovery codes stored only as
  SHA-256 hashes and shown once. Replay blocked via `last_used_timestep`. The MFA
  assertion lives only in the server session (`mfa_verified_at`), regenerated on
  challenge and cleared on logout — the Magic Link is never the MFA assertion. No
  secret / code / session id is logged or written to the audit trail;
  `audit:verify-chain` passes after MFA events.

#### Tests / proof
- `pint` clean, `stan` L8 0 errors, `composer validate` valid, backend **311
  passed / 4 skipped**, `audit:verify-chain` exit 0, vitest **77 passed**,
  `npm run build`, e2e **30 passed**, `composer audit` / `npm audit` / `gitleaks`
  clean, both Docker images build (dev + prod). Proof: `docs/proof/phase-r3.md`.

#### Known deferrals
- Step-up attachment to real business routes → owning phases (billing 20A; refund
  finalization & period reopen 18B; payout approval/mark-paid 20H; M-Pesa
  reconciliation 20D; backdated compensation 20F/20G). WebAuthn/passkeys &
  SMS/email OTP → later security enhancement. Administrator MFA reset/recovery →
  future account-recovery phase. Complete per-request revocation → R6.
  REM-MFA-001 = `verified_complete` (PR #15, `c0402b2`).

### Phase R2 — Core audit completeness (`phase-r2-core-audit-completeness`)
*(Merged via PR #14, commit `1df759e`; CI Backend/Frontend/Security/Docker passed;
REM-AUD-001 `verified_complete` under a documented solo-maintainer governance
exception — `reviewDecision` blank, not an independent approval.)*

Closes (locally) REM-AUD-001 — completes CORE audit-event coverage, hash-chain
verification, and secure masked audit reads for the already-implemented domains
(Plan §70, §79 R2; ADR-008). Financial/billing/M-Pesa/compensation/SMS/file/
export coverage and the flagged-event workflow remain Phase 19.

#### Added
- **Canonical typed event catalogue** `app/Domain/Audit/Enums/AuditEvent.php` —
  one snake_case action per transition with central `severity()`; existing Phase
  8/9 strings preserved. `AuditRecorder::record()` now takes an `AuditEvent`.
- **`AuditChainHasher`** — single canonical hash shared by recorder + verifier.
- **`AuditValueMasker`** — recursive server-side masking (email/phone/reference/
  token/secret/restricted) for `context`/`actor_label`.
- **`AuthAuditLogger`** — writes auth events to `audit_logs` (masked email, null
  actor; no token/session stored).
- **`audit:verify-chain`** Artisan command — verifies per-merchant + platform
  chains; detects altered/forged/reordered rows; no mutation; exit non-zero on
  failure; `--merchant`/`--platform` filters.
- **Masked read API** — `GET /api/v1/audit-logs(+/{auditLog})` (merchant;
  `audit.view_full`) and `GET /api/v1/platform/audit-logs(+/{auditLog})`
  (platform; `platform.audit.view`); paginated, allowlisted filters/sort;
  `AuditLogResource` (ULIDs only, masked). No write/delete routes.
- **`AuditLogPolicy`** — read-only; merchant + branch scope; platform separation;
  foreign-tenant 404. Registered in `AppServiceProvider`.
- **ADR-008** (`docs/architecture/adr/0008-audit-immutability-and-chain.md`).
- Migration `2026_06_21_000001_add_branch_id_to_audit_logs` (forward-only expand;
  nullable FK, indexed; part of the hash).
- 7 Audit feature tests (`tests/Feature/Audit/*`, 30 tests).

#### Changed
- `DatabaseAuditRecorder` — per-merchant + platform chains, advisory-lock
  serialization, `branch_id`, shared hasher.
- Core coverage wired into actions/services (auth, invitations, membership/staff
  lifecycle, branch lifecycle + day, branch assignment, permission overrides,
  unauthorized access) — in-transaction, with old/new values where sensitive.
- `AuditLog` model gains `branch_id` + `branch()` relation.
- Existing tests updated for the new recorder API and the audit-to-DB move (not
  weakened): `Auth/AuditReadOnlyTest`, `Security/MagicLinkTokenSecurityTest`.

#### Removed
- `AuthEventLogger` and `AuthEvent` (replaced by `AuditRecorder`/`AuditEvent`;
  no parallel audit system).

#### Security
- No raw Magic Link token, session id, full email (where masked), or request
  body is stored. `audit_logs` remains append-only (DB trigger; re-asserted).
  Chains are tamper-evident and independently verifiable per tenant.

#### Tests / proof
- `pint` (271), `stan` L8 (192, 0), backend **268 passed / 4 skipped**
  (serial + parallel), `audit:verify-chain` exit 0, vitest 72, build, `composer
  audit`/`npm audit`/`gitleaks` clean, both Docker images build. e2e: known
  `auth-magic-link` flake (26/1 then 27/0). Proof: `docs/proof/phase-r2.md`.

#### Known deferrals
- Full audit coverage + flagged-event workflow + exceptional unmasking → Phase 19;
  chain-failure alerting/scheduling → Phase 25; audit dashboard → Phase 11/19;
  audit export/signed delivery → Phase 19/23. REM-AUD-001 = `verified_complete`
  (PR #14, `1df759e`).

### Phase R1 — Dependency & runtime security (`phase-r1-dependency-runtime-security`)
*(Merged via PR #13, commit `8fe575f`; CI Backend/Frontend/Security/Docker passed;
REM-DEP-001 `verified_complete` under a documented solo-maintainer governance
exception — `reviewDecision` blank, not an independent approval.)*

Closes REM-DEP-001 — formalizes and re-verifies the Laravel 12 upgrade
delivered by PR #11 (`cbcf50c`). **No application/source/`composer.*`/Docker/CI
code changed in R1**; it adds the missing governance/evidence and re-runs the
gates.

#### Added
- `docs/architecture/adr/0001-framework-upgrade.md` (**ADR-001**): Laravel 12.60+
  on PHP 8.3 canonical (Docker), advisory-removal + dependency rationale,
  runtime parity, schema compatibility, rollout, rollback limitation,
  forward-repair, consequences. (Laravel 12 is **not** LTS.)
- `docs/operations/laravel-12-upgrade.md`: before/after versions, PR #11 + merge
  commit, packages changed, the `LogUnauthorizedAttempt` compat change, security
  tests, rebuild procedure incl. the **servana-vendor named-volume** warning,
  DB/cache results, deploy sequence, rollback, residual risks.
- `docs/proof/phase-r1.md`: full R1 verification evidence.

#### Verified (no code changes)
- Laravel **12.62.0** (≥12.60); PHP **8.3.31** across app/worker/scheduler
  (same image), CI, and prod compose; composer platform 8.3.31.
- `composer validate --strict` valid; `composer audit --locked` **0 advisories,
  0 suppressions**; guzzle 7.12.1 + psr7 2.12.1 retained.
- Security regressions: `EmailHeaderInjectionTest` (4) — embedded CR/LF rejected;
  `SignedUrlIntegrityTest` (4) — valid accepted, query-tamper/path-confusion/
  expiry rejected.
- DB/cache: clean disposable PG16 `migrate:fresh --seed` (26 + PermissionSeeder);
  Redis ping/round-trip; `cache:clear`; worker/scheduler boot on 8.3 image. No
  schema change from the upgrade.
- Full gates green: pint (254), Larastan L8 (0), backend **238 passed / 4
  skipped** (serial + parallel), vitest **72**, build, lint/typecheck (0),
  `npm audit` 0, gitleaks clean, both Docker images build.

#### Known deferrals
- e2e: first run 26/1 (intermittent `auth-magic-link` flake), reruns 27/0 —
  recorded, not erased; stabilization → Phase 23.
- REM-DEP-001 = `local_complete`; `verified_complete` only after PR merge, green
  CI, and the Plan-required **second reviewer**. Readiness/env-parity (R7), audit
  (R2), MFA (R3), idempotency (R4), tenant-schema (R5), revocation (R6) remain.

### Phase V — As-built verification (`phase-v-as-built-verification`)
*(Merged via PR #12, commit `c58b64a`; CI Backend/Frontend/Security/Docker passed.)*

#### Added
- Verification evidence (clean-environment, container-derived):
  `docs/verification/evidence/{versions.txt,migrations.txt,schema.sql,routes.json,test-results.md,security-results.md}`.
- `docs/verification/as-built-discrepancies.md` — evidence-based status for every
  Plan §4 claim (confirmed/partially_confirmed/contradicted/not_verifiable).
- `docs/remediation/register.yaml` — seeded all Plan §5.3 items + Phase V
  discoveries (REM-DOC-001) with evidence-based statuses and gating categories.
- `docs/traceability/servana-requirements.csv` — Plan §85 traceability matrix
  (foundation rows for implemented domains).
- `docs/proof/phase-v.md`.

#### Verified (no code changes)
- Runtime/deps from lock files **and running containers**: Laravel **12.62.0**,
  PHP **8.3.31**, Sanctum 4.3.2, PostgreSQL 16.14, Redis 7.4.9, Meilisearch
  1.10.3; PHP 8.3 pinned across Dockerfile/CI/composer; `composer audit` clean
  (advisory ignore removed).
- Clean `migrate:fresh` (26 migrations) on a disposable DB; audit_logs
  immutability trigger runtime-proven (UPDATE/DELETE blocked); 18 CHECK / 40 FK /
  34 UNIQUE / 0 exclusion constraints.
- Forbidden routes proven absent (Super-Admin merchant creation; personnel
  contact export). Full suite re-run: backend **238 passed / 4 skipped**,
  frontend **72**, e2e **27** (axe AA); Pint/Larastan/validate/audit; `npm audit`
  0; gitleaks clean; both Docker images build.

#### Findings / deferrals
- C0 pre-feature items open: REM-DEP-001 (**partial** — L12 upgrade landed via PR
  #11 but ADR-001/proof/notes missing, R1 still required), REM-AUD-001,
  REM-MFA-001, REM-IDEMP-001 (no idempotency_keys table), REM-TEN-001 (branch
  tables lack `merchant_id`), REM-SESS-001. C1: REM-OPS-001, REM-DOC-001 (closed).
- The pre-feature remediation gate (§5.4) is **not** closed; no Section 80
  feature phase may begin.

#### Documentation
- Plan §4 refreshed with §4.1 verified outcomes; `CLAUDE.md` stack (Laravel
  11→12.62) and roadmap (§27 → §§79–80) references corrected; `PROGRESS.md`
  regenerated onto the v3 roadmap (Phase 9 → merged #9; #11 L12 upgrade; #10 v3
  docs); this changelog.

### Phase 9 — Tenant-scoped data access hardening (`phase-9-tenant-scoped-data-access-hardening`)

#### Added
- Tenancy traits + global scopes (Plan §8.2): `BelongsToMerchant` (MerchantScope +
  `merchant_id` auto-fill on create, throwing `MissingTenantContext` when unscoped),
  `BelongsToBranch` (BranchScope; merchant-wide roles restricted to own-merchant
  branches via subquery). `withoutTenancy()` is the only sanctioned escape.
- Scoped route-model binding: `resolveRouteBinding()` resolves within merchant scope
  → foreign-tenant ULID 404s (no existence leak) and writes an `unauthorized_access`
  audit row. `bootstrap/app.php` pins `ResolveTenantContext` before
  `SubstituteBindings`; `ResolveTenantContext::terminate()` resets context per request.
- `LogUnauthorizedAttempt` (UnauthorizedAccessRecorder): unscoped existence check →
  high-severity `unauthorized_access` audit (actor, merchant, model, attempted ULID,
  route, correlation id); never leaks the foreign row or request body. `EnsureBranchScope`
  audits its foreign-branch 404 path too.
- `TenantAwareJob` + `MissingTenantContext` (Plan §8.3): captures merchant/branch ids,
  rehydrates + re-validates context in `handle()`, fails safely when absent or the
  merchant is not active. `TenantContext::bindForJob()`.
- PHPStan tenancy rules activated: `NoWithoutTenancyOutsidePlatformRule`,
  `NoRawSqlConcatRule` (no-ops since Phase 1). Plus `TenancyStaticAnalysisTest` source
  scan (escape hatches outside Tenancy/Platform; `::find()` in controllers; raw-SQL concat).
- Tests: `TenantAwareJobTest`, `Isolation/{RouteBinding,CrossTenantAccess,
  CrossBranchAccess,UnauthorizedAccessAudit,PermissionDeniedStillWorks,
  FutureResourceIsolation}Test`, `Security/{SuspendedMerchant,TenancyStaticAnalysis}Test`.
  Future-resource §8.4 rows (invoices/payments/exports/personnel) are permanent skipped
  tests naming Phases 16–19.

#### Changed
- Tenant-owned models (`MerchantProfile`, `MerchantUser`, `MerchantStatusHistory`,
  `MerchantBranch`, `StaffInvitation`, `StaffProfile`) and branch-owned models
  (`BranchOperatingHour`, `BranchCalendarException`, `BranchDayRecord`, `BranchCashUp`)
  now apply the tenancy traits. Excluded (documented in proof): `Merchant`,
  `BranchUserAssignment`, `StaffHistory`, `MagicLoginToken`, permission registry models,
  `MerchantUserPermissionOverride`, `AuditLog`, `User`.

### Phase 8 — Roles & permissions (`phase-8-roles-permissions`)

#### Added
- Permission schema (Plan §10.3): `permissions`, `roles`,
  `role_permission_assignments`, `merchant_user_permission_overrides`, and the
  real append-only, hash-chained `audit_logs` (DB trigger blocks UPDATE/DELETE).
  Forward-only; `merchant_users` untouched (role still lives there).
- `PermissionRegistry` — the canonical §10.3 matrix (54 keys × 8 roles);
  `PermissionSeeder` materialises it (82 default grants); `PermissionResolver`
  resolves role defaults ± per-user overrides (deny beats grant; suspended/
  deactivated → no permissions; read-only `audit` can never gain a mutating key).
- `EnsurePermission` middleware (missing key → 403 `permission_denied`) on the
  mutating Branch routes; policies for Merchant/MerchantBranch/MerchantUser/
  StaffInvitation/StaffProfile/BranchOperatingHour/BranchDayRecord (Plan §10.4).
- Audit foundation (Plan §22.2): `AuditRecorder` contract + `DatabaseAuditRecorder`
  (hash-chained). Permission override created/updated/revoked → high severity;
  denied self-escalation + denied audit/write attempts → warning.
- Per-membership overrides API (admin/HR, audited, anti-self-escalation):
  `POST`/`DELETE /api/v1/staff/{staff}/permissions`. HR permission preview:
  `GET /api/v1/hr/permission-preview` and `GET /api/v1/staff/{staff}/permissions`.
- `/api/v1/me` now returns the resolved `permissions[]` (request-cached in
  `TenantContext`).
- SPA: real `permissionStore` (sourced from `/me`), `useCan` composable,
  `PermissionGate` component, HR `PermissionPreview` page; the branch "Add branch"
  action is gated on `branches.create`.
- Tests: 8 backend Auth suites (PermissionMatrix [zero mismatches], Authority
  Boundaries, HrSelfEscalation, AuditReadOnly, PermissionOverrideAudit,
  PermissionMiddleware, PermissionPreview, MePermissionsBootstrap); Vitest +1
  (gate visibility). Matrix proof: `docs/proof/phase8-matrix.txt`.

#### Changed
- Branch/Staff controllers: coarse inline `assert*` role checks replaced by
  `EnsurePermission` (branch create/archive → `branches.create`; profile/hours →
  `branch.profile.manage`; day → `day.open_close`) and policies (staff lifecycle
  + invitations). Branch profile/hours/day editing is now a Branch Manager
  capability (matrix §10.3), not Merchant Admin — affected branch tests updated.

### Phase 7 — Branches, memberships, invitations (`phase-7-branches-memberships-invitations`)

#### Added
- Branch lifecycle (Scope §3.3): admin-only branch CRUD, weekly operating hours,
  day open/close records, and `BranchClosureGuard` enforcing the §3.3 blockers
  (unclosed day + cash-up discrepancy now; queue/session/invoice/payment/receipt/
  appointment as explicit named stubs for Phases 16–18) + `BranchDebtGate` stub.
- Branch scope (Plan §8.2): `branch_user_assignments` (partial-unique active per
  member+branch), `EnsureBranchScope` middleware (foreign ULID → 404, missing
  assignment → 403 `no_branch_scope`), `/api/v1/me` `branch_ids`.
- Staff invitations (Scope §3.4): `staff_invitations` (SHA-256-hashed 72h token),
  create/resend/revoke + atomic public accept (`AcceptStaffInvitation` →
  user + active membership + `staff_profiles` + active branch assignment +
  append-only `staff_history`). `StaffInvitationNotification` (raw token only in
  the emailed link). Duplicate-pending invite blocked; duplicate active staff
  phone/email blocked (partial unique index).
- `StaffLifecycleService`: transactional activate/suspend/deactivate/assignBranch/
  revoke; suspend/deactivate revoke DB sessions + unused Magic Links + pending
  invites; sole-active-admin orphan guard; branch-assignment-required-to-activate.
- Schema: `staff_profiles`, `staff_history`, `branch_operating_hours`,
  `branch_calendar_exceptions`, `branch_day_records`, `branch_cash_ups` (seam);
  `merchant_branches` expanded forward-only. Enum-backed statuses + DB CHECKs.
- HTTP: branch + staff-invitation + staff controllers, requests, resources;
  routes under EnsureMerchantActive (+ EnsureBranchScope on `{branch}` routes);
  public `POST /staff-invitations/accept` (`invitation-accept` limiter).
- SPA: branch list/create/detail/operating-hours, staff list (status badges)/
  invitations/public accept/profile; `branchStore` + `staffStore`; routes wired.
- Tests: 51 backend (branches/hr/isolation/security/auth check-6), Vitest +20
  (branch/staff stores + pages), Playwright +7 (`branches-staff-invitations`).

#### Changed
- `LoginEligibilityService` check 6 now enforced — a branch-scoped role requires
  an active branch assignment to receive a Magic Link (admin/platform exempt).
- `TenantContext` carries branch scope and `reset()`s on each resolution so a
  reused (scoped) instance never leaks a stale merchant.
- `MagicLinkTokenService::invalidateUnconsumedForEmail()` added for lifecycle
  revocation.

#### Fixed
- DB-default `status` columns are now mirrored via model `$attributes` so a
  freshly created branch/invitation has a status in memory before refresh.

### Phase 6 — Account & tenant model (`phase-6-account-tenant-model`)

#### Added
- Merchant Administrator self-registration (Scope §3.1/§3.2): public
  `POST /api/v1/merchant-registration/self-register` (`registration` limiter,
  uniform 202 — no enumeration) → `RegisterMerchant` action creates user +
  merchant (`pending_setup`) + shell profile + `merchant_admin`/`active`
  membership + status-history row in one transaction, then emails the owner a
  Magic Link. No Super Admin approval, no KYC — neither route nor UI exists.
- First-time setup (Scope §3.2 steps 1–7): `GET`/`POST`
  `/api/v1/merchant-registration/first-time-setup` (gated by
  `EnsureFirstTimeSetupAccess`: pending_setup + merchant_admin). Transactional
  `CompleteFirstTimeSetup` action — tier, profile, ≥1 branch, initial
  Branch+HR invited memberships (auto-selected to the single branch), welcome
  emails, then flips merchant → `active` + records status history.
- Tenant context (Plan §8.1): `TenantContext` (request-scoped),
  `TenantContextResolver`, `ResolveTenantContext` middleware, `EnsureMerchantActive`
  + `EnsureFirstTimeSetupAccess` gates, `TenantAccessException` (envelope codes
  `no_tenant_context` / `merchant_suspended` / `pending_setup_only` /
  `setup_already_completed`). Merchant dashboard shell `GET /api/v1/merchant/dashboard`.
- Schema (forward-only): `merchants`, `merchant_profiles`, `merchant_users`,
  `merchant_status_histories`, minimal `merchant_branches` (Phase 6 seam — full
  branch lifecycle is Phase 7); `is_platform_staff` added to `users`. Enum-backed
  statuses + DB CHECK constraints (MerchantStatus, MerchantUserStatus,
  MerchantUserRole, ServiceFeeTier, BranchStatus).
- `/api/v1/me` bootstrap now returns `{ user, merchant, membership, memberships,
  permissions, setup }` from the resolved tenant context (Plan §6.2).
- SPA: `RegisterMerchant.vue`, 4-step `FirstTimeSetup.vue` wizard, merchant
  `Dashboard.vue` shell; `onboardingStore`; `authStore`/`merchantStore` rewired
  to the new bootstrap; global `router.beforeEach` awaits session bootstrap
  before guards; `requiresPendingSetup` guard + pending→wizard routing.
- `StaffWelcomeNotification` (safe, tokenless welcome for invited Branch/HR;
  full invitation-accept flow is the Phase 7 seam).
- Tests: 40 backend onboarding/tenancy/security tests; Vitest +13 (RegisterMerchant,
  FirstTimeSetup, merchantStore, authStore tenant bootstrap); Playwright +4
  (`merchant-onboarding` incl. axe on registration + wizard).

#### Changed
- `LoginEligibilityService`: Scope §2.3 checks 2 & 4 now enforced
  (`User::hasTenantAccess` — active membership or platform staff);
  `AUTH_ENFORCE_TENANCY_ELIGIBILITY` now defaults `true`. Check 6 (branch
  assignment) stays deferred to Phase 7 (always passes for now).
- `AuthenticatedUserResource` reshaped to the tenant-aware bootstrap; Magic Link
  verify populates tenant context before responding.

### Phase 5 — Authentication (Magic Link + sessions) (`phase-5-authentication`)

#### Added
- Magic Link authentication (Plan §9.1): `POST /api/v1/auth/magic-link` (uniform
  202, no enumeration), `POST /api/v1/auth/magic-link/verify` (atomic single-use
  consume → Sanctum session login with session-id regeneration; uniform 422
  `invalid_or_expired_token`), `POST /api/v1/auth/logout` (204), `GET /api/v1/me`.
- `Domain/Auth/*`: `MagicLoginToken` model; `MagicLinkTokenService` (64 random
  bytes → base64url, SHA-256 at rest, 15-min expiry, atomic conditional-UPDATE
  single-use); `LoginEligibilityService` (seven-check contract, Scope §2.3);
  `RequestMagicLink`/`ConsumeMagicLink` actions; `MagicLoginLinkNotification`
  (branded, `mail` queue); `AuthEventLogger` (interim redacted audit until Phase 8);
  `InvalidMagicLinkException`; `AuthEvent` enum; `EligibilityResult` VO.
- `magic_login_tokens` table; auth-owned expand of `users` (`ulid`, `status`,
  `last_login_at`; `password` made nullable — Plan A3 "no password column").
- Laravel Sanctum `^4.3` installed; SPA stateful mode (`statefulApi()` + `sanctum`
  guard); `EnforceIdleTimeout` middleware (60-min sliding, Plan §9.2).
- SPA auth pages `Login.vue`/`CheckEmail.vue`/`Verify.vue` (replace Phase 4 stubs);
  `authStore` real `bootstrap/requestMagicLink/verifyMagicLink/logout`; bootstrap
  on app mount; typed `apiError` on `AxiosError`.
- `config/servana.php` (frontend URL, idle timeout, tenancy-eligibility flag);
  `sanctum` guard in `config/auth.php`.
- Tests: 8 backend auth/security suites (28 tests), Vitest authStore/Login/Verify
  (11 tests), Playwright `auth-magic-link` (5 tests incl. axe on all auth pages).

#### Fixed
- Test environment now overrides docker-injected `$_SERVER` vars via
  `tests/bootstrap.php` (previously the suite ran on the shared redis cache,
  causing rate-limiter bleed and non-deterministic sessions).
- Dev `worker` now consumes the `mail` queue (`queue:work --queue=mail,default`)
  so Magic Link emails are actually delivered.

#### Security
- Raw tokens never stored (only SHA-256), never logged (masked-email audit only),
  never returned in API responses. Single-use, 15-min expiry, uniform 202/422 to
  prevent account enumeration; named Magic Link rate limiters → structured 429.

#### Deferred
- Eligibility checks 2/4 (membership/role) → Phase 6; check 6 (branch) → Phase 7
  (seam methods + `AUTH_ENFORCE_TENANCY_ELIGIBILITY` flag in place). Instant
  suspension revocation of sessions → Phase 7. Real MFA/TOTP → later phase
  (safe `MfaController` placeholder only). No Phase 6 tenant schema created.

---

### Phase 4 — Frontend foundation (`phase-4-frontend-foundation`)

#### Added
- 8 role-based layout shells: `AuthLayout`, `PlatformAdminLayout`, `MerchantLayout`,
  `BranchLayout`, `FrontOfficeLayout`, `PersonnelLayout`, `FinanceLayout`, `AuditLayout`.
  Each includes skip link, accessible landmarks (`header`, `nav`, `main`), `.dark`-compatible
  tokens (Plan §6.1, §15.9).
- Router foundation: `router/index.ts` integrating 9 route modules, `router/guards.ts`
  with UX-only stubs for `requiresAuth`, `requiresRole`, `requiresPermission`,
  `requiresActiveMerchant` (Plan §6.2).
- 6 typed Pinia stores: `authStore`, `merchantStore`, `branchStore`, `permissionStore`,
  `themeStore` (persists to `localStorage`), `notificationStore`.
- `services/apiClient.ts`: single axios instance (`baseURL=/api/v1`, `withCredentials`,
  CSRF priming helper), response interceptor mapping Phase 3 error envelope to typed
  `ApiError { code, message, fields, meta }` (Plan §6.3, §11.5).
- `composables/useForm<T>`: typed values, dirty, touched, errors, `submitting`,
  `reset()`, `setFieldError()`, `mergeServerErrors(ApiError)`, `handleSubmit()` with
  duplicate-submit prevention (Plan §16).
- Types: `types/api.ts` (`ApiError`, `Paginated<T>`), `types/models.ts`, `types/enums.ts`.
- Utils: `utils/money.ts` (minor-unit formatting, Africa/Nairobi), `utils/dates.ts`.
- 9 core UI components under `components/ui/` (all light+dark, all states, axe-verified):
  `SvButton` (4 variants, loading, disabled, 44px touch, `text-brand-deep` on orange for
  WCAG AA 4.78:1), `SvInput`, `SvSelect`, `SvTextarea` (labels, `aria-invalid`,
  `aria-describedby`, `aria-required`), `SvCard`, `SvModal` (focus trap, Esc, `aria-modal`),
  `SvToast` (`role="status"`, 5s auto-dismiss, pause on hover), `SvStateBoundary`
  (loading/empty/error/success), `SvEmptyState`.
- `pages/dev/DesignSystemDemo.vue` routed at `/dev/design-system` — renders all Phase 4
  components in both themes with all required states.
- `playwright.config.ts`; Playwright smoke suite (11 tests) covering 3 breakpoints,
  no horizontal scroll, component rendering, theme toggle, modal keyboard, axe WCAG AA scan.
- Vitest tests for `apiClient` error mapping (10), `useForm` (8), `SvStateBoundary` (8).
- `npm` packages added: `axios`, `@playwright/test`, `@axe-core/playwright`.

#### Fixed
- Primary button and CTA button contrast: `text-white` on `#f97316` (2.8:1) replaced with
  `text-brand-deep` (`#4A2208`) on `#f97316` (4.78:1) to meet WCAG AA (Plan §15.3).
- Loading skeleton: added `role="status"` to permit `aria-label` on the loading div
  (axe `aria-prohibited-attr` violation resolved).

---

### Phase 3 — Laravel backend foundation (`phase-3-laravel-backend-foundation`)

#### Added
- Domain-oriented skeleton: 20 `app/Domain/*` folders (Plan §5.1).
- `app/Support/Money.php` — immutable integer-minor-unit money value object with
  currency-checked arithmetic, comparisons and integer-only formatting;
  `CurrencyMismatchException`.
- Enums: `Currency` (KES + USD forward-compat), `Severity`, `ErrorCode`.
- Structured API error envelope (Plan §11.5) via `app/Exceptions/ApiErrorRenderer`
  wired in `bootstrap/app.php`; 5xx responses carry a generic message + correlation
  id only.
- `CorrelationIdMiddleware` (+ `App\Support\CorrelationId`) — safe/length-bounded
  inbound `X-Correlation-ID` or generated ULID, echoed on the response and 5xx meta.
- Structured logging: `Support\Redaction\Redactor` and Monolog
  `RedactionProcessor` / `CorrelationIdProcessor` / `StructuredLogTap`, tapped onto
  the `single` and `stderr` channels (JSON + redaction + correlation id).
- Seven named rate limiters (Plan §9.3) registered in `AppServiceProvider`.
- `HealthController` with `/health` (liveness) and `/health/deep` (readiness:
  db/redis/cache required, meilisearch/s3 optional).
- `sentry/sentry-laravel ^4.10` wired (`Integration::handles`); env placeholders only.
- `routes/api.php` registering the `/api/v1` group (no business routes yet).
- Tests: `Unit/MoneyTest`, `Feature/Api/{ErrorEnvelope,CorrelationId,DeepHealth}Test`,
  `Feature/Security/LogRedactionTest`, `Feature/RateLimitersRegisteredTest`,
  `Feature/SentryConfigTest`.

#### Changed
- `bootstrap/app.php` — api routing + `apiPrefix=api/v1`, correlation middleware,
  `/health` + `/health/deep`, exception→envelope renderer, Sentry integration.
- `config/logging.php` (structured tap), `config/services.php` (meilisearch host),
  `app/Providers/AppServiceProvider.php`, `.env.example` (Sentry PII flag).
- `composer.json`/lock — added `sentry/sentry-laravel`.

#### Notes
- Framework tables (sessions/cache/jobs/job_batches/failed_jobs) already exist in
  the default migrations — confirmed, no new migration added.

### Phase 2 — Docker & environment setup (`phase-2-docker-environment`)

#### Added
- `docker/php.Dockerfile` — PHP-FPM 8.3 (alpine), extensions `pdo_pgsql`,
  `redis`, `intl`, `gd`, `bcmath`, `pcntl`, `zip`, `opcache`; Composer;
  non-root `servana` user; `dev` and `prod` build stages (Plan §26.1).
- `docker/nginx.Dockerfile` — non-root (nginx-unprivileged) edge image with a
  Node 20 SPA-build stage; `docker/nginx/default.conf`.
- `docker/php/php.ini`, `docker/php/opcache.ini`, `docker/php/entrypoint.sh`.
- `docker-compose.yml` — dev stack: app, nginx, postgres:16, redis:7,
  meilisearch, minio (+ bucket init), mailpit, clamav (opt-in `clamav`
  profile), worker + scheduler placeholders, spa-builder (`tools` profile);
  healthchecks on app/nginx/postgres/redis/meilisearch/minio/clamav.
- `docker-compose.prod.yml` — app/nginx/worker/scheduler against managed
  PG/Redis/S3 (Phase 25 completes deployment).
- `.dockerignore`.
- CI `docker` job building the app + nginx images (no push/deploy).
- `docs/proof/phase-2.md`.

#### Changed
- `.env.example` — full documented variable set with Docker service hostnames
  (postgres/redis/mailpit/minio/meilisearch); placeholders only.
- `Makefile` — real targets: `env up down restart logs ps shell composer npm
  fresh test lint stan build clamav-up`, run against the containers.
- `composer.json` — added `brianium/paratest` so `php artisan test --parallel`
  works; `pint` script made a passthrough (so `composer pint -- --test`).
- `.github/workflows/ci.yml` — `pcntl` extension, parallel tests, Pint check via
  `-- --test`.

#### Notes
- Horizon (Phase 21), ClamAV upload scanning (Phase 23), `/health/deep`
  (Phase 3), opcache preload + prod deploy (Phase 24/25) intentionally deferred
  — see `docs/PROGRESS.md`.

### Phase 1 — Project initialization (`phase-1-initialization`)

#### Added
- Laravel 11.54 application skeleton (PHP `^8.3`), domain-oriented per Plan §5.1
  (folders mature in later phases).
- Standalone Vue 3 + TypeScript + Vite 5 SPA under `resources/spa` (Pinia,
  Vue Router, self-hosted Inter/Manrope fonts), building to `public/spa`.
- Tailwind CSS configured with brand design tokens (Plan §12.1) and the exact
  responsive breakpoints `md: 768px`, `lg: 1025px` (Plan §13); dark-mode class
  strategy with pre-paint flash-prevention script (Plan §14).
- Quality tooling: Pest, Larastan level 8 with custom-rule placeholders
  (`NoWithoutTenancyOutsidePlatformRule`, `NoRawSqlConcatRule`), Pint, ESLint
  flat config, vue-tsc.
- Secret scanning: `.gitleaks.toml` + `.githooks/pre-commit` (activate with
  `git config core.hooksPath .githooks`).
- `.github/workflows/ci.yml`: PR-stage pipeline (Pint → Larastan → ESLint →
  vue-tsc → Pest on PostgreSQL 16 + Redis 7 → Vitest → build → dependency
  audits → gitleaks) per Plan §26.2.
- `GET /health` liveness endpoint and `tests/Feature/SmokeTest`.
- `.env.example` (Phase 1 minimal), `.editorconfig`, `pint.json`,
  `phpstan.neon`, `tsconfig.json`, `eslint.config.js`, `vite.config.ts`,
  `tailwind.config.ts`, `postcss.config.js`.
- Docs: `docs/PROGRESS.md`, `docs/proof/phase-1.md`, this changelog.

#### Changed
- `composer.json` rebranded to `citrus-labs/servana`; `audit.ignore` entry for
  CVE-2026-48019 (no Laravel 11 fix; documented, mitigated).
- `.gitignore` extended to ignore the `public/spa` build output.
- README "Local Development Setup" / "Common Commands" / "Repository Structure"
  updated to match the real scaffold.

#### Security
- Confirmed `.env` never entered git history; gitleaks gate clean on staged
  content. Pre-existing malformed local `.env` preserved as
  `.env.local-notes.bak` (gitignored).

## Codex security closeout — product-owner authorization (2026-10-11)

The same-session continuation authorizes UI15-SEC-OBS-001 only: live `audit.export` plus every
selected domain read key at creation, queued generation and both signed file access paths.
Original 228-path Claude handoff matched before amendments; its hashes remain historical.
Pre-fix PostgreSQL cases reproduced Finance and Compensation request acceptance (201 instead of
403). Initial fixture run failed before authorization because the permission catalogue was not
seeded; corrected without changing an assertion. Post-fix verification is blocked by Docker/WSL unresponsiveness (`Wsl/Service/0x8007274c`);
no passing result is claimed. Release lifecycle remains pending. `codex-security-closeout.json` will record exact amendment hashes and accepted results.
No UI/route/resource schema, permission key, migration, financial calculation or source-audit write
capability changed. UI-16 owns cross-account convergence including the mandatory UI-08–UI-12 visual
revision after UI-15 merges; UI-17, Phase 25 and Gate-W-dependent work remain unstarted.

**Codex stop (2026-10-11):** `STOP — UI-15 NOT RELEASED`. Docker exec commands stopped
responding during affected PostgreSQL and Larastan runs; direct `wsl -d docker-desktop` diagnostics
failed with `Wsl/Service/0x8007274c`. The repair remains unverified. No source was staged,
committed, pushed or merged. Restore Docker/WSL, determine whether the owned test processes
remain running, then rerun the affected security and quality gates against the dedicated
`servana_ui15_codex_test` database. Current production PHP image verification remains pending
because PHP authorization source changed; unchanged frontend visual evidence is retained.

**Codex resume checkpoint (2026-10-11):** The preceding stop is historical. Bounded Docker server probes and normal Desktop restart/start timed out. Owner-authorized CI-first validation now permits a feature commit and non-draft PR; local post-fix PostgreSQL/full static checks remain unverified. A named PostgreSQL Audit/private-file CI step retains JUnit evidence alongside the full suite. Merge remains blocked until security proof and all five exact-head jobs pass. The prior 48 host checks remain valid only for unchanged shell/routing/assets; current authorization requires independent backend CI. No UI-16 work started.

## Codex verified security checkpoint — PR #66 (2026-10-11)

UI15-SEC-OBS-001 is resolved in this phase, independently of broader REM-PERM-002. CI run [38159296673](https://github.com/ikrome002-design/servana/actions/runs/38159296673), head `dbda7e1d3c9ff5feb9612ee559c8df92b5a39fa5`, passed Backend, Frontend, Docker and Security. PostgreSQL: **3,621 passed / five unchanged existing skips / 52,477 assertions**; named Audit/private-file/session/permission/navigation suite: **233 passed / 6,562 assertions / zero failures, errors or skips**, including **30 new export authorization cases / 125 assertions**. JUnit artifact `11708724358`, SHA-256 `108d40cbe15065079666405638cd813f5ef837680d7e7812c26206d8971437f0`. Worker revocation prevents files; prior signed links and both stream paths deny revoked grants; counters remain unchanged; legitimate default Audit Finance/Compensation exports stay masked and usable.

The earlier local stop and two CI fixture failures remain historical evidence. Local post-fix PostgreSQL was **not completed** after `Wsl/Service/0x8007274c` and bounded Docker recovery timeouts; hosted PHP 8.3/PostgreSQL 16 supplies actual integration proof. Full host PHP 8.5 Pint/Larastan and pinned CI checks passed; Vitest 1,449 / 152 files and audits pass. Real ClamAV EICAR: 3 passed / 7 assertions ran without skip. Five full-suite skips are the unchanged opt-in wall-clock benchmark and four legacy FutureResourceIsolation placeholders; no new export-security test skipped. All 13 historical aggregates match. Original 228-path Claude handoff and its JSON manifest remain preserved; combined authorized scope is 237 paths.

The accepted 48 host checks remain historical proof of unchanged routing/account-context/assets/unauthenticated refusal only; they do not establish new authorization. Current production PHP/nginx CI builds and configured host smoke passed independently. Existing 64 captures / 14 pages scored 28–30 and the six-reference design are unchanged.

**Release lifecycle:** security closeout verified; final proof-commit five-job exact-head CI, governance, normal squash merge and cleanup still pending at this committed checkpoint. No completed E2E result on this head or GitHub merge is invented. Final actual CI/merge/tree/branch evidence belongs to the PR governance and final report; the next authorized UI-16 branch reconciles UI-15 to verified_complete. UI-16 (including mandatory UI-08–UI-12 visual revision), UI-17, Phase 25 and Gate-W-dependent phases remain unstarted.

### UI-17 Codex release-scope clarification (2026-10-13)

GitHub code publication/CI/protected merge is authorized independently of production prerequisites.
Original Claude handoff remains frozen; release deltas and resume pointer:
`docs/frontend/audits/ui-17/codex-release-addendum.json`. This pre-merge record claims no hosted
CI result, merge, live deployment or owner visual approval. Production runbook P1–P10 and D1–D8
remain separately required; full UI-17 acceptance is not verified_complete.

- COR-UI08-UI12-VIS-001 / COR-REL-004: wait for Personnel own-state API reads within
  the existing assertion timeout; add delayed-overview salary coverage after a proven
  hosted retry. No Personnel product/permission/route change. Preserve hosted capture
  skip counts and failed local attempts in the phase proof; final CI/merge still pending.

- COR-UI08-UI12-VIS-001 / COR-REL-005: preserve button contrast during theme switches
  by animating shadows instead of independently interpolating semantic text/background
  colors; add a slow-transition browser regression and exact axe-node diagnostics.
  The original hosted retry and controlled negative proof remain recorded.
