# P01 public session context and shared footer

## Entry and scope — 18 December 2026

The owner authorized SRV-BE-01 and its dependent SRV-FE-08. Backend plan L.2 and
T-BE-010–012, change rows 08–10, and Frontend L.1.1, FE-08 and T-FE-080–082 govern the
core. ADR-026 governs retained November authority. The [execution authority](../governance/p01-december-execution-authority.md)
records the scoped review and release process.

The one registered checkout entered at `9aaeb7959e8d277f70ea6baa534435a3155236e1`
(tree `f338e312836727bf782d3f4c0cea603df7d612c2`), with HEAD, tracking ref and authenticated
remote main agreeing. Live GitHub confirmed PRs #72, #73 and #74 were merged at their
recorded commits, and main runs 47165696073, 47290620358 and 47328425222 each completed
all five CI jobs successfully. Ruleset 17624771 requires four strict checks and zero approving
reviews; the owner also requires the E2E job. Visible repository hooks were empty; the
workflow consumes pull requests to main and main pushes. No concrete Daybreak consumer was
observed in the inspected surface. The scope of external app visibility is limited.

The November plan bytes remain pinned. The two owner-supplied December Servana editions were
verified, preserved in private custody, and isolated for the independent amendment. Two local
tracked deletion states were recorded before restoring the exact baseline governing plans for
P01 verification. No historical brand asset or unrelated owner input was staged.

## Proven defects and corrections

| Requirement | Observed problem and evidence | Root cause and correction | Verification |
|---|---|---|---|
| T-BE-010 | In isolated PostgreSQL the new Magic Link HTTP cases on accepted source showed 12 failures; encoded, unknown and cross-account targets survived, and invalid optional input returned 422 | `AccountHostUrlGenerator::safeRelativePath` checked path syntax alone. `RequestMagicLink`, `ConsumeMagicLink` and `ContextHandoffService` now validate a strict, account-specific allowlist at issue and consume. The existing optional redirect field discards malformed values, and the SPA forwards only a checked internal destination. | Red `MagicLinkRequestTest` captured; candidate HTTP and handoff tests required. |
| T-BE-011 | The established `/me` envelope was retained, but an invalid browser binding could leave the tenant context empty while the controller still presented a successful bootstrap. Session and shell responses needed explicit private cache control. | `MeController` verifies the binding against live eligibility via `SessionBindingResolver`. `AuthenticatedUserResource`, API error handling and `SpaShellController` carry private, non-store cache headers; the shell only presents host/explicit theme context. | `SessionLifecycleTest`, `ContextHandoffTest`, `AccountHostShellContractTest` and scoped browser proof. |
| T-FE-080–082 | The existing auth store cleared on every `/me` failure. An in-flight response restored an old identity after logout (two red Vitest cases). `SvFixedFooter` showed legal links based on a role prop rather than confirmed session state. | `authStore` tracks the current response generation and confirmed session status, with explicit handling of failed operations. The shared footer selects public links based on that status and maintains reserve, focus and external controls. Public legal/FAQ routes are exempt from the privileged-page MFA redirect. | Targeted Vitest and Chromium tests; complete local/hosted gates required. |

The correction scope is limited to existing auth-domain actions, host URL validation, handoff
and session binding services, the existing auth requests/resource/controller, the shell,
router/auth store and shared footer/layout CSS, plus their regression tests. Permission keys,
routes, migration files, monetary code and legal copy are outside the delta.

### Regression review

