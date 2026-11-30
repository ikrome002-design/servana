# REM-DEP-004 independent release audit

This is the pre-publication checkpoint for the owner-authorized Composer and npm remediation. The accepted branch is `main` at `b3e753736598f8e0c8cede4c9d3b28411c11217f` (tree `9ac5b9c1fb8eaa13182d3bb4bddc4ac01aa505c4`). The worktree was at the same commit with an empty index. GitHub authenticated as the owner account and reported the base of the ordinary PR as `main`, with no existing REM-DEP-004 branch or PR. [Accepted predecessor PR](https://github.com/ikrome002-design/servana/pull/70) · [Predecessor main CI](https://github.com/ikrome002-design/servana/actions/runs/38776788949)

## Source and handoff

Git status, file sizes and raw SHA-256, tracked baseline mode/blob/hash, and regular-file containment matched all 24 v2 paths. The independently recomputed v2 digest covers 22 paths and equals `bff7839fb1c33d72f60332e2386aa1839c1b833723b899be80061d8dad472948`. The v1 manifest reproduces `42172c21628012d6bd5829ca0aeb58ac6ba4e16a53d6aefb17b867a913a5311a` over ten paths. The v2 Markdown introduction printed the PHP regression file hash in the v1 digest field. The preserved v1 JSON and the v2 JSON's previous-handoff reference both carry the correct digest. Both original handoffs are preserved as received.

The final inventory covers all 24 incoming paths, including the two Claude carriers, with digest `d1771e5d70831ceaf4026476fe7bca9bae3920fc70e2866c739aef0ac84af543`. The two Codex addenda are listed as self-exclusions, giving a 26-path publication allowlist. Raw evidence identities and exact path hashes are in the [machine-readable addendum](codex-release-addendum.json).

## Independent technical findings

| Perspective | Finding |
|---|---|
| Architecture and dependency integrity | Composer changes precisely the eight affected packages, on Laravel 12 and Symfony 7.4, within the existing constraints. Its content hash and both plugin pins are stable. npm changed 11 additions, 29 removals and 49 versions, with no metadata-only package entries. Scope is five override edits, with compatible Node 20.20.2 engine requirements and no added install hook. Registry sources and SHA-512 integrity fields checked. |
| Tenancy, authorization and security | The candidate changes no app, bootstrap, route, model, policy, migration, permission or API paths. The 20 new Pest cases guard package floors, forwarded-origin behavior, HEAD/GET auth parity and MIME parameter validation, with positive controls. Existing UI-15 authorization and security cases passed. |
| Financial and operational correctness | No calculation, status machine, config, workflow or migration change. SEC-P00-01 remains its own assignment. |
| Integration and authority | The lock changes introduce no Wallet, Approval, provider or deployment operation. Both ecosystem audits pass. The known monitoring integration's normal GitHub events are covered in the command ledger. |
| UX and release | Vite, Vitest and related tooling preserve the SPA and legal/content paths. The only npm production dependency version change is follow-redirects, which is reached by Axios' Node adapter. The browser build evidence excludes that adapter. The Vite production build and the PHP tests using its copied artifacts passed. Hosted browser and infrastructure jobs remain necessary. |

The dev-only minimatch/glob overrides exceed certain upstream declared ranges. The supplied consumer probes, pinned lint and typechecks, full Vitest and build passed. The pre-existing Redocly remote-header matcher compatibility issue is outside the exercised repository path. Keep the documented override removal conditions. Mailer interoperability and cold-start contention remain recorded residual risks.

## Local proof

- Direct strict Composer validation and locked audit exited 0. Direct lock-only npm audit at the CI high threshold exited 0 with zero findings across every severity. The exact installed-tree audit logs on the pinned toolchains also exited 0.
- Recovered raw frontend summary, Vitest reports and build logs. The final run passed 1,474 tests in 155 files. PublicPages passed 79 cases and apiClient passed 12. The two prior final-candidate diagnostic timeouts were in FrontOfficeExperiencePages and PreferredFeeRulesSection. Both files passed in the full run, with the config and timeout unchanged. Earlier failing and invalidated runs remain in the handoff.
- Recounted final PHP JUnit case elements independently. Pest passed 3,121 cases with 11 classified skips, zero failures and 50,339 assertions. The shell and advisory group passed 35 cases, including all 20 new cases. UI-15 passed 233. The 11 skips are six Node-absent checks covered by the Node generators and controls, four explicit future-resource placeholders, and one opt-in benchmark.
- Matched both lockfiles, the npm manifest, the new test, Vite config and workflow to the retained Node candidate bytes. The SPA manifest and index matched the PHP scratch artifacts byte for byte. Recovered Pint 1,952 files, serial Larastan level 8, ClamAV 3 cases and final Docs/Traceability 111 cases. The original parallel Larastan attempt has a failed exit recorded. The serial run of the same analysis inputs exited 0.
- The phase PHP container was attached to the dedicated PostgreSQL 16 service namespace. These stopped containers were inspected and read without starting services. The isolation and LUAT-D03 canary result are preserved in the handoff. Wallet retains the scoped `NO_UNEXPECTED_CHANGE_OBSERVED` disposition.

## Publication and event trace

The repository's single enabled Actions workflow runs on pull requests to `main` and pushes to `main`. It builds images with publishing disabled. The repository hook list was empty. The app manifest scripts and Composer plugins did not acquire an agent or deployment entry point. Historical check suites show Actions and Sentry. Sentry source traces push to commit tracking and PR/check events to Sentry-specific processors. The visible accepted and prior PR heads had no Sentry check runs or reviews. App-private configuration visibility was limited and the trace covers the observed consumers. [Sentry webhook implementation](https://github.com/getsentry/sentry/blob/master/src/sentry/integrations/github/webhook.py)

Ruleset 17624771 requires strict, up-to-date Backend, Frontend, Docker and Security checks, zero approving reviews, and has no bypass actor. The phase additionally requires hosted Playwright. This record captures the pre-publication state. Exact staged/outgoing checks and subsequent hosted, merge and synchronization observations are reported at their actual Git boundaries.

## Acceptance

| Criterion | State | Evidence |
|---|---|---|
| DEP-AC-01 | VERIFIED | Linked worktree, empty entry index, live main, and accepted PR 70 merge/tree verified. Prior Wallet result reused. |
| DEP-AC-02 | VERIFIED | Both accepted baseline blobs and before matrices verified. Composer 16 advisories across 8 packages. npm 19 affected packages, including 2 high and 17 moderate. |
| DEP-AC-03 | VERIFIED | Eight compatible Composer updates. npm changed only scoped overrides in the manifest and the reviewed lock paths. |
| DEP-AC-04 | VERIFIED | Live strict Composer validation, locked Composer audit and npm high-threshold audit exited zero. Installed exact-CI audit logs also exited zero. Publication scans run at staging and commit boundaries. |
| DEP-AC-05 | VERIFIED_LOCAL | Raw final Vitest and Pest logs, JUnit, generated guards and build match the handoff inputs. Hosted E2E, Docker and CI history scan are tracked separately. |
| DEP-AC-06 | VERIFIED | Exact delta and generated guards preserve application, authority, content, and platform contracts. |
| DEP-AC-07 | VERIFIED_LOCAL | Read-only inspection of attached command ledger, isolated services, before/after isolation evidence and publication event chain. |
| DEP-AC-08 | VERIFIED | Immutable v1 and v2 with a separately hashed independent closeout inventory and rollback evidence. |
| SRV-REC-01 | VERIFIED | Role of retained v4 Plan, guardrails, owner-selected REM scope and addendum confirmed. |
| SRV-REC-02 | VERIFIED | REM-DEP-004 only. Every candidate path belongs to scope. |
| SRV-REC-03 | VERIFIED | Accepted predecessor PR 70 merged as the current main. No stack requested or justified. |
| SRV-REC-04 | VERIFIED | Exact branch, base/tree, common Git directory, raw paths and status authenticated. |
| SRV-REC-05 | VERIFIED | No API, schema/migration, permission, content, or generated-contract changes. Existing guards passed. |
| SRV-REC-06 | VERIFIED | PostgreSQL 16.14 in dedicated phase environment. Clean lock-derived installs and isolation/canary evidence. |
| SRV-REC-07 | VERIFIED | HEAD/GET denial and success plus trusted-host controls in the new test. Existing UI-15 authorization group passed. |
| SRV-REC-08 | VERIFIED | No money or state-machine mutation in the path delta. Exact full Pest evidence includes retained application invariants. |
| SRV-REC-09 | VERIFIED | No partner, signing, provider client, or approval changes in the source delta. Existing contracts remain in the full suite. |
| SRV-REC-10 | VERIFIED_LOCAL | Frontend gates and generated controls verified. Exact-head Linux Playwright remains a release gate. |
| SRV-REC-11 | VERIFIED_LOCAL | Pint, Larastan level 8, Pest, ClamAV and both audit logs verified. Staged and outgoing ranges are scanned at their Git boundaries. |
| SRV-REC-12 | VERIFIED_LOCAL | Only read-only operations and evidence authoring at audit snapshot. Event ledger below supports ordinary publication. |
| SRV-REC-13 | VERIFIED | Inherited advisory records include the bug-fix protocol. Historical gate failures are preserved. Digest-label discrepancy corrected in this addendum. |
| SRV-REC-14 | VERIFIED_LOCAL | Phase records and candidate hashes verified. Staged/commit checks follow after this snapshot. |
| SRV-REC-15 | PENDING_AT_SNAPSHOT | No remote feature branch or PR at audit entry. Ordinary main-based publication. |
| SRV-REC-16 | PENDING_AT_SNAPSHOT | Four binding Actions checks and Playwright require current-head success. |
| SRV-REC-17 | PENDING_AT_SNAPSHOT | Active ruleset has zero approving reviews, zero bypass actors and strict up-to-date status checks. PR final eligibility checked after CI. |
| SRV-REC-18 | PENDING_AT_SNAPSHOT | Ordinary merge and fast-forward synchronized main depend on required hosted results. |
| SRV-REC-19 | NOT_APPLICABLE | Ordinary main-based phase. No deferred or authorized stack. |
| SRV-REC-20 | VERIFIED | No activation or changes to Wallet, Approval, legal, feature gating or financial controls. SEC-P00-01 stays separately scoped. |

Rollback is a reviewed revert of the accepted patch. That restores the known vulnerable locks and requires a separately reviewed release decision.
