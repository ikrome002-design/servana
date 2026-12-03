# SEC-P00-01 B1/B2 — Claude to Codex handoff (2026-12-01/02)

**State:** B1/B2 implemented locally as one exact **unstaged, uncommitted** delta on
`security/sec-p00-01-platform-fee-maker-checker`, measured from the published narrow head
`c3f8debf3880515f934799ef372bb4924dc5f947` (tree `2147db2c…`, parent `1fa90ebd…`). PR #72 stays open
at that head with no new commit; merge is held by B3 until independent verification; B4 (read-only
historical review) is a production-acceptance obligation. Not `verified_complete`, not merged.

## Manifest

- 51 paths (44 modified, 7 added, 0 deleted; all mode `100644`,
  `eol=lf`/`text=auto`, no CRLF). Exact list with baseline blob, size, raw SHA-256 and predicted staged
  blob (`git hash-object --path`): [claude-to-codex-b1-b2-handoff.json](claude-to-codex-b1-b2-handoff.json).
- Digest (sorted bytewise; `path NUL sha256 LF`; carriers excluded):
  `a69e593d9b6b49cc752fd5f51d04e4873ecc7b59f8e91ffd21841308319fcbeb`.
- Intended carriers, excluded from the digest: this file and the JSON. Their hashes are recorded outside the
  repository in `sec-p00-01-evidence/b1b2-2026-12-01/handoff-carriers.sha256`.
- Full PR delta against `main` `1fa90ebd` after publication: 80 paths including the carriers.
- Scans: Gitleaks 8.30.1 with repository config, 100% redaction, changed-file dir scan and delta diff stdin
  scan, both exit 0, no leaks. `git diff --check` clean. Index empty; no stage/commit/push by Claude.

## What changed

Supersede → unapproved draft proposal with lineage; creator-only draft edits with `version`; approval of the
exact `expected_version` by a distinct checker; late/stale/legacy/stale-predecessor approvals fail closed;
window-bound handover (resolver selects the approved version by Africa/Nairobi date; unscheduled recovery
command); cancellation restores the predecessor window; additive migration `2026_12_01_000001`; approve
request schema; resource `version`/`predecessor_id` and viewer-aware capability flags; regenerated OpenAPI,
`api.ts` and UI-07 audit digests; SPA review-before-approve dialog, stale-review handling and
`Idempotency-Key` on every mutation; Playwright spec updated. Fee formula, rates, tiers, basis, rounding,
currency, permissions, roles and routes unchanged. Details:
[b1-b2-implementation.md](b1-b2-implementation.md); matrix: [b1-b2-test-matrix.json](b1-b2-test-matrix.json).

## Proof summary

- Red: 7 reproductions fail on unchanged `c3f8debf` (assertion failures), pass on the candidate.
- 52 B1/B2 feature tests; updated SEC (12) and API suites; race 30/30 PASS on final bytes; guard-removal
  negative controls detected.
- Local gates: Composer validate, Pint, Larastan L8 (attempt 2; attempt 1 incomplete, kept), EICAR 3/3,
  traceability 15/15, performance, UI-15 233/233, exact parallel Pest **3,739 passed / 14 classified
  skipped / 0 failed** (attempt 2; attempt 1 invalid by a recorded environment fault, kept), Composer audit;
  ESLint, vue-tsc, API contract, all frontend guards, exact Vitest **1,480/1,480**, build, npm audit.
- Not run locally: Playwright (browser revision mismatch, no download), Docker build, full-history Gitleaks —
  hosted CI.

## For Codex

1. Re-verify the baseline (`c3f8debf`, PR #72 head) and that this worktree's index is empty.
2. Recompute the manifest and digest from the JSON contract; reject any unlisted path.
3. Audit the delta; trace events before staging/pushing (workflow blob `e84a71d4` unchanged).
4. Stage exactly the 51 paths + 2 carriers, commit, push to the same branch/PR; run fresh hosted CI.
5. Merge only after B3 conditions hold; B4 remains before production acceptance.

Boundaries reported, not changed: `SupersedePreferredPersonnelFeeRule` (Phase 20A) has the same
maker-approved immediate supersede; scheduling `billing:apply-platform-fee-handovers` is an operational
decision; the owner amendment file and `responses++.txt` were not found at the checked locations (the
prompt's embedded clauses were used).
