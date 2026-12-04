# ADR-026 — Adoption of the November 2026 Backend/Frontend Change Set (P00)

- **Status:** Owner-approved planning adoption, effective on verified protected P00 merge.
- **Date:** 4 December 2026. First proposed 29 November 2026.

- **Required by:** `Servana_Backend_Software_Development_Plan.md` (November plan) chapter L (phase
  `P00 Adoption`), A.6 (order of authority), N.1–N.4; `Servana_Frontend_Software_Development_Plan.md`
  chapters A, B, G, H, L. Proof: [`docs/proof/p00-adoption.md`](../../proof/p00-adoption.md).
- **Related:** ADR-001 (framework pin), ADR-002 (tenancy), ADR-003 (idempotency), ADR-0007
  (maker/checker, period locks), ADR-008 (audit chain), ADR-012 (Wallet boundary), ADR-013 (Refer &
  Earn authority), ADR-014, ADR-015, ADR-016 … ADR-025 (UI programme). None is superseded by this ADR.

## Context

Two owner-supplied plans dated 14 November 2026 and amended in place on 15 and 16 November 2026
(owner directive OD16) define a new change set for Servana: fourteen change groups (`00`…`14`), eight
OD16 rows (`OD.1`…`OD.8`), backend work packages `SRV-BE-01`…`SRV-BE-26`, frontend work packages
`SRV-FE-01`…`SRV-FE-22`, future tests `T-BE-*`/`T-FE-*`, and a decision register `DEC-01`…`DEC-34`.
Chapter L sequences the backend work into phases `P00`…`P10i`; `P00 Adoption` has no work ID and
delivers documents, ADRs and properly approved permission-matrix amendments.