| Manifesto finding | Evidence, affected source and root cause | Precise correction and regression |
|---|---|---|
| High: unsafe or obsolete navigation after sign-in | Magic Link request failures demonstrated that lexical same-origin checks accepted unregistered, encoded or cross-account paths. The boundary was `AccountHostUrlGenerator` and its issuing/consuming auth actions. A syntactically relative URL alone cannot establish a permitted application page. | Exact account allowlist and canonical ASCII path/query syntax at issue and consume; malformed optional input falls back. `MagicLinkRequestTest`, `MagicLinkConsumeTest`, `MagicLinkHostBindingTest`, `ContextHandoffTest`, `UnauthenticatedBrowserRedirectTest` and actual Magic Link browser tests exercise positive and adversarial paths. Existing authorization remains necessary at the destination. |
| High: browser binding and private-cache ambiguity | `MeController` returned a bootstrap without affirming that the current browser binding still matched live eligible account contexts. The shell and error response needed explicit cache treatment. | Existing `SessionBindingResolver` verifies the persisted binding and current resolver eligibility, preserving the stateless contract. The success/error and shell headers constrain caching. `SessionLifecycleTest`, `AccountHostShellContractTest`, `AccountHostDoesNotAuthorizeTest`, and host/handoff tests exercise scope and access. |
| Medium: stale session and footer state | Two focused Vitest failures on the accepted source showed operational errors conflated with sign-out and stale responses restoring identity after logout. The shared footer inferred public links from the supplied role. | One generation-guarded `authStore`, shared state-driven footer, live tab refresh and focused-link recovery. `authStore.spec`, `SvShellControls.spec`, `RoleLayouts.spec`, P01 public-session and authentication browser tests preserve control behavior and direct public routes. |
| Medium: return path discarded by MFA | The actual browser red case reached `/dashboard` after challenge instead of its permitted invoice destination. The existing global guard intercepted navigation without carrying its destination forward. | Session-local pending navigation consumed at MFA completion, rechecked by the actual router. Both the new store regression and browser case pass; setup and MFA enforcement remain operative. |
| Contract admission | Fresh focused Pest found two stale generated descriptions and two new traceability rows owned by an absent phase identifier. | Actual OpenAPI and TypeScript generators updated descriptions only; `Phase23TraceabilityTest` recognizes P01 in its existing unverified set. Its other assertions and all historical row statuses are retained. |

These cases use the actual HTTP, store, router and browser entry points. The private evidence
retains red and green commands, original outputs, test identities and the final candidate manifest.
New runtime code is reviewed against the canonical route, permission, schema and tenant boundaries.

## Current dependency admission

The current audit on the accepted P00 lock exited 1 with 53 advisories affecting 14 packages.
One of these is critical, eight high, 33 medium and 11 low severity. This is a new admission finding;
the historical REM-DEP-004 and SEC-P00-01 releases retain their accepted receipts.

REM-DEP-005 records the actual remediation. The owner-authorized compatible solver advanced
Laravel 12.74.0 to 12.77.0, with explicit fixed floors for all affected packages. One attempted
lower PSR-7 pin (2.13.4) failed because Guzzle 7.19.1 requires `^2.13.8`. The corrected exact
solver succeeded with 17 updates, one required transitive installation and zero removals.
It preserved `composer.json` byte-for-byte and the major version of every updated package.
Carbon requires the added `symfony/polyfill-time`; Guzzle requires the promises update and
dotenv requires the result-type and phpoption updates.

Strict Composer validation, candidate locked audit and installed audit passed (zero advisories
and abandoned packages). New lock SHA-256 is
`fa51bcfcf274a8ed152427c473af28742fc886e5c7a91df89f897d9bfc22b5f9`.
The isolated installation verified all 149 package versions and source references against the
lock on PHP 8.3.31 and Laravel 12.77.0. The targeted 112-case Laravel 12.74.0 pass remains
diagnostic evidence. The complete candidate PHP source passed Pint and Larastan level 8.

The actual solver delta is:

| Package | Accepted version | Candidate version |
|---|---|---|
| graham-campbell/result-type | 1.1.4 | 1.2.0 |
| guzzlehttp/guzzle | 7.15.2 | 7.19.1 |
| guzzlehttp/promises | 2.5.1 | 2.6.2 |
| guzzlehttp/psr7 | 2.13.0 | 2.13.8 |
| laravel/framework | 12.74.0 | 12.77.0 |
| laravel/pint | 1.29.1 | 1.30.7 |
| league/commonmark | 2.10.3 | 2.10.9 |
| nesbot/carbon | 3.13.0 | 3.15.2 |
| phpoption/phpoption | 1.9.5 | 1.10.0 |
| symfony/error-handler | 7.4.8 | 7.4.27 |
| symfony/http-foundation | 7.4.25 | 7.4.27 |
| symfony/http-kernel | 7.4.25 | 7.4.27 |
| symfony/mailer, symfony/mime, symfony/routing | 7.4.24 | 7.4.27 |
| symfony/psr-http-message-bridge | 7.4.8 | 7.4.27 |
| symfony/polyfill-time | absent | 1.42.0 |
| vlucas/phpdotenv | 5.6.3 | 5.8.1 |

