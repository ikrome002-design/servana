# SEC-P00-01 final local verification

3 December 2026. Base `1fa90ebd975eee5f32d80eeff99d099ce5862ca6` (PR #71).
The B3 release gate includes five successful hosted jobs on the published continuation
and ordinary protected merge verification. Run `46663180292` covers the earlier
PR #72 checkpoint.

## Authority and review

Retained Plan §§2.1, 9, 13.10, 19.3, 19.5, 51–52 and 75–76, ADR-007 and owner
decisions B1–B4 govern this continuation. The [independent B1/B2 audit](codex-b1-b2-addendum.md)
records the original findings. The following verification is structured Codex self-review.

| ID | Verification |
| --- | --- |
| SEC-AC-01 | The single canonical worktree, retained Plan blob, accepted #71 baseline and published narrow #72 head matched the recorded Git identities. |
| SEC-AC-02 | Retained the exact narrow and B1/B2 red/green evidence. The original narrow test and race established the creator-approval failure. The B1/B2 evidence establishes proposal, edit ownership, version and handover regressions. |
| SEC-AC-03 | The approval action checks the trusted user against the persisted creator under the scope and row locks before mutation or success audit. The versioned DB constraint independently forbids self-approval. |
| SEC-AC-04 | Existing platform access, permission, active-user, MFA and step-up safeguards precede mutation. Maker, forbidden context and spoofed-actor controls are covered by the existing MakerChecker and SuccessorWorkflow suites. |
| SEC-AC-05 | The five named mutations require a key. The database action and replay record commit together. Pending SPA intents retain the original key and payload across uncertain retries. Review reads exact persisted successor and predecessor details independently of the list, binds the approved version and requires renewed review on conflict. |
| SEC-AC-06 | PostgreSQL race and rollback evidence covers competing requests, approval, edit, cancellation and handover. The resolver holds the captured Nairobi business date stable through housekeeping. |
| SEC-AC-07 | The recorded reasons, terms, effective windows and versions remain distinct in append-only lifecycle events. The evidence includes fixed-only behavior, captured invoice snapshots and ledger protections. |
| SEC-AC-08 | One additive lineage and version migration, five scoped idempotency contracts, generated API changes and the checker review UI implement B1/B2 and F1–F4. Role grants and fee calculations retain their existing contract. |
| SEC-AC-09 | See the component, backend, service and storage results below. |
| SEC-AC-10 | Authenticated 67 incoming paths by raw SHA-256, size, index and predicted blob. The two test-only storage edits produce a 69-path pre-proof manifest with digest `54ff823984b68b6bd78598341ec3d08ac3e70f685a0f0e15cc0771d44f41af32`. |
| SEC-AC-11 | Pending final-head hosted CI, protected merge and accepted-tree verification. |

## Vitest recovery

The old full default Windows run timed out in three cases and the old Linux run timed
out in 17. Different failure sets and measured resource contention justified the
owner-approved scheduling change. The failures in cold content loads and mounted pages
were retained. The existing UI-01 test-only import relocation keeps its same 13 cases,
mock payloads and render assertions.

The locked Linux runtime used Node 20.20.2, npm 10.8.2 and Vitest 4.1.12. It verified
5,483 source files and 321 installed lock records. This was the sole full run after the
scheduling change:

```text
VITEST_MAX_WORKERS=1 npm run test -- --reporter=default --reporter=junit --reporter=json --outputFile.junit=/result/full.junit.xml --outputFile.json=/result/full.json
```

The configured suite ran in 452.24 seconds. **155 files and 1,483 cases passed**, native
exit 0, with zero skipped, failed or errored cases. Source isolation, the forks pool,
5,000 ms test deadline, 10,000 ms hook deadline, zero retries and test-level concurrency
retained their configured behavior. File IDs, per-file counts and all old named failures
were reconciled. Existing Vue and jsdom diagnostics remained visible in the closed test
network. Vitest reported zero unhandled errors. The green result verifies the approved
local schedule. The normal hosted workflow still uses its default scheduling.

| Raw artifact | SHA-256 |
| --- | --- |
| Console | `2d6c44a6d1534b2350b197506f9c48efaae0ff521e18ce572b0656dfc9882d48` |
| JUnit | `cc20d4b485604e01fb5871e5c417741751dc54c6a345cfb08728500f9947673c` |
| JSON | `86056bbd18b8f857c7ddc49c5130695e10799591b2367ebdefdf2ed3f402e2bfc` |

## Backend, browser and integration evidence

- Archived four-worker PostgreSQL Pest completed 3,741 passes, 14 classified skips,
  53,792 assertions and exit 0. The skips cover four future-resource cases, one opt-in
  benchmark, six Node generator cases and three scanner cases. Separate Node contract
  runs and a genuine ClamAV daemon run cover the generator and scanner cases. ClamAV
  passed three cases and seven assertions with exit 0.
- The matched fee evidence includes 84 targeted PostgreSQL tests, 40 controlled race
  cases and the populated migration upgrade, rollback and forward witness with 105
  configurations, five invoices and five items. The 1,499-file Larastan level 8 run,
  Pint, build, ESLint, types, contracts, budget and dependency audits passed on their
  relevant inputs. The two statement test fixtures do not enter the product,
  static-analysis or frontend build input graphs.
- The affected Chromium selection passed all 265 cases, including both themes and
  axe in the fee review. The Vitest-only import change and PHP test fixture edits do
  not enter that browser build or its test graph. The historical loopback preview and
  the CI-layout backend SPA build retain separate evidence.
- The final traceability and UI source guards passed 37 cases and 781 assertions
  with exit 0 against the current traceability CSV and active guides.
- The full backend used the private local disk. The storage boundary and signed
  download checks cover the application contract. A real S3 service witness is a
  separate deployment requirement. See the fixture record below for safe hosted execution.

## Statement test isolation

| Defect field | Evidence |
| --- | --- |
| Observed problem | Synthetic statement generation resolved a remote object-storage endpoint in the ordinary test configuration. |
| Evidence | The historical isolated run showed four missing-region failures. A new no-egress probe bootstrapped Pest and Laravel and constructed a signed request in memory. The SDK selected the AWS endpoint family after bootstrap cleared the endpoint. Native exit 0, probe log SHA-256 `6931a7e4267d28682f4582298423ec8c1d7721b385aff9a7069ba28575810f0b`. |
| Affected files and symbols | `EarningsStatementTest.php`, `Phase20HEarningsApiTest.php`, and their calls to the real `GenerateEarningsStatement` and `GeneratedFileWriter`. |
| Root cause | These test fixtures omitted the repository's per-test temporary adapter for the configured file disk. |
| Causal explanation | The file-domain disk resolves to S3 under the hosted fixture and an empty endpoint lets the SDK resolve its provider default when the writer calls `put`. |
| Correct fix | Scope the temporary filesystem adapter to the statement fixtures using the established Laravel test pattern. Preserve the configured disk name and the real write and authorization code. |
| Files changed | The two statement test files. |
| Tests updated | The generation test checks that the object exists on the temporary disk. Existing immutable statement, same-item retry, signed link and own-scope denial cases retain their assertions. |
| Test command | `php vendor/bin/pest` on the two changed suites plus `FileDownloadAuthorizationTest` and `FileStorageBoundaryTest`, with `--fail-on-skipped`, on the checked PostgreSQL fixture. |
| Result | 22 passed, 64 assertions, exit 0. Targeted Pint passed both files. PostgreSQL 16.14 rejected absent and wrong credentials and retained the pre/post canary. |
| Proof of resolution | Physical object, idempotency, immutable statement, own-scope denial and signed-link checks passed with the S3 configuration name and temporary adapter. JUnit SHA-256 `1ef714170963dd106632f732c0b65711626cba25ac77a9e28dab80af7f5deeed`. |
| Remaining risk | Real S3 operations, private bucket policy and production signing need their owning deployment evidence. |

## Release integrity

The latest visible workflow is CI blob `e84a71d41099e6446b176ffaeefbe2d24c39f657`,
triggered on pull requests to main and main pushes. The checked Git and workflow
paths show no concrete Daybreak trigger. Installed-app visibility is bounded
and the owner's operation-level trace applies only to this recovery. B4 retains
the separate controlled historical approval review before production acceptance.
Preserve lineage on any shared-environment repair. Use reviewed forward repair for
an invariant regression.
