# SEC-P00-01 dependency remediation — `cross-spawn` (GHSA-ghv9-86vm-4v8m / CVE-2026-137199)

**1 December 2026 · owner-authorized narrow expansion of SEC-P00-01 (same worktree and branch; no REM-DEP-005, no new branch)**

**Outcome.** This is a lockfile-only correction. Exactly one package entry in `package-lock.json` changed:
`node_modules/cross-spawn` 7.0.6 → **7.1.2**, which is 3 changed lines. `package.json`, the toolchain and every other
package are unchanged. No override, resolution, suppression or force was used. Afterwards, `npm audit --audit-level=high`
exits 0 with 0 findings at every severity.

## 1. Advisory, verified independently

| Item | Verified value | Source |
|---|---|---|
| Identifier | GHSA-ghv9-86vm-4v8m, CVE-2026-137199 | GitHub global advisory API (`gh api advisories/GHSA-ghv9-86vm-4v8m`) |
| Severity | critical (CVSS v4 9.2); CWE-78 | same |
| Summary | "cross-spawn: Command injection on Windows when spawning batch files" | same |
| Published / withdrawn | 2026-12-01T02:58:48Z / not withdrawn | same |
| Affected (npm `cross-spawn`) | `>= 7.0.0, < 7.1.0` (first patched 7.1.0); `< 6.0.7` (first patched 6.0.7) | same |
| Upstream | maintainer advisory, PRs #191/#192, release v7.1.0 | references in the record |

The full JSON record is in the external evidence: `D03-ghsa-ghv9-86vm-4v8m.json` (`66fc9545…`).

**Further advisories found while verifying.** These change which release is correct:

- **GHSA-w3gc-668g-rf8f (high).** The maintainers' repository advisory, published 2026-11-28T23:12Z, affects `>= 7.0.0, < 7.1.1`. 7.1.0's escaping applied only when cross-spawn recognised a batch file, so a command containing quotes or spaces could still inject. It is fixed in **7.1.1**. It is not yet in GitHub's reviewed global database (global lookup returns 404), so `npm audit` cannot flag 7.1.0 yet. Evidence: `D04-ghsa-w3gc-668g-rf8f-repo-advisory.json` (`cbbe8d3d…`).
- **GHSA-m6qr-m48x-3xhh (medium).** Argument injection via backslashes, fixed in 7.1.0 per its release notes.
- **7.1.2.** Fixes a 7.1.0 regression: batch files found in `PATH` lost `%~dp0`, which broke tools such as Gradle.

## 2. Dependency paths, installed versions and constraints

| Item | Before | After |
|---|---|---|
| Lock entry `node_modules/cross-spawn` | 7.0.6, `sha512-uV2QOWP2…` | 7.1.2, `sha512-8BPK2r+s…`. This equals the registry's `dist.integrity` for 7.1.2. |
| Dependency path (`npm ls cross-spawn --all`) | `eslint@10.15.0` → `cross-spawn@7.0.6` | `eslint@10.15.0` → `cross-spawn@7.1.2` |
| Other dependents / nested copies | none | none |
| Scope | `dev: true`, lint tool only, not in the SPA build graph | unchanged |
| Declaring range | eslint 10.15.0: `"cross-spawn": "^7.0.6"` | satisfied by 7.1.2 |
| Engines | 7.0.6: `node >= 8` | 7.1.2: `node >= 8`. Repository pin: Node `>=20.0.0 <21` / npm `>=10`, using 20.20.2 / 10.8.2. |
| Transitive dependencies | `which ^2.0.1`, `path-key ^3.1.0`, `shebang-command ^2.0.0` | identical. No new package enters the tree. |

Patched 7.x releases are 7.1.0 (2026-11-28T18:48Z), 7.1.1 (23:09Z) and 7.1.2 (2026-11-29T03:57Z). 8.0.0 is a
major release requiring Node ≥ 22.13 and ES-module-only, so it is outside eslint's range and the repository's
Node pin.

## 3. Solver behaviour and choice of version

- With the pinned toolchain (Node 20.20.2, npm 10.8.2, phase container) on a scratch copy of `package.json` and
  `package-lock.json`, `npm update cross-spawn --package-lock-only --ignore-scripts --no-audit --no-fund` exited 0. It
  changed only the `cross-spawn` entry, to the highest version satisfying `^7.0.6`, which is 7.1.2. No other entry,
  lockfile version or package metadata changed. See `D01-package-lock.diff` (`4e702d88…`).