Raw audit and solver output and the 53-advisory identity matrix remain in the private evidence
directory. The matrix SHA-256 is `af0b1ab83f593a2ea3df1b32dc34555c7084e28ec630630ec14d347d47063d4b`.

## Asset-dependent cards

FE-01 requires AG-S01. The four archived supplied logo variants match the recorded source hashes
and were inspected and rendered on the actual light and dark palette at intended sizes. The
private visual review package records the exact bytes and usage. Visual owner acceptance is
pending. FE-03 depends on FE-01, so the access-layout redesign has not entered this core.

P00-AMD-01 requires its independent source and protected acceptance; it does not gate BE-01 or
FE-08. No fee, tax, approval, provider eligibility, programme, production UAT or deployment
exists on the strength of this P01 candidate. B4 and the preferred-personnel historical
production review remain pending at their owning production boundary.

## Local and protected acceptance

Status: BE-01 and FE-08 local engineering verification complete; exact candidate admission
and ordinary protected release govern final acceptance.

- Node 20.20.2, npm 10.8.2, Vitest 4.1.12 and Vite 8.1.7 were verified against exact locked
  inputs. All 155 suites and 1,490 Vitest cases passed in one-worker mode (453 seconds,
  exit 0). The previous accepted 1,486-case inventory reconciles exactly after three
  authorized assertion/name replacements and four additional session/footer regressions.
  No skip, failure or missing suite occurred. The final JUnit SHA-256 is
  `8f233b0d07f7d9c8b28cec9ce9197ebbcbd7f56139e80d1591a2ea5755009103`.
- Pinned Chromium revision 1234 executed 41 public-session, Magic Link and UI-16 visual cases
  successfully. The earlier 14-case pass established the mobile correction. A subsequent red
  browser control reproduced loss of `/subscription/invoices?page=2` to `/dashboard` during
  MFA challenge. The router now retains the validated pending navigation for that session and
  the challenge and setup completion consume it through the existing route guard. Final browser
  proof covers that exact journey, login/logout, all eight legal/FAQ experiences, three widths,
  both themes, same-store session invalidation and the existing visual baselines. The browser
  uses actual compiled SPA code with an isolated response fixture; the HTTP tests verify backend
  authorization. Browser log SHA-256 is
  `d30d60322ff51d627429629744e708b78276b7ef53a2fb4a359d9eb198117fc2`.
- The complete existing UI-06 browser suite passed all 95 public-role cases, including anonymous
  landing, footer, legal and FAQ content, seven widths, responsive/theme, keyboard, axe and
  preliminary performance observations. The same run passed eight authenticated P01 host cases.
  Its additional P01 short-viewport test initially measured the 144px extreme-zoom fallback
  immediately after restoring a normal viewport. Waiting for the rendering frame and explicitly
  checking the current height media query preserved the original space/overlap assertions. The
  isolated rerun passed all guest/authenticated widths and themes, 640×400 CSS zoom-equivalent
  viewport, reduced motion, focusable links and axe. Current generated UI-06 evidence was preserved
  privately; all 40 original tracked evidence files were restored byte-for-byte.
- The current representative UI-16 suite passed 31/31 cases. It checked all eight authenticated
  dashboards across seven CSS widths and the short 200%-zoom equivalent viewport, light desktop
  and dark mobile axe audits, light first paint, explicit dark persistence, reduced motion and
  AA active-navigation contrast. The automated checks establish rendered semantics, keyboard and
  axe outcomes; manual screen-reader and owner brand acceptance remain distinct evidence.
