# SEC-P00-01 continuation verification

Status at 2 December 2026 is `PR_OPEN_GATES_PENDING`. The published #72 head is
`c3f8debf3880515f934799ef372bb4924dc5f947`, tree
`2147db2c888403ebff87ff016cecba0cd639973e`. The base is
`1fa90ebd975eee5f32d80eeff99d099ce5862ca6`. The working-tree corrections are unstaged.

The archive and transfer verified the 55-path continuation against the original audited source.
The covered digest was `2d473b6ea0babeb81517bab9d0ff51b8e3479aabf0996574085e383879010b44`.
GitHub Actions run `46663180292` covered the published narrow head. The changes below are Codex
implementation plus structured self-review. The historical independent audit remains in the
[B1/B2 addendum](codex-b1-b2-addendum.md).

## F1 — Retry and atomic persistence

| Field | Result |
| --- | --- |
| Observed problem | Draft edits accepted requests without a key, and the SPA could allocate a new key on an uncertain retry. A later authorization refusal could also clear an unresolved intent. |
| Evidence | The source audit identified the unguarded PATCH route and fresh-key allocation in the store. |
| Affected files | `routes/api.php`, `EnsureIdempotentRequest.php`, `platformFeeConfigStore.ts`, and the OpenAPI generator. |
| Root cause | The draft edit bypassed the shared replay middleware. The SPA treated each submission as a new operation. The server's existing standard mode persisted its response after the business transaction. Authorization can reject a retry before replay sees its key. |
| Why causal | A successful action or version increment could outlive a lost response. A subsequent key could therefore apply another mutation. |
| Correction | All five routes opt into shared replay middleware with one database transaction for the mutation, audit and replay result. The SPA binds a pending key to one method, resource and payload, and requires reconciliation when it cannot recover the intent. |
| Files changed | The routes, middleware, generator, controller documentation and configuration store. |
| Tests updated | API edit key and replay assertions, request-body conflict, response-persistence rollback and store tests for lost responses, duplicate clicks, authorization refusals during retry and new operations. |
| Test command | `npm run test -- resources/spa/src/stores/platformFeeConfigStore.spec.ts resources/spa/src/pages/platform/billing/PlatformFeeConfigSection.spec.ts`. |
| Result | Both frontend files passed on the isolated retry, 20 cases combined before the scoped `ws` lock update. The first run timed out during worker startup. The PostgreSQL API selection passed within the 74-case backend run. |
| Resolution proof | The store test observes one retry with the original key and payload, deduplicates concurrent submission and allocates a different key for a later operation. The new step-up test failed against the previous store when it cleared the retry state. It passed with the corrected store and verifies that the original key survives the refusal. |
| Remaining risk | Full release gates remain open. The PostgreSQL rollback and same-key concurrency results appear below. |

## F2 — Complete review of persisted terms

| Field | Result |
| --- | --- |
| Observed problem | The review derived the predecessor from the collection, which could omit it because of a filter or pagination. |
| Evidence | The original review could render a generic predecessor label and still offer confirmation. |
| Affected files | `PlatformFeeConfigSection.vue`, `platformFee.ts`, and the configuration store. |
| Root cause | The dialog used the selected list row and a second list lookup as its review inputs. |
| Why causal | A partial collection cannot establish the proposed and previous terms for the reviewed version. |
| Correction | Load both records from their authorized detail endpoints, verify scope and terms, and bind confirmation to the returned version. Invalidate late replies and require explicit reason and review. |
| Files changed | The configuration component, term formatter and related component and Playwright tests. |
| Tests updated | Off-list predecessor, complete basis and split, missing predecessor, stale review and light/dark browser scenarios. |
| Test command | The focused Vitest command above and the phase 20E Playwright replacement-review selection. |
| Result | The component and store suites passed. The browser cases timed out during page setup and navigation before approval assertions. |
| Resolution proof | The component compares the retrieved predecessor's terms even when it is absent from the list and keeps approval unavailable when the read fails. |
| Remaining risk | Browser, keyboard, responsive, axe and full affected E2E acceptance remain open. |

The first full Vitest run caught an unsupported responsive utility in the review panel. The
correction uses the existing `md` breakpoint and preserves the single-column layout below it.
The original run passed 1,481 of 1,482 tests. The UI-16 source guard identified the one failure by
file and utility. The review component passed targeted lint after the correction. Full release
verification uses the corrected source.