- **7.1.0 was rejected.** It is the advisory's first patched version, but it remains vulnerable to GHSA-w3gc-668g-rf8f
  (high) and carries a known regression. Pinning it would also need a direct `package.json` dependency or an
  `overrides` entry. That would not be lockfile-only, and it would force resolution, which this authorization excludes.
- **7.1.2** is the smallest change that npm's normal solver produces. It fixes all three known 7.x advisories and keeps
  identical dependencies and engines.

## 4. Manifesto (CLAUDE.md §4)

| Field | Content |
|---|---|
| Observed problem | `npm audit --audit-level=high` exited 1 with 1 critical (recovery R07), failing the CLAUDE.md §7 precommit gate and the required CI Frontend step `Dependency audit (npm)` (ci.yml line 400). |
| Evidence | §1–§2; `R07-npm-audit.json` (`44ea5874…`); lockfile `7e4038b3…` was unchanged since PR #71 and audited at 0 on 2026-11-30, before the advisory was published. |
| Affected files | `package-lock.json` only. |
| Root cause | The upstream disclosure of a Windows command-injection flaw in `cross-spawn` < 7.1.0, reached through eslint's dev dependency. No repository code calls `cross-spawn`. |
| Why it is the cause | `npm audit` names only `cross-spawn` 7.0.6 through this one advisory. After the version moves, the finding disappears and nothing else changes. |
| Correct fix | The lockfile-only solver update to 7.1.2 (§3). |
| Files changed | `package-lock.json`: SHA-256 `7e4038b3…` → `b7b6ffc093a09110af214e299a4d32f0873b18c6860fee186f89bbb79a521320`. 3 lines changed. |
| Tests added/updated | None. The dependency is a lint-time tool. Every Frontend gate was re-run on a clean install from the new lock (§5). |
| Test command | `npm ci`; `npm audit --audit-level=high`; `npm audit signatures`; the full CI Frontend sequence (§5). |
| Result | `npm audit --package-lock-only` (container) and `npm audit` (native install): 0 findings at every severity, exit 0. `npm audit signatures`: 313 packages with verified registry signatures and 102 with verified attestations. `npm ls`: `eslint@10.15.0` → `cross-spawn@7.1.2`. |
| Proof | `D02-npm-audit-lockonly-after.log`, `W02-npm-audit.{log,json}`, `W20-npm-audit.log` (exit 0). Lint ran green with the new `cross-spawn` (same 3 pre-existing warnings as on 2026-11-30, 0 errors). |
| Remaining risk | GHSA-w3gc-668g-rf8f is fixed by this change even though audit tooling cannot see it yet. Future advisories in the dev chain are ordinary dependency hygiene. No residual risk from this change. |

## 5. Verification after the correction

Every step of the CI Frontend job ran in order on native Windows: Node 20.20.2 (official zip, SHA-256 matched
`SHASUMS256.txt`, whose signature verified with `gpgv` against the Node.js release keyring) and npm 10.8.2, on a clean
`npm ci` from the new lock. The candidate was a repository-faithful local clone at `1fa90eb` plus the 31 changed
paths; all 5,441 tracked files were byte-equal to the worktree. Every step exited 0: lint, typecheck,
api:contract:check, screen inventory, account hosts, design tokens, content:check, assets:check, UI-05 negative
controls, UI-06 check, nav:check, nav negative controls, UI-17 edge security, **`npm run test` (155/155 files,
1,474/1,474 tests)**, build, UI-17 budget, UI-17 negative controls (18/18), and `npm audit --audit-level=high`.
Details: [`local-gate-recovery.md`](local-gate-recovery.md) §8.

**Effect on the SPA and the backend:** none. The new production build's 707 files are byte-identical to the
2026-11-30 Linux build that the backend suite consumed (the per-file SHA-256 lists match, listing digest `297bbdd1…`;
`.vite/manifest.json` is `7b5bb79f…`). No PHP test reads `package-lock.json`. The backend gates (R01, R03, R04, R08,
R09) therefore remain valid on unchanged inputs.
