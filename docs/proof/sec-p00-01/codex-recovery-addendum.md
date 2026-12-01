# SEC-P00-01 independent recovery audit

**1 December 2026 · SEC-P00-01 remains in progress**

| Input | Verified identity |
| --- | --- |
| Accepted predecessor and current target | PR #71, 1fa90ebd975eee5f32d80eeff99d099ce5862ca6, tree 49ea32efe1ae69271ad0090e8f29c43a40451c66 |
| Predecessor CI | PR 46393633226 and main 46401902833, all five jobs green, zero submitted reviews observed |
| Authority | Retained v4 Plan SHA-256 a43bc8cafdeaee317fcb37c2326a927413e61de826e3f724c462abdf3f837a13, Governance SHA-256 511de7815f8c20414216de41e81eccc30fe4e3040268295f435bd5cfa471cbda, owner recovery amendment dated 1 December 2026 |
| Claude checkpoints | 19 covered paths on entry, 28 after recovery, 33 in the refreshed handoff. Recomputed each carrier digest. Incoming set of 35 paths including both refreshed carriers has SHA-256 11269fcf3027f0e5df7849dac8cd698a9a5279fa65f3c8a8afba3067f7bc6e00. |
| Publication inventory | The accompanying [manifest](codex-recovery-addendum.json) records all incoming identities and exact reviewed publication paths with size, SHA-256 and predicted Git blob. The two new carriers are excluded from their own covered-set digest. The lifecycle receipt records final index, commit, scans and subsequent GitHub evidence. |

The repository is public. Twelve proof records contained absolute workstation paths. The publication copies remove those
locators and identify the original snapshots by checksum. All 35 incoming files were copied byte-for-byte to
the owner's external evidence directory before edits and rehashed there. The staged whitespace check found console
padding in two focused summaries. Removed trailing spaces and blank end lines from those publication copies.
The original summaries, JUnit and test outcomes are preserved. Historical test failures, prior decisions
as originally recorded, test commands and original handoff digest fields were preserved. The current proof,
progress, changelog, register and existing Phase 20E traceability evidence reflect the approved scope amendment.
The separate Manifesto, Product Technical Details, responses++ and original standalone prompt sources were
unavailable at the supplied locations. The repository Manifesto, retained authority, inherited audit, the supplied
prompts and the recovered handoff provide the applicable requirements and evidence.

## Independent review

| Perspective | Verification |
| --- | --- |
| Architecture and dependencies | Compared baseline blobs, working bytes, attributes and predicted blobs. The two application changes keep the existing action and exception contracts. The npm JSON delta is exactly one dev-only transitive entry, cross-spawn 7.0.6 → 7.1.2 via ESLint 10.15.0, with unchanged engines and subdependencies. The downloaded release tarball SHA-512 matched the locked integrity. 7.1.0 falls within the maintainer advisory's affected range. 7.1.2 also restores Windows batch-file path compatibility. [GitHub advisory](https://github.com/advisories/GHSA-ghv9-86vm-4v8m) · [Maintainer advisory](https://github.com/moxystudio/node-cross-spawn/security/advisories/GHSA-w3gc-668g-rf8f) · [Release](https://github.com/moxystudio/node-cross-spawn/releases/tag/v7.1.2) |
| Security and tenancy | Approve compares the trusted authenticated actor with persisted creator under the transaction row lock, after state validation and before approval mutation or success audit. Reused exact focused red/green and race evidence. Routes, platform context, permission key and grants, MFA, fresh step-up, policies and tenant boundaries match the accepted source. |
| Financial and operational | Confirmed B1 in SupersedePlatformFeeConfiguration, which marks the predecessor superseded and writes a successor with the same actor as creator and approver. Confirmed B2 in UpdatePlatformFeeConfigurationDraft, which locks and validates draft state, then allows the actor to change terms without a creator check. The approval request lacks a reviewed-version binding. The direct fix leaves fee calculations, ledger, snapshots, receipts and states intact. |
| Integration and authority | Phase 20E Option A (13 July 2026) adopted the four canonical keys. The v4 Plan §2.1 rule 7, §9 rules 4 and 16, §19.3/19.5 and ADR-007 govern the direct denial. ADR-017 and existing routes govern platform authorization. No signed-provider, activation, P00 or external approval scope applies to this code-only publication. |
| UX and release | No UI/route/generated contract delta. Verified the native Windows lint, type, generated contract, negative control, Vitest and build execution records and retained Linux hosted Frontend and E2E gates. The three pre-existing lint warnings remain. |

