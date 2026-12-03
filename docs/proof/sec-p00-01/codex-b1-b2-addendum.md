# SEC-P00-01 B1/B2 independent audit — 2026-12-02

**Lifecycle** `PR_OPEN_GATES_PENDING`. Canonical SEC-P00-01 status is `in_progress`. B1–B4 remain approved. B1/B2 have open code and evidence requirements. B3 holds merge. B4 remains a production-acceptance obligation.

## Checkpoint

- Published phase head `c3f8debf3880515f934799ef372bb4924dc5f947`, tree `2147db2c888403ebff87ff016cecba0cd639973e`, sole parent and live main `1fa90ebd975eee5f32d80eeff99d099ce5862ca6`, tree `49ea32efe1ae69271ad0090e8f29c43a40451c66`. PR #71 merged at 2026-11-30T10:38:24Z. The 35 covered published object IDs and 37-path Git delta match the prior checkpoint.
- The incoming handoff had an empty index, 44 modified and nine untracked paths, and tracking 0/0. Its 51 covered file hashes, raw sizes, baseline blobs and predicted index blobs matched. All 51 have LF, text=auto, eol=lf and no applicable filter. Both original carriers matched their separate hashes. Incoming covered digest `a69e593d9b6b49cc752fd5f51d04e4873ecc7b59f8e91ffd21841308319fcbeb`, all 53 including carriers `be10403cad37d476a31643f2511839b01cefc993ae5da2962749b7230188f575`. The full incoming PR delta covered 80 paths.
- PR #72 is open, non-draft and targets main. Auto-merge is off. Narrow run 46663180292 attempt 1 passed Backend, Frontend, Docker, Security and Playwright. The synthetic merge `295d5d93216114dac6107e3b412a75e0bb9b3e0d` has the reviewed narrow tree and expected parent pair. Continuation CI has no published head.
- Ruleset 17624771 requires the four strict GitHub Actions status contexts. It reported zero required approving reviews, no CODEOWNER review, no bypass actors and all three ordinary merge methods. The PR had zero submitted reviews. The classic protection endpoint returned 404. Only GitHub read operations were used.

## Code findings

B1/B2 fixes below require coordinated backend, generated contract and frontend changes and renewed affected acceptance evidence. The audited application, fixture, test and lockfile bytes are preserved for the owner-mediated continuation. The structured companion holds the 12-field defect records.

### F1 — One logical draft edit can execute more than once, and a UI retry of a fee mutation mints another key.

The PATCH route omits EnsureIdempotentRequest; updateDraft omits the header; the API suite expects a keyless edit to succeed. The other four store mutations generate a UUID for every invocation, including a retry of identical input. The shared API client has no transport retry that recovers this key. The draft action increments version and writes its audit on every successful call. An uncertain create or replacement response can also be followed by an independently accepted duplicate.

Use the existing idempotency middleware on draft edits and reuse the existing same-request key lifecycle in the client. Scope a retry to its operation, record and payload, including the reviewed version. Retire the key on completion and use a new key for a genuinely new decision. Regenerate affected contract output through its source.

Pending: assert no second version, draft or success audit on a retry, and conflict for changed payload with the same key.

### F2 — The checker can approve a replacement without seeing its predecessor’s persisted financial terms.

PlatformFeeConfigSection.vue derives the predecessor only from the currently loaded collection. The Draft filter excludes active rows, and pagination can also omit the predecessor. The fallback text supplies no terms and the confirmation remains enabled. Even when present, the summary omits the predecessor’s fee basis and exact shared split. Review and approval are allowed regardless of the lookup result. The existing light/dark test seeds the predecessor in the current list.

Use the existing detail read for the linked predecessor and render a complete comparison of persisted terms and effective windows. Gate confirmation on a successful review load, keeping the server-side lineage/version guard and stale-review behavior.

Pending: affected component and Chromium coverage for a filtered or paginated list and a failing predecessor read.

### F3 — The append-only lifecycle events omit required reasons and some lineage context.

Proposal, edit, approval and cancellation write change_reason to the mutable configuration, while their audit contexts omit it. DatabaseAuditRecorder stores only supplied context. A later edit, approval or cancellation overwrites the row reason. Activation/supersede use a trigger, while supersede omits the reviewed version. The immutable recorder adds no fallback from the subject, so prior reasons cannot be reconstructed after an overwrite.

Supply the established sanitized reason and necessary safe lineage/window context in each append-only event. Keep system boundary attribution explicit.

Pending: verify lifecycle events retain distinct reasons, actor/system attribution, reviewed version and window after later changes.

### F4 — Due bookkeeping can change the result for a captured prior business date by excluding the superseded predecessor.

applyDue marks the bounded predecessor Superseded. The resolver only admits Active and versioned Scheduled. FinalizeInvoice captures CarbonImmutable::now before invoking the resolver, so an in-flight read spanning the Nairobi boundary can still ask for the preceding date after bookkeeping commits. The archived test checks the prior instant before bookkeeping and the new instant after it. The window and approval remain on the row after housekeeping. The status-only branch is the changed eligibility condition.

Preserve captured-date lookup across housekeeping for provable approved and bounded predecessor lineage, or prove an equivalent atomic current-date contract. Avoid globally admitting legacy superseded rows with potentially overlapping windows.

Pending: deterministic same-date comparison on both sides of bookkeeping, Nairobi boundary coverage and repeated handovers.

### Separate Phase 20A finding

Source review confirmed that `SupersedePreferredPersonnelFeeRule::handle` stamps the same persisted actor as maker and checker and supersedes the prior rule. This is a high-severity financial control finding under retained Plan §2.1 rule 7 and ADR-007. The preferred-personnel fee resolver and records are distinct from Phase 20E. Track for separate remediation before applicable production readiness. No Phase 20A code or records changed.

