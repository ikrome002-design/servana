# Proof — P00 November roadmap adoption

The owner approved scoped adoption of the paired November plans on 4 December 2026. ADR-026
takes effect with the verified protected P00 merge. BE-01, the next backend package, is assessed
for entry only. This package contains planning records and documentary guards.

## Source and predecessor

The original P00 branch was based on PR #70 merge `b3e753736598f8e0c8cede4c9d3b28411c11217f`
(tree `9ac5b9c1fb8eaa13182d3bb4bddc4ac01aa505c4`). The branch had zero unique commits, so it
was fast-forwarded to clean accepted main after PR #73. The single registered F: checkout
retains its private, ACL-protected recovery archive. The captured records report 13,866 matched
transfer pairs, 13,838 owner files, 21 P00 files, three tracked deletion markers, 918 local
runtime/configuration files, 3,764,403,030 bytes, and 28,648 dependency files inventoried in place.
The earlier Windows location and old secondary registrations are historical.

| Predecessor | Accepted commit | Evidence |
|---|---|---|
| LOCAL-UAT-001 | `b3e753736598f8e0c8cede4c9d3b28411c11217f` | [PR #70](https://github.com/ikrome002-design/servana/pull/70) |
| REM-DEP-004 | `1fa90ebd975eee5f32d80eeff99d099ce5862ca6` | [PR #71](https://github.com/ikrome002-design/servana/pull/71) |
| SEC-P00-01 | `439185af54c6299d2630b48019bc36da224d4222` | [PR #72](https://github.com/ikrome002-design/servana/pull/72), [final PR run](https://github.com/ikrome002-design/servana/actions/runs/47152437448), [main run](https://github.com/ikrome002-design/servana/actions/runs/47165696073) |
| SEC-P00-02 and P00 base | `50dcd72064d6a389a5ad113193d465d32ae7485b` | [PR #73](https://github.com/ikrome002-design/servana/pull/73), [final PR run](https://github.com/ikrome002-design/servana/actions/runs/47284271771), [main run](https://github.com/ikrome002-design/servana/actions/runs/47290620358) |

The P00 base tree is `9109dca3e37e989d17c1b0d70d37c93c1d287c16`. The capture manifest hashes
to `35aaacb77e947d88552e71881d95ca28d2c08cf85beee7fa6d5a9135743e0ac0`. All 21 package files
match their byte pins. The historical carrier lists 14 covered files, nine since changed.
Seven later records account for the rest of the raw capture. Historical manifest-order aggregate
`1cf4ea979878a23c101f204c587762ff2bde2a154d7cd497403d1d94d079f766` and current aggregate
`071b98d824bee363b485b3ce8e9021c58459830c49a96a62b0335baff02f2c91` are distinct. The
[phase entry](p00-adoption/phase-entry.json) records both serialization orders.

The four files present at both historical and live baselines were compared against the original
base before adopting their relevant delta. The guides retain the actual Laravel 12.74.0 lock and
Git-discovered root. Progress and changelog keep the accepted security evidence alongside P00.
Exact paired plans are published with the reconciled documents and guards. Raw owner materials,
old carriers, workspace data, runtime configuration, and unrelated deletions are kept in the
private archive. The accepted baseline has 134 shipped migrations, 309 OpenAPI paths and 361
operations, 169 permissions (134 active, 35 planned) and 160 authenticated pages across eight
accounts. The P00 [source hashes](p00-adoption/phase-entry.json) identify the retained inputs.

## Scope authority and work map

[ADR-026](../architecture/adr/0026-november-2026-change-set-adoption.md) and the
[ADR index](../architecture/adr/README.md) record the scoped hierarchy. Q1 establishes the approved
replacement while preserving the exact missing-source discrepancy. Q4 retains v4, Scope, prior
ADRs and role-specific UI authority for existing behavior. Row 00.3 and the 34 owner planning
decisions are recorded in the [source and decision register](p00-adoption/source-authority-and-decisions.md).
[The dependency matrix](p00-adoption/requirement-dependency-matrix.csv) accounts for 80 change
rows, 26 backend and 22 companion frontend work IDs and their future tests. The canonical
[requirement register](../traceability/servana-requirements.csv) links the adoption as architecture.

### November roadmap

| Phase | Work IDs | Depends on | Est. | Rollback |
|---|---|---|---|---|
| P00 Adoption | — (documents, ADRs, matrix amendments) | owner decisions | 1–2 | revert PR |
| P01 Public shell | BE-01 | P00 | 0.5–1 | revert |
| P02 Landing | BE-02 | P01 | 1–2 | revert + regenerate |
| P03 Navigation/onboarding | BE-07, BE-08 | P01 | 2–4 | revert |
| P04 Authentication | BE-03, BE-04, BE-05, BE-06 | P03 | 9–15 | `AUTH_LOGIN_MODE=magic_link` |
| P05 Scope and roles | BE-09, BE-10, BE-11 | P04 | 10–16 | flag `MERCHANT_WIDE_ADMIN_ROLES` |
| P06 Documents | BE-12 | P05 (views), DEC-06 | 5–8 | template version flag |
| P07 Regional | BE-13, BE-14 | P06 | 10–16 | additive; flag on settings |
| P08 Mobile | BE-16 | P03 | 0.5–1 | — |
| P09 Guide | BE-15 | P05, P08 | 2–3 | remove nav entry |
| P10a Branch mode | BE-17 | P05 | 3–4 | flag per branch |
| P10b Charges | BE-20 | P10a, DEC-19/20 | 5–8 | rules inactive |
| P10c Payments | BE-18, BE-19 | Wallet MVP-05/06 sandbox | 8–12 | flag per branch |
| P10d Refunds | BE-21 | P10c, Wallet MVP-07 | 4–6 | hide action |
| P10e Settlement view | BE-23 | Wallet settlement events | 3–5 | hide section |
| P10f Pricing | BE-22 | P10a, DEC-22 | 3–5 | single price fallback |
| P10g Reports | BE-24 | P10c–e | 3–5 | — |
| P10h Gateway preferences (OD16) | BE-25; amendments to BE-18, BE-19 | P10c, Wallet `WLT-BE-05.7`, `05.8` in sandbox, policy-signing key issued | 6–9 | flag `PRODUCT_GATEWAY_POLICIES` off: Servana stops sending gateway fields; Wallet's legacy technical default applies to new payments; stored versions kept |
| P10i Citrus payables (OD16, gated) | BE-26; amendments to BE-23, BE-24 | P10e, DEC-30, DEC-33, Wallet MVP-08 incl. `08.9` | 8–12 (only when a programme exists) | flag `CITRUS_PAYABLES` off: no new occurrence; in-flight items resolve in Wallet |

### Ordering and discrepancy disposition

| Item | Historical discrepancy | Adopted disposition |
|---|---|---|
| R1 | Backend C.3 places BE-01/02 before BE-07/08. | L governs entry. P02 and P03 both follow P01. |
| R2 (ORD-01) | C.3 puts BE-20 before BE-18/19. L places P10b behind P10a and decisions, and P10c behind Wallet MVP-05/06 sandbox. P10c rollback relies on a per-branch flag. | Owner §8.4 confirms the L entry table. P10c sandbox depends on Wallet MVP-05/06 and the BE-18 card's registered commercial-policy reference. No P10b sequencing edge is added. Activation and rollback must prove the BE-17 per-branch containment from F.10/F.11.1. The accountable gate is P10c, outside P00 and P01. |
| R3 | C.3 puts BE-13/14 before BE-15/16. | P08 follows P03; P09 follows P05 and P08 as defined in L. |
| R4 | B assigns some rows to multiple phases or generic P10. | Apply each work card and retain the named owning phases. Row 00.3 is explicitly P04/P10c; multi-phase rows close after all their parts. |
| R5 | D.5 flags additional pairs beyond the short N.1 DEC-09 list. | DEC-09 preserves incompatible-pair safeguards. BE-10 owns compatibility evidence; BE-09/11 retain their own entry criteria. |
| R6 | DEC-23 points to Wallet §10.5/§10.12 while B14.9 cites DEC-23. | Dated provider-confirmed settlement is a read model. P10e requires actual Wallet settlement events for activation. |
| R7 | The previous traceability phase vocabulary omitted November phases. | The existing traceability test now recognizes P00. Its ADR row records architecture only. Future packages remain in the dependency matrix. |

## Ownership, containment and production gates

- **Gate W and Wallet.** Retained Gate W (v4 Plan §80.2) still governs legacy Wallet-dependent
  launch work independently of November gates. Wallet H is canonical for money movement,
  provider credentials, execution, settlement truth and reconciliation. Servana retains billing
  truth and controls independent eligible gateway policies for flows A and B. Servana sends a
  registered `SRV-PAY-<ULID>`, write idempotency and correlation IDs, `external_reference`,
  `merchant_account_ref`, `economic_purpose`, `expected_amount_minor`, `currency`,
  `commercial_policy_reference` and `commercial_policy_version` under the actual frozen contract
  `wallet-product-api/v1-phase17`. Signed first-seen events and matching amounts precede any
  receipt or billing transition. Payment and settlement remain distinct. Historical/manual
  `mpesa_offline` records remain valid. P10c/d require Wallet MVP-05/06/07 at the applicable
  sandbox boundary and P10e requires actual settlement events.
- **Gateway policy and payables.** H.11 additive fields `gateway_policy_key` and
  `gateway_policy_version` and new provider-capability/policy operations require actual publication.
  P10h BE-25 requires Wallet `WLT-BE-05.7`/`05.8`, signed publication and acknowledgement,
  sandbox eligibility and DEC-29/31/32. Staff choose a payment method. Wallet can reject
  incompatible routes. FLOW A is merchant-to-Citrus billing; FLOW B is customer-to-merchant
  sales, with a requested schedule subject to provider confirmation. FLOW C stays disabled.
  P10i BE-26 requires a named genuine Citrus-funded programme, DEC-30/33 and Wallet MVP-08
  including `WLT-BE-08.9`. No provider, new programme, payout cadence or fee is approved here.
- **Approval, controls and rollout.** E.6/E.9 require the actual Approval grant-answer contract
  and fail-closed current approval for the relevant Super Administrator action. Servana retains
  sessions, step-up and maker/checker. Refer & Earn owns rewards and reward payouts.
  Future phases use default-off authorization, merchant-wide settings, renderer, branch
  payment mode and gateway/payout flags, restrictive pilots and documented rollback. F.11–F.18,
  H, I and N.2–N.4 govern those boundaries. Real providers, Approval availability, legal and
  policy wording, consenting merchants, limits and production credentials remain owning-phase
  blockers. B4 and preferred-personnel historical attribution and snapshot review require
  separate controlled approval before production. No runtime or partner deployment is part of P00.

## Verification and entry

The historical export run remains evidence of a failed environment attempt (3,086 passed, 15
skipped, 15 failed). It omitted .git and .github and used a stale Node volume; the follow-up ran
8/8 environment-sensitive and 17/18 shell checks. The current release uses the synchronized
accepted-base evidence and re-executes affected guards. [The run record](p00-adoption/test-matrix.json) preserves actual
commands, results, failure boundaries, and reuse conditions. Prior full local SEC-P00-02 used
pinned Node 20 with one Vitest worker (1,486 tests), pinned PostgreSQL 16 (3,747 passed and 14
classified skips) and separately composed scanner and storage evidence. Default hosted CI
includes all five jobs. One-agent technical review is self-review under the owner's assignment.

[The command/event trace](p00-adoption/command-event-trace.json) for T-BE-315 covers the actual checkout, test, scanner and release
operations and the visible hooks and event consumers. It distinguishes bounded external
inventory uncertainty from actual triggers. No Daybreak operation is authorized.

BE-01 entry requires P00 protected release and synchronized main. Existing source
`SpaShellController` and `GET /api/v1/me` (auth/me in the November plan) supply the baseline.
`SessionLifecycleTest` verifies the existing HTTP 401 with error code `unauthenticated` in
the established envelope and authenticated 200 with context. The owning P01 work must validate
a safe internal `return_to` allowlist with landing/dashboard fallback, preserve public legal/FAQ
routes, and prove T-BE-010/011/012 without new schema or future BE-08 fields. No P01 work
or future cases were executed. FE-01 depends on verified usable owner variants and visual approval.
Four archived asset hashes match the capture; this is byte custody only. FE-03 follows FE-01
and consumes BE-01. FE-08 follows BE-01. The asset proof belongs to the frontend entry.

| Acceptance | Evidence |
|---|---|
| P00-AC-01 | Source inventory, capture authentication, Q1/Q4 and row 00.3 |
| P00-AC-02 | Accepted predecessor tree and retained security gates |
| P00-AC-03 | ADR index, canonical roadmap, paired authorities |
| P00-AC-04 | DEC-01–34 and actual owning-phase activation rules |
| P00-AC-05 | D.2/D.5/D.6 proposals, unchanged canonical grants and parity |
| P00-AC-06 | Dependency matrix and ordering decisions |
| P00-AC-07 | Wallet, Approval, legal and provider boundaries |
| P00-AC-08 | Canonical workstation and private recovery custody |
| P00-AC-09 | Existing register, traceability, guides, progress and changelog |
| P00-AC-10 | Current local guards, controls and T-BE-315 trace |
| P00-AC-11 | Publication, exact hosted CI, protected acceptance, main sync and post-merge checks through the actual release receipt |
| P00-AC-12 | BE-01 entry boundary and separate FE asset prerequisites |