## Local admission evidence

- Rehashed 107 indexed original artifacts and all 87 indexed recovery artifacts, plus all 43 file references in the
  refreshed carrier. The original focused red/green and real PostgreSQL race evidence stayed applicable.
- PostgreSQL 16.14 evidence shows fresh test workers, four default parallel processes and preserved dev canary.
  Pest JUnit contains 3,701 cases, 3,690 passing, 11 classified skips, 53,289 assertions and zero failures or
  errors. It includes 12 maker-checker and 9 lifecycle cases. The six Node-dependent skips correspond to named
  frontend guards. Four future isolation cases and one performance case retain their recorded scope conditions.
  The pre-existing migration lock pressure and Laravel worker-recreation behavior remain operational risks.
- Pint passed for 1,954 files. Larastan level 8 passed for 1,494 files. Composer strict validation and audit passed.
  The recovered Traceability and Docs gates passed at 15 tests / 20 assertions and 96 tests / 8,755 assertions.
  The publication edits affect records only. In the Phase 20E CSV row, every field used by the code and route
  guards is byte-equivalent after CSV parsing, and the evidence cell remains populated. Proof-copy and register
  changes fall outside the source paths asserted by the Docs guards.
- Verified Node 20.20.2 archive against signed checksums and npm 10.8.2. The saved run-time inventories
  match for 5,441 tracked paths and 622 SPA inputs. Live comparison before publication edits matched 5,438
  tracked files. The three differences were later changelog, progress and register updates. Both live build trees
  independently matched all 707 published hashes, including the Vite manifest. PHP, test and script inputs
  remain unchanged and source inspection found no PHP test dependency on the changed npm lockfile.
- All 18 native frontend step exit files report 0. Vitest JUnit contains 1,474 passing tests across 155 files with
  default parallelism, zero failures or skips. The production build and generated artifacts remain covered.
- Independently reran the exact pinned npm audit at the repository high-severity threshold. It exited 0 with zero
  vulnerabilities at any severity. A preliminary lock-only invocation received a registry error and was excluded
  from acceptance. npm signature verification exited 0 with 313 verified signatures and 102 attestations.
- No heavyweight application suite or regression reproduction was repeated in this session.

## Owner decisions and remaining acceptance

| Decision | State and boundary |
| --- | --- |
| B1 | Approved 1 December 2026. Implement a draft successor, exact distinct approval and a valid effective handover while the predecessor remains effective. Implementation and independent verification pending. |
| B2 | Approved 1 December 2026. Original eligible creator alone materially edits drafts. Approval binds to the exact reviewed version, and stale review or unverifiable authorship fails closed. Implementation and independent verification pending. |
| B3 | Approved. Publish the narrow candidate in one PR if admitted. Merge stays held until B1 and B2 are implemented and independently verified on the final head with all mandatory local and hosted gates. |
| B4 | Approved. Historical integrity and exposure review must use authorized read-only access and controlled evidence before production acceptance. No dataset inspected or exposure conclusion reached. Any historical correction requires separate authority. |

The owner will transfer the continuation to Claude on the same SEC branch and PR. Review the existing supersede,
draft edit, approval and effective resolver paths together. Preserve the direct guard, authorization and financial
invariants. Prove proposal isolation, exact maker/checker approval, scheduled and immediate handover, conflicting
predecessors and retry behavior, creator-only edits, stale review refusal and fail-closed legacy attribution.
Evidence must cover PostgreSQL races and rollback, API and direct action denials, current generated contracts
and relevant UI behavior, full mandatory local gates, and a refreshed byte-exact handoff. Use the owner amendment
§§5–6 acceptance matrix for the full continuation. Rollback of this narrow patch would restore direct self-approval.
A reviewed forward correction is preferred. There is no production activation in this assignment.

## Public evidence correction