On the corrected source and updated lock, full lint passed with three existing `v-html`
warnings and typecheck passed. The full Vitest rerun passed 1,480 tests and reported two
existing cash-up render cases exceeding their 5,000 ms limits. The focused rerun passed all
42 tests across the cash-up, source guard, platform-fee store and review component suites with
the unchanged timeouts. The next full run included the new authorization-retry regression and
passed 1,482 of 1,483 tests. The branch cash-up test again exceeded 5,000 ms. Full Vitest release
acceptance remains open.

## F3 — Immutable lifecycle evidence

| Field | Result |
| --- | --- |
| Observed problem | Later actions overwrote the mutable reason, and the successful event context did not retain every reason and version. |
| Evidence | The original actions recorded abbreviated context and the database audit recorder persisted exactly the context it received. |
| Affected files | The five configuration actions, handover service and billing audit helper. |
| Root cause | Audit context omitted reason, terms and lineage data that could only be read reliably at mutation time. |
| Why causal | Joining an old event to the mutable row cannot reconstruct the original reason or the window as reviewed. |
| Correction | Capture bounded and masked reasons, terms, versions and windows inside the action transaction. Link bookkeeping to the stored approval event and distinguish the effective date from execution. |
| Files changed | Configuration action and handover PHP files, plus `PlatformFeeConfigurationAudit.php`. |
| Tests updated | Exact replay audit count, retained edit reason after approval, captured approval reference and effective-versus-executed boundary. |
| Test command | `php artisan test --do-not-cache-result` on the API, MakerChecker and SuccessorWorkflow files under `tests/Feature/Billing`. |
| Result | 74 tests and 537 assertions passed in PHP 8.3.35 and PostgreSQL 16.14. The first run used an incomplete fixture and produced warnings and one failure. The corrected import and disposable testing environment file resolved them. |
| Resolution proof | The PostgreSQL test verified that a later approval leaves the earlier masked edit reason intact. The delayed handover test linked both bookkeeping events to the approval event. |
| Remaining risk | Broader audit-chain and full release verification remain open. B4 requires separately authorized historical data review before production acceptance. |

## F4 — Resolve the captured Nairobi date across bookkeeping

| Field | Result |
| --- | --- |
| Observed problem | An invoice finalization holding the prior day's instant could lose its eligible configuration when handover changed the predecessor's status. |
| Evidence | The resolver used active/scheduled status eligibility while the bookkeeping transition set the predecessor to superseded. |
| Affected files | `ResolveEffectivePlatformFeeConfiguration.php`, the handover service and the existing invoice finalization caller. |
| Root cause | The predicate discarded completed historical predecessors regardless of their bounded effective window and approved lineage. |
| Why causal | The same captured Nairobi date must select the same terms after the bookkeeping transaction changes status. |
| Correction | Admit a bounded historical row only through actual matching completed successor lineage and distinct versioned approval. Refuse ambiguous matches. |
| Files changed | The resolver, successor workflow tests and the state-machine documentation. |
| Tests updated | Reuse one pre-boundary instant before and after handover, and reject an unlinked historical row. |
| Test command | The targeted Pest selection above uses the isolated PostgreSQL database. |
| Result | Both captured-date and missing-lineage cases passed within the 74-test selection. The PostgreSQL invoice-finalization race result appears below. |
| Resolution proof | The same pre-boundary instant resolved to the predecessor before and after bookkeeping. An unlinked historical row was refused. |
| Remaining risk | Invoice caller concurrency, migration upgrade and rollback, corrupted-lineage cases and full runtime gates remain required. |

## API contract verification

The migrated PostgreSQL 16.14 candidate generated the OpenAPI document with 309 paths and 360
operations. Only the five platform-fee mutation operations changed. Each now declares the required
`Idempotency-Key` header. The pinned TypeScript generator produced the corresponding client types.
The canonical API and UI-07 navigation contract checks passed. Navigation still has 160 pages
across eight accounts.

The additional contract checks passed for design tokens, role content, landing assets, the
24 UI-07 negative controls and the UI-17 edge security policy.