- The actual OpenAPI regeneration produced two description-only changes; generated TypeScript
  changed only its matching comments. The production rebuild proved exact byte equality for all
  708 output files, manifest SHA-256
  `945a26e581dbf4f6f9382d60417a7071be7418e0479f6f017a0e21ddb0202f6c`.
  The final Vitest result remains applicable because executable source and test inputs did not
  change after it, and the regenerated TypeScript has zero executable changes. Full ESLint and
  TypeScript checks passed. ESLint reported the three existing controlled legal/FAQ `v-html`
  warnings. The first rebuild encountered a Windows output-directory `ENOTEMPTY` failure; its
  dependent bundle checks correctly failed on the missing manifest. Closing the phase-owned
  preview and repeating the normal build recovered it. The bundle budget passed (79.1 KiB initial
  JavaScript and 21.0 KiB initial CSS gzip, 161 lazy route components, ten archetypes in budget),
  and all 18 bundle/edge negative controls passed. Navigation generation and its 24 negative
  controls passed. npm audit at the repository's high threshold exited zero (one low and one
  moderate advisory, no high or critical).
- The earlier HTTP regression diagnostic on Laravel 12.71.0 reproduced 12 failures. A candidate
  run accidentally selected an older vendor volume and omitted the SPA source shell, so that run
  was classified invalid for acceptance despite 110 passes. The corrected Laravel 12.74.0
  volume and exact source shell yielded 112 passes and 761 assertions. A fresh focused run
  on the final dependency lock yielded 175 passes, two failures and 1,069 assertions. It exposed
  two stale OpenAPI descriptions of the old return-path helper and the unrecognized P01 phase in
  the historical Phase 23 traceability guard. The actual generator produced identical 309 paths
  and 361 operations with only the two description corrections. P01 is now a known unverified
  phase, preserving all existing status checks. The full PostgreSQL suite and renewed focused
  documentary verification govern acceptance.
- The renewed focused run passed 177 cases and 1,069 assertions on Laravel 12.77.0. The
  first complete four-worker PostgreSQL run then produced 3,765 passes, 14 skips and 26 failures
  (54,092 assertions). The raw failure output and JUnit are retained. Twenty-four scheduling and
  service-session failures occurred between 23:37 and 23:54 Nairobi time. The shared
  `queueScenario()` fixture creates 30-minute services using the real current time and opens the
  current day until 23:59. `QueuePersonnelAssignmentValidator` correctly refuses a service
  crossing the business-date boundary, yielding waiting entries and the downstream state
  transition denials. The existing cross-business-date negative test was retained and passed.
  The next run uses the real system clock during a valid same-day service window; the production
  scheduling logic, fixture behavior and assertions are unchanged. Two independent failures in
  `MidSessionSuspensionTest` originated in the real-cookie replay helper. A focused recheck with
  the actual issuing hostname and Origin passed all 73 scheduling/other cases, including the
  original 24 failures, but both authenticated relogin controls still returned 401. Inspection of
  Laravel 12.77.0's `MakesHttpRequests::prepareCookiesForJsonRequest()` established that JSON
  requests send no cookie without `withCredentials()`. The helper now sends the original encrypted
  cookie on the issuing account's host with credentials enabled. All positive and revocation
  assertions remain intact. The current candidate's focused and full test gates require renewed
  verification after this precise fixture correction.
- The corrected real-cookie replay selection passed 4 tests and 22 assertions. Fresh strict
  Composer validation, both locked and installed Composer audits, and npm high-threshold audit
  passed on 19 December. The full renewed command
  `php artisan test --parallel --processes=4 --recreate-databases --log-junit /results/backend-full-current.junit.xml`
  exited zero on the actual Laravel 12.77.0 runtime and PostgreSQL 16.14. **3,791 passed,
  14 skipped, 54,209 assertions**, in 641.45 seconds. The JUnit SHA-256 is
  `b3474346a5bfaae298d985c4ce33f0b8ca0dfd1657f86ff731fd3ff19cc38e41`.
  All 3,761 accepted predecessor identities are present, with 44 new P01 regression identities,
  no removed identities, zero failures/errors and the same 14 inherited skip identities.
  Four are future resource-isolation coverage, one is the opt-in latency benchmark, six are
  Node-backed generator checks executed separately on the pinned native runtime, and three are
  the real ClamAV integration checked separately. The current test fixture had four dedicated
  worker databases, no owner data and an unchanged canary database OID 16385 and marker hash
  `3a1c85b0ca4357d00914af3444f6907c` before and after both complete runs. Default loopback
  trust in the initial disposable PostgreSQL fixture was detected and corrected to SCRAM;
  absent and wrong credentials were denied and the synthetic credential connected. Redis PONG
  and actual Meilisearch health were verified. The generated permission witness has identical
  header and all 134 grant rows to the retained proof, with two ordering differences. The
  existing permission registry and generation checks passed. Actual inventory is 376 routes
  (367 v1), 309 OpenAPI paths and 361 operations, 134 shipped migrations, 169 permission keys
  (134 active and 35 planned), and 160 authenticated navigation pages across eight accounts.