| Field | Record |
| --- | --- |
| Observed problem | Incoming proof contains private absolute workstation paths and the live ledger still describes B1–B4 as undecided. |
| Evidence | Twelve incoming files contain literal workstation path prefixes. The signed-in GitHub repository metadata reports public visibility. The dated scope amendment explicitly approves B1–B4. |
| Affected files | SEC proof and handoff copies, progress, changelog, remediation register and Phase 20E traceability row. |
| Root cause | Local handoff locators were reused in release proof. Live entries predate the owner amendment. |
| Why this is the cause | Literal prefixes survive Git blob normalization. The adjacent code and unchanged test evidence already explain why B1/B2 enforcement remains open. |
| Correct fix | Archive exact incoming bytes privately, remove workstation locators from publication copies, and reconcile the applicable live entries with the amendment. |
| Files changed | The manifest lists each affected path with the original and reviewed identities. |
| Tests added or updated | No application or test changes. Independent restricted-path, structured CSV, baseline, allowlist and secret checks cover the documentary changes. |
| Test command | Python SHA-256 and CSV comparison, Git NUL-safe status/blob checks, git diff --check, Gitleaks 8.30.1 with repository configuration. |
| Result | Original-file copy, path review and CSV checks are independently reconciled. Publication scan outcomes are recorded in the lifecycle receipt after actual execution. |
| Proof of resolution | Repository copies retain the evidence and tests with non-absolute locators. Incoming SHA-256s and digests identify the untouched originals. |
| Remaining risk | Historical evidence snapshots retain the conclusions and dates of their respective checkpoints. Use the decision table above and the latest lifecycle receipt for current state. |

## Command and event review

The local read, hashing, documentation, Git and scanner operations were scoped to the verified SEC worktree and
its evidence directory. The effective common hooks directory has samples only, core.hooksPath and commit signing
are unset, and the candidate paths assign no external filter. The repository exposes one active Actions workflow on
PRs to main and pushes to main. A feature-branch push does not match its push filter. PR creation starts ordinary
CI on the feature head against main. Workflow permissions are read-only and image push is disabled. Repository
webhooks and deployment queries returned empty. Prior observed consumers were Actions and Sentry, including at
the authenticated predecessor SHAs. App-installation listing was unavailable. No evidence of a Daybreak or
deployment trigger was found for these scoped operations. The evidence cannot certify private provider settings.
The prepublication rows below are point-in-time records. The final commit and CI lifecycle belong in the receipt.

## Acceptance at proof freeze

| Criteria | Status | Basis |
| --- | --- | --- |
| SEC-AC-01 through 04 | PASSED | Accepted predecessor, governing authority, baseline/fixed evidence and direct authorization controls verified. |
| SEC-AC-05 | PARTIAL | Direct actor spoofing, idempotency and replay covered. B1/B2 implementation and proof outstanding. |
| SEC-AC-06 through 08 | PASSED | Existing state precedence, locking, applicability and unchanged financial and API contracts verified for direct approval. |
| SEC-AC-09 | PASSED | Local test and audit evidence authenticated. Actual publication scans recorded in lifecycle receipt. |
| SEC-AC-10 | PASSED | Original and final inventory and preservation reconciled. |
| SEC-AC-11 | NOT_EXECUTED | Track commits, remote publication and current-head CI in lifecycle receipt. B3 holds merge and synchronization. |
| SRV-REC-01 through 03 | PASSED | Worktree, source, baseline and original handoff proof. |
| SRV-REC-04 | NOT_EXECUTED | Exact index and outgoing scans belong to the actual Git operation records. |
| SRV-REC-05 | PARTIAL | Owner authority resolved. B1/B2 code and exact proof pending. |
| SRV-REC-06 through 07 | PASSED | Isolated PostgreSQL, concurrency, target roles and denial evidence. |
| SRV-REC-08 | PARTIAL | Direct maker/checker and unaffected invariants verified. B1/B2 pending. |
| SRV-REC-09 | NOT_APPLICABLE | Narrow direct guard changes no external contract or provider execution. |
| SRV-REC-10 | PARTIAL | Applicable local Frontend verified. Current hosted browser evidence pending. |
| SRV-REC-11 through 13 | PASSED | Reused exact mandatory technical evidence and policy trace. Recovery and residual risks documented. |
| SRV-REC-14 | PASSED | Live records corrected and final manifest recorded. Staged evidence follows separately. |
| SRV-REC-15 through 18 | NOT_EXECUTED | Publication, CI, final merge assessment and main synchronization measured at their respective boundaries. B3 holds final merge. |
| SRV-REC-19 | NOT_APPLICABLE | Ordinary main-based branch. |
| SRV-REC-20 | PARTIAL | B4 historical review and production acceptance pending. No production change authorized or performed. |