| Field | Result |
| --- | --- |
| Observed problem | The API contract check failed when run from the canonical Windows project path. |
| Evidence | The check split the installed generator path at the ampersand and did not execute the generator. |
| Affected files | `scripts/check-api-contract.mjs`. |
| Root cause | The script used the Windows shell to invoke an npm command shim. |
| Why causal | The shell interpreted the ampersand in the expanded shim path as command syntax. |
| Correction | Resolve the locally installed generator and pass its path and arguments directly to the pinned Node executable. |
| Files changed | `scripts/check-api-contract.mjs`. |
| Tests updated | The existing parity command runs on the canonical path containing the ampersand. |
| Test command | `node scripts/check-api-contract.mjs`. |
| Result | Exit 0 with 309 paths and 360 unique operations. |
| Resolution proof | The command regenerated the types and confirmed byte-current normalized output from the canonical path. |
| Remaining risk | Live-route parity remains part of the PHP release gates. |

## Dependency audit verification

| Field | Result |
| --- | --- |
| Observed problem | The final npm audit reported one high-severity advisory for the locked `ws` dependency. |
| Evidence | GitHub advisory GHSA-37g9-w4hg-h9qr identifies 8.23.0 as the first patched 8.x version. |
| Affected files | `package-lock.json`. |
| Root cause | The lock resolved `ws` 8.21.1 through `jsdom`'s `^8.18.0` range. |
| Why causal | The resolved version fell within the advisory's affected range. |
| Correction | Lock `ws` to 8.23.0 with its npm registry integrity value. |
| Files changed | The `ws` version, tarball and integrity fields in `package-lock.json`. |
| Tests updated | The existing audit and locked installation were rerun with the corrected lock. |
| Test command | `npm ci`, `npm audit --audit-level=high` and `composer audit --no-interaction`. |
| Result | npm installed 314 packages and audited 315 packages with zero findings. The explicit npm and Composer audits also passed. |
| Resolution proof | The installed package reports 8.23.0. The dependency declaration and other lock entries match their prior values. |
| Remaining risk | Final frontend runtime tests and hosted admission remain open. |

## Publication and readiness

Only the canonical project folder is registered as a worktree. The original package, owner
assets, deletions and preserved proof have a private byte-verified recovery archive. The main
branch and its tracking ref both point to the accepted #71 merge.

Hosted mutations remain `DAYBREAK_TRIGGER_UNVERIFIED`. Read-only GitHub access identified
Actions and Sentry but could not show the full installation and event-consumer inventory.
The separate Phase 20A package and P00 adoption require accepted predecessor evidence.
P01 remains `P01_ENTRY_NOT_VERIFIED`.

## PostgreSQL race verification

The final `php scripts/sec-p00-01-approval-race.php` run passed 40 cases across eight scenarios,
five rounds each, on synthetic PostgreSQL 16.14. Independent PHP workers reached observed database
locks. The receipt records zero violations. The earlier six-scenario run passed 30 cases. Its
coverage overlaps the final run.

- **Same-key edit.** Each round observed one blocked edit and one `409 request_in_progress`.
  The successful edit stored version 2 and one audit, and the later repeat replayed version 2.
- **Invoice and handover.** The coordinator alternated which worker it released first after the
  invoice captured its pre-boundary instant. Every invoice retained the predecessor configuration,
  250 basis points, KES 12,500 minor units and one finalization audit. The handover recorded the
  predecessor as superseded and the successor as active.

## Focused PHP integration verification

The API, maker/checker, successor workflow and invoice finalization suites passed 84 tests and
579 assertions on PHP 8.3.35 and PostgreSQL 16.14. The selection includes the original 74 tests.
The replay-storage fault injection returned the expected server error and left the configuration,
audit and replay tables unchanged. The same key then committed the configuration and audit once
and returned the original stored response on replay. The run used a disposable database and
synthetic records. Full parallel Pest and release admission remain open.

## Populated migration verification

The isolated PostgreSQL 16.14 witness cloned the synthetic race database and rolled back the
additive migration to establish the legacy schema. It applied the migration, rolled it back and
applied it again. The serialized values of 105 configurations, five invoices and five invoice
items matched the baseline in every run. The first and repeated upgrades left all three new
lineage fields null on every existing configuration. No owner database or production records
were accessed. B4 historical exposure review remains a production gate.