- A separate real MinIO witness in a loopback-only disposable service namespace passed one
  test and 15 assertions on the current lock. It created and read an exact synthetic private S3
  object, denied unsigned object access and the guest/foreign account requests, streamed the
  exact bytes through the authorized signed application link, and removed the synthetic object
  and bucket. MinIO readiness returned 200. PHPUnit exited zero and reported a result-cache
  write warning because the frozen source was read-only; the test result and source bytes were
  unaffected. This is separate from the fake-disk application tests in the full suite.
- The real ClamAV image `sha256:c17762a00ba24dce4cf822fdc6f5bdfaa6e3ba152efc734d545b9a68be5641da`
  used its bundled signature database in the isolated fixture namespace. It returned TCP PONG
  after 32 seconds. `php vendor/bin/pest tests/Feature/Files/ClamAvEicarIntegrationTest.php --fail-on-skipped`
  passed all three cases and seven assertions in 1.63 seconds (exit 0). It demonstrates actual
  EICAR detection, benign content acceptance and safe engine/version metadata. The private
  scanner log SHA-256 is `2012c2fc15b6d3fb9b85f8af97105f1d66ff93dcea0f8553256a874c94a064d0`;
  the separate real S3 log SHA-256 is
  `17ab8a5ac1c85976a8491397bc15825a1ac2940d3c21e3ffb9b3ca9124fa5fb1`.
  The latest Composer and npm admission log hashes are
  `e4ef50e38f8477dfded62b102f3c0a9133011b905f856cedf15c751f286dc0fb` and
  `d303ae3dbe8a4eb9cf6695787d34da39bb59cc079b683d669cb9942cf9e33d87`.

## Acceptance disposition

| Criterion | Local disposition and evidence |
|---|---|
| P01-AC-01 | Accepted lineage and single canonical checkout at the verified P00 base. |
| P01-AC-02 | BE-01 local_complete; scoped 401/200/HEAD and valid/hostile return-path cases through the real HTTP entry points. |
| P01-AC-03 | Eight hosts and public documents verified; preserved route, permission, migration, finance and legal source inventories. |
| P01-AC-04 | FE-08 local_complete; complete Vitest, affected browser and existing UI-06/UI-16 regression evidence. |
| P01-AC-05 | `BLOCKED_AG_S01`; exact supplied variants previewed and owner visual acceptance requested. |
| P01-AC-06 | `BLOCKED_FE_01`; the dependent access-layout work awaits FE-01. |
| P01-AC-07 | Current local tests, dependency admission, real-service witnesses, and structured technical review complete. The exact candidate manifest, final documentary checks and secret scans are recorded in the private admission evidence. |
| P01-AC-08 | Ordinary protected publication, final-head CI, merge integrity and post-merge main CI pending. |
| P01-AC-09 | `P00_AMD_01_SOURCE_INPUT_PENDING`; exact Servana December pair retained privately. Both exact Wallet producer plans are required for the independent documentary PR. |
| P01-AC-10 | Backend BE-02 entry depends on protected BE-01 acceptance; frontend FE-02 depends on FE-01 and BE-02. No P02 implementation is in this candidate. |

