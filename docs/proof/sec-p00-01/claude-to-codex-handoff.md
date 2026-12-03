# SEC-P00-01 — Claude → Codex handoff (unstaged)

| Field | Value |
|---|---|
| Worktree | `sec-p00-01` |
| Branch | `security/sec-p00-01-platform-fee-maker-checker` (local only; no remote ref) |
| HEAD / tree | `1fa90ebd975eee5f32d80eeff99d099ce5862ca6` / `49ea32efe1ae69271ad0090e8f29c43a40451c66` (unchanged; = live `main`, PR #71 merge) |
| Expected PR base | `main` |
| Index | empty (0 staged paths) |
| Covered paths | 19 (12 added, 7 modified; no deletion, rename or mode change) |
| Covered-set digest | `07157409a77b6a6a4d4276488e29022440cbb358bebdbc1406a7cf44e97d9894` |
| Digest rule | `SHA256(concat(path + NUL + lowercase_sha256 + LF))` over the covered paths in UTF-8 bytewise path order |
| Carriers (excluded, intended added paths) | `docs/proof/sec-p00-01/claude-to-codex-handoff.json` (the manifest: per-path size, SHA-256, baseline blob/mode/SHA-256, predicted blob) and this file |
| Register status | `SEC-P00-01` = `in_progress` (not `local_complete`: two exact CI commands are not green locally, see below); `REM-DEP-004` receipt → `verified_complete` |

## What changed

- **Fix** — `app/Domain/Billing/Actions/ApprovePlatformFeeConfiguration.php`: inside the existing transaction,
  after `lockForUpdate()` and the state-machine check and before any mutation or audit, the action refuses when the
  persisted `created_by` equals the authenticated actor → `PlatformFeeException::makerIsChecker()` (new, in
  `app/Domain/Billing/Exceptions/PlatformFeeException.php`): `403 maker_is_checker`.
- **Tests** — new `tests/Feature/Billing/PlatformFeeConfigurationMakerCheckerTest.php` (12 tests; 7 fail on the
  old source). `tests/Feature/Billing/PlatformFeeConfigurationApiTest.php`: the lifecycle test approves as a
  distinct checker.
- **Diagnostic** — `scripts/sec-p00-01-approval-race.php` (real PostgreSQL multi-process race; refuses any database
  except `secp0001_race` and the production environment).
- **Records** — register item `SEC-P00-01`, PROGRESS and CHANGELOG entries, `SRV-PLATFORM-FEE-001` traceability
  row (suite + local evidence; status unchanged), proof `docs/proof/sec-p00-01.md` and `docs/proof/sec-p00-01/`.
- **Separate, narrow** — REM-DEP-004 stale-record receipt (PROGRESS status sentence, CHANGELOG heading and receipt
  line, register `completion_commit`/`blocks`/`reviewer`/`status`). Immutable REM-DEP-004 proof files untouched.

## Local gate state (detail in the proof §5 and `test-matrix.json`)

Passing: Pint; Larastan L8 (exact command, attempt 3; two earlier environmental worker timeouts kept); red/green;
race 12 → 0; ClamAV EICAR; traceability; performance; UI-15 set; `composer audit`; every Frontend CI step except
parallel Vitest; `npm audit` 0; gitleaks clean on the changed paths and diff.

**Not green locally:** `php artisan test --parallel`. Best run: 3,683 passed / 11 skipped / 7 failed. All
failures are PostgreSQL `out of shared memory` (lock table) in tests unrelated to the change, and they pass in
isolation. Run 1's empty worker database is unexplained and wasn't reproduced. `npm run test` failed three runs
on timeouts only; the serial run passed 1,474/1,474. Hosted CI on the published head decides these two gates. Do
not treat the local runs as green.

## Owner decisions recorded, not implemented

1. Supersede creates an effective successor with `created_by = approved_by = actor` (single-person path to new
   terms). Options: draft successor needing distinct approval; amend the rule; risk acceptance.
2. A second administrator can edit another's draft and then approve it (no `updated_by` column).
3. A sole administrator cannot approve: a second, distinct authorized platform administrator is needed. No bypass.
4. Historical same-actor approvals were not audited; any audit or repair needs separate authority.

## For Codex

Re-verify independently: path set, sizes, SHA-256, baseline blobs and digest (the JSON manifest), HEAD/base, empty
index, owner P00 checkout (`git status --porcelain=v1 -z` sha256
`178c0b9e047f8458a4b359f806eb8eae462ac5586924345c204b75829026b619`, HEAD `b3e7537`). Then stage exactly these 21
paths (19 covered + 2 carriers), commit, push, open one PR to `main`, run the required hosted checks and merge only
through the protected path. Rollback is a reviewed revert PR. Reverting reintroduces creator self-approval.