## Test and environment evidence

- Verified backend/frontend evidence index SHA-256 `fd0de34f41a82f20c6d9c1e357432dbb171feb3d1f1482834ba7e158993b33d6` and all 113 files. JUnit and console show Pest 3,739 passed, 14 skipped and four workers. The prior console reports 971 failures after worker database recreation and checkpoint I/O stalls. Its archived JUnit is partial. The three scanner skips have a separate 3/3 real-daemon result with a passing readiness check and `--fail-on-skipped`. The CI full run keeps ClamAV available. The local evidence supports the separate scanner and full parallel results, with no claim of same-run parity. The other skips are four future cases, one timing benchmark, four UI-05, one design-token and one UI-06. Separate generator and performance checks were archived.
- PostgreSQL 16.14 race receipt reports 30/30, six scenarios five times, no violations, plus preserved failed harness attempts. Seven baseline test failures and guard-removal controls were verified from archived artifacts. Laravel lock is v12.71.0, PHP runtime evidence is 8.3.35, Playwright lock is 1.62.0, and the inherited cross-spawn lock is 7.1.2. Pint and Larastan success, 1,480 Vitest cases and zero dependency advisories were recorded. The 15/15 traceability and 105/105 docs logs match their separate archive hashes. The source archive supports the reported populated migration and DB canary outcomes, while independent raw upgrade/rollback, canary and signed Windows runtime provenance remain incomplete in the indexed receipts reviewed here.
- Browser archive index SHA-256 `8b297c918e741b9628987d7ecd49f8c19fa66e967769e9bb99b5f3fb9effb5de` and all 11 listed files matched. The seven supplied spec/config/snapshot digests match the worktree. The 707-file build manifest matches the archived backend/frontend build manifest. The pinned Chromium 1234 install exited 0. JUnit records 265 passes across all five selected specs, including both Phase 20E review/axe cases. The raw P03 says `candidate-parity-diffs=1 (51 covered paths)`, while the narrative claims byte identity. The archive does not identify the differing path. Resolve that discrepancy with the exact path and before/after digest or provide a fully bound replacement browser receipt on corrected inputs. The five-spec run establishes affected browser coverage. The complete hosted Linux E2E job remains required on the final head.
- The shipped approval-pair and status CHECKs require approval attribution for active and scheduled rows. The new CHECK rejects same-actor approval for versioned rows. Legacy active rows keep resolving. Legacy scheduled rows remain preserved and quarantined from activation. The published narrow code could explicitly promote a due scheduled row through approval, so the new fail-closed disposition changes that legacy API capability. Document the rollout and review historical rows through B4 before applicable production activation. No history rewritten.
- The production resolver is called from invoice finalization with a server-captured instant. Existing invoices retain their fee snapshots. No fee arithmetic, ledger, dispute, payout, provider, integration, grants, package lock, route topology or workflow files changed in the incoming continuation. The permission matrix delta is one audit event cell; 12 generated UI-07 files change only the source digest. OpenAPI generation records 309 paths / 360 operations.

## Acceptance matrix

- **SEC-AC-01** — Verified local and live PR #71/main and #72 narrow anchor, retained Phase 20E and approved B1–B4.
- **SEC-AC-02** — Seven baseline failures and corresponding corrected-candidate tests verified. The original idempotency header report has separate route/client evidence. Four remaining findings require new proof.
- **SEC-AC-03** — Verified row-locked persisted creator, state precedence, distinct actor and exact-version guard before approval mutation.
- **SEC-AC-04** — Verified retained routes/policy and existing PostgreSQL denial cases. User identity is the users row; separate people are a production requirement.
- **SEC-AC-05** — Open: exact persisted predecessor review and same-operation retry protections, F1–F2.
- **SEC-AC-06** — Open: retained candidate evidence shows races and rollback; captured-date resolution across bookkeeping needs F4.
- **SEC-AC-07** — Open: fee and invoice/ledger calculation surfaces unchanged; append-only evidence needs F3.
- **SEC-AC-08** — Open: additive migration and generated artifacts inspected; the corrected retry/review contract needs regeneration and final proof.
- **SEC-AC-09** — Open: changed proof will need applicable local gates. A browser source-identity discrepancy, scanner same-run difference and incomplete raw database/runtime evidence remain detailed below.
- **SEC-AC-10** — Verified historical 35/37 checkpoint, 51 covered plus two incoming carriers, modes and blobs, and 80 full incoming paths. Final staged verification pending.
- **SEC-AC-11** — Open: PR #72 remains open, non-draft and auto-merge off on the narrow head. No continuation commit, CI, merge, or main sync.

## Audit snapshot

The audit snapshot adds two proof files and reconciles four existing status records. It has 55 paths relative to the narrow head and 82 against accepted main. Its 51-file covered digest, excluding the two original and two new proof carriers, is `2d473b6ea0babeb81517bab9d0ff51b8e3479aabf0996574085e383879010b44`. These are unstaged bytes. The exact snapshot scan receipt is held with local evidence.

## Operational boundary

No stage, commit, push, PR change, workflow dispatch, deployment, recovery command, merge or main synchronization was performed. The owner P00 checkout still matched its recorded HEAD, empty index and NUL-status hash. No Wallet paths were accessed or modified. Authorized future mutating events still require their own Daybreak trace, including external-consumer visibility and the immutable workflow inputs. Reviewed forward repair is the preferred path. A rollback of the additive migration would discard lineage and is suitable only for isolated verification. B4 real historical review and any dispositions require separately authorized access and remain pending before production.