The repository already implements the legacy v4 roadmap (Plan §§79–80; Phase 24 merged as PR #49)
and the corrective UI programme UI-00 … UI-17 (UI-17 code merged as PR #68), followed by
COR-UI08-UI12-VIS-001 (PR #69) and LOCAL-UAT-001 (PR #70, squash `b3e7537`). The November plans
specify *future* work against that implemented baseline; they were produced without executing any
test, build or Git command (their `NOT_EXECUTED_IN_THIS_ASSIGNMENT` label describes their own
authorship, not the repository).

## Problem proven

1. **No adoption record exists.** No ADR, proof file, PROGRESS entry or CHANGELOG entry names the
   November plans (`git grep -l "Servana_Backend_Software_Development_Plan" -- docs` returned nothing
   on `b3e7537`). Both plans are untracked files in the repository root.
2. **The active workflow guides contradict the November roadmap without saying which wins.**
   `CLAUDE.md` §1 states "Magic Link only, for all users", §5 states Phase 25 is "the only remaining
   backend phase", and §2 has no entry for the November plans. Without a scoped hierarchy an agent
   could either ignore the November change set or treat its proposals as already approved.
3. **The historical Windows workspace needed reconciliation.** The relocation retained one
   canonical Git checkout and protected the owner files in a private recovery archive. Workflow
   guides use the checkout identity reported by Git. The earlier machine-local paths are history.

4. **The proposed permission keys cannot be added as planned-only metadata.**
   `PermissionMatrixCatalogueCompletenessTest` ("never invents a non-canonical planned key") and
   `PermissionMatrixPlanMetadataParityTest` bind every YAML key to the v4 Plan §19.2/§19.3 catalogue.
   A November key in `docs/auth/permission-matrix.yaml` therefore requires a coordinated, approved
   v4-Plan §19 + matrix change; it is not a documentation-only edit.

## Decision

1. **Scope-specific authority (Q4).** For the November change set, apply the explicit approved
   November changes, including the Q1 replacement authority and OD16, then the pinned paired
   Backend and Frontend plans below. The retained v4 Plan, Project Scope, approved ADRs, and
   role-specific UI authority govern existing behavior outside those approved changes, including
   security, money, tenancy, data protection, and partner boundaries. Repository governance
   governs approval, implementation and release. Reports 00–07 and `SRV-P00-T01` are historical.

   Q1 adopts the exact private replacement `Servana_changes.txt` recorded below. The earlier source
   cited under prefix `a883ba41…` remains missing. The owner separately affirms row 00.3 and OD16.
   Row 00.3 requires configuration-driven Approval and Wallet integration (BE-06/BE-18,
   T-BE-061/T-BE-180, P04/P10c, DEC-07/DEC-10). The paired plans retain the original historical
   wording. [The reconciliation](../../proof/p00-adoption/source-authority-and-decisions.md)
   records the discrepancy and the new authority.

2. **Proposals are not approvals.** A November design labelled `PROPOSED`, `PROPOSED_DESIGN`,
   `RESOLVED_FOR_PLANNING`, `DECISION_REQUIRED`, `OPEN`, `UNRESOLVED_BUSINESS_DECISION`,
   `EXTERNAL_CAPABILITY_DEPENDENCY` or `NOT_ACTIVATABLE` authorises no code. Each owning package
   starts with the repository's own approval step (November plan L.2 governance paragraph;
   `CLAUDE.md` §9). `RESOLVED_FOR_PLANNING` is planning-only wherever the register names owner
   sign-off, a matrix amendment or external evidence.
3. **Retained invariants until their owning phase is approved.** Magic-link activation/login and the
   existing MFA/step-up stay as built until an approved P04 (`AUTH_LOGIN_MODE=magic_link` is today's
   behaviour); no password; branch scoping for HR, Finance and Audit stays until an approved P05
   (`MERCHANT_WIDE_ADMIN_ROLES` off); one role per membership; KES/`Africa/Nairobi` defaults; the text
   receipt renderer; every money, receipt-after-validation, idempotency, period-lock, maker-checker,
   audit-chain, tenancy, ULID-binding, rate-limit and masking rule of the v4 Plan, ADR-002/003/0007/008
   and `CLAUDE.md` §6. No permission key is added, activated, widened or removed by P00.
4. **Roadmap and sequencing.** The November backend roadmap is chapter L of the Backend plan:
   `P00 → P01 (BE-01) → {P02 (BE-02), P03 (BE-07, BE-08)} → P04 (BE-03…06) → P05 (BE-09…11) →
   P06 (BE-12) → P07 (BE-13, BE-14)`; `P08 (BE-16)` after P03; `P09 (BE-15)` after P05 and P08;
   `P10a`…`P10i` per L and N.4 with the Wallet/Approval gates below. Where C.3's package order differs
   from L (C.3 places BE-01/02 before BE-07/08 and BE-20 before BE-18/19, and puts BE-12…16 strictly
   in sequence; L lets P02/P03 and P08/P05 branches run after their own predecessors), **L governs phase
   entry** and C.3 is read as a package-level recommendation. Each of the seven reconciliation items
   R1–R7 in the P00 proof carries an explicit dependency disposition (only the edges in the L table
   and the work cards) or names the one owner decision that holds only the affected work; no ordering
   beyond those edges is introduced. Frontend packages follow their own
   chapter L and start only when their backend dependency exposes the contract (FE plan L.4); P00
   authorises no frontend execution.
5. **Legacy roadmap position is preserved, not converted.** Legacy Phase 25 (deployment), 20D-W,
   21R-B and 21N (behind External Gate W, Plan §80.2), UI-17 production acceptance
   (`blocked_external`, owner decisions D1–D8), COR-UI08-UI12-VIS-001 visual acceptance and
   LOCAL-UAT-001 owner UAT remain exactly as recorded. They are not November phases, are not mapped onto
   `P01`…`P10i`, and are not closed by P00. Legacy Gate W and the November Wallet sandbox gates are
   separate gates.
6. **Ownership boundaries (record only; nothing enabled).**
   - Servana owns operations, merchant billing truth, activity facts, gateway-preference *policy
     records* (OD16) and its consumer side of each contract.
   - Wallet by Citrus owns money movement, provider credentials, execution, settlement evidence and
     reconciliation (ADR-012; Wallet plan chapter H is the canonical cross-product contract).
   - Citrus Refer & Earn owns referral, reward and payout truth (ADR-013).
   - Approval for Citrus owns workforce *grant* decisions for the Super Administrator; it does not own
     a Servana session, a gateway policy or any financial permission.
   - **FLOW A** (merchant owes Citrus Labs Limited: subscriptions, platform fees, accrued service
     charges) and **FLOW B** (customer owes the merchant) each have a gateway chosen independently by
     the Servana Super Administrator from Wallet-published eligible entries; Wallet validates, may
     block an unsafe route, executes, and never edits the choice. Staff choose payment *methods*, never
     providers. A merchant's sales-settlement frequency is a *request*, confirmed only by the provider.
   - **FLOW C** (genuine Citrus-funded payables) exists only under a separately approved programme
     (DEC-30, DEC-33, Wallet MVP-08 incl. `WLT-BE-08.9`); the Wallet Owner selects payout rail and
     funding account. No programme exists; FLOW C is `NOT_ACTIVATABLE`.
   - No payment-provider SDK, callback, credential or customer-funds custody enters Servana;
     `NoDirectProviderIntegrationTest` stays in force; merchant-client `mpesa_offline` terminology is
     unaffected.
7. **Product controls versus development governance.** Product maker-checker (e.g. `refund.create` ↔
   `refund.approve`, `customer_payment.record` ↔ `.validate`) and DEC-32 (second Super Administrator
   confirmation for gateway policies) are runtime product controls. The solo-founder development
   governance — owner amendment `Servana_Solo_Founder_Governance_Stacked_PR_and_Codex_Closeout.md`
   Parts I–II (SHA-256 `511de781…cbda`, read in full; owner-held), OD.8, DEC-34: founder phase
   authorisation + Codex's documented automated audit as internal review, never a human GitHub
   approval; no discretionary human reviewer; real binding rules at their protected boundary; stacked
   PRs only under an authenticated external Actions restriction; no Daybreak-triggering command —
   changes only internal review and phase sequencing. Its own §6.2 states it does not waive in-product
   maker-checker. It cannot authorise financial changes, remove product maker-checker, open an
   external gate, change branch protection or approve deployment.
8. **Flags stay in their safe state.** `AUTH_LOGIN_MODE` (`magic_link`), `MERCHANT_WIDE_ADMIN_ROLES`
   (off), document template version flag (current text renderer), regional-settings flag (off),
   per-branch online payment (off), service-charge rules (inactive), `PRODUCT_GATEWAY_POLICIES` (off),
   `CITRUS_PAYABLES` (off). Future containment is required in the owning implementation; P00 changes no configuration.
9. **Permission-matrix adoption.** The thirteen proposed keys of D.2 and D.6 are recorded in the P00
   decision record (`docs/proof/p00-adoption/source-authority-and-decisions.md` §4) with their
   proposed holders, scope, step-up and separation. They are **not** added to
   `docs/auth/permission-matrix.yaml`. The adopted DEC-04 records the proposals for planning. The
   guard requires a coordinated, independently authorized Plan §19 and matrix amendment for activation. Each key lands in its owning package (P04 BE-05;
   P07 BE-13; P10a BE-17; P10c BE-18; P10d BE-21; P10e BE-23; P10b/P10f BE-20/22; P10h BE-25;
   P10i BE-26) after written approval. `guide.use` is not a permission key.

### Adopted sources (exact bytes)

| File (repository root) | Bytes | SHA-256 |
|---|---:|---|
| `Servana_Backend_Software_Development_Plan.md` | 196138 | `de548d29f0d2775c3c9abb0c25aceea8e8e19be95f93b853070560e0ae027882` |
| `Servana_Frontend_Software_Development_Plan.md` | 123221 | `5f77391728a7ff121a0843a0e2aeaf86232dee7f5c422e776376cf6df6ae9bdd` |

The owner approved the archive-held replacement `Servana_changes.txt` for Q1
(138,889 bytes, SHA-256 `51a4c62d4aa8ccaa2f325a92d1dcb3f36f6465dabbd199d430c5553a4b90ee50`).
The 1,828 CRLF-terminated lines include two global notes. The original was reported as 1,839 lines
with four global notes. This decision does not reconstruct the earlier revision. OD16 is adopted
as embodied in the two pinned plans with its separate archival provenance recorded in the proof.

Both plan digests equal the owner-supplied snapshot register. They are pinned by
`tests/Feature/Docs/NovemberAdoptionContractTest.php`; an amendment to either plan is a reviewed change
that updates this table in the same PR. The plans are adopted in place; no copy exists under `docs/`.

## Scope

Authority, sequencing, ownership boundaries, retained invariants, decision handling and permission
handling for the November change set; correction of the active project-root line in the workflow
guides; the P00 proof and evidence set.

## Non-goals

Any runtime change: no route, controller, policy, migration, schema, permission grant, flag, job,
configuration, dependency, UI, asset, legal text or CI workflow change. No start of P01, BE-01, any
`SRV-FE-*` package, legacy Phase 25, 20D-W, 21R-B or 21N. No staging, commit, push or PR (owned by
the Codex closeout). No deletion or restoration of owner working-tree files.

## Security implications

None at runtime: effective grants, authentication and session behaviour are byte-for-byte unchanged
(`docs/auth/permission-matrix.yaml` SHA-256 `36495dfc…e432` before and after). The ADR prevents a
security regression by recording that `PROPOSED` keys, login changes (DEC-01/02), merchant-wide
scope (DEC-08/09), Approval-gated Super Administrator access (DEC-07, fail closed) and gateway policies
(DEC-29/31/32) require approval in their owning phase.

**SEC-P00-01 and SEC-P00-02** were released as separate financial security packages.
[PR #72 proof](../../proof/sec-p00-01/codex-f1-f4-final.md) covers the platform fee lifecycle.
[PR #73 proof](../../proof/sec-p00-02.md) covers retained preferred-personnel independent review,
effective-date handover and idempotency. Their protected merges are in the P00 base. DEC-32
governs future P10h separation. Its eligible distinct people, fresh step-up, current Approval
answer and signed Wallet sandbox acknowledgement remain later gates. The two historical financial
data reviews remain separate production requirements.

## Accessibility implications

None in P00. Future frontend packages keep ADR-021 (light default), ADR-024 (fixed footer), 44 px
targets, keyboard/zoom/axe gates (FE plan K, L.1.1).

## Responsive implications

None in P00. The future device-availability registry (FE-14, DEC-17) must remain CSS-media-query only
(`CLAUDE.md` §6.1, ADR-016/017); no user-agent or client-hint branching (SRV-BE-16).

## Operational implications

The canonical checkout is identified with `git rev-parse --show-toplevel` and `git worktree list`.
Read-only archive custody and source hashes are recorded in the proof. P00's rollback is a reviewed
revert of the documentation PR. No database state is changed by the adoption.

## Consequences

- Q1, Q4, row 00.3 and all 34 adoption-level rulings have written authority in the closeout
  instruction §§8.1–8.2. The original decision states and future owning gates remain visible in
  the [decision register](../../proof/p00-adoption/source-authority-and-decisions.md).
- P01 BE-01 requires protected P00 acceptance. FE-01, FE-03 and FE-08 have distinct entry evidence.
- The two separate security packages remain in the new baseline. B4 and the preferred-personnel
  production history and snapshot review remain controlled production obligations. External
  Wallet, Approval, merchant/provider, legal and rollout acceptance stays with its owning phase.

## Rejected alternatives

- **Adding the proposed keys as `planned` rows now** — the catalogue guard requires a coordinated
  Plan amendment. DEC-04 records planning proposals; owning packages carry the amendments.
- **Copying the plans into `docs/plans/`** — keep one canonical copy of each adopted plan.
- **Publishing future packages as implemented traceability** — P00 records the architecture
  in the existing CSV. The dependency matrix records each future work package and gate.

- **Replacing `CLAUDE.md` §2 with the November order** — would silently demote the v4 Plan for
  retained behaviour.

## Future implementation owner phase

P01 (`SRV-BE-01`) is the first candidate runtime package; it needs separate owner authorisation after
P00 is accepted and merged. Each later package owns its own approvals per the P00 decision record.

## Required tests

`tests/Feature/Docs/NovemberAdoptionContractTest.php` (ADR present with required sections; adopted
plan digests match; no proposed key and no `guide.use` in the matrix; workflow guides name both
plans and ADR-026, and decision and dependency rows). Also run: `UiSourceContractTest`,
`PermissionMatrixPlanMetadataParityTest`, `PermissionMatrixCatalogueCompletenessTest`,
`Phase23TraceabilityTest`, `NoDirectProviderIntegrationTest`. Future tests `T-BE-010`… and `T-FE-*`
are specifications for their owning packages, not P00 acceptance tests.

## Traceability links

November plan B (rows `00.1`…`14.13`, `OD.1`…`OD.8`), L, N.1–N.4; FE plan B, G, H, L;
`docs/proof/p00-adoption.md`; `docs/proof/p00-adoption/requirement-dependency-matrix.csv`;
`docs/proof/p00-adoption/source-authority-and-decisions.md`.

## Superseded or related ADRs

Supersedes none. Related: ADR-012 and ADR-013 (ownership restated, unchanged); ADR-016/017 (hosts are
never authorization); ADR-019 (magic-link host binding, retained until an approved P04).