The sole implementation scope consists of BE-01, FE-08 and required dependency admission.
The review confirms retained financial authority, role limits, tenant/branch scope, token
consumption, immutable legal copy and existing public routing. The parser rejects ambiguous or
unknown targets at both boundaries. The browser is a UX guard; the authenticated backend
continues to enforce the destination's existing authorization. The real-cookie and scheduling
rechecks preserve the inherited assertions and business-date rules. Manual screen-reader,
logo acceptance, B4 and preferred-personnel historical production review remain open at their
owning boundaries. No persistent user, deployment, production data or fee activation was created.

## Exact candidate admission

The reviewed delta contains 54 regular files (49 modified and five new, with zero deletions).
Its private manifest records each path, baseline blob, raw SHA-256 and byte size, mode,
line endings and Git attributes, predicted staged blob and requirement purpose. The canonical
covered digest is `4e3c049e6141135e25c7d48d89247315a0a76bb4bdd9386b01a6c8aa2c272f5c`.
It serializes UTF-8 paths sorted by their UTF-8 bytes, followed by NUL, lowercase raw SHA-256
and LF. This proof carrier is excluded from the digest and has its own raw hash and predicted
blob in the manifest. Exact staged and outgoing verification, candidate/commit secret scans and
the protected release receipt are recorded against that manifest.

### Mobile footer visual comparison following initial publication

The initial PR #75 feature head was `14a7443e79a39e66f786690a510bc71bb09526ca` (tree
`1d82efc6a89ba3302205246d513ce441f0481416`), covered by the digest above. Its four enforced
hosted branch-protection contexts passed on CI run 50426988094; the full browser job was
still running when a supplemental pinned Windows Chromium full-page UI-16 visual comparison
identified seven mobile dashboard baseline failures and 47 passes. The business content,
desktop and tablet baselines, shell archetypes, public landing baselines and visual negative
control remained covered by the unchanged assertions.

The genuine expected, actual and diff captures were inspected. Six diffs start at y=664 in
the previous 360×780 screenshot's footer band. The HR dashboard's diff starts at y=635 in
the adjacent service-coverage row and shows the newly visible progress bar and the narrower
footer reserve. These are the approved FE-08 shared-footer effects. Seven exact Windows
mobile dashboard baselines were replaced with the corresponding actual captured images;
the passing Personnel baseline was retained. The renewed eight mobile comparisons passed
with `--update-snapshots=none` and the original comparison threshold. Runtime and test
assertion inputs at that Windows-only comparison were byte-identical to the initial reviewed
feature head.

The initial hosted E2E run 50426988094 then completed with 2,229 passed, 83 skipped and nine
failed. The separate 24-case archetype gate passed. The actual uploaded Linux JUnit lists
exactly the same seven dashboard mobile comparisons plus two existing mandatory-MFA cases.
Every Linux comparison's expected PNG matched the tracked baseline byte-for-byte, and both
actual captures (initial and retry) were byte-identical for each failed dashboard. Their red
diff envelopes match the reviewed Windows bounds, including the HR service-coverage row.
The seven exact Linux baselines were replaced using those genuine captured bytes. The
Personnel, desktop, tablet, public, shell and other baselines are retained. The original
comparison thresholds, test assertions and perturbation negative control remain unchanged.
The original hosted JUnit SHA-256 is
`c5cb9ce4c88f929095137b4d6a95950c387d66a392658de9c6db5ed3920f9d15`.

The two MFA failures were direct visits to `/` by a mandatory user needing enrollment or
challenge. The existing tests expected the home entry to enforce MFA. The unnecessary `home`
entry in the new public-route exemption was the cause. The correction removes that one
exemption, retaining the public FAQ and legal exemptions required by P01. It preserves the
existing MFA requirements and both original test assertions. No backend source or test
code changed in this corrective delta.

Renewed full native ESLint, typecheck and Vite build passed. The new production manifest
SHA-256 is `b47014c07203adba969368c2edc2755d15a0b7f2060c7ef9bbc96540247579f3`.
The complete renewed Vitest suite passed all 155 suites and 1,490 cases, with identical
test identities to the prior green run (339.30 seconds, zero skips/failures, JUnit SHA-256
`fb058ef1278057b689c02d54149bdbda1d67cefce4ae87fb471047c46fa84827`).
The renewed pinned Chromium selection passed **98 cases** (3.8 minutes) across MFA, Magic
Link, P01 public sessions, all 54 UI-16 full-page baselines and the separate 24 archetypes.
It includes both originally failing MFA tests, all eight mobile dashboard comparisons, and
the unchanged visual negative control. Browser JUnit SHA-256 is
`b43e3003390184fd88356b72f5fd194ea3388a5b148f0afd80caa8c9438ed442`.
The privately preserved Windows and Linux visual review manifests have SHA-256 hashes
`972e4f54fb110fcd2ac08253c0c6e4737aae07e7d8e542ac382a992a6546f2d8` and
`5187c630a30977e545bac33390b7f0efa76041d2ce372f8f2ddd38dac37b534f`.
The previous complete PostgreSQL pass is evidence for the byte-identical PHP code, its tests,
dependency lock and service configuration. The affected built-shell and documentary contracts
are renewed using the actual current Vite output and real Git witness. The corrective PR
head requires a new complete hosted five-job run before normal protected merge.

The renewed API contract, 160-page navigation contract and 24 negative controls passed.
The current UI-17 bundle budget passed with 79.1 KiB initial JavaScript and 21.0 KiB CSS gzip,
161 lazy route components and ten archetypes in budget; all 18 negative controls passed.
Fresh strict Composer validation, both Composer audits and npm's high-threshold audit passed
on 19 December (the lock remains byte-identical). The previous real S3 and scanner witnesses
remain applicable to the unchanged PHP code, dependencies and service contracts.

The combined corrective candidate has 68 regular paths (63 modified and five new, zero
deletions). Its additional delta consists of exactly 14 reviewed mobile snapshot files,
the home MFA guard correction and this proof carrier. The canonical covered digest, using
the same serialization and carrier exclusion, is
`2e261a2d0ef01f2cc832b9827fb361066d07e04b6d79e23bb6475b3f7578e300`.
All other initial reviewed file hashes are identical. The final private combined manifest and
incremental index verification record the exact raw and staged hashes of the corrective
candidate separately from the original admission receipt.

The renewed built-shell, host and documentary/traceability selection on Laravel 12.77.0
and the new actual Vite manifest passed 135 cases and 9,211 assertions. The generator check
confirmed unchanged permission types. Its frozen source delta was exactly the 16 corrective
paths, actual Git metadata refreshed 42 of 551 selected paths, and the loopback PostgreSQL
fixture denied absent/wrong credentials before connecting with the correct synthetic identity.
This renews affected PHP-facing build and document evidence while retaining the complete
PostgreSQL result for unchanged PHP source and tests.

## Current bounded command and event trace (T-BE-315)

- Canonical Git plumbing and the authenticated GitHub repository establish the base and current
  branch. Local Git configuration has no active `core.hooksPath`; the repository's existing
  `.githooks/pre-commit` invokes Gitleaks on the staged delta. The staged and outgoing scans
  retain that configuration and the existing scanner fingerprint. Normal signing/hook rules
  govern the intended commit.
- The pinned native Node commands execute the repository package scripts and installed CLIs.
  `npm ci` was used for the lock. There are no repository pre/post test, build or E2E scripts.
  Vite builds static output and the loopback preview consumes it. Playwright's scoped evidence
  output is private; the historical UI-06 writer's exact tracked outputs were preserved and
  restored. Composer's existing discovery, asset-publish scripts and two allowlisted plugins
  were traced. PHP tests execute in isolated disposable PostgreSQL, Redis and Meilisearch
  fixtures with exact frozen source and read-only actual Git metadata, using the current lock.
- CI workflow blob `e84a71d41099e6446b176ffaeefbe2d24c39f657` matches the accepted base.
  Normal pull requests to main and pushes to main invoke the existing five CI jobs; inspected
  build steps have `push: false` and the existing integrations retain their own scope. The
  repository hook endpoint was empty, and the active ruleset was inspected. No concrete
  Daybreak consumer was found on the visible surface. External integration inventory can be
  incomplete. No Daybreak or repository protection/billing/deployment settings were changed.
  The actual final remote events and their conclusions belong to the private release receipt.

The full local gate results, structured review, candidate manifest and protected release receipt
must be reconciled before declaring any card accepted or advancing phase entry.
