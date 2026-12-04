# Servana by Citrus — Backend Software Development Plan (Change Set of 14 November 2026)

**Status: plan only.** This document specifies future work. No application code, migration, test, build, Git operation or deployment was performed to produce it. Companion document: `Servana_Frontend_Software_Development_Plan.md` (same folder). Cross-product payment contract owner: `..\Wallet_by_Citrus\Wallet_by_Citrus_Backend_Software_Development_Plan.md` (chapter H there is canonical; this plan specifies only Servana's consuming side).

**Corrective pass, 15 November 2026 (documentation only).** This file was amended in place. Added: the standing of the eight numbered documents (A.6); what was read from the repository in this pass (A.7); the role, action and scope matrix (D.5); account states and login rules (E.8); the Approval dependency (E.9); document rendering finding and field map (F.7.1); currency inventory rules (F.8.1); the two payment channels and branch lifecycle (F.11.1); the charge schedule with worked examples (F.12.1); the Wallet contract mapping in its real field names (H.2, H.3, H.5); a card for every work ID (L.2); added tests (M.2) and decisions DEC-25…DEC-28. Existing requirement, work, test and decision IDs are unchanged.

**Corrective pass 2, 16 November 2026 (documentation only; owner directive OD16).** Amended in place under `Claude_Continuation_02_Servana_Two_Plan_Product_Gateway_and_Schedule_Revision.md` and the five-product controller, after the Wallet plans were revised the same day. Servana's **Super Administrator** now chooses, inside Servana, the commercial payment gateway for Servana subscriptions and platform charges (FLOW A, owed to Citrus Labs Limited) and, independently, for customer payments to merchants (FLOW B, owed to the merchant) — from Wallet-published eligible choices only; Wallet validates and executes and never edits the choice. Merchants may *request* a provider-supported sales-settlement frequency (provider confirms), and — only where a real Citrus-funded payable programme exists — choose a payout cadence for money Citrus owes them (FLOW C, gated). Changed or added: A.1, A.2, B (rows OD.1–OD.8; 14.9 restated; supersession note), C.1–C.3, D.1, D.2, D.4, D.6, F.11, F.11.1, F.15, F.16, F.17, F.18, G.5, G.9, G.10, H.1, H.2, H.3, H.5, I, J, K, L (phases P10h, P10i; new SRV-BE-25, SRV-BE-26; amended SRV-BE-18, 19, 23, 24), M (T-BE-234 restated), M.3 (T-BE-270…T-BE-315), N.1 (DEC-24 restated; DEC-29…DEC-34), N.2–N.4, N.6. The 14 change groups, legacy IDs and completed analysis are unchanged.

---

## A. Control and baseline

### A.1 Sources and versions

| Source | Version / identity | Read |
|---|---|---|
| `Servana_changes.txt` | SHA-256 `a883ba41…`, 1,839 lines, 14 change groups + 4 global notes | In full (line numbers cited as `L…`) |
| `Product Technical Details v.2..txt` | 18,519 bytes | In full |
| `AI Vibe Coding Manifesto.txt` | 695 bytes | In full |
| `Approval for Citrus Web Platform.txt` | 9,490 bytes | In full |
| `One_by_Glasoft_MVP_Platform_Scope.md` | 91,576 bytes | §7.1, §7.5–7.7, §7.10 only |
| `Wallet_changes.txt` | SHA-256 `b3f1300a…`, 1,751 lines | In full (for the cross-product contract) |
| `Servana Software Development Plan.md` (v4) | 376,057 bytes | Heading outline; §15–§18 in full |
| `Servana_Role_Specific_UI_UX_…Plan.md` | 484,659 bytes | Outline; §2.3, §8.3, §11.1, §13.1, §14.3 |
| Servana repository `CLAUDE.md`, `composer.json`, `package.json` | at `main` / `b3e7537` | In full |
| Earlier reports `00`–`07` in this folder | written 14 Nov 2026 | Reused, not altered |
| Owner directive of 16 Nov 2026 (`Claude_Continuation_02_Servana_Two_Plan_Product_Gateway_and_Schedule_Revision.md`; five-product controller) | attached in this session | In full; cited `OD16 §n`; controls the gateway-choice and payout-period questions |
| `Wallet_by_Citrus_Backend_Software_Development_Plan.md`, `…Frontend…` (revised 16 Nov 2026) | `..\Wallet_by_Citrus\` | A.5.1, F.3.2, F.4.1, F.12.2, F.12.3, H.1, H.2, H.7 families 14–16, H.12 — the contract this plan consumes; names cross-checked against that file, not an older example |

### A.2 Evidence labels used in this plan

| Label | Meaning |
|---|---|
| `OWNER_REQUESTED` | stated in `Servana_changes.txt` |
| `VERIFIED_SOURCE_DOCUMENT` | read directly in a governing document, cited by section or line |
| `PRIOR_REPOSITORY_OBSERVATION` | seen in the Servana working tree on 14 Nov 2026 (file and symbol cited). Older text in this plan that says `VERIFIED_REPOSITORY` or `PRIOR_REPORT` carries this meaning |
| `CURRENT_REPOSITORY_OBSERVATION` | file contents read on 15 Nov 2026 (A.7) |
| `TEST_VERIFIED_PRIOR` | a repository document records an earlier test run; nothing was re-run |
| `PROPOSED_DESIGN` | a future name or design in this plan; older text says `PROPOSED` |
| `UNRESOLVED_BUSINESS_DECISION` | needs the owner (N.1) |
| `UNVERIFIED_EXTERNAL_CAPABILITY` | depends on Wallet, a provider or the Approval service proving something not in the sources |
| `NOT_EXECUTED_IN_THIS_ASSIGNMENT` | every test, build and migration named here |
| `OWNER_DIRECTIVE` | stated in the 16 Nov 2026 owner directive (OD16); controls where older text conflicts |
| `TO_VERIFY_IN_REPOSITORY` | a code path or name assumed by this plan and not yet read in the repository |
| `NOT_ACTIVATABLE` | specified and buildable, but cannot be switched on until a named business or external fact exists |
| `DAYBREAK_TRIGGER_UNVERIFIED` | a future command whose hooks and transitive triggers have not been traced; not recommended until traced (N.3) |

Limits: the repository was inspected by targeted reading, not exhaustively. Presence of a file is not proof that its behaviour is correct; reuse stated in this plan is `REUSE_OBSERVED_REQUIRES_TEST` unless a card says otherwise. No test was executed, so no behaviour is claimed to work.

### A.3 Repository architecture (VERIFIED_REPOSITORY)

Laravel `^12.61.1` on PHP `^8.3`; Sanctum stateful sessions; `pragmarx/google2fa ^8.0`; PostgreSQL 16, Redis, Meilisearch, S3 storage (per `CLAUDE.md` §1). Domain code in `app/Domain/{Audit, Auth, Billing, Branches, Catalogue, Clients, Commissions, Compensation, Files, FinanceOps, FrontOffice, Hr, Idempotency, Integrations, Invoicing, Merchants, Messaging, Notifications, Onboarding, Payments, Personnel, Platform, PlatformAccess, PlatformFeatureFlags, Queueing, Receipts, Refunds, Reports, Scheduling, Search, Sessions, Tenancy}`. One API file `routes/api.php` under `/api/v1`; `routes/web.php` serves the SPA shell and `auth/switch`. 132 migrations; 432 PHP test files; Pest on PostgreSQL in the app container.

### A.4 Retained functionality (must not be rebuilt)

TOTP provider with replay protection (`app/Domain/Auth/Mfa/TotpProvider.php`), `MfaManager`, recovery codes, MFA throttles; magic-link issue/consume with host binding; session families and account-context handoff; `LoginEligibilityService`; tenancy scopes (`BelongsToMerchant`, `BelongsToBranch`, `BranchScope`, `EnsureBranchScope`); permission matrix and resolver; payment recording with maker-checker (`app/Domain/Payments`); refunds, cash-up, period locks; receipt and subscription-invoice PDF generation; `Money` value object and `Currency` enum; hash-chained audit log; platform-access invitations; Refer & Earn integration.

### A.5 Governing engineering rules

`Product Technical Details v.2.` applies where compatible: REST under `/api/v1`, Form Requests, Policies, tenant keys on every tenant-owned row, public-safe identifiers, pagination, rate limits, signed private downloads, queues for slow work, audit logs, CSS-only responsive rules. Its generic "email/password" and "Owner/Admin/Manager/Member/Viewer" items are superseded by Servana's specific roles and by change 02. The Manifesto governs future execution: prove the problem, find the root cause, fix precisely, test, demonstrate. Repository `CLAUDE.md` §9 (stop-and-ask list) governs future code work; it does not block this plan.

### A.6 Standing of the eight numbered documents

The files `00_…` to `07_…` in this folder were produced on 14 November 2026 under an earlier instruction. They are **historical evidence only**. None of them is an instruction to execute: in particular `03_Servana_Incremental_Software_Development_Plan.md` and its task `SRV-P00-T01` are not active, and no phase in them is open. They are kept unedited as an audit trail.

Order of authority for future Servana work: (1) `Servana_changes.txt`; (2) this Backend plan and its companion Frontend plan; (3) the repository's own governance (`CLAUDE.md`, including its stop-and-ask list) for how a change is approved and built; (4) the numbered documents as background. Where a numbered document and this plan differ, this plan governs.

ID equivalence, stated once: the numbered documents call a change group `SRV-CHG-001` … `SRV-CHG-014`; this plan calls the same groups `01` … `14` and their atomic rows `01.1`, `01.2`, and so on (chapter B). Work IDs `SRV-P..-T..` in document 03 have no standing; the only work IDs are `SRV-BE-01…24` here and `SRV-FE-01…20` in the Frontend plan. No ticket exists twice.

### A.7 What was read in the corrective pass (15 November 2026)

`CURRENT_REPOSITORY_OBSERVATION`, from read-only copies; no Git command, test or build was run.

| Item | Finding |
|---|---|
| `.git/HEAD`, `refs/heads/main`, `logs/HEAD` | branch `main` at `b3e753736598f8e0c8cede4c9d3b28411c11217f`; last entry a fast-forward pull on 15 Oct 2026. Working-tree state was not re-listed; the 14 Nov observation stands as `PRIOR_REPOSITORY_OBSERVATION`. The asset folder listing today is consistent with it (`brand/Logo.png` absent; the two logo SVGs and the design folder present) |
| `app/Domain/Receipts/Services/ReceiptDocumentRenderer.php` | Renders a receipt through `App\Support\MinimalPdf::fromLines` — a dependency-free writer of plain text lines (receipt number, reference, invoice, branch, issued time, amount, payment components, reissue note). It has **no layout or image capability**, so the four approved designs cannot be produced by it. Its money formatter uses `Currency::tryFrom($currency) ?? Currency::KES`: an unknown currency is silently shown as KES |
| `docs/auth/permission-matrix.yaml` | 169 keys. Scope values: `branch` 92, `merchant` 39, `own` 10, `platform` 28. Fields per key include `default_roles`, `mfa_required`, `step_up_required`, `maker_checker_incompatibilities`, `implementation_status` (`active` or `planned`). Role detail in D.5 |
| `public/assets` | four document SVGs, two email design PNGs, two logo SVGs, role landing images with responsive variants for four images per role (Frontend plan A.3) |
| Wallet frozen contract and signing code | read for the consumer mapping (H.2, H.3, H.5); owned by the Wallet Backend plan chapter H |

---

## B. Canonical change register

ID mapping to earlier reports: `SRV-CHG-0n` here equals `SRV-CHG-00n` there. BE = backend work ID (chapter L). FE = frontend work ID (Frontend plan chapter L). Tests are specified in chapter M (backend) and Frontend plan chapter L (frontend). Dispositions per master prompt §4.4.

| ID | Source | Rule | Owner | Current evidence | BE | FE | Disposition | Dependency / decision | Tests | Phase |
|---|---|---|---|---|---|---|---|---|---|---|
| 00.1 | L4 | Plain language, simple flows for small businesses | all | — | all | all | constraint | — | review item in every phase | all |
| 00.2 | L6 | Every change ships with error and edge-case handling | all | — | all | all | constraint | — | negative tests per task | all |
| 00.3 | L8, L10 | Approval and Wallet integrations are configuration-driven | Servana | none built (`app/Domain/Integrations` holds only `ReferEarn`) | BE-06, BE-18 | — | ADD_MISSING | DEC-07, DEC-10 | T-BE-061, T-BE-180 | P04, P10 |
| 01.1 | L22–36 | Section selection decided against both embedded references before change | FE | 16-region contract (`landingContract.ts` L27–39) | BE-02 | FE-02 | MODIFY_EXISTING | DEC-05 | T-FE-020 | P02 |
| 01.2 | L37–49 | 4–5 content sections excluding header/footer | FE | 9 regions rendered | — | FE-02 | MODIFY_EXISTING | — | T-FE-021 | P02 |
| 01.3 | L65–82 | Existing images only, one per section, optimised, alt text, none in footer | FE + pipeline | manifest and generators exist | BE-02 | FE-02 | MODIFY_EXISTING | — | T-BE-020, T-FE-022 | P02 |
| 01.4 | L103–111 | Routes, CTAs, legal/FAQ pages preserved | BE + FE | public routes exist | BE-02 | FE-02 | REUSE_EVIDENCED | — | T-BE-021 | P02 |
| 01.5 | L112–123 | Performance, semantics, no broken assets | FE | — | BE-02 | FE-02 | MODIFY_EXISTING | — | T-FE-023 | P02 |
| 02.1 | L543–550 | Step 1: authorised email; no account enumeration | Auth | `POST auth/magic-link` uniform 202 exists | BE-03 | FE-04 | MODIFY_EXISTING | DEC-01 | T-BE-030 | P04 |
| 02.2 | L551–557 | Step 2: six-digit TOTP verified server-side → role dashboard | Auth | TOTP only as second step for 3 roles (`MfaRequirementResolver`) | BE-03 | FE-04 | MODIFY_EXISTING | DEC-01 | T-BE-031 | P04 |
| 02.3 | L558–565 | No magic link or emailed OTP in regular login; RFC 6238; one credential per user | Auth | magic link is the login today | BE-03 | FE-04 | MODIFY_EXISTING | DEC-01, DEC-02 | T-BE-032 | P04 |
| 02.4 | L567–574 | First access only after HR/administrator authorisation, via separate single-use activation | Auth, HR | invitations + magic link exist | BE-04 | FE-05 | MODIFY_EXISTING | — | T-BE-040 | P04 |
| 02.5 | L575–604 | App choice, QR, manual key, confirm code before enrolment completes | Auth | `auth/mfa/enroll`, `confirm` exist | BE-04 | FE-05 | REUSE_EVIDENCED + MODIFY | DEC-03 (brand assets) | T-BE-041 | P04 |
| 02.6 | L639–653 | Unique secret, encrypted at rest, server validation, drift, rate limit, replay block, audit, sessions, RBAC intact | Auth | `TotpProvider::verify` uses last-timestep; throttles exist | BE-03 | — | VERIFY_DURING_IMPLEMENTATION | — | T-BE-033…036 | P04 |
| 02.7 | L655–672 | HR help text; HR-assisted recovery/reset; HR never sees secrets; resets audited | HR, Auth | not found | BE-05 | FE-06 | ADD_MISSING | DEC-04 (permission key) | T-BE-050…053 | P04 |
| 02.8 | L673–685 | Migration of existing accounts without lock-out or privilege change | Auth | — | BE-04 | FE-05 | ADD_MISSING | — | T-BE-042, T-BE-043 | P04 |
| 02.9 | L686–699 | Twelve acceptance checks | Auth | — | BE-03…05 | FE-04…06 | ADD_MISSING (tests) | — | T-BE-030…053 | P04 |
| 03.1 | L721–729 | Each of four designs used only for its purpose | Docs | four SVGs present, traced paths only | BE-12 | FE-12 | ADD_MISSING | DEC-06 | T-BE-120 | P06 |
| 03.2 | L730–738, L751–759 | On-screen invoice and receipt from stored data | Invoicing, Receipts | `InvoiceDetail.vue`, `ReceiptDetail.vue`; data APIs exist | BE-12 | FE-12 | MODIFY_EXISTING | — | T-BE-121 | P06 |
| 03.3 | L739–750 | Invoice PDF download, multi-page | Invoicing | no client-invoice PDF route found | BE-12 | FE-12 | ADD_MISSING | DEC-06 | T-BE-122, T-BE-124 | P06 |
| 03.4 | L760–768 | Receipt PDF in the new design | Receipts | `ReceiptDocumentRenderer`, `GenerateReceiptPdf` exist | BE-12 | FE-12 | MODIFY_EXISTING | — | T-BE-122 | P06 |
| 03.5 | L769–780 | Same numbers on screen and PDF; recorded currency; history untouched; RBAC | Docs | — | BE-12 | FE-12 | ADD_MISSING | BE-13 | T-BE-123, T-BE-125 | P06 |
| 03.6 | L792–804 | Real PDF; `Servana_Invoice_[No].pdf`, `Servana_Receipt_[No].pdf`; generation writes nothing | Docs | — | BE-12 | FE-12 | ADD_MISSING | — | T-BE-122, T-BE-126 | P06 |
| 04.1 | L848–855, L885–887 | HR, Finance, Audit are merchant-wide, not per branch | Tenancy | `MerchantUser::isBranchScoped()` true for all but Merchant Admin (L137–140) | BE-09 | FE-11 | MODIFY_EXISTING | DEC-08 | T-BE-090…092 | P05 |
| 04.2 | L856–866, L890–891 | All-branches view and single-branch filter | Tenancy, Reports | `last_branch_id` exists | BE-09, BE-11 | FE-11 | ADD_MISSING | — | T-BE-093, T-BE-110 | P05 |
| 04.3 | L875–881 | Branch attribution kept on every record; role limits unchanged; no cross-merchant reach | Tenancy | scopes exist | BE-09 | — | VERIFY_DURING_IMPLEMENTATION | — | T-BE-094…096 | P05 |
| 04.4 | L867–874, L892 | Several compatible roles per person; segregation preserved | Auth | unique `(merchant_id,user_id)`, single `role` | BE-10 | FE-11 | ADD_MISSING | DEC-09 | T-BE-100…103 | P05 |
| 04.5 | L894–895 | New branch appears automatically; suspended/deactivated branch reflected | Branches | — | BE-09 | FE-11 | ADD_MISSING | — | T-BE-097 | P05 |
| 05.1 | L913–918 | No authenticated Get Started page or nav | Nav | `{account}.get-started` routes and contract entries exist | BE-07 | FE-09 | DISABLE_OR_RETIRE | DEC-11 | T-BE-070 | P03 |
| 05.2 | L919–941 | Get Started = registration/activation journey by account type | Onboarding | `RegisterMerchant`, invitations exist | BE-07 | FE-03, FE-09 | REUSE_EVIDENCED + MODIFY | BE-04 | T-BE-071 | P03 |
| 05.3 | L942–951 | Incomplete mandatory setup → only the outstanding step; progress saved | Onboarding | `FirstTimeSetupProgress`, `EnsureFirstTimeSetupAccess` | BE-07 | FE-09 | MODIFY_EXISTING | — | T-BE-072, T-BE-073 | P03 |
| 05.4 | L952–969 | Role redirect after auth; completed users never see setup | Sessions | `AccountContextResolver` | BE-07 | FE-09 | VERIFY_DURING_IMPLEMENTATION | — | T-BE-074 | P03 |
| 06.1 | L998–1017 | Guide entry for all eight accounts; first-login welcome; five return options | Guide | absent | BE-15 | FE-15 | ADD_MISSING | — | T-BE-150 | P09 |
| 06.2 | L1018–1069 | In-page steps; real-result progression; controls; error explanations | Guide | absent | BE-15 | FE-15 | ADD_MISSING | — | T-FE-150… | P09 |
| 06.3 | L1070–1185 | Lessons per role from actual permissions (topic tables A–H) | Guide | absent | BE-15 | FE-15 | ADD_MISSING | BE-09, FE-09 | T-BE-151 | P09 |
| 06.4 | L1186–1195 | Per-user progress, language, role/branch context; refresh on change | Guide | absent | BE-15 | FE-15 | ADD_MISSING | — | T-BE-152, T-BE-153 | P09 |
| 06.5 | L1196–1205 | Help With This Page | Guide | absent | BE-15 | FE-15 | ADD_MISSING | — | T-FE-153 | P09 |
| 06.6 | L1206–1222 | MVP list; English, approved Kiswahili; no chatbot | Guide | absent | BE-15 | FE-15 | ADD_MISSING | DEC-12 (translations) | T-BE-154 | P09 |
| 07.1 | L1224 | Super Administrator email on exact `@citruslabs.co.ke` | PlatformAccess | `UNKNOWN` (domain rule not searched exhaustively) | BE-06 | FE-07 | VERIFY_DURING_IMPLEMENTATION | DEC-07 | T-BE-060 | P04 |
| 07.2 | L1224 | Listed as approved in Approval for Citrus; automatic verification | Integration | absent | BE-06 | FE-07 | ADD_MISSING / EXTERNAL_CAPABILITY_DEPENDENCY | DEC-07 | T-BE-061…064 | P04 |
| 07.3 | L1224 | Then TOTP login | Auth | — | BE-03 | FE-04 | covered by 02 | — | T-BE-031 | P04 |
| 08.1–3 | L1226–1242 | Larger logo, no duplicate brand name, instant light/dark variant | FE | `SvLogo.vue` pins `Logo.png` (deleted in tree) | BE-01 | FE-01 | MODIFY_EXISTING | DEC-13 | T-BE-010, T-FE-010 | P01 |
| 09.1–5 | L1243–1286 | Centred clickable logo, Back with landing fallback, redesign, behaviour preserved | FE | `AuthLayout.vue` | BE-01 | FE-03 | MODIFY_EXISTING | — | T-BE-011, T-FE-030 | P01 |
| 10.1–4 | L1287–1316 | Legal and FAQ links only when signed out; routes preserved | FE | `AppShell.vue:430` passes `legalRole` | BE-01 | FE-08 | MODIFY_EXISTING | DEC-14 | T-BE-012, T-FE-080 | P01 |
| 11.1 | L1318–1326 | Remove dashboard shortcuts (Notifications, Account Preferences, Branch Profile) | FE | location `UNKNOWN` | — | FE-10 | VERIFY_DURING_IMPLEMENTATION | — | T-FE-100 | P03 |
| 11.2 | L1327–1335, L1363–1369 | Header controls functional everywhere, one shared header, server authorisation on destinations | FE + BE | shared `AppShell` | BE-08 | FE-10 | MODIFY_EXISTING | — | T-BE-080, T-FE-101 | P03 |
| 11.3 | L1336–1362 | Profile dropdown only with Branch Profile access | FE + BE | `branch.profile.manage` key exists in nav YAML | BE-08 | FE-10 | ADD_MISSING | — | T-BE-081, T-FE-102 | P03 |
| 12.1 | L1385–1390 | No global Nairobi/Kenya restriction; Kenya stays default for existing accounts | Platform | 70 `app`/`config` files contain `Africa/Nairobi` | BE-13, BE-14 | FE-13 | MODIFY_EXISTING | DEC-15 | T-BE-140 | P07 |
| 12.2 | L1391–1411 | ISO 4217 currencies (11 named), extensible, correct precision, per-account currency | Money | `Currency` enum: KES, USD | BE-13 | FE-13 | MODIFY_EXISTING | — | T-BE-130…132 | P07 |
| 12.3 | L1412–1419 | IANA zones per account/organisation/branch; UTC storage; DST; jobs unaffected | Scheduling | `config/servana.php:146` | BE-14 | FE-13 | MODIFY_EXISTING | — | T-BE-141…143 | P07 |
| 12.4 | L1420–1428 | Country, zone, currency, date, time, number preferences | Settings | absent | BE-13 | FE-13 | ADD_MISSING | — | T-BE-133 | P07 |
| 12.5 | L1429–1437 | Conversion only with configured source; record rate, source, time; decimal maths; history unchanged | Money | none | BE-13 | FE-13 | DEFER_BY_LATEST_SCOPE (conversion) + ADD (safeguards) | DEC-16 | T-BE-134 | P07 |
| 12.6 | L1438–1444 | Branch-level region; RBAC on settings; multi-currency reports separated | Reports | — | BE-13, BE-11 | FE-13 | ADD_MISSING | — | T-BE-135, T-BE-111 | P07 |
| 12.7 | L1445–1450 | Backward compatibility | all | — | BE-13, BE-14 | — | constraint | — | T-BE-136 | P07 |
| 13.1–2 | L1458–1475 | Simplified mobile UI | FE | — | — | FE-14 | MODIFY_EXISTING | — | T-FE-140 | P08 |
| 13.3 | L1476–1508 | Three categories per feature after review; essentials never blocked | FE | — | BE-16 | FE-14 | ADD_MISSING | DEC-17 | T-FE-141 | P08 |
| 13.4 | L1509–1524 | "Available on Desktop" message | FE | — | — | FE-14 | ADD_MISSING | DEC-17 | T-FE-142 | P08 |
| 13.5–6 | L1525–1548 | Mobile dashboards and navigation per role | FE | — | — | FE-14 | MODIFY_EXISTING | — | T-FE-143 | P08 |
| 13.7–8 | L1549–1564 | Desktop unchanged; no user-agent reliance; central registry; permissions separate from device rules | FE + BE | — | BE-16 | FE-14 | ADD_MISSING | DEC-17 | T-BE-160 | P08 |
| 14.1 | L1604–1615 | Mandatory on/off choice at branch creation; stored per branch | Branches | absent | BE-17 | FE-16 | ADD_MISSING | — | T-BE-170 | P10a |
| 14.2 | L1616–1630 | Invoice → payment via integrated method → verified result → invoice update → automatic receipt; distinct pending/failed/unconfirmed | Payments | only external-payment recording exists | BE-18, BE-19 | FE-17 | ADD_MISSING | DEC-10, DEC-18; Wallet MVP-06 | T-BE-180…195 | P10c |
| 14.3 | L1631–1650 | Super Admin configures fixed or percentage charge, effective-dated, percentage on pre-charge amount | Billing | absent; percentage platform fee exists (Plan §51) | BE-20 | FE-19 | ADD_MISSING | DEC-19, DEC-20 | T-BE-200…203 | P10b |
| 14.4 | L1651–1659 | Charge as separate line on invoice and receipt; recorded on transaction | Invoicing | — | BE-20, BE-12 | FE-12, FE-17 | ADD_MISSING | — | T-BE-204 | P10b |
| 14.5 | L1660–1671 | Charges accumulate per branch/merchant; one line on merchant billing invoice; never double-charged | Billing | subscription invoices exist | BE-20 | FE-20 | ADD_MISSING | DEC-19 | T-BE-205…207 | P10b |
| 14.6 | L1672–1703 | Refund: select, full/partial, mandatory reason, confirm; automated via integration; submitted ≠ completed; no extra approvals by default | Refunds | manual refunds exist | BE-21 | FE-18 | MODIFY_EXISTING | DEC-21; Wallet MVP-07 | T-BE-210…216 | P10d |
| 14.7 | L1704–1713 | Different subscription prices for payments on/off; cost shown before switching | Billing | plan catalogue exists | BE-22 | FE-16, FE-19 | ADD_MISSING | DEC-22 | T-BE-220, T-BE-221 | P10f |
| 14.8 | L1714–1727 | Toggle per branch or all branches after creation; history kept; disputes/refunds still possible | Branches | absent | BE-17 | FE-16 | ADD_MISSING | — | T-BE-171…173 | P10a |
| 14.9 | L1728–1757; OD16 §4.1 | Settlement details, validated before use; frequency choices; per branch or all — since OD16 a frequency is a **request** filtered to the provider's offered cadences and shown beside the **provider-confirmed** cadence (OD.5) | Settlement | absent | BE-23 | FE-16 | ADD_MISSING, reshaped | DEC-23 (superseded by Wallet §10.5, §10.12) | T-BE-230…233, T-BE-290, T-BE-291 | P10e |
| 14.10 | L1758–1795 | Secure exchange with Wallet; status back; no duplicate settlement; isolation | Integration | absent | BE-18, BE-19, BE-23 | FE-20 | ADD_MISSING, reshaped | DEC-23; Wallet MVP-06 | T-BE-181, T-BE-234 | P10c/e |
| 14.11 | L1796–1810 | Ten merchant payment-management views | Reports | absent | BE-24 | FE-16, FE-20 | ADD_MISSING | — | T-BE-240 | P10g |
| 14.12 | L1811–1832 | Twenty listed modifications (index of the above) | — | — | BE-17…24 | FE-16…20 | covered | — | covered by the tests of rows 14.1–14.11 (T-BE-170…240) | P10 |
| 14.13 | Wallet `§10.3(1)`, `§10.12(5)` | Offline payment recording stays for payments-off branches | Payments | exists | BE-17 | FE-17 | REUSE_EVIDENCED | — | T-BE-174 | P10a |
| OD.1 | OD16 §2(1), §3 | Super Administrator chooses the gateway for **Servana subscriptions and platform charges** (FLOW A; creditor Citrus Labs Limited; `CITRUS_*` purposes): primary + at most one eligible fallback per environment, currency, country and method; versioned; reason; fresh code; current Approval answer; history | Billing, PlatformAccess, `Integrations/Wallet` | none; Wallet's older plan assumed an Owner choice | BE-25 | FE-21, FE-15 | ADD_MISSING; supersedes any Wallet-Owner commercial choice | DEC-29, DEC-32; Wallet DEC-28 | T-BE-270…T-BE-279, T-BE-287…T-BE-289 | P10h |
| OD.2 | OD16 §2(2), §3 | Independently, the gateway for **customer payments to merchants** (FLOW B; beneficiary the merchant; only entries that settle directly to the merchant's verified account); product-wide default; a merchant or branch exception only if DEC-31 allows; staff never choose a provider | Payments | none | BE-25 | FE-21 | ADD_MISSING | DEC-29, DEC-31 | T-BE-270…T-BE-279, T-BE-285 | P10h |
| OD.3 | OD16 §2, §5(4) | Each payment intent binds the effective policy version; staff and customers choose a **method**, never a provider; retries and amendments keep the bound version; offline recording unchanged | Payments, Billing | `online_payment_requests` (proposed) | BE-18 (FLOW B path), BE-25 (shared binder; FLOW A path in Billing) | FE-17 | MODIFY | — | T-BE-280, T-BE-281, T-BE-284 | P10c, P10h |
| OD.4 | OD16 §2, §3 | Wallet acknowledgement, rejection, route suspension and attention requests are received and shown; `GATEWAY_UNAVAILABLE` and `NO_ELIGIBLE_ROUTE` mapped to plain states; nothing called active or paid before Wallet confirms | `Integrations/Wallet` | receiver planned (BE-19) | BE-19, BE-25 | FE-21, FE-17 | ADD | Wallet DEC-28 | T-BE-276, T-BE-282, T-BE-283, T-BE-288 | P10h |
| OD.5 | OD16 §4.1 | Merchant sales settlement frequency is a request limited to what the selected provider account offers; the provider-confirmed cadence is shown; no "instant payout" claim; no Wallet payout instruction for money the merchant receives from the provider | Settlement | BE-23 read model (proposed) | BE-23 | FE-16 | MODIFY (row 14.9) | DEC-23 | T-BE-290, T-BE-291 | P10e |
| OD.6 | OD16 §4.2 | Citrus-funded merchant payables: programme gate, allowed cadences set by the Super Administrator, merchant cadence choice, payable computation from audited events, immutable per-occurrence snapshot, signed idempotent instruction to Wallet, status projection | `Billing/Payables` (proposed) | none | BE-26 | FE-22 | ADD_MISSING, `NOT_ACTIVATABLE` until DEC-30 | DEC-24, DEC-30, DEC-33; Wallet DEC-33, DEC-34 | T-BE-292…T-BE-314 | P10i |
| OD.7 | OD16 §4.3 | The negative conditions of F.18 (product-merchant mismatch, unapproved third-party account, duplicate occurrence, double authorisation, wrong currency, total ≠ sum, undefined fee bearer, retroactive edit, beneficiary swap mid-run, missing capability, unlinked bank, absent mandate, accepted-not-final, late success, partial batch, insufficient funds, voided obligation, suspended merchant, stale code, legal-entity confusion) and the refund separation | Payables, Payments | — | BE-25, BE-26 | FE-21, FE-22 | constraint with tests | — | T-BE-292…T-BE-314 | P10h, P10i |
| OD.8 | OD16 §8 | No future command, hook or job that triggers ChatGPT Codex Daybreak; no blanket independent human GitHub reviewer; real enforced controls kept; AI checks are not human review | all | — | all (N.3) | all | constraint | DEC-34 | T-BE-315 | all |

**Supersession and exclusions.** (a) Authenticated `/get-started` (UI/UX plan §2.3) is superseded by 05. (b) "Citrus Labs Limited-to-Merchant settlements" and unconditional payout frequencies in 14.9–14.10 are superseded by Wallet change 10 §10.5 and §10.12: settlement is provider-managed to the merchant's verified recipient; Servana never requests a payout of customer funds. (c) Personnel commission payouts from customer payments and recipient distribution schedules are **not** a Servana requirement in this change set (Wallet §10.10). **Amended by OD16:** a generic, capability-gated authoring contract for money Citrus itself owes a merchant is now specified (OD.6, SRV-BE-26), but no such programme exists, so nothing is activatable (DEC-24 restated, DEC-30); commission payouts from customer money stay excluded. (e) **Superseded by OD16:** any reading — here or in the earlier Wallet plans — that the Wallet Owner chooses Servana's subscription gateway or its customer-to-merchant gateway; Servana's Super Administrator chooses both (OD.1, OD.2). (d) `NOT_ADDED`: SMS/email OTP fallback, passkeys, FX feeds, a second gateway inside Servana, a PDF microservice, a training chatbot.

---

## C. Architecture

### C.1 Current versus target

| Context | Current (VERIFIED_REPOSITORY unless noted) | Target | Treatment |
|---|---|---|---|
| Auth | Magic link login; TOTP second step for platform staff, Merchant Admin, Finance | Email + TOTP login for all; magic link only as activation/recovery token | Modify `Auth` actions and controllers; reuse `Mfa/*` |
| PlatformAccess | Invitations, memberships, quorum | Adds corporate-domain rule and approval authority check | Modify; new `Integrations/Approval` client (PROPOSED) |
| Tenancy | Branch scope for six roles | Branch scope for Branch Manager, Front Office, Personnel only; optional branch filter for HR, Finance, Audit | Modify `MerchantUser`, `TenantContext`; no new scope class |
| Roles | One role per membership | Primary role + additional compatible roles | New table `merchant_user_roles` (PROPOSED); resolver unions |
| Onboarding | Merchant `/setup`; authenticated get-started companion | Status-driven setup only | Modify guards; retire routes |
| Documents | Receipt and subscription-invoice PDF renderers | One view-model per document; invoice PDF added | Modify `Receipts`; add to `Invoicing` |
| Region | `Currency` enum (KES, USD); `business_timezone` config | Settings on merchant with branch override; currency registry | Modify `app/Enums/Currency.php`, `app/Support/Money.php`, Scheduling |
| Guide | none | `app/Domain/Guide` (PROPOSED) | New, small |
| Customer payments | External recording + Finance validation | Adds Wallet-orchestrated path per branch | New `Integrations/Wallet` (PROPOSED), `Payments/Online` (PROPOSED); existing recording untouched |
| Service charges | Percentage platform fee billing mode (DOCUMENTED, Plan §51–52) | Effective-dated charge rules + accrual entries billed once | New within `Billing` |
| Gateway preferences (OD16) | none; no product-owned gateway choice | Super Administrator policy per purpose, versioned, signed and published to Wallet; payments bind the version | New `Payments/GatewayPolicy` (PROPOSED) using the one `Integrations/Wallet` client |
| Citrus payables (OD16, gated) | none | programme gate, merchant payout preference, obligations, occurrence snapshots, Wallet instructions, status projection | New `Billing/Payables` (PROPOSED); flag `CITRUS_PAYABLES` off |

### C.2 No-duplicate decisions

One TOTP implementation (`TotpProvider`). One eligibility service. One refund aggregate (`app/Domain/Refunds`) with a new execution channel, not a second refund model. One document view-model feeding Vue and PDF. One formatter per side for money and dates. One Wallet client (shared by subscription billing work already specified in Development Plan §55–58, by change 14 and, since OD16, by gateway-policy publication and payable instructions). Servana stores the **canonical** gateway policy; Wallet stores a validated projection and never becomes the authority; Servana contains no provider ranking, routing engine, payout engine or bank integration. No payment-provider SDK in Servana; `tests/Feature/Security/NoDirectProviderIntegrationTest.php` stays in force.

### C.3 Dependency order

BE-01/02 → BE-07/08 → BE-03/04/05/06 → BE-09/10/11 → BE-12 → BE-13/14 → BE-15/16 → BE-17 → BE-20 → BE-18/19 → BE-21 → BE-23 → BE-22 → BE-24. OD16: BE-18/19 → **BE-25** (needs Wallet `WLT-BE-05.7`, `05.8` in sandbox); BE-23 and DEC-30 → **BE-26** (needs Wallet MVP-08 incl. `08.9`).

---

## D. Roles and security

### D.1 Actor and scope matrix (target)

| Actor | Tenant scope | Branch scope | Changes in this plan |
|---|---|---|---|
| Super Administrator | Platform; never merchant-operational | n/a | Corporate domain + Approval check; configures charge rules and payment-mode pricing; **chooses the FLOW A and FLOW B gateway preferences** (F.17); enables payable programmes and their allowed cadences once DEC-30 exists (F.18) |
| Merchant Administrator | Own merchant | All branches | Branch payment mode, payment settings, regional settings, views settlements; requests a provider-offered settlement frequency; chooses an allowed payout cadence only under an enabled Citrus payable programme (F.18); never a gateway, funding source or payout provider; unchanged authority limits (`CLAUDE.md` §6.8) |
| Branch Manager | Own merchant | Assigned branches | Unchanged; sees Branch Profile menu item |
| HR | Own merchant | **All branches** (new), optional filter | Authenticator reset for staff; assigns roles within incompatibility rules; cannot self-escalate |
| Finance | Own merchant | **All branches** (new), optional filter | Online-payment refunds; reconciliation views; payment validation unchanged for offline payments; reads Citrus payables (F.18) |
| Audit | Own merchant | **All branches** (new), read-only | Reads online-payment, refund, settlement, charge and Citrus-payable records; audit notes only |
| Front Office | Own merchant | Assigned branches | Starts customer payment on an invoice and picks a **method** from the allowed list (never a provider); still cannot validate offline payments |
| Personnel | Own merchant | Own records | Unchanged |
| Wallet (machine) | Its Servana application credential | n/a | Calls Servana inbound event endpoint; no user rights |
| Approval for Citrus (authority) | n/a | n/a | Read-only lookup target |

### D.2 Permission keys

Existing keys stay as they are (`docs/auth/permission-matrix.yaml`). PROPOSED new keys, each needing owner approval before code (`CLAUDE.md` §9): `staff.authenticator.reset` (HR, Merchant Admin); `merchant.regional.manage` (Merchant Admin); `branch.payments.configure` (Merchant Admin); `payments.online.initiate` (Front Office, Branch Manager); `payments.online.refund` (Finance, Merchant Admin — DEC-21); `merchant.settlement.view` (Merchant Admin, Finance, Audit); `platform.service_charge.configure`, `platform.payment_pricing.configure` (Super Administrator, step-up); `guide.use` is **not** a key — Guide availability is universal and lesson visibility derives from existing keys. OD16 additions (PROPOSED, D.6): `platform.payment_gateway_preferences.view`, `platform.payment_gateway_preferences.manage`, `platform.payout_programmes.manage`, `merchant.payout_preferences.manage`, `merchant.payables.view`.

### D.3 Field masking

Settlement destination: last four characters only, to every Servana role. Provider merchant reference: masked middle. TOTP secrets and recovery codes: never returned after enrolment. Customer phone/email on documents: shown only to roles that see them on the invoice today. Approval lookup responses: only `approved` boolean, role, expiry stored; no personal data beyond email.

### D.4 Step-up and denied paths

Existing step-up freshness rules (Development Plan §18) remain. Additions requiring a fresh TOTP assertion: authenticator reset of another user, service-charge rule activation, payment-mode pricing change, settlement-destination change request, branch payment activation; since OD16 also gateway-preference save, pause and resume (with a current Approval answer, E.6 — an outage refuses the change), payout-programme enablement, payout-preference save and payout-destination change request. Denied paths return the existing envelope: cross-merchant → 404; out-of-branch for branch-scoped roles → 403 `no_branch_scope`; missing permission → 403; stale step-up → 403 `step_up_required`.

### D.5 Role, action and scope matrix for the merchant-wide change

Source for "today": `docs/auth/permission-matrix.yaml` (`CURRENT_REPOSITORY_OBSERVATION`). "Target" applies change 04. Keys are not renamed and none is removed.

| Role | Keys held by default today | Scope today | Target scope | Reads across branches | Writes | Sensitive fields | Step-up or separation that stays |
|---|---|---|---|---|---|---|---|
| Super Administrator | 19 active + 9 planned `platform.*` | platform | unchanged | platform data only; never merchant operations | platform settings, plans, charge rules | merchant financial detail not shown | `step_up_required` on configuration keys; configuration approver should differ from creator (matrix note) |
| Merchant Administrator | 14 active + 8 planned merchant keys; `receipt.view` | merchant | unchanged | all branches | profile, branches, subscription, high-value payout approval, period-reopen exception | settlement destination masked | `merchant.payout.approve_high_value` ↔ `payout_run.verify`; `merchant.period_reopen.approve_exception` ↔ `period_lock.reopen` |
| Branch Manager | 11 active + 8 planned branch keys; 2 merchant read keys | assigned branches | unchanged | assigned branches only | services, calendar, day open/close, cash-up submission | — | `branch.cash_up.submit` ↔ `cash_up.approve` |
| HR | 17 active + 8 planned **branch** keys (staff, compensation plans, payout-run drafting, availability, eligibility); 3 merchant keys (`staff.edit`, `exports.staff_roster`, `reports.view`) | **assigned branch** (`MerchantUser::isBranchScoped()` is true for every role except Merchant Administrator) | **all branches of the merchant** | yes, with an optional branch filter | every write names one real branch of the same merchant | compensation amounts stay inside HR and Finance | `compensation.plan.submit` ↔ `compensation.plan.approve`; `payout_run.submit` ↔ `payout_run.verify`; `compensation.plan.approve` needs step-up |
| Finance | 16 active branch keys (cash-up decisions, customer-payment validation and exceptions, `refund.create`, `receipt.reissue`); 17 merchant keys (payout verification, period locks, exports, invoice adjustments, platform-fee disputes) | **assigned branch** for the branch keys | **all branches** | yes, with filter | as HR: explicit branch on each write | payment references shown as today | `customer_payment.record` / `record_exception` ↔ `customer_payment.validate`; `refund.create` ↔ `refund.approve`; `payout_run.verify` ↔ `payout_run.submit`; all finance keys `mfa_required` |
| Audit | 8 active branch keys (`audit.*` views, flagged-event metadata, `audit.export`, `receipt.view`); 2 merchant read keys | **assigned branch** | **all branches**, read-only | yes, with filter | only audit metadata: create a flagged event, update its status, resolve its metadata | same masking as Finance | `audit.export` needs step-up |
| Front Office | 25 active branch keys (appointments, queue, clients, invoice creation, `customer_payment.record`, sessions) | assigned branches | unchanged | assigned only | as today | — | cannot validate what it recorded |
| Personnel | 10 `own` keys; `receipt.view`; `reports.view` | own records | unchanged | none | own earnings queries | — | — |

**Rules for the three merchant-wide roles.**

1. **"All branches" is a read filter, never a branch id.** List and report endpoints accept `branch` = a branch ULID or omit it for all branches. A create, update or decision request must carry one concrete `branch_id` that belongs to the caller's merchant; `all`, null or a foreign branch is refused (`422` for a missing branch, `404` for a foreign one so its existence is not revealed).
2. **Tenant isolation is unchanged.** The merchant boundary is still enforced by `TenantContext` and the merchant scope; widening the branch dimension never widens the merchant dimension.
3. **Scoping stays central.** The change is made in `MerchantUser::isBranchScoped()`, `BranchScope` and `EnsureBranchScope` (and whatever the first task of `SRV-BE-09` finds calling them), not in each controller and never in Vue.
4. **Separation is enforced per record.** Whoever performed the first action of a pair on a record cannot perform the second on the same record, whatever roles they hold. This already exists for the pairs in the matrix and stays.
5. **Role assignment has a version.** Adding or removing a role raises the member's authorization version; `auth/me` returns it; the next request re-resolves permissions.
6. **Branch lifecycle.** A deactivated branch stays readable to the merchant-wide roles and refuses new writes; a new branch is visible to them at once without reassignment.
7. **Migration.** No data migration for HR, Finance and Audit: `merchant_users.last_branch_id` becomes a remembered filter, not a restriction. The change ships behind `MERCHANT_WIDE_ADMIN_ROLES`; turning the flag off restores branch scoping. The plan-metadata parity test (`PermissionMatrixPlanMetadataParityTest`) binds the matrix to the governing development plan, so the plan text and matrix are amended together through the repository's approval process before code.

**Not settled by the sources (DEC-09).** Which role pairs one person may hold at once. The change file allows multiple roles and gives no list. Until the owner rules, the conservative reading applies: per-record separation (rule 4) always; and these pairs are flagged for an explicit decision because holding both lets one person complete a controlled chain alone on different records' halves — Front Office + Finance, Branch Manager + Finance, HR + Finance, and Audit + any operating role.

Future denial tests: T-BE-090…097 (existing), T-BE-250…254 (M.2).

### D.6 OD16 permission additions (PROPOSED; owner approval before code, `CLAUDE.md` §9)

| Key | Held by | Scope | Step-up | Separation and limits |
|---|---|---|---|---|
| `platform.payment_gateway_preferences.view` | Super Administrator | platform | — | provider account references masked; no Wallet secret ever returned |
| `platform.payment_gateway_preferences.manage` | Super Administrator with a current Approval answer | platform | fresh code + Approval re-check at save | where DEC-32 requires the matrix's "configuration approver differs from creator" rule, a second approved Super Administrator confirms before publication; the key is never granted to a merchant role |
| `platform.payout_programmes.manage` | Super Administrator | platform | fresh code | enabling a programme also needs the DEC-30 record and flag `CITRUS_PAYABLES`; never sets a funding source or payout provider |
| `merchant.payout_preferences.manage` | Merchant Administrator | own merchant | fresh code | only while a programme is enabled for the merchant; cannot change Citrus's funding source or Wallet's payout provider |
| `merchant.payables.view` | Merchant Administrator, Finance, Audit | own merchant, all branches, optional branch filter | — | Branch Manager only if an existing key expressly delegates it (none today); Front Office and Personnel none |

Denied paths reuse D.4: cross-merchant 404; missing key 403; stale code 403 `step_up_required`; programme not enabled 409 `payout_programme_not_enabled`. Tests: T-BE-270, T-BE-271, T-BE-292, T-BE-303.

---

## E. Authentication

### E.1 Authorised email rules

Merchant-side users: the email must belong to a user with an active (or, for activation, invited) membership created by HR or the Merchant Administrator; self-registration exists only for the Merchant Administrator's merchant registration. Super Administrator: email domain must equal `citruslabs.co.ke` exactly after parsing and lower-casing the address (reject `x@a.citruslabs.co.ke`, `x@citruslabs.co.ke.evil.tld`, display-name tricks, Unicode look-alikes via IDN-to-ASCII comparison), **and** the Approval authority must currently report the email as approved for product "Servana by Citrus" with role Super Administrator (E.6).

### E.2 TOTP secret lifecycle

Generation: `TotpProvider::generateSecret()` (existing). Storage: existing `mfa_credentials` row, secret encrypted with the application key, `confirmed_at` null until first valid code. Display: provisioning URI and manual key returned once inside the enrolment-only session. Rotation: only through reset (E.5). Deletion: credential row marked revoked, never hard-deleted while audit references exist.

### E.3 Login state machine (PROPOSED)

`email_submitted` → (`eligible_enrolled` | `eligible_unenrolled` | `ineligible`) — all three return the same HTTP 202 body. For `eligible_enrolled` the server stores a pending-login record (PROPOSED table `login_challenges`: `id`, `user_id`, `host`, `session_id_hash`, `attempts` smallint, `expires_at` (5 min), `consumed_at`; unique active per session). `code_submitted` → verify with `TotpProvider::verify($secret, $code, $lastTimestep)`; success → session regeneration, MFA-fresh timestamp set, challenge consumed, `last_timestep` advanced atomically (prevents replay); failure → `attempts`+1; at 5 failures the challenge is voided and the account enters a 15-minute lock (values configurable; owner to confirm). For `eligible_unenrolled`, an activation email is queued (rate-limited to one per 10 minutes per user) and the same 202 is returned. For `ineligible`, nothing is sent.

### E.4 Enrolment and existing-account migration

Activation token = existing `magic_login_tokens` row with PROPOSED additive column `purpose` (`login` legacy | `activation` | `recovery`), single use, 15-minute expiry, hashed at rest, host-bound. Consuming an `activation` token creates an **enrolment-only session**: every route except `auth/mfa/enroll`, `auth/mfa/confirm`, `auth/me`, `auth/logout` returns 403 `enrollment_required`. Confirmation sets `confirmed_at`, issues recovery codes, upgrades the session. Existing users: no data migration; their first login attempt takes the `eligible_unenrolled` branch. Roll-out flag `AUTH_LOGIN_MODE` (`magic_link` → `dual` → `authenticator`): in `dual`, enrolled users must use TOTP while unenrolled users are funnelled to activation; `authenticator` is set only after the owner reviews an enrolment report. Privileges, memberships and sessions are not altered by migration.

### E.5 Recovery

Order of preference: (1) user enters a recovery code at the code step (existing `auth/mfa/recovery-challenge`) → restricted session that can only replace the authenticator; (2) HR-assisted reset: HR (or Merchant Admin) with `staff.authenticator.reset`, in tenant scope, fresh step-up, mandatory reason → credential revoked, all session families revoked (`AccessRevocationService`), activation email sent, audit event `auth.authenticator.reset` with actor, subject, reason; (3) HR's own lockout → Merchant Administrator performs the reset; Merchant Administrator's lockout → recovery code or platform support procedure (existing platform-access process; `VERIFY_DURING_IMPLEMENTATION`). A user can never reset their own authenticator without a recovery code.

### E.6 Approval authority and service-unavailable policy

Client `ApprovalAuthority` (PROPOSED interface) with `lookup(email, product, role): ApprovalDecision{approved, expires_at, authority_ref}`. Called at Super Administrator login start, at invitation acceptance, and re-validated on a bounded interval (PROPOSED 15 minutes, cached, owner to confirm) for active sessions. Outage: **fail closed** for new logins and sensitive mutations; active sessions continue read-only until the cache interval ends, then are challenged. No silent fallback to a local list. Until the Approval contract exists (DEC-07) the client's production binding is a `DenyAllApprovalAuthority` unless the owner explicitly enables a `ConfiguredListApprovalAuthority` (allow-list in secrets) as a documented interim.

### E.7 Sessions and revocation

Idle timeout 60 minutes sliding and per-request membership/role re-check stay as built. Suspension, deactivation, role removal, authenticator reset and approval withdrawal revoke session families immediately. Role addition takes effect on next request (no re-login) because permissions resolve per request.

### E.8 Account states, uniform responses and rollout (detail for SRV-BE-03, 04, 05)

**Account states.** `not_invited` → `invited` → `activation_pending` (activation token issued) → `enrollment_in_progress` (enrolment-only session) → `enrolled_active`; from there `authenticator_reset_pending`, `temporarily_locked` (timed), `suspended`, `deactivated`. Every transition records actor, reason where a person caused it, and time.

| Rule | Requirement |
|---|---|
| Naming | Email plus a six-digit authenticator code is a possession factor with email identification. It is **not** multi-factor authentication and no screen, document or log calls it that |
| Non-enumeration | The email step answers every address — unknown, ineligible, unenrolled, enrolled, locked, suspended — with the same status, body and comparable time (work is done on a fixed budget or queued). No email is sent to an address that has no eligible account |
| Context binding | A login challenge is bound to host, session and expiry; a code step from another host or session fails. Where one email holds roles in more than one account, the user chooses one explicit account context after the code is accepted; the session carries exactly one context |
| Eligibility at login | Membership, role, merchant status, billing status and tenant state are evaluated at the code step and again per request; a suspended merchant or a billing lock produces the existing restricted behaviour, never a silent success |
| Replay and drift | The accepted time step is stored and advanced atomically (`TotpProvider` with last time step); the adjacent step is tolerated; a reused code fails |
| Lockout without denial of service | Failures are counted per account and per source. The account-level lock is timed and short; repeated lockouts from unrelated sources do not extend indefinitely, so an attacker cannot keep a user out by guessing |
| Two-tab enrolment | The first valid confirmation wins and consumes the activation; the second tab receives the generic "start again" answer; two active secrets never exist |
| HR reset scope | HR resets an authenticator only for a member of the same merchant, never for themselves, never for a Merchant Administrator unless the owner allows it (DEC-04), with a fresh code and a reason; all session families of the target end |
| Super Administrator recovery | Never through HR or a merchant role. It goes through the internal approval path of E.6; while that authority is unavailable, recovery is denied |
| Revocation | Suspension, deactivation, role removal, reset and approval withdrawal end sessions immediately (E.7) |
| Rollout | `AUTH_LOGIN_MODE`: `magic_link` (today) → `dual` (both accepted; enrolment prompted) → `authenticator` (magic link only for activation and recovery). Each step is reversible by configuration; no secret is deleted on rollback |

Future acceptance tests (chapter M): identical response and timing band for all email-step cases (T-BE-030, T-BE-255); reused code fails (T-BE-031); cross-host challenge fails (T-BE-032); two-tab race leaves one credential (T-BE-256); HR cannot reset outside the merchant or for self (T-BE-051, T-BE-257); Super Administrator recovery denied while the authority is down (T-BE-063); suspended merchant at code step (T-BE-258); account-context choice for a multi-account email (T-BE-259).

### E.9 Approval for Citrus — Servana's dependency

The conflict in the Approval source (two domains, two login descriptions, no API) and the proposed verification contract are recorded once, in the Wallet Backend plan E.8. Servana uses the same contract shape with `requesting_application` = `servana`, `product` = `Servana by Citrus`, `requested_role` = `super_administrator`.

For Servana the dependency is **mandatory**, not a mode: a Super Administrator session exists only while the authority reports the exact-domain `citruslabs.co.ke` email as approved. There is no local allowlist alternative for production. Until a real, versioned Approval API with credentials and a signing method exists, the production binding denies every lookup (E.6), so no Approval-backed Super Administrator login is activated; development and tests use a stub that returns each status and error class. The `.limited` domain is not accepted (DEC-07).

---

## F. Domain features (backend-owned behaviour)

Each feature lists trigger, preconditions, workflow, validation, persistence, failure handling and acceptance. Work IDs refer to chapter L.

### F.1 Landing content and images (BE-02)
Trigger: content or selection change in `docs/landing_page/*.md` or `config/landing-image-selection.json`. Workflow: generators rebuild `content/generated` and image derivatives; public routes unchanged. Validation: generator `--check` fails on a missing image, duplicate image within a role's page, or missing alt text entry. Persistence: none in DB. Acceptance: all eight role pages resolve their five sections; legal and FAQ routes still return 200.

### F.2 Authenticator login, activation, reset, approval (BE-03…06)
As specified in chapter E. Transaction boundaries: code verification, timestep advance, challenge consumption and session creation commit together. Retries: client may resubmit a code; the same code after success is rejected as replay. Audit events: `auth.login.started` (no email in clear for ineligible), `auth.login.succeeded`, `auth.login.failed`, `auth.login.locked`, `auth.activation.sent`, `auth.authenticator.enrolled`, `auth.authenticator.reset`, `auth.approval.denied`.

### F.3 Onboarding state (BE-07)
Trigger: any authenticated navigation. Rule: `auth/me` (existing) gains PROPOSED field `setup: {required: bool, step: 'merchant_setup'|'authenticator'|null}` computed from `FirstTimeSetupProgress` (Merchant Administrator) and credential confirmation (all). Guard `EnsureFirstTimeSetupAccess` continues to block operational APIs for an incomplete Merchant Administrator. No table for "get started" progress is added; per-device companion state is retired. Acceptance: a completed user never receives `setup.required=true` without a state reason recorded in audit.

### F.4 Session context for header and profile (BE-08)
`auth/me` gains PROPOSED `profile_destinations: {my_profile: true, branch_profile: bool}` where `branch_profile` is true only if the resolved permissions include the existing Branch Profile key for the active branch. Destinations themselves stay behind their policies.

### F.5 Merchant-wide HR, Finance, Audit (BE-09, BE-11)
Preconditions: owner approval of the matrix change. Workflow: `MerchantUser::isBranchScoped()` returns false when every held role is in {merchant_admin, hr, finance, audit}; `TenantContext` then holds no branch restriction. Optional request context `X-Branch` (PROPOSED header carrying a branch ULID; `VERIFY_DURING_IMPLEMENTATION` against how `BranchContext` is conveyed today) narrows reads; a ULID outside the merchant → 404. Branch-owned **writes** must carry `branch_id`; omission → 422 `branch_required`. Login eligibility check 6 (branch assignment) is skipped for these roles. Lifecycle: branch status is read at query time, so a new branch appears immediately; suspended/deactivated branches are listed with status and are read-only for HR/Finance writes (422 `branch_inactive`). Consolidated endpoints: existing list/summary endpoints accept the filter; where a dashboard needs totals across branches a `group_by=branch` parameter returns per-branch rows plus a merchant total per currency. Acceptance: T-BE-090…097.

### F.6 Multiple roles (BE-10)
Data: `merchant_user_roles` (G.2). Rule service `RoleCompatibility` (PROPOSED) holds the approved incompatibility pairs (DEC-09); assignment that would create a forbidden pair → 422 `incompatible_roles`. Resolver: effective permissions = union of held roles' matrix entries, then existing per-user overrides and explicit denies. Maker-checker: `PaymentMakerCheckerGuard` already compares actors; it must continue to refuse the same user validating a payment they recorded regardless of roles (T-BE-102). Account experience: the user switches between role hosts with the existing context handoff; each host session carries one active role experience, permissions remain the union **only if DEC-09 allows**; safer default is "active role only" per host session.

### F.7 Documents (BE-12)
`DocumentViewModelBuilder` (PROPOSED, in `Invoicing` and `Receipts`) returns an immutable array: identifiers, dates (UTC + display zone), parties, lines, totals, payment summary, currency code and exponent, document reference. Both the JSON API used by the SPA and the PDF template read it. Invoice PDF: PROPOSED `POST /api/v1/invoices/{invoice}/pdf` (generate, async job like receipts) and `GET …/pdf/download-link` (signed, expiring), mirroring the subscription-invoice routes at `routes/api.php:374–380`. Filenames per 03.6 via `Content-Disposition`. Generation is read-only; a DB assertion test proves no financial row changes. Failure: renderer error → job fails, user sees retry; partial files are never stored. Stack decision DEC-06.

#### F.7.1 Document rendering — finding, view models and approval gate

**Finding.** The receipt PDF is produced today by `ReceiptDocumentRenderer` through `MinimalPdf::fromLines`, which writes text lines only (A.7). The approved designs need vector artwork, a logo, tables, colour bands and a status pill. So the designs cannot be met by extending the current writer. A layout-capable renderer is needed, which means a new dependency or a rendering service — a stop-and-ask item under the repository's governance (DEC-06). Until that decision, `SRV-BE-12` delivers the view models, the field map and the on-screen documents; the branded PDF stays behind the template-version flag and the existing text PDF remains the download.

**One immutable view model per document type** (`InvoiceDocumentView`, `ReceiptDocumentView`), built on the server from stored records at render time, containing display strings and the minor-unit numbers they came from. Screen, PDF and email all read the same view model; nothing is calculated in the browser.

| Design field (as drawn) | Invoice | Receipt | Source and rule |
|---|---|---|---|
| Brand header, "Generated using Servana by Citrus" | ✓ | ✓ | static asset; merchant logo only if the merchant uploaded one |
| Document number, issue date, due date | ✓ | receipt number, related invoice, issue date | stored numbers; dates in the merchant's time zone with the zone shown where a time appears |
| Branch | ✓ | ✓ | branch name on the record at issue time |
| Status pill | invoice payment status | "Payment Confirmed" only for a validated or Wallet-verified payment | never from a browser return or an unvalidated recording |
| Bill From / Merchant | name, address, phone, email | same | merchant profile snapshot; missing values are omitted, not invented |
| Bill To / Customer | name, phone, email | name, phone | only fields the viewer may see on the invoice today |
| Lines | service, description, quantity, unit price, line total | "Services Paid For" with amounts | invoice lines as stored. On a receipt for a part payment the design lists every invoice service; the heading must not imply those services were paid in full — wording and content need an owner ruling (DEC-25) |
| Totals | subtotal, discount, tax, grand total, amount paid, balance due | amount received, total cumulative payments, remaining invoice balance | stored totals. A tax line appears only when the invoice carries a tax amount; no tax field, rate or registration number is invented. The sample figures in the designs are illustrative and define no tax rule |
| Payment information | status, recorded method, recorded amount, payment reference, outstanding | receipt number, payment date and time, method, transaction reference, validated amount, currency | reference shown in the masked form used today; method shown as text. A third-party mark (the design uses an M-PESA wordmark) is used only with a licensed asset |
| Currency | ISO code with every amount | ✓ | from the record; an unknown currency is an error, never a fallback to KES |

**Receipt truth rules.** A receipt exists only for money that is validated (offline) or verified by a Wallet event or status read (online). It is issued once per payment; a reissue is marked as a reissue. Historical documents keep the currency, zone, merchant details and template version they were issued with.

**Format rules.** A4 portrait for PDF; rows flow to further pages with the table header repeated and totals kept together; file names are built from the document number only, with characters outside `[A-Za-z0-9._-]` replaced; downloads are private, signed and expiring.

**Approval gate.** All four designs were inspected (Frontend plan A.3) and are `REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL`. Pixel comparison against them is part of acceptance only after the owner confirms each as final.

Future tests: T-BE-120…126; T-BE-260 (unknown currency refuses to render); T-BE-261 (part-payment receipt content follows the DEC-25 ruling).

### F.8 Regional settings and currency (BE-13, BE-14)
Currency registry (G.4). Settings resolution: branch override → merchant setting → platform default (KES, `Africa/Nairobi`, `en-KE`). Changing currency: allowed only when the merchant/branch has no unpaid invoices and no open cash-up in the old currency; otherwise 409 `currency_change_blocked` listing counts. Stored amounts never change. Business date = UTC timestamp converted with the branch zone; cash-up, period locks and scheduled jobs iterate by zone. No conversion endpoint is built; reports return one total per currency (DEC-16).

#### F.8.1 Currency and time-zone inventory rules

`PRIOR_REPOSITORY_OBSERVATION`: 70 application and configuration files contain `Africa/Nairobi` and 13 contain `KES`; 21 and 43 SPA files respectively; `app/Enums/Currency.php` lists KES and USD; `config/servana.php` holds a business time zone. `CURRENT_REPOSITORY_OBSERVATION`: one silent KES fallback in `ReceiptDocumentRenderer`.

**First task of `SRV-BE-13` — classify every literal** into exactly one class before any change:

| Class | Meaning | Action |
|---|---|---|
| `default` | a platform default used when a merchant has not chosen | replace with the registry default; keep KES and Africa/Nairobi as the seeded defaults |
| `fixture` | test or seed data | leave; add fixtures for a second currency and zone |
| `logic` | code that assumes KES or Nairobi (formatting, rounding, date boundaries, validation) | replace with the record's currency or the merchant's zone |
| `fallback` | code that substitutes KES or Nairobi when a value is missing or unknown | remove; raise a handled error instead |
| `display` | fixed text such as "KES" in a label | read from the record |

**Monetary field inventory.** Every stored amount is an integer in minor units with its own currency code on the same row (or on its parent where the parent is immutable). The inventory lists each monetary table and confirms the pair; a table whose amounts lack a currency gains a `char(3)` column backfilled from the merchant's currency at the time of the record, never from today's setting.

**Precedence for the currency of a new record:** branch setting (if the owner allows per-branch currency) → merchant setting → platform default. The currency is copied onto the record and never re-derived.

**Rules.** Amounts in different currencies are never added, netted or compared; reports group by currency. No conversion exists (DEC-16). Changing a merchant's currency affects new records only; open invoices keep theirs; a merchant with open balances in the old currency sees both. Instants are stored in UTC; display and business-day boundaries use the merchant's IANA zone; daylight-saving gaps and overlaps follow the zone database; the Wallet currency registry controls minor-unit precision for online payments.

**Online-payment eligibility tuple.** A branch can offer online payment only when Wallet reports an available route for (merchant, method, currency, country) through `GET /api/v1/routes/quote` or `payment-eligibility`; otherwise the branch shows "not available for this currency" and creates nothing.

Future tests: T-BE-130…136, T-BE-140…143, T-BE-260.

### F.9 Guide (BE-15)
Lesson catalogue is static content shipped with the SPA; backend stores progress and decides eligibility. `GET /api/v1/guide/lessons` returns lesson keys whose `required_permissions` (declared in the catalogue manifest checked in CI) are all held by the user in the active context, plus progress. `PUT /api/v1/guide/progress/{lesson_key}` upserts `{status, last_step, language, catalogue_version}`; unknown key → 404; step beyond lesson length → 422. Role or branch change needs no migration: eligibility is computed per request. Completed history never grants access (T-BE-153).

### F.10 Branch payment mode and settings (BE-17)
Branch create/update requires `online_payments: 'on'|'off'`. Setting `on` does not make the branch live: state machine `off → setup_required → pending_provider_verification → ready → unavailable|off` mirrors Wallet §10.3(5). `ready` is set only from a Wallet eligibility response (H.2). Bulk toggle = one request listing branches, applied per branch with per-branch result. Switching off: no new online payments; existing online payments keep their refund and investigation actions.

### F.11 Online customer payment (BE-18, BE-19)
Preconditions: branch `ready`; invoice issued, unpaid balance > 0, currency supported by the route. Workflow: Front Office chooses "Request online payment" → Servana computes amount = outstanding balance (+ service charge line if rule applies, F.12) → Servana binds the effective FLOW B gateway-policy version and checks the chosen method is allowed (F.17) → `POST` to Wallet `payments` with `Idempotency-Key` = `inv:{invoice_ulid}:{sequence}`, reference `SRV-PAY-<ULID>` and the optional `gateway_policy_key`/`gateway_policy_version` → then requests an STK attempt or checkout session → stores `online_payment_requests` row (G.5) in `pending`. Result arrives by signed Wallet event (H.3); on `confirmed` a single transaction creates a payment record with method `online` and validation actor `system:wallet`, allocates to the invoice, and issues the receipt through the existing `ReceiptIssuer` (the receipt-after-validation DB rule is satisfied by the system validation event — DEC-18). `failed` → request closed, invoice unchanged. `unknown`/timeout → stays `pending_verification`; no second request for the same invoice until resolved or expired by Wallet. Amount or currency mismatch in the event → no allocation; exception row for Finance. Duplicate or out-of-order events → idempotent by event ID and monotonic status rank.

#### F.11.1 Two payment channels and the branch lifecycle

**Channel A — offline payment recorded in Servana.** Unchanged: Front Office records, Finance validates, a receipt follows validation. Wallet is not called and holds no record of it.

**Channel B — online payment through Wallet.** The customer pays the merchant through a provider; the provider settles the merchant; Wallet reports verified status. Servana never holds provider credentials, never receives provider callbacks and never marks a payment paid on its own.

The two channels share the invoice and receipt models and nothing else. An invoice can receive payments from both; each payment row carries its channel.

**Branch online-payment lifecycle** (`branches.online_payment_state`, proposed): `off` → `setup_pending` (mode switched on; price impact acknowledged) → `verification_pending` (Wallet has the merchant; provider verification outstanding) → `active` (Wallet eligibility says a route is available) → `temporarily_unavailable` (eligibility lost, provider paused, merchant status change) → `active` again, or → `deactivation_pending` (switch-off requested; in-flight payments finishing) → `off`. Only `active` shows the pay-online action. Every transition is audited; in-flight payments complete after switch-off and are still charged and receipted.

**Request data (maps to the frozen Wallet contract, H.2).** `external_reference` = Servana's payment-request ULID; `merchant_account_ref` = merchant ULID; `economic_purpose` = `MERCHANT_CUSTOMER_PAYMENT` (or `MERCHANT_BOOKING_DEPOSIT`, `MERCHANT_BALANCE_PAYMENT` where the invoice type says so); `expected_amount_minor`; `currency`; `commercial_policy_reference` and `commercial_policy_version` (registered with Wallet during onboarding); `metadata` carrying `branch_ref` and `invoice_ref`; `Idempotency-Key` derived from the payment-request row; since OD16 the optional additive `gateway_policy_key` = `customer_to_merchant` and `gateway_policy_version` = the version bound to the request (F.17) — never a provider identifier, provider account or destination (Wallet T-123).

**Duplicate prevention.** One open online payment request per invoice at a time; a new one needs the previous to be terminal. The requested amount cannot exceed the invoice balance less amounts already requested and not yet terminal. A double click, a retry after a timeout and a second device all resolve to the same request through the idempotency key.

**Customer-facing states.** `waiting_for_customer`, `checking` (Wallet answered `UNKNOWN` or nothing yet), `paid`, `part_paid`, `overpaid` (recorded in full; handled by the existing overpayment rule), `failed`, `expired`, `cancelled`. "Checking" never times out into "failed" by itself; it ends only on verified status.

**Inbound events.** Verified exactly as the Wallet verification guide requires (H.3). The receipt is created in the same transaction that applies a verified success, guarded by a unique key on the Wallet payment id, so a duplicate or replayed event cannot create a second receipt.

**Beneficiary distinction.** Money for the merchant's customers' invoices uses the `MERCHANT_*` purposes. Money the merchant owes Citrus (subscription, service charges) uses the `CITRUS_*` purposes on a separate request path owned by Billing. The two are never mixed in one request, report total or screen figure. Since OD16 each path binds its own Super Administrator policy: Billing's `CITRUS_*` payments bind `subscription_and_fees`; invoice payments bind `customer_to_merchant` (F.17).

### F.12 Service charges and merchant billing (BE-20)
Rule: `{mode: fixed|percentage, value, currency (fixed only), scope: platform|plan|merchant, effective_from, effective_to}`; activation by Super Administrator with step-up; overlapping active rules for the same scope are rejected. Calculation in minor units: percentage uses integer basis points on the pre-charge amount, rounded half-up to the currency's minor unit (rounding rule owner-confirmable); the charge is never part of its own base. Each confirmed online payment writes one `service_charge_entries` row (`charged`, then `billed` when placed on a merchant invoice, then `settled` when that invoice is paid; `reversed` on refund per policy). Billing run adds one line "Customer payment service charges" with per-branch breakdown to the merchant's next Citrus invoice; an entry can be attached to at most one invoice line (unique constraint). If a provider-native split is ever enabled for a route, entries for that route are created as `collected_at_source` and excluded from billing (prevents double recovery). Values and bearer are DEC-19.

#### F.12.1 Charge incidence and recovery schedule, with worked examples

**What is settled.** Change 14 asks for a Super Administrator-configured service charge on online customer payments, fixed or percentage, effective-dated. Wallet's governing documents make merchant gross settlement with separate Citrus billing the first-launch default: nothing is deducted from the customer's payment for Citrus, and Citrus bills the merchant.

**What is not settled (DEC-19, DEC-20, DEC-22).** The actual rate; whether the customer is shown and pays the charge on top or the merchant bears it; how it interacts with a merchant already on the percentage platform-fee billing mode; the refund and chargeback treatment; payment-mode prices and whether a switch is prorated. Charge rules therefore ship inactive, and no rule is activated with an invented value.

| Aspect | Planning position | Open point |
|---|---|---|
| Bearer | Merchant owes Citrus the charge | whether it may be passed to the customer as a disclosed line |
| Basis | Each confirmed online payment amount, before the charge; never the invoice total; never its own base | — |
| Calculation | Fixed: the rule's minor-unit value per confirmed payment. Percentage: `round_half_up(amount_minor × basis_points ÷ 10,000)` | rounding mode owner-confirmable |
| Collection | One line per period on the merchant's Citrus invoice, with a per-branch breakdown; paid as a `CITRUS_*` payment | billing period |
| Accounting | One `service_charge_entries` row per confirmed payment, tied to the rule version; an entry joins at most one invoice line | revenue-recognition point |
| Refund and chargeback | A compensating entry under the configured policy; never an edit | which policy (examples 3 and 4) |
| Existing billing modes | The charge and the percentage platform fee are not both assessed on one payment unless the owner says so; the system refuses to activate a rule for a merchant where the overlap is undefined | DEC-19 |
| Branch mode price | A switch takes effect at the next billing period; no proration is invented | DEC-22 |

**Worked examples — illustrative only.** The rates below are made up to show the arithmetic. They are not Servana's prices. Amounts are KES in minor units (cents); `R = 250` basis points; fixed alternative `F = 5,000`.

1. **Full payment.** Invoice 978,000; paid online in full. Charge = 978,000 × 250 ÷ 10,000 = **24,450**. With the fixed rule instead: **5,000**. The customer's receipt shows 978,000 paid. The merchant's next Citrus invoice carries 24,450.
2. **Partial payments.** Same invoice paid as 400,000 then 578,000. Charges 10,000 and 14,450; total 24,450. With three equal payments of 326,000: each 326,000 × 250 ÷ 10,000 = 8,150; total 24,450. Where a payment does not divide evenly — 333,333 gives 8,333.325, recorded as 8,333 — the charge stays per payment and is never recomputed at invoice level; the difference is at most half a minor unit per payment.
3. **Refund.** Payment 400,000 (charge 10,000); 100,000 refunded. Policy A (charge kept): no entry. Policy B (proportional): reversal = 10,000 × 100,000 ÷ 400,000 = **2,500**, net charge 7,500. Policy C (reverse only on full refund): no entry now; a later refund of the remaining 300,000 reverses the full 10,000.
4. **Chargeback.** Payment 400,000 (charge 10,000) lost in full to a chargeback. Under policy B or C the reversal is 10,000 and the net charge is 0; under policy A it stays 10,000. Any provider chargeback fee is the provider's amount, shown from Wallet evidence, borne as the provider contract says, and is not part of this charge.
5. **Mode switch during a period.** Illustrative branch prices: online off 300,000, online on 350,000 per month. Switched on at day 10 of 30. Planning position: this period stays 300,000; next period 350,000. If the owner chooses proration instead: 300,000 × 10 ÷ 30 + 350,000 × 20 ÷ 30 = 100,000 + 233,333 = **333,333** (the fraction rounds half-up). Payments confirmed while the mode was on are charged even if the mode is off when billing runs.
6. **Provider fee deducted before settlement.** Payment 400,000; the provider keeps an illustrative 1.5 % = 6,000 and settles 394,000 to the merchant. The invoice still shows 400,000 paid. The settlement view shows gross 400,000, provider fee 6,000, net 394,000, all from Wallet evidence. The Citrus charge is still 400,000 × 250 ÷ 10,000 = 10,000, billed separately. The merchant's position after both: 400,000 − 6,000 − 10,000 = 384,000.

If the percentage platform fee also applied at an illustrative 100 basis points, example 1 would add 9,780 for a combined 34,230 — the overlap the owner must rule on before either rule is active for the same merchant.

Future tests: T-BE-200…207; T-BE-262 (each example as a fixture, labelled illustrative); T-BE-263 (activation refused while the overlap is undefined).

### F.13 Refunds of online payments (BE-21)
Trigger: authorised user selects a confirmed online payment. Validation: amount ≤ refundable balance (confirmed amount − completed − pending refunds), reason required (min 5 characters), refund type offered only if Wallet reports the provider supports it. Workflow: create refund in `requested` using the existing Refunds aggregate → call Wallet refund operation (Wallet MVP-07) with idempotency key → `processing` → Wallet event → `completed` or `failed`. `unknown` holds the reserved amount. Receipt/invoice adjustments follow existing refund rules. No extra approval step by default; existing step-up for refund finalisation is kept unless DEC-21 removes it.

### F.14 Payment-mode pricing (BE-22)
Plan price gains a PROPOSED dimension `payment_mode` (`online_on`, `online_off`) per billing unit defined by DEC-22 (per branch or per merchant). `GET /api/v1/merchant/branches/{branch}/payment-mode/impact` returns current and resulting recurring price with effective date; the toggle request must echo the `impact_token` to prove the user saw it.

### F.15 Settlement visibility (BE-23)
Servana stores a read model only: destination (masked), provider name, schedule label, `editable_frequencies[]` (empty when provider-managed), and per-payment settlement status from Wallet events (`settlement_pending`, `settled`, `requires_attention`). A frequency change request is accepted only if the value is in `editable_frequencies`; it is forwarded to Wallet and shown as "requested" until Wallet confirms. Servana never schedules or triggers payouts.

**OD16 (OD.5) — requested versus provider-confirmed.** The offered values are exactly the `editable_frequencies` Wallet returns for the merchant's provider account under the effective FLOW B gateway (`GET /api/v1/merchant-accounts/{external_ref}/settlement-profile`); Servana never adds a cadence (no "instant payouts" unless the provider lists it). A request goes through `PUT …/settlement-preferences` `{frequency, source_authorization{actor_ref, at}, version}` and is shown as **Requested** beside the **Confirmed by provider** value until Wallet's profile changes; a request the provider declines shows "Not accepted by {provider}" with the confirmed value unchanged. When the Super Administrator moves FLOW B to another provider, each merchant's profile is re-read; a previously requested value the new provider does not offer is shown as "Not offered by {provider}" and nothing is mapped silently. Sales settlement stays the provider's; it is never a Citrus-funded payable (F.18). Tests: T-BE-230…233, T-BE-290, T-BE-291.

### F.16 Reporting (BE-24)
Read endpoints for the ten views in 14.11, all tenant-scoped, branch-filterable, grouped by currency, paginated, exportable through the existing export pipeline.
Since OD16 the settlement views keep **provider sales settlements** and **Citrus payables** (F.18) in separate tabs, totals and exports; they are never summed together or with Citrus charges.

### F.17 Payment gateway preferences — Super Administrator (SRV-BE-25; `OWNER_DIRECTIVE` OD16)

**Authority.** Servana's Super Administrator chooses, in Servana, the commercial gateway for two independent purposes: `subscription_and_fees` (FLOW A — a merchant pays Citrus Labs Limited for its subscription, platform fees and accrued service charges; Wallet purposes `CITRUS_*`) and `customer_to_merchant` (FLOW B — a customer pays the merchant; purposes `MERCHANT_*`; the provider settles directly to the merchant's verified account). The canonical policy lives in Servana (G.9). Wallet keeps a validated projection, publishes the eligible choices, executes payments and may block an unsafe route, but never edits Servana's choice (Wallet Backend A.5.1, F.4.1). The Wallet Owner chooses neither gateway.

**Who may change it.** Permission `platform.payment_gateway_preferences.manage` (D.6), held by a Super Administrator whose Approval for Citrus answer is current (E.6, E.9; re-checked at save; an outage refuses the change) and confirmed with a fresh authenticator code (D.4). No merchant role, branch role, Finance, Front Office or Personnel user can change it; merchant users see only the methods it allows. Approval conveys the role only; the permission, the code and the policy are Servana's.

| Field | Rule |
|---|---|
| `purpose_key` | `subscription_and_fees` or `customer_to_merchant`; separate rows, versions and histories |
| `environment` | `sandbox` or `production`, from configuration — never from the browser |
| `scope_kind`, `scope_id` | `product_default` in the first release; `merchant_override` or `branch_override` only after DEC-31 and Wallet's `application_policy_flags` allow it; an exception is a separate versioned row with its own reason |
| `legal_beneficiary` | derived, never chosen: `CITRUS_LABS_LIMITED` for `subscription_and_fees`; `PRODUCT_MERCHANT_ACCOUNT` for `customer_to_merchant` |
| `country_code`, `currency_code` | ISO codes; must match both entries and Servana's regional registry (F.8) |
| `payment_methods[]` | a subset of the methods both entries support, as Wallet names them (for example `mpesa_stk`, `card`) |
| `primary` | `{entry_id, provider_id, provider_account_ref}` of a `selectable` Wallet catalogue entry; `provider_id` is a label checked against the entry (`pesapal`, `safaricom_daraja`, `payhero_kenya` as Wallet proposes them) |
| `fallback` | optional and at most one; a different selectable entry with the same purpose family and beneficiary; Wallet uses it only before any provider submission |
| `effective_from` | UTC instant not earlier than now minus 5 minutes; shown in the administrator's zone |
| `version` | integer, strictly increasing per (purpose, scope, environment, currency) |
| `reason` | 10–500 characters; shown in history |
| `actor_user_id`, `step_up_at`, `approval_ref` | who authorised it, when the code was confirmed, the Approval answer reference (evidence only) |
| `capability_evidence` | the evidence level and date Wallet published for each chosen entry at save time |
| `paused` | new payments for this purpose stopped by the administrator; in-flight payments continue |
| `status` | `pending_second_approval` (only where DEC-32 requires it) → `pending_publication` → `pending_acknowledgement` → `scheduled` (acknowledged, effective later) or `active`; `rejected`; `active` → `superseded` or `revoked` |
| `content_hash`, `signature_key_id`, `wallet_policy_id`, `rejection_reasons[]` | integrity and Wallet's answer |

**Eligible choices.** Servana reads `GET /api/v1/provider-capabilities?purpose_key=…&currency=…&country=…&method=…` (Wallet H.1, H.7 family 14) and shows every entry; only `selectable` entries can be chosen. Reasons for a disabled entry: Wallet `capability_unverified` or `supported_by_adapter` → `unverified`; `temporarily_unavailable` → `unavailable`; `not_onboarded` → `not_onboarded`; `disabled` → `paused`; a beneficiary class other than the purpose's → `wrong_beneficiary`; a purpose family or method the purpose needs is not offered → `unsupported_for_purpose`. Provider type is shown: Pay Hero Kenya is an aggregator and Safaricom Daraja is direct; both may collect M-Pesa and are never merged. Pay Hero Kenya appears only as Wallet publishes it — never because a provider page advertises a service — and no Pay Hero payout capability is assumed. For `customer_to_merchant`, job `RefreshGatewayMerchantCompatibility` (J) asks Wallet, per merchant with online payments active, whether that merchant is onboarded on each candidate (`merchant_account_ref` parameter); the wizard shows counts with their "as of" time and the review lists branches that would become unavailable.

**Save sequence.** (1) Re-read the catalogue on the server; (2) check permission, Approval answer and code; (3) check every conflict below; (4) insert the new version with optimistic concurrency on the version the administrator started from (`409 gateway_policy_conflict` if another administrator saved first); (5) the outbox job publishes `PUT /api/v1/gateway-policies/{purpose_key}` with the signed canonical JSON (H.2) and `Idempotency-Key` = `gwp:{policy_ulid}`; (6) Wallet's `202` moves it to `pending_acknowledgement`; (7) `gateway_policy.acknowledged` moves it to `scheduled` or `active` and supersedes the previous version at `effective_from`; `gateway_policy.rejected` moves it to `rejected` with Wallet's reasons and the previous version stays in force. Nothing is called active before step 7.

**Conflicts (refused with a plain message, or reported from Wallet's rejection).** Provider missing merchant accounts (FLOW B: no merchant with online payments is onboarded on the primary → refused; partial coverage → warning listing the affected branches); wrong legal beneficiary; bank-only gateway when customers need M-Pesa (platform setting `required_customer_methods`, PROPOSED, default `mpesa_stk` for KES in Kenya); unsupported currency or country; expired capability evidence; fallback equal to primary or a second fallback; provider paused; concurrent edit (`409`); scope mismatch (environment, country or currency between policy and entries; or Wallet `invalid_scope`/403); Approval expired or unavailable; caller without the key.

**Pause and disable.** "Pause new payments for this purpose" takes effect at once in Servana (no new intent is created) and publishes a revocation tombstone so Wallet also refuses (`ROUTE_NOT_FOUND` + `NO_ELIGIBLE_ROUTE`). "Resume" publishes a new version with the chosen entries and needs a fresh code. Neither erases in-flight attempts, receipts, refunds or settlements.

**Binding at payment time.** `GatewayPolicyBinder` (PROPOSED) returns the effective version and the allowed methods for (purpose, scope, environment, currency). Billing's `CITRUS_*` payment path (existing subscription-payment code of Development Plan §55–58, `TO_VERIFY_IN_REPOSITORY`) and SRV-BE-18's `MERCHANT_*` path both store `gateway_policy_id` and `gateway_policy_version` on the intent and send `gateway_policy_key` and `gateway_policy_version` to Wallet (H.2). An intent never changes version: if Wallet answers `POLICY_VERSION_INVALID` with `error.reason_code` `GATEWAY_POLICY_STALE`, the intent closes `cancelled` ("Payment settings changed — request the payment again") and nothing is recorded as paid. Methods offered = the policy's methods ∩ the merchant's Wallet eligibility; no Servana request field names a provider.

**When Wallet blocks a route.** `gateway_route.suspended` marks the affected purpose `route_suspended` and shows whether the fallback carries payments (`fallback_eligible`); new-payment refusals `ROUTE_INACTIVE` + `GATEWAY_UNAVAILABLE` show "Online payment is temporarily unavailable" and `ROUTE_NOT_FOUND` + `NO_ELIGIBLE_ROUTE` show "Online payment isn't set up for this payment type". The policy is not changed. `gateway_policy.attention_requested` creates a Super Administrator notification with Wallet's reason; nothing changes automatically. `gateway_route.restored` clears the state.

**Dashboard.** One Super Administrator widget "Payment gateways" (purpose, provider, status) linking to the page, and one alert for `rejected`, `route_suspended` or `attention_requested`; no duplicate shortcut controls.

Future tests: T-BE-270…T-BE-289.

### F.18 Citrus-funded merchant payables and payout preferences (SRV-BE-26; `OWNER_DIRECTIVE` OD16; `NOT_ACTIVATABLE` until DEC-30)

**Two domains kept apart.** (1) *Provider-managed sales settlement* (FLOW B; F.15, SRV-BE-23): the merchant's own customer money, settled by the provider; the merchant may only request a frequency the provider offers. (2) *Citrus-funded payables* (FLOW C; this section): money Citrus Labs Limited itself owes a merchant under a defined programme, paid from Citrus's own funds through Wallet. Neither ever pays the other; a refund of a customer sale is a provider/customer refund (F.13) and is never taken from a payable.

**Activation gate.** No Servana scope document defines a Citrus payable to merchants, so no programme exists and this section is buildable but not activatable. A programme can be enabled only after the owner records (DEC-30): its name and legal basis (contract or published terms); the entitlement rule — which audited Servana events create an obligation and how the amount is computed in integer minor units; currency; fee bearer for payout charges (DEC-33); tax treatment; allowed cadences and cut-offs; and Wallet's Citrus funding route (Wallet `WLT-BE-08.9`, Wallet DEC-33). Revenue sharing, pooled settlement and forwarding of customer money are not programmes and are refused. Flag `CITRUS_PAYABLES` defaults off.

**Who does what.** Super Administrator: enables or pauses a programme and sets its allowed cadences (`event_driven`, `daily`, `weekly`, `fortnightly`, `monthly` — each only where Wallet's schedule contract supports it, Wallet F.12.2) and cut-off rules (`platform.payout_programmes.manage`) — never a Wallet credential, funding source or payout provider. Merchant Administrator: chooses one allowed cadence and local cut-off day and time (`merchant.payout_preferences.manage`) and sees its own masked beneficiary, scheduled occurrences, estimates, held items, statuses, failures and reconciliation. Finance and Audit: read (`merchant.payables.view`). Branch Manager: nothing unless an existing key expressly delegates it (none does). Front Office and Personnel: nothing.

**Payout preference** (`merchant_payout_preferences`, G.10): `not_offered` (no programme) → `unset` → `active` (version n) → `active` (version n + 1) …; `paused_by_programme`; `suspended` (merchant suspended). A new version applies to occurrences not yet authored; it never re-dates an authored or submitted occurrence and never backdates.

**Beneficiary.** The merchant's own legal entity only, held as a Wallet recipient (`PUT /api/v1/recipients/{external_ref}`, Wallet H.1). Servana forwards the destination the Merchant Administrator enters straight to Wallet and keeps only Wallet's masked echo and recipient version; a change is a new version (fresh code) that Wallet verifies with cooling-off; nothing is edited in place; a third party's account is refused.

**Obligations** (`payable_obligations`): `accrued` → `held` (dispute, missing beneficiary, compliance) → `included` (in an authored snapshot) → `distributed` (Wallet item confirmed) → `reconciled`; `void` when the underlying event is refunded, voided or reversed before inclusion; after inclusion a reversal raises an exception for Finance and Citrus's decision, never an automatic claw-back.

**Occurrences** (`payable_occurrences`): computed in the merchant's IANA zone (F.8, SRV-BE-14) and stored in UTC; daylight-saving gaps follow the Wallet rule (a skipped local time runs at the next valid instant); at the cut-off Servana freezes an **approved payable snapshot** — obligation ids, amounts, total, currency, beneficiary version, programme version — with a `content_hash`; integer minor units ≥ 0; a zero total is not sent; the snapshot is immutable.

**Instruction to Wallet.** One occurrence per merchant per due time with one item (the merchant's own recipient). Servana syncs the schedule (`PUT /api/v1/distribution-schedules/{source_ref}`, `source_ref` = the payout-preference ULID, `recurrence` per Wallet F.12.1 and F.12.2 — fortnightly is `weekly` with `interval` 2), then sends each occurrence (`POST /api/v1/distribution-schedules/{source_ref}/occurrences`) with `product_application`, `environment`, `legal_funding_entity` = `CITRUS_LABS_LIMITED`, `funding_account_reference` = the reference Wallet assigned to the programme (never a bank detail), `funding_purpose` = the programme's registered purpose, `schedule_id`, `schedule_version`, `due_occurrence`, `source_obligation_reference` = the snapshot ULID, `beneficiary_version`, `items[{recipient_account_token, amount_minor, currency}]`, `total_minor`, `requested_at`, `idempotency_key` = `pay:{occurrence_ulid}`, `content_hash`, `correlation_id`. Wallet validates funds, mandate, recipient and limits and chooses the Citrus-funded rail through its Owner. Servana never calls a bank or provider, never shows an "available balance" and never cancels a submitted transfer (Wallet's cancel only releases unsent items).

**Merchant-visible statuses (projection of signed Wallet events and `GET …/occurrences/{occurrence_id}`).**

| Servana status | From Wallet | Merchant wording |
|---|---|---|
| `scheduled` | occurrence accepted; readiness not yet evaluated or `ready` before the due time | "Scheduled for {date}" |
| `awaiting_funds` | `awaiting_funds` | "Waiting for funds" |
| `awaiting_provider` | `awaiting_provider_enablement`, `awaiting_external_approval` | "Waiting for the payout provider" |
| `processing` | `processing`; item `pending` or `processing` | "Being paid" |
| `completed` | item `confirmed` | "Paid" (reference shown only now) |
| `failed` | item `failed` | "Not paid — {reason}" |
| `unknown` | item `unknown` | "Outcome not confirmed — it will not be sent again" |
| `reconciled` | run `reconciled` | "Paid and reconciled" |
| `held` | item held (`NAME_MISMATCH`, compliance hold) | "On hold — Citrus is checking" |
| `cancelled` | cancelled before submission | "Cancelled — {reason}" |

**Negative conditions (OD16 §4.3), each refused or held before anything is sent unless stated.**

| Condition | Servana result | Test |
|---|---|---|
| Product-merchant mismatch (obligation or recipient of another merchant) | refused; nothing authored | T-BE-298 |
| Third-party bank account not approved | recipient refused; preference cannot be saved | T-BE-314 |
| Duplicate occurrence (scheduler fires twice) | one occurrence by unique key; one Wallet call by idempotency key | T-BE-297 |
| Double authorisation of one snapshot | row lock + unique key: one instruction | T-BE-312 |
| Amount in the wrong currency | refused before Wallet | T-BE-311 |
| Total not equal to the sum of items | refused before Wallet (Wallet also refuses) | T-BE-296 |
| Fee bearer not defined | programme cannot be enabled | T-BE-304 |
| Retroactive schedule edit | refused; changes apply to future unreserved occurrences | T-BE-299 |
| Beneficiary swap mid-run | run keeps the pinned version; new destination only after verification | T-BE-301 |
| Provider lacks bank-to-merchant capability; corporate bank unlinked; mandate absent | `awaiting_provider` or `awaiting_funds` with the reason; nothing invented | T-BE-310 |
| Provider accepted but no final result | `processing` or `unknown`; never "Paid" | T-BE-309 |
| Late success after failure | Wallet's final state shown with a reconciliation note; no second obligation | T-BE-307 |
| Partial batch (several merchants due together) | each merchant sees only its own occurrence status | T-BE-308 |
| Insufficient funds | `awaiting_funds`; no partial preference | T-BE-310 |
| Refunded or voided underlying obligation | `void` before inclusion; exception after inclusion | T-BE-295 |
| Merchant suspended | no new occurrence; in-flight items resolve | T-BE-302 |
| Stale authenticator code | `403 step_up_required` | T-BE-303 |
| Legal-entity confusion | funder is always `CITRUS_LABS_LIMITED`; never `GLASOFT_LIMITED`; no One by Glasoft merchant involved | T-BE-313 |
| Customer-sale refund drawn from a payable | no such path | T-BE-305 |

Future tests: T-BE-292…T-BE-314.

---

## G. Database design

All new objects are PROPOSED. Shipped migrations are never edited (`CLAUDE.md` §6.12); changes are additive with backfill, then contract in a later release. Money is `bigint` minor units with a `char(3)` currency.

### G.1 Existing tables touched
`magic_login_tokens` (+`purpose varchar(16) not null default 'login'`, CHECK in list); `merchant_users` (role retained as primary); `merchant_branches` (+ regional overrides, + `online_payments_state`); `merchants` (+ regional settings); `mfa_credentials` (no change expected; `VERIFY_DURING_IMPLEMENTATION` that `last_timestep` exists).

### G.2 `merchant_user_roles`
`id`; `merchant_user_id` FK cascade; `merchant_id` (denormalised for tenancy scope, composite FK with `merchant_user_id`); `role varchar(20)` CHECK same list as `merchant_users.role`; `assigned_by` FK users; `created_at`. Unique `(merchant_user_id, role)`. Index `(merchant_id, role)`. Backfill: one row per existing membership from `role`. Rollback: table can be ignored by flag.

### G.3 `login_challenges`
As in E.3. Index on `expires_at` for pruning. No tenant key (pre-authentication); contains no secret.

### G.4 Currency registry and regional settings
`currencies`: `code char(3) pk`, `exponent smallint` (0–3), `symbol varchar(8)`, `name`, `active bool`. Seed: KES 2, USD 2, EUR 2, GBP 2, UGX 0, TZS 2, NGN 2, ZAR 2, CAD 2, AUD 2, AED 2 (exponents per ISO 4217; verify at implementation). `merchants`: `country_code char(2)`, `currency_code char(3)` FK, `timezone varchar(64)` (validated against the IANA list), `date_format varchar(16)` CHECK in (`DD/MM/YYYY`,`MM/DD/YYYY`,`YYYY-MM-DD`), `time_format char(2)` CHECK in (`12`,`24`), `number_locale varchar(12)`; all backfilled to `KE`,`KES`,`Africa/Nairobi`,`DD/MM/YYYY`,`24`,`en-KE` then set NOT NULL. `merchant_branches`: same columns nullable (override). Monetary tables: audit each for a currency column; add `currency_code` default `KES` where missing (`VERIFY_DURING_IMPLEMENTATION`, list produced by task BE-13.1).

### G.5 Online payments
`online_payment_requests`: `id`, `ulid` unique, `merchant_id`, `branch_id`, `invoice_id`, `wallet_payment_ref varchar(40)` unique, `wallet_payment_id` nullable, `amount_minor`, `service_charge_minor`, `currency_code`, `method varchar(24)`, `status` CHECK in (`pending`,`processing`,`pending_verification`,`confirmed`,`failed`,`expired`,`cancelled`), `last_event_rank smallint`, `initiated_by`, timestamps. Partial unique index: one non-terminal request per `invoice_id`. `wallet_inbound_events`: `event_id varchar(64)` unique, `type`, `payload jsonb`, `signature_key_id`, `received_at`, `processed_at`, `result`. Tenant columns present on both for `BelongsToMerchant`. OD16: `online_payment_requests` gains `gateway_policy_id` (FK to G.9, not null for new rows once SRV-BE-25 is live) and `gateway_policy_version int`; both immutable after insert (trigger); status gains `cancelled` reason `policy_stale`. Billing's subscription-payment rows gain the same two columns (`TO_VERIFY_IN_REPOSITORY` for the table name).

### G.6 Service charges
`service_charge_rules`: `id`, `scope_type`, `scope_id` nullable, `mode` CHECK, `value_bps int` nullable, `value_minor bigint` nullable, `currency_code` nullable, `effective_from`, `effective_to` nullable, `status` (`draft`,`active`,`retired`), `activated_by`, timestamps; exclusion constraint preventing overlapping active periods per scope. `service_charge_entries`: `id`, `merchant_id`, `branch_id`, `online_payment_request_id` unique, `rule_id`, `amount_minor`, `currency_code`, `status` CHECK in (`charged`,`billed`,`settled`,`reversed`,`collected_at_source`), `subscription_invoice_line_id` nullable unique, timestamps. Append-only status history via existing audit triggers.

### G.7 Settlement read model, guide progress
`branch_settlement_profiles`: `branch_id` unique, `provider_label`, `destination_masked`, `schedule_label`, `editable_frequencies jsonb`, `requested_frequency`, `confirmed_frequency`, `wallet_version int`, `synced_at`. `payment_settlement_statuses`: `online_payment_request_id` unique, `status`, `provider_settlement_ref`, `reported_at`. `guide_progress`: `user_id`, `role`, `branch_id` nullable, `lesson_key varchar(80)`, `catalogue_version int`, `last_step smallint`, `status` CHECK in (`started`,`completed`), `language char(2)`, timestamps; unique `(user_id, role, lesson_key)`.

### G.8 Locks and idempotency
Row lock on invoice during allocation; unique keys above are the durable guarantees; Redis locks are optimisation only. Financial POSTs keep the existing `Idempotency-Key` middleware (`EnsureIdempotentRequest`).

### G.9 Gateway preferences (OD16; PROPOSED)

`payment_gateway_policies`: `id`; `ulid` unique; `environment varchar(12)` CHECK in (`sandbox`,`production`); `purpose_key varchar(32)` CHECK in (`subscription_and_fees`,`customer_to_merchant`); `scope_kind varchar(20)` CHECK in (`product_default`,`merchant_override`,`branch_override`); `scope_id` nullable (merchant or branch ULID); `version int`; `status varchar(28)` CHECK in (`pending_second_approval`,`pending_publication`,`pending_acknowledgement`,`scheduled`,`active`,`rejected`,`superseded`,`revoked`); `legal_beneficiary varchar(32)`; `country_code char(2)`; `currency_code char(3)` FK `currencies`; `payment_methods jsonb`; `primary_entry_id`, `primary_provider_id`, `primary_provider_account_ref`; `fallback_entry_id`, `fallback_provider_id`, `fallback_provider_account_ref` (nullable); `effective_from timestamptz`; `reason text`; `actor_user_id` FK; `second_approver_user_id` nullable FK; `step_up_at timestamptz`; `approval_ref varchar(80)`; `capability_evidence jsonb`; `paused bool default false`; `canonical_json jsonb`; `content_hash char(64)`; `signature_key_id varchar(40)`; `wallet_policy_id varchar(40)` nullable; `rejection_reasons jsonb`; `acknowledged_at`, `superseded_at` nullable; timestamps. Constraints: unique (`environment`,`purpose_key`,`scope_kind`,`scope_id`,`currency_code`,`version`); partial unique index — one `active` row per (`environment`,`purpose_key`,`scope_kind`,`scope_id`,`currency_code`); partial unique index — at most one row in `pending_second_approval`, `pending_publication` or `pending_acknowledgement` per the same key; `fallback_entry_id <> primary_entry_id`; rows are append-only (an UPDATE may change only `status`, `wallet_policy_id`, `rejection_reasons`, `acknowledged_at`, `superseded_at`, `paused`, enforced by trigger). `gateway_merchant_compatibility`: `merchant_id`, `entry_id`, `onboarded bool`, `checked_at`; unique (`merchant_id`,`entry_id`). The policy-signing secret lives in the secrets store (K), never in a table.

### G.10 Citrus payables (OD16; PROPOSED; behind `CITRUS_PAYABLES`)

`payout_programmes`: `id`, `key` unique, `name`, `legal_funder` CHECK = `CITRUS_LABS_LIMITED`, `funding_purpose`, `wallet_funding_reference`, `entitlement_rule_ref`, `currency_code`, `allowed_cadences jsonb`, `cutoff_rules jsonb`, `fee_bearer` (null blocks enablement), `decision_ref` (DEC-30 record), `status` CHECK in (`not_enabled`,`enabled`,`paused`), `enabled_by`, timestamps. `merchant_payout_preferences`: `id`, `ulid`, `merchant_id`, `programme_id`, `cadence` CHECK in (`event_driven`,`daily`,`weekly`,`fortnightly`,`monthly`), `cutoff_local_time time`, `cutoff_weekday smallint` nullable, `cutoff_monthday smallint` nullable, `timezone varchar(64)`, `recipient_external_ref`, `beneficiary_version int`, `destination_masked varchar(16)`, `version int`, `status` CHECK in (`unset`,`active`,`paused_by_programme`,`suspended`), `set_by`, `step_up_at`, timestamps; unique (`merchant_id`,`programme_id`,`version`); one current row per (`merchant_id`,`programme_id`). `payable_obligations`: `id`, `merchant_id`, `branch_id` nullable, `programme_id`, `source_event_type`, `source_event_id` unique per programme, `amount_minor bigint` CHECK ≥ 0, `currency_code`, `status` CHECK in (`accrued`,`held`,`included`,`distributed`,`reconciled`,`void`), `occurrence_id` nullable, timestamps. `payable_occurrences`: `id`, `ulid`, `merchant_id`, `programme_id`, `preference_version`, `due_at timestamptz`, `timezone`, `snapshot jsonb`, `total_minor bigint` CHECK > 0, `currency_code`, `content_hash char(64)`, `idempotency_key` unique, `wallet_occurrence_id` nullable unique, `status` CHECK in (`scheduled`,`awaiting_funds`,`awaiting_provider`,`processing`,`completed`,`failed`,`unknown`,`reconciled`,`held`,`cancelled`), `provider_reference_masked` nullable, `last_event_at`, timestamps; unique (`merchant_id`,`programme_id`,`due_at`). Snapshot and totals immutable after insert (trigger). Every status change is audited with actor or Wallet event id.

---

## H. API and contracts

### H.1 Servana API additions (all PROPOSED, `/api/v1`, existing error envelope, named rate limiters)

| Verb and path | Auth / permission | Request | Response | Errors |
|---|---|---|---|---|
| `POST auth/login/start` | public; `throttle:login-start` | `email` | 202 `{next:'code'}` always | 422 malformed email; 429 |
| `POST auth/login/verify` | public + pending challenge; `throttle:login-verify` | `code` (6 digits) | 200 session + `redirect` | 422 `invalid_or_expired_code`; 423 `login_locked`; 429 |
| `POST hr/staff/{user}/authenticator-reset` | `staff.authenticator.reset` + step-up | `reason` | 202 | 404 out of tenant; 403; 409 already pending |
| `GET auth/me` (existing, extended) | session | — | + `setup`, `profile_destinations`, `roles[]`, `regional` | — |
| `GET/PUT merchant/regional-settings`, `GET/PUT branches/{branch}/regional-settings` | `merchant.regional.manage` | fields in G.4 | settings + `effective` | 409 `currency_change_blocked`; 422 |
| `POST invoices/{invoice}/pdf`, `GET invoices/{invoice}/pdf/download-link` | existing invoice view policy | — | 202 / signed URL | 404, 403 |
| `GET guide/lessons`, `PUT guide/progress/{lesson_key}` | session | F.9 | F.9 | 404, 422 |
| `PUT branches/{branch}/payment-mode`, `POST merchant/branches/payment-mode` (bulk) | `branch.payments.configure` + step-up | `online_payments`, `impact_token` | state per branch | 409 `impact_token_stale`; 422 |
| `GET branches/{branch}/payment-settings` | `branch.payments.configure` or `merchant.settlement.view` | — | state, provider label, masked destination, schedule, editable frequencies | — |
| `POST invoices/{invoice}/online-payments` | `payments.online.initiate`; `Idempotency-Key` | `method`, `customer_msisdn?` | 201 request + `checkout_url?` | 409 `payment_in_progress`; 422 `branch_not_ready`, `currency_unsupported`; 503 `method_unavailable` |
| `GET online-payments/{request}` | invoice view policy | — | status, timestamps | — |
| `POST online-payments/{request}/refunds` | `payments.online.refund`; `Idempotency-Key` | `amount_minor`, `reason` | 201 refund `requested` | 422 `exceeds_refundable`, `refund_type_unsupported` |
| `POST integrations/wallet/events` | Wallet signature (H.3); `throttle:wallet-events` | Wallet event envelope | 204 | 401 bad signature; 409 never (duplicates return 204) |
| `GET/POST/… platform/service-charge-rules`, `…/payment-mode-pricing` | platform keys + step-up | G.6 fields | rule | 409 overlap |
| `GET merchant/online-payments`, `…/settlements`, `…/service-charges` | view keys | filters: branch, date, status, currency | paginated, totals per currency | — |
| `GET platform/payment-gateways` | `platform.payment_gateway_preferences.view` | `environment?` | both purposes: effective, scheduled and pending versions; route state; fallback in use; history summary | — |
| `GET platform/payment-gateways/{purpose}/candidates` | `platform.payment_gateway_preferences.manage` | `currency`, `country`, `method?`, `scope?` | Wallet catalogue entries with `selectable`, Servana reason code, provider type, evidence date, merchant compatibility counts and their time | 503 `wallet_unavailable` (nothing selectable) |
| `POST platform/payment-gateways/{purpose}/versions` | `…manage` + fresh code + current Approval answer; `Idempotency-Key` | `base_version`, `scope`, `currency`, `country`, `payment_methods[]`, `primary_entry_id`, `fallback_entry_id?`, `effective_from`, `reason` | 201 version `pending_publication` (or `pending_second_approval`) | 409 `gateway_policy_conflict`; 422 `entry_not_selectable` (with reason), `wrong_beneficiary`, `fallback_same_as_primary`, `currency_unsupported`, `required_method_missing`, `no_onboarded_merchant`; 403 `step_up_required`, `approval_unavailable` |
| `POST platform/payment-gateways/{purpose}/versions/{version}/confirm` | second approved Super Administrator (only where DEC-32 requires) + fresh code | — | version `pending_publication` | 403 same person as creator |
| `POST platform/payment-gateways/{purpose}/pause`, `…/resume` | `…manage` + fresh code | `reason` | purpose state | 409 already paused or active |
| `GET platform/payment-gateways/{purpose}/history` | `…view` | page | versions with actor, effective time, values, evidence, outcome, rejection reasons | — |
| `GET platform/payout-programmes`, `PUT …/{programme}` | `platform.payout_programmes.manage` + fresh code | allowed cadences, cut-offs, status | programme | 409 `programme_gate_missing` (DEC-30 record, fee bearer or Wallet funding reference absent) |
| `GET merchant/payout-preferences`, `PUT merchant/payout-preferences/{programme}` | `merchant.payout_preferences.manage` + fresh code; `Idempotency-Key` | `cadence`, `cutoff_local_time`, `cutoff_weekday?`, `cutoff_monthday?`, `base_version` | preference + next due dates | 409 `payout_programme_not_enabled`, `payout_preference_conflict`; 422 `cadence_not_allowed` |
| `POST merchant/payout-preferences/{programme}/destination` | `merchant.payout_preferences.manage` + fresh code | destination details (forwarded to Wallet, not stored) | recipient `pending_verification` with masked echo | 422 `third_party_account_refused` |
| `GET merchant/payables`, `GET merchant/payables/occurrences/{occurrence}` | `merchant.payables.view` | branch, period, status | obligations and occurrences with statuses of F.18 | — |

### H.2 Servana → Wallet (consumer of the Wallet contract)

Servana is a consumer of the Wallet contract `wallet-product-api/v1-phase17` (Wallet Backend plan H.6; `CURRENT_REPOSITORY_OBSERVATION` of the frozen OpenAPI). It authenticates with an OAuth client-credentials token from `POST /oauth/token` (one client per environment, tokens up to 60 minutes, scopes `merchant_accounts:read|write`, `payments:read|write`) and sends `Idempotency-Key` on every write and `X-Correlation-ID` on every call.

**Field map, Servana → Wallet (existing contract names; this replaces the names in the earlier draft).** `external_ref` (path) = merchant ULID. Merchant sync body: `event_id`, `status_version` (monotonic), `effective_at`, `status` (`ACTIVE`, `PAYMENTS_SUSPENDED`, `SETTLEMENTS_SUSPENDED`, `REFUNDS_ONLY`, `OFFBOARDING`, `CLOSED`, `COMPLIANCE_HOLD`), `display_name`, `notification_contact`. Payment create: `external_reference`, `merchant_account_ref`, `economic_purpose`, `expected_amount_minor`, `currency`, `commercial_policy_reference`, `commercial_policy_version` (all required), plus optional `customer_reference`, `description`, `expires_at`, `metadata`. STK attempt: `phone_number` (Kenyan format), optional `amount_minor`, `currency`. Hosted checkout: `return_url`, `cancel_url` (https, on an allow-listed Servana host), optional customer contact fields. Purposes: `MERCHANT_CUSTOMER_PAYMENT`, `MERCHANT_BOOKING_DEPOSIT`, `MERCHANT_BALANCE_PAYMENT`, `MERCHANT_CANCELLATION_FEE` for a merchant's customer invoices; `CITRUS_SUBSCRIPTION_FEE`, `CITRUS_PLATFORM_FEE`, `CITRUS_USAGE_FEE`, `CITRUS_COMMISSION_INVOICE`, `CITRUS_ONBOARDING_FEE` for Citrus billing. A branch is not a Wallet contract field today; `branch_ref` and `invoice_ref` travel in `metadata` and Servana keeps its own mapping from `external_reference` to branch and invoice, so nothing depends on Wallet echoing them.

Wallet answers with `payment_id`, `payment_reference` (`SRV-PAY-<ULID>`), `status`, `settlement_status`, `execution.permitted` and `checkout_required`. Errors arrive in `error {code, message, remediation, correlation_id, retryable, retry_after, fields, resource_state}`; Servana maps `retryable` and the code to user states (H.5) and never shows the raw message to customers.

Refund, settlement-profile and settlement-preference operations do not exist in the frozen contract; they are proposed in the Wallet Backend plan (H.7 families 8 and 9; work IDs WLT-BE-07.x, WLT-BE-06.7–06.8). Servana codes against them only after Wallet publishes the additive revision (Wallet H.11); until then refunds of online payments and the settlement-preference control stay disabled in Servana.

**OD16 additions (all proposed in the revised Wallet plan; Servana codes against each only after Wallet publishes it in the H.11 revision with new hashes).** Additional OAuth scopes: `gateway_policies:read|write`, `distributions:read|write`, `recipients:write`. Frozen names keep their meaning: `external_reference`, `expected_amount_minor`, `economic_purpose`, `commercial_policy_reference` and `commercial_policy_version` are still required and still mean what H.2 says; the gateway fields are optional additions.

| Servana use | Wallet operation (Wallet H.1, H.7) | Servana sends | Servana expects |
|---|---|---|---|
| show eligible gateways | `GET /api/v1/provider-capabilities` (family 14) | `purpose_key`, `currency`, `country`, `method`, optional `merchant_account_ref` | entries with `selectable`, state, reason, evidence, limits, `provider_type` |
| publish a policy version | `PUT /api/v1/gateway-policies/{purpose_key}` (family 15) | canonical JSON below; headers `X-Product-Policy-Key-Id`, `X-Product-Policy-Timestamp`, `X-Product-Policy-Signature`; `Idempotency-Key` | `202 {policy_id, version, status: pending_validation}`; later `gateway_policy.acknowledged` or `.rejected` |
| read Wallet's projection | `GET /api/v1/gateway-policies[/{purpose_key}]` | — | effective and pending versions; used by the nightly consistency check (J) |
| bind a payment | `POST /api/v1/payments` (family 3) | existing required fields + `gateway_policy_key`, `gateway_policy_version` | existing answer; `POLICY_VERSION_INVALID` + `GATEWAY_POLICY_STALE`, `ROUTE_INACTIVE` + `GATEWAY_UNAVAILABLE`, `ROUTE_NOT_FOUND` + `NO_ELIGIBLE_ROUTE` mapped in H.5 |
| payable schedule and occurrences | `PUT /api/v1/distribution-schedules/{source_ref}`, `POST …/occurrences`, `GET …/occurrences/{id}`, `POST …/occurrences/{id}/cancel` (families 12, 16) | F.18 fields | readiness, run and item states; signed events |
| payable recipient | `PUT /api/v1/recipients/{external_ref}` (family 12) | the merchant's destination, forwarded | recipient `pending_verification` → verified, masked echo, version |

Policy signature: HMAC-SHA256 with the policy-signing key Wallet issues to Servana at onboarding, over `PUT`, path, `X-Product-Policy-Timestamp` and the SHA-256 of the exact body, joined by line feeds; the key sits in the secrets store and rotates with a 7-day overlap (Wallet F.4.1). Sanitised Servana example (FLOW B):

```json
{
  "purpose_key": "customer_to_merchant",
  "version": 3,
  "scope": {"kind": "product_default"},
  "effective_from": "2026-12-01T06:00:00Z",
  "currency": "KES",
  "country": "KE",
  "methods": ["mpesa_stk"],
  "primary": {"entry_id": "cat_01JD…PESAPAL", "provider_id": "pesapal"},
  "fallback": {"entry_id": "cat_01JD…DARAJA", "provider_id": "safaricom_daraja"},
  "authorized_by": {"actor_ref": "srv-usr-01J…", "role": "product_super_administrator", "step_up_at": "2026-11-28T09:14:03Z", "approval_grant_ref": "apr-…"},
  "reason": "Merchants asked for PesaPal STK with direct settlement"
}
```

The same document shape with `"purpose_key": "subscription_and_fees"` carries Citrus's own receivable entries. Servana never sends a provider account number, destination, funds-flow model or custody model.

### H.3 Wallet → Servana events

The scheme is owned by the Wallet Backend plan H.2 and is read here from the same sources (`CURRENT_REPOSITORY_OBSERVATION`). Servana's receiver must do exactly this, in order:

1. Accept `POST` with `Content-Type: application/json`, body at most 64 KiB, on one dedicated route that is outside the session and CSRF middleware and inside its own rate limiter.
2. Require each of the eight headers exactly once: `X-Wallet-Key-Id`, `X-Wallet-Timestamp`, `X-Wallet-Nonce`, `X-Wallet-Event-Id`, `X-Wallet-Event-Type`, `X-Wallet-Event-Version`, `X-Wallet-Content-Sha256`, `X-Wallet-Signature`.
3. Check that the SHA-256 of the raw body bytes equals `X-Wallet-Content-Sha256` before parsing JSON.
4. Reject when `|now − X-Wallet-Timestamp|` exceeds 300 seconds.
5. Look up the key id among Servana's own keys for this environment: the active key, or a retiring key within its 7-day overlap. Unknown, revoked or expired → reject.
6. Build the canonical string — `POST`, request path, timestamp, nonce, content hash, event id, event type, event version, joined by line feeds with no trailing line feed — compute HMAC-SHA256 with the secret, and compare with `X-Wallet-Signature` in constant time.
7. Reject a nonce already accepted inside the window; keep accepted nonces at least as long as the window.
8. Check that `environment`, `product` (`SRV`) and `merchant_account.reference` in the body belong to this deployment and to a known merchant; otherwise store as rejected and change nothing.
9. Insert the event id into `wallet_inbound_events` only now. If it is already there and processed, answer `2xx` and do nothing else.
10. Answer `2xx` only after the event is stored; apply it in a queued job.

Applying an event: map `resource.id` to Servana's payment request through the stored Wallet `payment_id`; never move a request from a later or terminal state to an earlier one (the envelope has no sequence number, so the state machine and `occurred_at` decide); when an event contradicts stored state, read `GET /api/v1/payments/{payment}` and apply what Wallet reports. Nothing from this route is exposed to browsers.

Event types consumed today (published): `payment.state_changed`, `payment.succeeded`, `payment.failed`, `payment.partially_received`, `payment.overpaid`, `payment.created` (ignored beyond logging), `payment.settlement_changed` and `merchant_settlement.*` (delivered only when Wallet's merchant-finance delivery flag is on). Not yet emittable by Wallet, so not relied on: `payment.expired`, `payment.refunded`, `payment.partially_refunded`, `refund.*`. Until those exist Servana learns expiry and refund outcomes by status read. Eligibility-changed and settlement-profile events are proposals in the Wallet plan; Servana polls `payment-eligibility` meanwhile. OD16 events consumed once Wallet emits them (same verification steps 1–10): `gateway_policy.acknowledged`, `gateway_policy.rejected`, `gateway_policy.attention_requested`, `gateway_route.suspended`, `gateway_route.restored`, `distribution_run.readiness_changed`, `distribution_run.*`, `distribution_item.*`. Until they are emitted Servana reads `GET gateway-policies` and `GET …/occurrences/{id}` on a bounded schedule (J). Events have no sequence number: the policy and occurrence state machines and `occurred_at` decide; an event for a superseded version updates history only.

### H.4 Approval for Citrus lookup
Contract `UNKNOWN` (DEC-07). Servana-side interface and behaviours are fixed in E.6 so the eventual transport plugs in by configuration: base URL, credential reference, timeout (PROPOSED 3 s), cache TTL.

### H.5 Consumer mapping — Wallet operation, Servana owner, user-visible result

One row per Wallet operation family (Wallet Backend plan H.7). This table is Servana's local mapping; it does not redefine the contract.

| Wallet family | Status in Wallet | Servana module and work ID | Servana permission | Wallet error or state → Servana result |
|---|---|---|---|---|
| 1 Merchant account sync | existing | `Integrations/Wallet` client (new within `Integrations`); SRV-BE-18 | system job on merchant and status change | `VALIDATION_FAILED` → integration exception for Super Administrator; never blocks merchant work |
| 2 Methods, quote, eligibility | existing; eligibility reports routes as not built | SRV-BE-17, 18 | `branch.payments.configure` (read) | `not_available` + reason → branch state `verification_pending` or `temporarily_unavailable` with plain wording |
| 3 Create payment | existing | SRV-BE-18 | `payments.online.initiate` | `MERCHANT_INELIGIBLE`, `ROUTE_NOT_FOUND`, `ROUTE_INACTIVE`, `FUNDS_FLOW_BLOCKED`, `COMPLIANCE_HOLD`, `CONTRACT_EXPIRED` → "online payment is unavailable"; `LIMIT_EXCEEDED` → "amount is above the online limit"; `DUPLICATE_EXTERNAL_REFERENCE`, `IDEMPOTENCY_CONFLICT` → return the existing request; `RATE_LIMITED`, `PROVIDER_UNAVAILABLE` (retryable) → "try again shortly", nothing recorded as paid |
| 4 STK attempt, checkout session | existing; STK may be dormant (`attempts_available` false) | SRV-BE-18 | `payments.online.initiate` | `202` → `waiting_for_customer`; `503` or `PROVIDER_TIMEOUT` → `checking`; `TRANSACTION_STATE_CONFLICT` → refresh status |
| 5 Status read | existing | SRV-BE-18, 19 | internal | Wallet `status` → Servana customer state (F.11.1): `SUCCEEDED` → paid; `PARTIALLY_RECEIVED` → part paid; `OVERPAID` → overpaid; `FAILED`, `REJECTED` → failed; `EXPIRED` → expired; `CANCELLED` → cancelled; `UNKNOWN`, `PROCESSING`, `SUBMITTED`, `PROVIDER_ACCEPTED`, `PENDING_CUSTOMER_ACTION` → waiting or checking |
| 7 Signed payment events | existing, published | SRV-BE-19 | machine route | H.3 |
| 8 Refunds | proposed | SRV-BE-21 | `payments.online.refund` | disabled until Wallet revision; then `REFUND_AMOUNT_EXCEEDED`, `REFUND_FUNDING_UNDETERMINED` → refund not started, reason shown to Finance |
| 9 Settlement profile and preference | proposed | SRV-BE-23 | `merchant.settlement.view` | read-only label until Wallet revision; no edit control without `editable_frequencies` |
| 10 Settlement status | field and events existing (flag-gated) | SRV-BE-23 | `merchant.settlement.view` | `EXPECTED`, `AWAITING_PROVIDER`, `IN_TRANSIT` → pending; `PROVIDER_CONFIRMED`, `SETTLED` → confirmed with evidence level; `DELAYED`, `HELD`, `RETURNED`, `FAILED`, `UNKNOWN` → needs attention; `NOT_APPLICABLE` → hidden |
| 11 Citrus charges | no Wallet operation; ordinary `CITRUS_*` payment | SRV-BE-20, 22 | Billing | as family 3 |
| 12–13 Distributions | proposed; since OD16 Servana is a **gated** producer for Citrus payables only | SRV-BE-26 (`Billing/Payables`) | `merchant.payout_preferences.manage`, `merchant.payables.view` | `NOT_ACTIVATABLE` until DEC-30; then readiness and item states → F.18 statuses; `FUNDS_FLOW_BLOCKED`, `BENEFICIARY_UNVERIFIED`, `CAPABILITY_NOT_ACTIVE` → "Payout not possible — {reason}"; nothing paid on acceptance |
| 14 Provider capability catalogue | proposed (OD16) | SRV-BE-25 | `platform.payment_gateway_preferences.manage` | Wallet unavailable → "Gateway choices can't be loaded; nothing changed" |
| 15 Product gateway preference | proposed (OD16) | SRV-BE-25 | `…manage` | `202` → "Waiting for Wallet to confirm"; `rejected` → reasons, previous version kept; `TRANSACTION_STATE_CONFLICT` → reload; `invalid_scope` → integration exception for the Super Administrator |
| 16 Funded occurrence instruction | proposed (OD16) | SRV-BE-26 | system job | as family 12–13 |

---

## I. Money and integrations

**Three separate money relationships.** (1) *Customer → merchant* (purpose `CUSTOMER_TO_MERCHANT`): the provider collects and settles to the merchant's verified recipient; Servana records the payment against the merchant's invoice; nothing is Citrus revenue. (2) *Merchant → Citrus* (purpose `MERCHANT_TO_CITRUS`): subscription and accrued service charges on the merchant's Citrus invoice, collected through the Citrus-owned route; this is the only place Citrus charges are collected. (3) *Citrus-funded payables* (OD16 FLOW C): money Citrus itself owes a merchant under a defined programme, paid from Citrus's own funds through Wallet MVP-08; Servana is a gated producer (SRV-BE-26) and nothing is activatable until a programme exists (DEC-24, DEC-30). Distributions to other third-party recipients stay out of scope.

**Who bears the service charge (as written in the change file, L1637–1659):** the customer pays invoice amount + charge; the merchant receives the gross through its provider arrangement; Citrus later bills the merchant the accumulated charges (L1660–1671). That is one recovery, not two — provided no provider split also takes the charge. Rates, any option for a merchant to absorb the charge, tax on the charge and the charge treatment on refund are `DECISION_REQUIRED` (DEC-19, DEC-20).

**Refund caps:** Σ(completed + pending) ≤ confirmed amount, enforced in Servana before the call and again by Wallet. **Offline payments** for payments-off branches keep the existing record-and-validate flow and are never sent to Wallet. **Failure of Wallet or Approval:** user-safe message, no state change, retry through idempotent keys; pending items are reconciled by a status-poll job (J).

**Accounting boundaries (OD16).** Customer-to-merchant collections, merchant-to-Citrus platform collections and Citrus-funded payables are three ledgers of meaning: never posted twice, never billed twice, never netted against each other, never relabelled to another legal beneficiary and never converted between currencies silently; money is always integer minor units with a currency code. A Citrus payable is an obligation of Citrus to the merchant, recorded from audited Servana events, not a forward of the merchant's own sales. The gateway chosen for FLOW A or FLOW B changes who carries the money, never who owns it.

---

## J. Async work and resilience

Reuse existing queues, scheduler and notification infrastructure (`app/Domain/Queueing`, `Notifications`). New jobs (PROPOSED): `SendActivationLink`; `ProcessWalletEvent` (inbox pattern, at-least-once, idempotent); `PollPendingOnlinePayments` (every minute for requests older than 2 minutes in non-terminal state; calls Wallet status query; never creates a new payment); `PollPendingRefunds`; `SyncBranchPaymentEligibility` (on demand and nightly); `AccrueServiceChargesToInvoice` (inside the existing billing run); `GenerateInvoicePdf`; `PruneLoginChallenges`. Outbound calls to Wallet are made from jobs or controllers with timeouts (connect 2 s, total 10 s — confirm), bounded retries only for idempotent calls, and circuit-breaker state surfaced on the existing integrations-health dashboard. Dead letters appear in failed-job monitoring with tenant context preserved; payloads are redacted of secrets and customer MSISDN beyond last three digits. OD16 jobs (PROPOSED): `PublishGatewayPolicy` (outbox; one per version; retries with backoff; idempotency key `gwp:{policy_ulid}`; never a second version for the same save); `ReconcileGatewayPolicies` (nightly: compares Servana's active versions with `GET gateway-policies`; a difference raises a Super Administrator alert and changes nothing); `RefreshGatewayMerchantCompatibility` (on demand and nightly; at most 120 catalogue reads per minute); `ActivateScheduledGatewayPolicies` (moves `scheduled` to `active` at `effective_from`); `AccruePayableObligations` (from audited events of an enabled programme only); `AuthorPayableOccurrences` (at each cut-off; row lock on the preference; one occurrence per merchant and due time); `SendPayableOccurrence` (outbox; idempotency key `pay:{occurrence_ulid}`); `PollPayableOccurrences` (bounded status reads for non-terminal occurrences; never re-sends). A payable job that exhausts retries raises an exception for Finance and the Super Administrator; `unknown` is never retried as a new instruction.

---

## K. Technical safeguards

Tenant isolation tests accompany every new table and endpoint; hostnames remain non-authoritative (ADR-017). CSRF and Sanctum stateful rules unchanged; the Wallet event endpoint is outside the session group and authenticated by signature only. Secrets (Wallet credentials, webhook keys, Approval credential) live in the secrets store under the naming pattern of Development Plan §17.1. Downloads use signed expiring URLs. Retention: `login_challenges` 24 h; `wallet_inbound_events` per financial retention policy. Performance: new list endpoints paginate; consolidated reports use indexed `(merchant_id, branch_id, created_at)`. Concurrency: one active online request per invoice; row locks on invoice and refund aggregate. Legal/provider gates: branch `ready` only from Wallet eligibility; additional currencies need a Wallet route supporting them before online payments use them (offline recording in that currency is unaffected). OD16: the policy-signing key is a secret under the Development Plan §17.1 pattern, never logged or shown; gateway and payable endpoints are tenant-tested (platform keys never reach merchant data, merchant keys never see another merchant); flags `PRODUCT_GATEWAY_POLICIES` and `CITRUS_PAYABLES` default off; Servana stores no bank account number, provider credential or merchant account token — only masked echoes and Wallet references; `NoDirectProviderIntegrationTest` stays green.

---

## L. Future engineering phases and work packages

Estimates are engineer-days for one experienced Laravel engineer, excluding review, owner decisions and external onboarding; assumptions: test stack available, decisions resolved before the phase starts. They are judgement ranges, not measurements.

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

**Work package summary.** The list below is the short form. The full specification of each work ID is its card in L.2.

- **SRV-BE-01 Public session context.** Sources 08, 09, 10. Evidence: `SpaShellController`, `auth/me`. Behaviour: unauthenticated `auth/me` returns a stable 401 envelope the SPA uses to choose the public footer; `return_to` parameters validated against an in-app path allow-list (no external redirects). Non-goals: UI. Tests T-BE-010…012. Acceptance: open-redirect attempts rejected.
- **SRV-BE-02 Landing pipeline compatibility.** Source 01. Modules: `scripts/generate-role-content.mjs`, `scripts/generate-landing-images.mjs`, PHP contract tests under `tests/Feature/Content`, `tests/Feature/Ui06`. Behaviour: generators accept the five-section contract; contract tests updated with the amended region list. Tests T-BE-020, 021.
- **SRV-BE-03 Login core.** Sources 02.1–02.3, 02.6, 07.3. Modules: `app/Domain/Auth/Actions`, `Services/LoginEligibilityService`, `Mfa/TotpProvider`, auth controllers, `routes/api.php:147–251`, rate limiters. Behaviour E.3. Edge cases: clock drift within configured window; code typed twice; two tabs; challenge expiry; host mismatch; suspended merchant. Errors as H.1. Audit F.2. FE dependency FE-04. Tests T-BE-030…036.
- **SRV-BE-04 Activation, enrolment, migration.** Sources 02.4, 02.5, 02.8. Behaviour E.4. Edge cases: expired/consumed token; second enrolment attempt while confirmed; activation requested for suspended user (uniform response, nothing sent). Tests T-BE-040…043.
- **SRV-BE-05 Reset and recovery.** Source 02.7. Behaviour E.5. Tests T-BE-050…053.
- **SRV-BE-06 Super Administrator eligibility.** Sources 07.1, 07.2. Behaviour E.1, E.6. Activation gate: DEC-07. Tests T-BE-060…064.
- **SRV-BE-07 Onboarding state and get-started retirement.** Source 05. Behaviour F.3; removes server references to authenticated get-started (contract tests `Ui07Navigation*`). Tests T-BE-070…074.
- **SRV-BE-08 Session context for header.** Source 11. Behaviour F.4. Tests T-BE-080, 081.
- **SRV-BE-09 Merchant-wide scope.** Sources 04.1–04.3, 04.5. Modules: `MerchantUser.php`, `TenantContext.php`, `BranchScope.php`, `EnsureBranchScope.php`, `LoginEligibilityService`, every HR/Finance/Audit controller (list produced as first task). Behaviour F.5. Tests T-BE-090…097.
- **SRV-BE-10 Multiple roles.** Source 04.4. Behaviour F.6; schema G.2. Tests T-BE-100…103.
- **SRV-BE-11 Consolidated reads.** Sources 04.2, 12.6. Behaviour F.5 last part. Tests T-BE-110, 111.
- **SRV-BE-12 Documents.** Source 03, 14.4. Behaviour F.7. Tests T-BE-120…126.
- **SRV-BE-13 Regional settings and currency.** Sources 12.1, 12.2, 12.4–12.7. First task BE-13.1: literal inventory (70 + 13 files) classified default/fixture/logic. Behaviour F.8; schema G.4. Tests T-BE-130…136.
- **SRV-BE-14 Time zones.** Sources 12.1, 12.3. Tests T-BE-140…143.
- **SRV-BE-15 Guide API.** Source 06. Behaviour F.9; schema G.7. Tests T-BE-150…154.
- **SRV-BE-16 Device independence.** Source 13.7–8. No endpoint may read user agent or viewport hints; a static-analysis test asserts no `User-Agent`/client-hint branching in `app/`. Tests T-BE-160.
- **SRV-BE-17 Branch payment mode.** Sources 14.1, 14.8, 14.13. Behaviour F.10. Tests T-BE-170…174.
- **SRV-BE-18 Wallet client and payment requests.** Sources 14.2, 14.10, 00.3. Behaviour F.11, H.2. Tests T-BE-180…187.
- **SRV-BE-19 Wallet event receiver.** Sources 14.2, 14.10. Behaviour F.11, H.3. Tests T-BE-188…195.
- **SRV-BE-20 Service charges.** Sources 14.3–14.5. Behaviour F.12; schema G.6. Tests T-BE-200…207.
- **SRV-BE-21 Online refunds.** Source 14.6. Behaviour F.13. Tests T-BE-210…216.
- **SRV-BE-22 Payment-mode pricing.** Source 14.7. Behaviour F.14. Tests T-BE-220, 221.
- **SRV-BE-23 Settlement visibility.** Sources 14.9, 14.10, OD.5. Behaviour F.15. Tests T-BE-230…234, T-BE-290, T-BE-291.
- **SRV-BE-24 Payment reporting.** Source 14.11. Behaviour F.16. Tests T-BE-240.
- **SRV-BE-25 Payment gateway preferences (OD16).** Sources OD.1–OD.4, OD.7. Behaviour F.17; schema G.9; contract H.1, H.2, H.5 families 14–15. Tests T-BE-270…T-BE-289.
- **SRV-BE-26 Citrus-funded payables and payout preferences (OD16, gated).** Sources OD.6, OD.7. Behaviour F.18; schema G.10; contract H.1, H.2, H.5 families 12–13, 16. `NOT_ACTIVATABLE` until DEC-30. Tests T-BE-292…T-BE-314.

### L.2 Work-package cards (every work ID)

Stated once for all cards. **Governance:** each package that changes authentication, permissions, money or a dependency starts with the repository's own approval step (`CLAUDE.md` stop-and-ask list); the card does not waive it. **Money and time:** integer minor units with a currency code; UTC instants; IANA zones. **API:** `/api/v1`, Form Requests, Policies, existing error envelope, named rate limiters, idempotency key on money commands. **Async:** queued jobs are idempotent; a job that exhausts retries raises an integration exception visible to the Super Administrator and, where money is involved, to Finance. **Observability:** correlation id on every request and job; no codes, secrets, tokens or full payment references in logs. **Rollback:** the flag or setting named in the phase table; additive migrations; nothing is deleted on rollback; in-flight online payments finish. **Tests:** all future (`NOT_EXECUTED_IN_THIS_ASSIGNMENT`). **Estimate:** engineer-days, judgement only.

**SRV-BE-01 Public session context** — *P01, changes 08–10.*
- Evidence: `SpaShellController`, `auth/me` (`PRIOR_REPOSITORY_OBSERVATION`).
- Outcome: an unauthenticated `auth/me` returns one stable 401 envelope the SPA uses to pick the public header and footer; `return_to` is honoured only for in-app paths on an allow-list. Non-goals: any UI.
- Actor and trigger: anonymous browser; page load. Contract: `GET auth/me` → 401 `{error: unauthenticated}` or 200 context (SRV-BE-08). Errors: none other.
- State and data: none. Failure: an external or malformed `return_to` is dropped and the default landing used.
- Tests and accept: T-BE-010…012; open-redirect attempts land on the default.
- Depends on / estimate: P00 / 0.5–1.

**SRV-BE-02 Landing pipeline compatibility** — *P02, change 01.*
- Evidence: `scripts/generate-role-content.mjs`, `scripts/generate-landing-images.mjs`, content contract tests (names).
- Outcome: generators and contract tests accept the amended section contract; four images per role remain the generated set (A.7). Non-goals: new artwork; running the generators in this plan.
- Data: `landingContract`, `manifest.json`. Failure: a role without four approved images fails the contract test rather than shipping a gap.
- Tests and accept: T-BE-020, 021. Depends on P01. Estimate 1–2.

**SRV-BE-03 Login core** — *P04, changes 02.1–02.3, 02.6, 07.3.*
- Evidence: `TotpProvider` (verify with last time step), `MfaManager`, `LoginEligibilityService`, routes `auth/magic-link`, `auth/mfa/*` (`routes/api.php:147–251`).
- Outcome: email step then code step create a session for an eligible, enrolled account; every other case is indistinguishable at the email step (E.8). Non-goals: passwords; calling the result multi-factor.
- Contract: `POST auth/login` `{email}` → 202 uniform; `POST auth/login/verify` `{code}` → 200 session or uniform 401; `429` with retry time. Preconditions: `AUTH_LOGIN_MODE` ≠ `magic_link`.
- State and data: E.3 state machine; `login_challenges` (G.3) one active per session; time step advanced atomically.
- Concurrency and failure: two tabs → one challenge consumed; drift ±1 step; host mismatch fails; merchant suspended → restricted outcome of E.8.
- Tests and accept: T-BE-030…036, T-BE-255, T-BE-258, T-BE-259.
- Depends on / estimate: SRV-BE-07, 08 / 4–6.

**SRV-BE-04 Activation, enrolment, migration** — *P04, changes 02.4, 02.5, 02.8.*
- Evidence: `magic_login_tokens`, `auth/mfa/enroll`, `confirm` (names).
- Outcome: a single-use, host-bound, 15-minute activation token opens an enrolment-only session; confirmation with one valid code activates the credential and issues recovery codes once; existing users enrol at next login. Non-goals: data migration of users; emailing secrets.
- Contract: `POST auth/activation/consume` `{token}`; existing `auth/mfa/enroll`, `auth/mfa/confirm`. Every other route answers 403 `enrollment_required` in that session.
- Data: `magic_login_tokens.purpose` (additive). Concurrency: E.8 two-tab rule.
- Failure: expired or consumed token → uniform message with a way to request a new one; suspended user → nothing sent.
- Tests and accept: T-BE-040…043, T-BE-256. Depends on SRV-BE-03. Estimate 2–4.

**SRV-BE-05 Reset and recovery** — *P04, change 02.7.*
- Evidence: `RecoveryCodeManager`, `auth/mfa/recovery-challenge`, `AccessRevocationService` (names).
- Outcome and rules: E.5, E.8 (HR scope; Super Administrator path). Contract: `POST staff/{member}/authenticator-reset` `{reason}` with fresh code; permission `staff.authenticator.reset`.
- State: `enrolled_active → authenticator_reset_pending → activation_pending`. Audit event `auth.authenticator.reset`.
- Tests and accept: T-BE-050…053, T-BE-257. Depends on SRV-BE-04, DEC-04. Estimate 2–3.

**SRV-BE-06 Super Administrator eligibility** — *P04, changes 07.1, 07.2.*
- Evidence: no Approval client exists.
- Outcome: exact-domain rule (E.1) plus an approved answer from the authority (E.6, E.9); production binding denies until a real contract exists. Non-goals: a local allowlist for production.
- Contract: `ApprovalAuthority::lookup` interface; stub for tests. Failure: every error class denies.
- Tests and accept: T-BE-060…064. Depends on DEC-07 (external). Estimate 1–2 for the interface and stub.

**SRV-BE-07 Onboarding state and Get Started retirement** — *P03, change 05.*
- Evidence: navigation map YAML with authenticated get-started entries; `Ui07Navigation*` contract tests (names).
- Outcome: onboarding completion is server state derived from real setup facts; authenticated get-started routes are retired and redirect to the dashboard or the first incomplete setup step; the public Get Started page stays. Non-goals: removing any operational page.
- Contract: `GET onboarding/state`; redirects defined by route table (Frontend plan B.1). Data: existing onboarding tables; no new route keeps a user in a loop (a step that cannot be completed by that role is skipped for that role).
- Tests and accept: T-BE-070…074. Depends on P01. Estimate 1–2.

**SRV-BE-08 Session context for the header** — *P03, change 11.*
- Outcome: `auth/me` returns display name, role list, active account context, merchant and branch names, branch-filter capability, onboarding state, authorization version and the capability flags the shell needs. No redirect is decided in the browser from stale data. Tests: T-BE-080, 081. Estimate 1–2.

**SRV-BE-09 Merchant-wide scope** — *P05, changes 04.1–04.3, 04.5.*
- Evidence: `MerchantUser::isBranchScoped()` (true for all but Merchant Administrator), `TenantContext`, `BranchScope`, `EnsureBranchScope`; matrix scopes (D.5).
- Outcome and rules: D.5 rules 1–7. First task: list every controller, policy, query scope, export and job reached by an HR, Finance or Audit key and record how it reads the branch.
- Contract: list endpoints accept optional `branch`; writes require `branch_id`. Errors: 422 missing branch on write; 404 foreign branch.
- Data: no schema change; flag `MERCHANT_WIDE_ADMIN_ROLES`.
- Failure: any endpoint not yet reviewed keeps branch scoping (safe default).
- Tests and accept: T-BE-090…097, T-BE-250…253. Depends on SRV-BE-03 and governance approval. Estimate 5–8.

**SRV-BE-10 Multiple roles** — *P05, change 04.4.*
- Evidence: `merchant_users` unique `(merchant_id, user_id)` with one `role`.
- Outcome: one membership can hold several roles; permissions are the union; per-record separation still applies; the role-pair policy is configuration awaiting DEC-09 and defaults to refusing the flagged pairs. Data: `merchant_user_roles` (G.2), backfilled one row per existing membership; `merchant_users.role` kept during transition.
- Tests and accept: T-BE-100…103, T-BE-254. Estimate 3–5.

**SRV-BE-11 Consolidated reads** — *P05, changes 04.2, 12.6.* Outcome: merchant-wide lists and reports for the three roles with a branch column and filter, totals per currency, pagination and export through the existing export path. Tests: T-BE-110, 111. Estimate 2–3.

**SRV-BE-12 Documents** — *P06, changes 03, 14.4.* Specification: F.7 and F.7.1 (finding, view models, field map, truth rules, format, gate). Contract: existing receipt and subscription-invoice PDF routes; new `GET invoices/{invoice}/document`, `GET receipts/{receipt}/document` returning the view model. Tests: T-BE-120…126, T-BE-260, T-BE-261. Depends on DEC-06, DEC-25. Estimate 5–8.

**SRV-BE-13 Regional settings and currency** — *P07, changes 12.1, 12.2, 12.4–12.7.* Specification: F.8, F.8.1; schema G.4. Contract: `GET/PUT merchant/regional-settings` (`merchant.regional.manage`, fresh code). Tests: T-BE-130…136, T-BE-260. Depends on DEC-16. Estimate 7–11.

**SRV-BE-14 Time zones** — *P07, changes 12.1, 12.3.* Outcome: business-day boundaries, schedules, reports and documents use the merchant's zone; stored instants stay UTC; a zone change applies to future computations only. Tests: T-BE-140…143. Estimate 3–5.

**SRV-BE-15 Guide API** — *P09, change 06.* Outcome: lesson catalogue filtered by role, permissions and active capabilities; progress stored per user and lesson with a catalogue version; completion of a step is confirmed by a real application event, not by a click; the Guide has no write access to business data. Contract: `GET guide/lessons`, `PUT guide/progress/{lesson}`. Data: `guide_progress` (G.7). Tests: T-BE-150…154. Estimate 2–3.

**SRV-BE-16 Device independence** — *P08, changes 13.7–13.8.* Outcome: no endpoint reads user agent or client hints to allow or deny; a static test guards it. Tests: T-BE-160. Estimate 0.5–1.

**SRV-BE-17 Branch payment mode** — *P10a, changes 14.1, 14.8, 14.13.* Specification: F.10, F.11.1 lifecycle. Contract: `GET/PUT merchant/branches/{branch}/payment-mode` with `impact_token`; `branch.payments.configure`; fresh code on activation. Data: `branches.online_payment_state` and audit rows. Tests: T-BE-170…174. Estimate 3–4.

**SRV-BE-18 Wallet client and payment requests** — *P10c, changes 14.2, 14.10, 00.3.*
- Evidence: no Wallet client in Servana; `NoDirectProviderIntegrationTest` forbids provider integrations and must stay green.
- Outcome: one client for the Wallet contract (H.2, H.5); one payment request per invoice at a time; nothing marked paid without verified status. Non-goals: provider SDKs, provider callbacks, credentials for a provider.
- Contract: `POST invoices/{invoice}/online-payments` `{amount_minor, method, phone?}` → request state; `GET …/online-payments/{request}`. Errors mapped per H.5.
- Data: `online_payment_requests` (G.5) with unique `(invoice_id)` where state is non-terminal, unique Wallet `payment_id`, idempotency key.
- Concurrency and failure: row lock on the invoice balance when creating; the Wallet call happens outside the lock; a timeout leaves the request `checking` and a status read resolves it; Wallet unreachable → "could not start", retry-safe.
- Tests and accept: T-BE-180…187. Depends on Wallet sandbox credentials and a registered commercial-policy reference (external). Estimate 5–7.
- OD16 amendment (OD.3): before calling Wallet, bind the effective `customer_to_merchant` version through `GatewayPolicyBinder` (SRV-BE-25), check the chosen method is in the policy's methods ∩ the merchant's eligibility, store the version on the request and send `gateway_policy_key`/`gateway_policy_version`; the request schema has no provider field; `POLICY_VERSION_INVALID` + `GATEWAY_POLICY_STALE` closes the request `cancelled` (`policy_stale`); route refusals map per H.5. Tests add T-BE-280, T-BE-281, T-BE-283, T-BE-284. Estimate +1.

**SRV-BE-19 Wallet event receiver** — *P10c, changes 14.2, 14.10.* Specification: H.3 steps 1–10 and the applying rules; receipt once (F.11.1). Data: `wallet_inbound_events` (event id unique; nonce store with expiry; raw body; verification result). Tests: T-BE-188…195, T-BE-264 (each rejection case of H.3). Estimate 3–5. OD16 amendment (OD.4): the same receiver accepts the `gateway_policy.*`, `gateway_route.*`, `distribution_run.*` and `distribution_item.*` types of H.3 and hands them to SRV-BE-25 and SRV-BE-26 appliers; an unknown type is stored and ignored. Tests add T-BE-276, T-BE-282, T-BE-288, T-BE-300. Estimate +1.

**SRV-BE-20 Service charges** — *P10b, changes 14.3–14.5.* Specification: F.12, F.12.1; schema G.6. Contract: `platform/service-charge-rules` CRUD and activation (`platform.service_charge.configure`, fresh code); entries are written by the event applier only. Tests: T-BE-200…207, T-BE-262, T-BE-263. Depends on DEC-19, DEC-20. Estimate 5–8.

**SRV-BE-21 Online refunds** — *P10d, change 14.6.* Specification: F.13. Disabled until Wallet publishes refund operations (H.5 family 8). Reuses the existing Refunds aggregate; the reserved amount is held under a row lock; `unknown` keeps the reservation; `refund.create` ↔ `refund.approve` separation stays unless DEC-21 changes it. Tests: T-BE-210…216. Estimate 4–6.

**SRV-BE-22 Payment-mode pricing** — *P10f, change 14.7.* Specification: F.14, F.12.1 example 5. No price value is seeded; activation refused without owner-entered prices. Tests: T-BE-220, 221. Depends on DEC-22. Estimate 3–5.

**SRV-BE-23 Settlement visibility** — *P10e, changes 14.9, 14.10.* Outcome: a read model per online payment and per branch showing pending versus confirmed with the evidence level and time Wallet reported, the masked destination and the provider's schedule label; no editable frequency unless Wallet lists one; nothing is described as "paid out" from payment success alone. Data: `payment_settlement_statuses`, `branch_settlement_profiles` (G.7). Tests: T-BE-230…234. Estimate 3–5. OD16 amendment (OD.5): requested versus provider-confirmed frequency and provider-change behaviour of F.15; the options are exactly the provider's `editable_frequencies`. Tests add T-BE-290, T-BE-291. Estimate +0.5.

**SRV-BE-24 Payment reporting** — *P10g, change 14.11.* Outcome: online collections, refunds, settlement status and service charges per branch and period, per currency, with offline and online channels shown separately and never summed with Citrus charges. Tests: T-BE-240. Estimate 3–5. OD16 amendment: provider sales settlements and Citrus payables are separate views and exports (F.16); a gateway-policy history export for the Super Administrator. Tests add T-BE-306. Estimate +0.5.

**SRV-BE-25 Payment gateway preferences** — *P10h, OD.1–OD.4, OD.7 (`OWNER_DIRECTIVE`).*
- Goal and gap: the Super Administrator must choose Servana's FLOW A and FLOW B gateways from Wallet's eligible entries; nothing in Servana or its repository does this today (no gateway code exists; `TO_VERIFY_IN_REPOSITORY` for the Billing subscription-payment path).
- Outcome: F.17 in full — two independent versioned policies, eligibility from Wallet's catalogue, conflict checks, signed publication, acknowledgement handling, pause and resume, binder used by Billing and SRV-BE-18, route-suspension handling, one dashboard widget and alert. Non-goals: provider ranking or fee-based choice; storing provider secrets; any Wallet Owner action; editing Wallet's projection.
- Modules (candidates): `app/Domain/Payments/GatewayPolicy` (PROPOSED) with `GatewayPolicyService`, `GatewayPolicyBinder`, `PublishGatewayPolicy` job; controller under the platform route group; `Integrations/Wallet` client methods `capabilities()`, `publishPolicy()`, `policies()`.
- Actors and authorisation: Super Administrator with `platform.payment_gateway_preferences.manage`, current Approval answer and fresh code; second Super Administrator where DEC-32 requires; system jobs.
- Data: G.9; `online_payment_requests` and subscription-payment columns (G.5).
- Contract: H.1 platform rows; H.2 OD16 table; errors listed in H.1.
- State: F.17 status machine; overlay `route_suspended`.
- Steps: (1) read the permission matrix and Billing's subscription-payment path; record names; (2) add keys (D.6) through the repository's approval step; (3) migrations G.9; (4) catalogue reader and reason mapping; (5) version service with optimistic concurrency and conflict checks; (6) canonical JSON, signing and outbox publication; (7) event appliers (acknowledged, rejected, attention, suspended, restored); (8) binder and its use in SRV-BE-18 and Billing; (9) pause, resume and tombstone; (10) widget and alert; (11) nightly consistency check.
- Failure and recovery: Wallet unreachable → version stays `pending_publication` and the outbox retries; Wallet rejects → previous version stays; signature rejected → integration exception, key rotation runbook; Approval outage → change refused.
- Migration and rollback: additive tables; flag `PRODUCT_GATEWAY_POLICIES`; nothing deleted on rollback; payments created under a version keep it.
- Tests and accept: T-BE-270…T-BE-289. Accept: no screen says "active" before acknowledgement; no merchant role can reach a policy write; every new payment carries a version once the flag is on.
- Depends on / estimate: SRV-BE-18, 19, Wallet `WLT-BE-05.7`, `05.8`, DEC-29, DEC-31, DEC-32 / 6–9.

**SRV-BE-26 Citrus-funded payables and payout preferences** — *P10i, OD.6, OD.7 (`OWNER_DIRECTIVE`; `NOT_ACTIVATABLE` until DEC-30).*
- Goal and gap: specify the source-product side of Citrus-funded payouts without inventing an obligation; no payable programme or code exists.
- Outcome: F.18 in full — programme gate, allowed cadences, merchant payout preference, beneficiary via Wallet, obligation accrual from audited events, occurrence computation and immutable snapshot, signed idempotent instruction, status projection, merchant history, negative conditions. Non-goals: a payout engine, bank or provider calls, balances, revenue sharing, forwarding customer money, Glasoft funding.
- Modules (candidates): `app/Domain/Billing/Payables` (PROPOSED) with `PayoutProgrammeService`, `PayoutPreferenceService`, `ObligationAccrual`, `OccurrenceAuthor`, `PayableStatusProjector`; jobs of J.
- Actors and authorisation: D.6 keys; Branch Manager excluded unless delegated; system jobs.
- Data: G.10. Contract: H.1 payable rows; H.2 OD16 table (families 12, 16).
- Steps: (1) record DEC-30 (owner); (2) keys through the approval step; (3) migrations G.10; (4) programme gate and flag; (5) preference service with cadence validation against the programme and Wallet's supported recurrence; (6) recipient forwarding; (7) accrual from the programme's named audited events; (8) occurrence author with DST and cut-off rules; (9) outbox sender; (10) event applier and status projector; (11) merchant read models.
- Failure and recovery: Wallet unavailable at cut-off → occurrence stays `scheduled` with the snapshot frozen and the outbox retries; `unknown` → bounded polling only; voided obligation after inclusion → Finance exception.
- Migration and rollback: additive; flag off stops new occurrences; in-flight items resolve in Wallet.
- Tests and accept: T-BE-292…T-BE-314. Accept: with no programme, every payable endpoint answers `payout_programme_not_enabled` and no Wallet distribution call exists.
- Depends on / estimate: SRV-BE-14, 23, DEC-30, DEC-33, Wallet MVP-08 incl. `WLT-BE-08.9` / 8–12 when a programme exists.

---

## M. Future test specifications (not executed)

Format: ID | task | initial state | action | expected result | property | level.

| ID | Task | Initial state | Action | Expected | Property | Level |
|---|---|---|---|---|---|---|
| T-BE-010 | 01 | none | `return_to=https://evil.tld` on login | ignored, lands on dashboard | open redirect | feature |
| T-BE-011 | 01 | signed out | `GET auth/me` | 401 envelope | session context | feature |
| T-BE-012 | 01 | signed in | legal and FAQ public URLs | 200 | routes preserved | feature |
| T-BE-020 | 02 | selection lists one image twice | generator `--check` | fails naming the image | content integrity | contract |
| T-BE-021 | 02 | amended contract | eight public landing routes | 200 with five regions | regression | feature |
| T-BE-030 | 03 | known, unknown, inactive, unenrolled emails | `login/start` | identical status, body, timing class | enumeration | feature |
| T-BE-031 | 03 | enrolled user, valid code | `login/verify` | session; redirect to role dashboard on the right host | AC 02.2 | feature |
| T-BE-032 | 03 | enrolled user | `login/start` | no email queued | no magic link | feature |
| T-BE-033 | 03 | code just accepted | same code again in new challenge | rejected | replay | feature |
| T-BE-034 | 03 | code from previous and next step; code two steps away | verify | accepted within window; rejected outside | drift | unit |
| T-BE-035 | 03 | 5 wrong codes | 6th attempt (correct) | 423 locked; audit event | brute force | feature |
| T-BE-036 | 03 | secret in DB | read raw column; scan logs after failures | ciphertext; no secret or code logged | secrecy | feature |
| T-BE-040 | 04 | invited user | consume activation token twice | second → uniform invalid | single use | feature |
| T-BE-041 | 04 | enrolment-only session | call an operational API; then confirm with wrong and right code | 403 `enrollment_required`; unconfirmed until right code | gating | feature |
| T-BE-042 | 04 | existing active user without credential, mode `dual` | `login/start` | activation mail queued once; second request within 10 min queues none | migration | feature |
| T-BE-043 | 04 | same user before/after enrolment | compare roles, permissions, memberships | unchanged | privilege stability | feature |
| T-BE-050 | 05 | HR in merchant A | reset user in A | credential revoked, sessions revoked, mail queued, audit row | AC 02.7 | feature |
| T-BE-051 | 05 | HR in A | reset user in merchant B | 404 | isolation | feature |
| T-BE-052 | 05 | HR | reset response body and logs | no secret material | secrecy | feature |
| T-BE-053 | 05 | HR | reset self | 403 | self-escalation | feature |
| T-BE-060 | 06 | emails on look-alike domains | invite/login as Super Administrator | refused | domain spoofing | feature |
| T-BE-061 | 06 | fake authority: approved | login start | proceeds to code | plug-in contract | feature |
| T-BE-062 | 06 | authority: not listed / expired / wrong product | login start | uniform denial; audit | approval | feature |
| T-BE-063 | 06 | authority times out | login start; sensitive mutation in active session | denied; no local fallback | fail closed | feature |
| T-BE-064 | 06 | approval withdrawn mid-session | request after cache TTL | session challenged/revoked | revocation | feature |
| T-BE-070 | 07 | signed-in user | old get-started API/contract references | absent | retirement | contract |
| T-BE-071 | 07 | public visitor | registration and activation endpoints | work as before | preservation | feature |
| T-BE-072 | 07 | Merchant Admin mid-setup | `auth/me`; operational API | `setup.step=merchant_setup`; API blocked | resume | feature |
| T-BE-073 | 07 | setup saved at step 3 | new session | resumes at step 3 | persistence | feature |
| T-BE-074 | 07 | completed user | `auth/me` | `setup.required=false` | no repeat | feature |
| T-BE-080 | 08 | each role | notifications, preferences, profile endpoints | authorised per policy | header destinations | feature |
| T-BE-081 | 08 | role without Branch Profile key | `auth/me`; branch profile API | `branch_profile=false`; 403 | server authority | feature |
| T-BE-090 | 09 | HR with no branch assignment, merchant with 3 branches | list staff | rows from all 3 | merchant-wide | isolation |
| T-BE-091 | 09 | Finance in A | request with `X-Branch` of merchant B | 404 | cross-tenant | isolation |
| T-BE-092 | 09 | Front Office | request for other branch | 403 `no_branch_scope` | others unchanged | isolation |
| T-BE-093 | 09 | HR | list with branch filter | only that branch | filter | feature |
| T-BE-094 | 09 | HR creates staff without `branch_id` | POST | 422 `branch_required` | attribution | feature |
| T-BE-095 | 09 | HR | call a Finance validation endpoint | 403 | role limits | authz |
| T-BE-096 | 09 | Audit | any mutating source-record endpoint | 403 | read-only | authz |
| T-BE-097 | 09 | new branch created; another suspended | HR list | new branch present; suspended shown read-only, writes 422 | lifecycle | feature |
| T-BE-100 | 10 | user with HR | add Finance (allowed pair per DEC-09) | permissions per approved rule | multi-role | feature |
| T-BE-101 | 10 | user with Finance | add a forbidden role | 422 `incompatible_roles` | segregation | feature |
| T-BE-102 | 10 | user holds recorder and validator capability | validate own recorded payment | refused by maker-checker | segregation | feature |
| T-BE-103 | 10 | backfill | every membership has exactly its primary role row | true | migration | migration |
| T-BE-110 | 11 | 3 branches, mixed data | summary `group_by=branch` | per-branch rows + per-currency total | consolidation | feature |
| T-BE-111 | 11 | branches in KES and UGX | summary | two totals, never summed | currency separation | feature |
| T-BE-120 | 12 | invoice and receipt | request each of 4 outputs | template identifier matches purpose | 03.1 | feature |
| T-BE-121 | 12 | record with all optional fields empty | view-model | no placeholder text | data binding | unit |
| T-BE-122 | 12 | invoice, receipt | download | `application/pdf`, starts `%PDF`, required filename | 03.6 | feature |
| T-BE-123 | 12 | one record | compare screen JSON and PDF view-model | equal | consistency | unit |
| T-BE-124 | 12 | 1, 12, 60 lines; 120-char names | render | page count grows; no clipped totals | layout | feature |
| T-BE-125 | 12 | user without view right | download link | 403/404 | authz | feature |
| T-BE-126 | 12 | DB snapshot | generate PDF | no financial row changed | read-only | feature |
| T-BE-130 | 13 | registry | each of 11 currencies formatted and parsed | exponent respected (UGX 0) | precision | unit |
| T-BE-131 | 13 | `Money` KES + UGX | add | exception | no mixing | unit |
| T-BE-132 | 13 | new currency row added | use without code change | works | extensibility | feature |
| T-BE-133 | 13 | non-admin | PUT regional settings | 403 | authz | feature |
| T-BE-134 | 13 | open invoices in KES | change currency | 409 with counts | history safety | feature |
| T-BE-135 | 13 | branch override set | effective settings | branch value wins | resolution | unit |
| T-BE-136 | 13 | pre-migration checksum of monetary rows | migrate | checksums equal; all merchants KES/Nairobi | backward compatibility | migration |
| T-BE-140 | 14 | `app/` scan | literal `Africa/Nairobi` outside config/default | none | hardcode removal | static |
| T-BE-141 | 14 | branch in `Europe/London` across DST change | business-day boundary | correct local day both sides | DST | unit |
| T-BE-142 | 14 | branches in two zones | cash-up day close job | each closes at its own local boundary | scheduling | feature |
| T-BE-143 | 14 | stored timestamps | inspect | UTC | storage | feature |
| T-BE-150 | 15 | each of 8 roles | `guide/lessons` | only lessons whose permissions are held | eligibility | feature |
| T-BE-151 | 15 | catalogue manifest | CI check | every lesson's permission keys and route names exist | catalogue integrity | contract |
| T-BE-152 | 15 | user A progress | user B reads/writes it | impossible (own only) | isolation | feature |
| T-BE-153 | 15 | completed lesson; role removed | `guide/lessons` | lesson not offered; history kept | no privilege from history | feature |
| T-BE-154 | 15 | language `sw` with missing translation | lessons | falls back to `en` flag | language | feature |
| T-BE-160 | 16 | `app/` | static scan for UA/client-hint branching | none | device independence | static |
| T-BE-170 | 17 | create branch without `online_payments` | POST | 422 | mandatory choice | feature |
| T-BE-171 | 17 | branch `ready` | toggle off | state `off`; new online request 422 | deactivation | feature |
| T-BE-172 | 17 | off branch with past online payment | refund, view | allowed | history preserved | feature |
| T-BE-173 | 17 | bulk toggle 3 branches, one ineligible | POST | per-branch results; others applied | bulk | feature |
| T-BE-174 | 17 | off branch | record offline payment, validate | unchanged behaviour | regression | feature |
| T-BE-180 | 18 | fake Wallet | create request | one Wallet payment with `SRV-PAY-` ref, purpose `CUSTOMER_TO_MERCHANT`, integer amount, ISO currency | contract | contract |
| T-BE-181 | 18 | request for branch of merchant A | inspect outbound payload | only A identifiers | isolation | contract |
| T-BE-182 | 18 | same idempotency key twice | POST | one request | duplicate | feature |
| T-BE-183 | 18 | active request on invoice | second request | 409 `payment_in_progress` | concurrency | feature |
| T-BE-184 | 18 | Wallet timeout after send | job | `pending_verification`; poll, no new payment | unknown outcome | resilience |
| T-BE-185 | 18 | branch not `ready` / currency unsupported | POST | 422 specific code | gating | feature |
| T-BE-186 | 18 | Wallet 503 no route | POST | 503 `method_unavailable`, user-safe text | availability | feature |
| T-BE-187 | 18 | codebase | `NoDirectProviderIntegrationTest` | passes | boundary | security |
| T-BE-188 | 19 | event with bad signature / old timestamp | POST events | 401; no state change | authenticity, replay | security |
| T-BE-189 | 19 | confirmed event twice | POST | one payment, one receipt | duplicate | feature |
| T-BE-190 | 19 | failed then confirmed (late success) | POST in that order | final `confirmed`; one receipt | late success | feature |
| T-BE-191 | 19 | confirmed then stale processing | POST | status stays confirmed | ordering | feature |
| T-BE-192 | 19 | event amount ≠ request | POST | no allocation; Finance exception | mismatch | financial |
| T-BE-193 | 19 | event for merchant B signed for app | POST | rejected | cross-tenant | isolation |
| T-BE-194 | 19 | browser return without event | GET request | still pending | no false success | feature |
| T-BE-195 | 19 | confirmed | receipt | issued once with service-charge line when applicable | receipt rule | financial |
| T-BE-200 | 20 | fixed 2000 minor on 100000 | compute | total 102000 | fixed | unit |
| T-BE-201 | 20 | 200 bps on 100000 | compute | charge 2000, not on 102000 | percentage base | unit |
| T-BE-202 | 20 | rule changes tomorrow | payment today | old rule; finalised entries unchanged | effective dating | unit |
| T-BE-203 | 20 | overlapping active rules | activate | 409 | config safety | feature |
| T-BE-204 | 20 | charged invoice | document view-model | separate line; totals add up | display | unit |
| T-BE-205 | 20 | 3 branches with entries | billing run | one invoice line, per-branch breakdown, sum equals entries | accrual | financial |
| T-BE-206 | 20 | billing run executed twice | run | entries billed once (unique line link) | no double charge | financial |
| T-BE-207 | 20 | route with `collected_at_source` | billing run | entries excluded | no double recovery | financial |
| T-BE-210 | 21 | confirmed 10000; refunds 6000 pending | request 5000 | 422 `exceeds_refundable` | cap | financial |
| T-BE-211 | 21 | two concurrent 6000 requests on 10000 | parallel POST | one accepted | concurrency | concurrency |
| T-BE-212 | 21 | no reason | POST | 422 | accountability | feature |
| T-BE-213 | 21 | submitted | read | `processing`, not completed | status honesty | feature |
| T-BE-214 | 21 | Wallet says partial unsupported | options endpoint; POST partial | not offered; 422 | provider capability | feature |
| T-BE-215 | 21 | unknown outcome | second refund attempt | blocked while reserved | unknown | resilience |
| T-BE-216 | 21 | refund completed | service-charge entry | per DEC-20 policy | charge on refund | financial |
| T-BE-220 | 22 | prices for on/off | impact endpoint | correct delta and effective date | transparency | feature |
| T-BE-221 | 22 | stale impact token | toggle | 409 | informed consent | feature |
| T-BE-230 | 23 | provider-managed profile | request frequency change | 422 `not_editable` | no false promise | feature |
| T-BE-231 | 23 | editable list [daily, weekly] | request monthly | 422 | provider truth | feature |
| T-BE-232 | 23 | request weekly | before/after Wallet confirmation | `requested` then `confirmed` | honest state | feature |
| T-BE-233 | 23 | payment confirmed, no settlement event | read | `settlement_pending` | payment ≠ settlement | feature |
| T-BE-234 | 23 | any | scan for payout/settlement execution calls to Wallet (restated by OD16) | none for customer money or settlements; the only distribution calls are SRV-BE-26 occurrence instructions for a Citrus payable, behind `CITRUS_PAYABLES` | no payout of customer funds | static |
| T-BE-240 | 24 | data in two merchants, two currencies | each of ten views | scoped, filtered, per-currency totals | reporting | feature |

### M.2 Tests added by the corrective pass (future; none executed)

| ID | Work | Initial state | Action | Expected | Level |
|---|---|---|---|---|---|
| T-BE-250 | BE-09 | HR, Finance or Audit user; merchant with three branches | list without `branch`; list with one branch | all branches of the merchant; then one | feature |
| T-BE-251 | BE-09 | same | write with `branch_id` omitted, `all`, and a branch of another merchant | 422, 422, 404; nothing written | feature |
| T-BE-252 | BE-09 | Audit user | attempt any operational write | 403; flagged-event metadata write allowed | feature |
| T-BE-253 | BE-09 | flag `MERCHANT_WIDE_ADMIN_ROLES` off | list | branch scoping as today | feature |
| T-BE-254 | BE-10 | user with Front Office and Finance roles | record a payment, then validate the same payment | validation refused for that record | feature |
| T-BE-255 | BE-03 | unknown, ineligible, unenrolled, enrolled, locked, suspended emails | email step | same status and body; response times within one band; no mail to non-eligible | security |
| T-BE-256 | BE-04 | one activation token open in two tabs | confirm in both | one credential; second tab gets the generic answer | concurrency |
| T-BE-257 | BE-05 | HR user | reset own authenticator; reset a member of another merchant | both refused; audit entries written | feature |
| T-BE-258 | BE-03 | enrolled user of a suspended merchant | code step | restricted outcome defined for suspended merchants; no operational session | feature |
| T-BE-259 | BE-03 | one email with roles in two accounts | log in | explicit account choice; session carries one context | feature |
| T-BE-260 | BE-12, BE-13 | record with a currency not in the registry | render document; format amount | handled error; no KES fallback | unit |
| T-BE-261 | BE-12 | part-paid invoice | render receipt | content and heading follow the DEC-25 ruling | feature |
| T-BE-262 | BE-20 | the six worked examples of F.12.1 as fixtures labelled illustrative | compute | results match to the minor unit | unit |
| T-BE-263 | BE-20 | merchant on the percentage platform-fee mode; overlap undefined | activate a charge rule for that merchant | refused with the reason | feature |
| T-BE-264 | BE-19 | signed sample events | missing header; duplicated header; body altered; timestamp 301 s off; unknown key; retired key after overlap; replayed nonce; wrong environment; unknown merchant; duplicate event id | all rejected or stored-as-rejected with no state change; duplicate id answers 2xx once processed | contract |

### M.3 Tests added by the 16 Nov 2026 directive (future; none executed; commands Daybreak-free per N.3)

| ID | Work | Initial state | Action | Expected | Level |
|---|---|---|---|---|---|
| T-BE-270 | BE-25 | Merchant Administrator, Finance, Front Office and a Super Administrator without the key | read candidates; save a version | 403 for all; no Wallet call | feature |
| T-BE-271 | BE-25 | Super Administrator with a stale code; with Approval expired; with Approval timing out | save | `step_up_required`; `approval_unavailable`; refused fail-closed; nothing stored | feature |
| T-BE-272 | BE-25 | catalogue with entries in each Wallet state | list candidates; save with each | only `selectable` accepted; others refused with the mapped reason (`unverified`, `unavailable`, `not_onboarded`, `paused`, `wrong_beneficiary`, `unsupported_for_purpose`) | feature |
| T-BE-273 | BE-25 | FLOW A entry with merchant beneficiary; FLOW B entry settling to a Citrus account | save | both refused `wrong_beneficiary` | feature |
| T-BE-274 | BE-25 | fallback equal to primary; two fallbacks; currency not in both entries; bank-only primary while `mpesa_stk` is required | save | 422 with the specific code each time | feature |
| T-BE-275 | BE-25 | two administrators start from version 3 | both save | one becomes version 4; the other 409 `gateway_policy_conflict` | concurrency |
| T-BE-276 | BE-25 | version saved | Wallet answers 202, then acknowledged / rejected | `pending_acknowledgement` → `active` (or `scheduled`) / `rejected` with reasons and version 3 still active | feature |
| T-BE-277 | BE-25 | Wallet unreachable during publication | outbox runs three times | one publication when Wallet returns; same idempotency key; status never shown active meanwhile | resilience |
| T-BE-278 | BE-25 | signing key configured | publish; inspect logs; rotate key | signature verifies against the canonical string; secret never logged; old key accepted during overlap only | security |
| T-BE-279 | BE-25 | FLOW A version 5, FLOW B version 2 | change FLOW B | FLOW A untouched; histories separate | feature |
| T-BE-280 | BE-18, BE-25 | request pending under FLOW B version 4; version 5 acknowledged | read the request; create a new request | old request keeps 4; new request carries 5 | feature |
| T-BE-281 | BE-18 | Wallet answers `POLICY_VERSION_INVALID` + `GATEWAY_POLICY_STALE` | create request | request `cancelled` (`policy_stale`); invoice unchanged; user told to request again | feature |
| T-BE-282 | BE-19, BE-25 | `gateway_route.suspended` with `fallback_eligible` true / false | apply | purpose `route_suspended`; branch stays active through the fallback / becomes unavailable with the reason; policy unchanged | feature |
| T-BE-283 | BE-18 | Wallet refuses with `ROUTE_INACTIVE` + `GATEWAY_UNAVAILABLE`; `ROUTE_NOT_FOUND` + `NO_ELIGIBLE_ROUTE` | create request | the two plain messages of F.17; nothing recorded as paid | feature |
| T-BE-284 | BE-18 | browser sends `provider_id` or a method outside the policy | create request | provider field ignored (not in schema); method refused 422 `method_not_allowed` | security |
| T-BE-285 | BE-25 | DEC-31 unset; then set with Wallet flags | save a merchant exception | refused; then accepted as a separate scoped version | feature |
| T-BE-286 | BE-25 | purpose active with a pending payment | pause; then resume | no new intents; pending payment completes and is receipted; tombstone published; resume needs a fresh code | feature |
| T-BE-287 | BE-25 | Pay Hero Kenya entry `not_onboarded`, later `active` | list candidates | not selectable, then selectable; labelled aggregator; Daraja labelled direct; no payout capability shown | feature |
| T-BE-288 | BE-19, BE-25 | `gateway_policy.attention_requested` | apply | notification and alert with Wallet's reason; nothing changed | feature |
| T-BE-289 | BE-25 | any save, pause or rejection | read audit | actor, before and after, reason, code time, evidence date, outcome; no secret | feature |
| T-BE-290 | BE-23 | provider offers [daily, weekly] | request monthly; request weekly | 422 `not_offered`; weekly `requested` beside the confirmed value until the provider confirms | feature |
| T-BE-291 | BE-23 | FLOW B moves to a provider offering [monthly] only | re-read profiles | previously requested weekly shown "Not offered by {provider}"; nothing mapped | feature |
| T-BE-292 | BE-26 | no programme | call each payable endpoint | 409 `payout_programme_not_enabled`; no Wallet call | feature |
| T-BE-293 | BE-26 | programme allows weekly and monthly | save daily; save fortnightly before Wallet supports `interval` | 422 `cadence_not_allowed` both | feature |
| T-BE-294 | BE-26 | merchant in `Europe/London`, weekly Sunday 01:30 cut-off across the DST change | compute | correct UTC instants; one occurrence each week | unit |
| T-BE-295 | BE-26 | obligation refunded before inclusion; another after inclusion | accrue and author | first `void`, excluded; second raises a Finance exception; no claw-back | financial |
| T-BE-296 | BE-26 | snapshot | alter an item after freeze; total ≠ sum; negative amount | refused by trigger or validation | database |
| T-BE-297 | BE-26 | scheduler fires twice for one due time | author | one occurrence; one Wallet call | concurrency |
| T-BE-298 | BE-26 | obligation of merchant B in merchant A's run; obligation not owed by Citrus | author | refused; nothing sent | financial |
| T-BE-299 | BE-26 | merchant changes cadence after an occurrence was authored | save | new version applies from the next unauthored occurrence; no backdating | feature |
| T-BE-300 | BE-19, BE-26 | each Wallet readiness, run and item state | apply events | statuses of F.18; "Paid" only on `confirmed`; reference shown only then | feature |
| T-BE-301 | BE-26 | destination change during a run | apply | run keeps the pinned version; new destination only after Wallet verification | feature |
| T-BE-302 | BE-26 | merchant suspended | cut-off | no occurrence authored; in-flight resolves | feature |
| T-BE-303 | BE-26 | stale code | save preference or destination | `403 step_up_required` | feature |
| T-BE-304 | BE-26 | programme without fee bearer or DEC-30 record | enable | 409 `programme_gate_missing` | feature |
| T-BE-305 | BE-26, BE-21 | refund of a customer sale | search code paths; run the refund | no path draws from payables; refund follows F.13 | static + feature |
| T-BE-306 | BE-24, BE-26 | sales settlements, Citrus charges and payables in one period | reports and exports | three separate totals per currency; never summed | financial |
| T-BE-307 | BE-26 | Wallet reports success after a failure | apply | final state from Wallet with a reconciliation note; obligation not duplicated | resilience |
| T-BE-308 | BE-26 | two merchants due together; one paid, one failed | read as each merchant | each sees only its own status | isolation |
| T-BE-309 | BE-26 | Wallet item `processing` for 48 hours | poll | `processing` or `unknown`; never "Paid"; bounded polling | resilience |
| T-BE-310 | BE-26 | Wallet readiness `awaiting_funds`, `awaiting_provider_enablement`, `awaiting_external_approval` | apply | `awaiting_funds`, `awaiting_provider` with reasons; no balance shown | feature |
| T-BE-311 | BE-26 | occurrence in USD for a KES recipient | author | refused before Wallet | feature |
| T-BE-312 | BE-26 | two workers authorise one snapshot | run | one instruction | concurrency |
| T-BE-313 | BE-26 | any payload | inspect | `legal_funding_entity` is `CITRUS_LABS_LIMITED`; no Glasoft value | contract |
| T-BE-314 | BE-26 | destination belonging to another legal entity | submit | `third_party_account_refused` | security |
| T-BE-315 | all | future command register (N.3) | review each command | every recommended command traced Daybreak-free; untraced ones marked `DAYBREAK_TRIGGER_UNVERIFIED` and not recommended | review |

---

## N. Decisions, launch and handoff

### N.1 Decision and conflict register (single canonical table for Servana)

| DEC | Sources in conflict | Known facts | Controlling rule | Safe interpretation used in this plan | Impact | Evidence needed | State |
|---|---|---|---|---|---|---|---|
| 01 | Change 02 vs Development Plan §17, `CLAUDE.md` §1 (Magic Link only) | TOTP infra exists | Latest owner change | Email + TOTP login; magic link kept as activation/recovery token | BE-03/04; FE-04/05 | owner sign-off before code | RESOLVED_FOR_PLANNING |
| 02 | Change L654 vs Plan §18 mandatory MFA roles | Login becomes one factor | Latest owner change, safeguards retained | Step-up freshness unchanged; stricter lockout; owner accepts residual risk | BE-03 | written acceptance | DECISION_REQUIRED (risk acceptance only) |
| 03 | Change L606–620 vs repository assets | No licensed authenticator/store marks present | — | Text links until official assets supplied | FE-05 | brand assets and terms | EXTERNAL_CAPABILITY_DEPENDENCY |
| 04 | New permission keys vs `CLAUDE.md` §9 | Matrix changes need approval | Repository rule for future code | Keys listed in D.2 | BE-05, 13, 17, 21, 23 | owner approval | DECISION_REQUIRED |
| 05 | Change 01 vs UI/UX plan §8.3 (16 regions); eight role pages vs "the landing page" | Eight pages exist | Latest owner change | Five sections on all eight pages | BE-02; FE-02 | owner confirms eight-page scope | RESOLVED_FOR_PLANNING |
| 06 | Change 03 vs stack | No PDF library; SVGs are traced paths | — | HTML/CSS templates; extend current renderer or add a PHP PDF library after reading `ReceiptDocumentRenderer` | BE-12 | stack approval if library added | DECISION_REQUIRED |
| 07 | Change L1224 (".citruslabs.co.ke suffix"); Approval scope uses `@citruslabs.co.ke` and once `@citruslabs.limited`; no API defined | Scope document only | Master prompt: exact `@citruslabs.co.ke` | Exact-domain rule now; authority client behind interface; fail closed | BE-06; FE-07 | Approval API contract and credentials | EXTERNAL_CAPABILITY_DEPENDENCY |
| 08 | Change 04 vs `CLAUDE.md` §6.8, Plan §15 | Glasoft §7.5–7.7 defines HR, Audit, Finance as merchant roles | Latest owner change | Three roles merchant-wide; others unchanged | BE-09 | matrix amendment | RESOLVED_FOR_PLANNING |
| 09 | Change L892 vs single-role schema; no pair list given | Glasoft §7.5: HR "enforce incompatible-role rules", "another authority for self-escalation" | — | Default forbidden pairs: Audit with any other role; Finance with Front Office; HR may not assign roles to self. Active-role-per-host session | BE-10 | owner-approved pair table | DECISION_REQUIRED |
| 10 | Notes L8–10 vs no integration code | Wallet product API exists in Wallet repo (unmerged stack) | — | One Wallet client; configuration-driven | BE-18 | Wallet sandbox credentials | EXTERNAL_CAPABILITY_DEPENDENCY |
| 11 | Change 05 vs UI/UX plan §2.3, §7.5 (160 pages) | Eight entries exist | Latest owner change | Mark `removed_by_authority`; required total 152 before Guide entries are added | BE-07; FE-09 | owner confirms count | RESOLVED_FOR_PLANNING |
| 12 | Change L1219 (Kiswahili "where approved translations are available") | No translations supplied | — | English ships; Kiswahili structure ready | BE-15; FE-15 | approved translations | EXTERNAL_CAPABILITY_DEPENDENCY |
| 13 | Working tree vs `CLAUDE.md` §3 logo rules | `Logo.png` deleted; SVG stacked logo added; no dark variant | Latest owner action | SVG becomes the source; dark variant pending | FE-01 | dark-background and horizontal lock-ups | DECISION_REQUIRED |
| 14 | Change 10 vs UI/UX plan §11.1 | Footer props already support both | Latest owner change | Public-only links | FE-08 | — | RESOLVED_FOR_PLANNING |
| 15 | Change 12 vs `CLAUDE.md` §1, UI/UX plan §16 | KES/Nairobi assumptions widespread | Latest owner change | Configurable with KES/Nairobi defaults | BE-13/14 | — | RESOLVED_FOR_PLANNING |
| 16 | Change L1429–1437 (conversion) | No rate source named | "never invented" | No conversion built; reports per currency; rate table only when a source is approved | BE-13 | approved rate source | DECISION_REQUIRED |
| 17 | Change 13 §8 vs Technical Details §11 and `CLAUDE.md` §6.1 (no JavaScript layout decisions) | Both forbid user-agent detection | Technical Details + latest change | Registry is data; visibility switched by CSS media queries at 767 px; no API gating | FE-14; BE-16 | owner approves the classification | RESOLVED_FOR_PLANNING |
| 18 | Change L1617–1630 (automatic receipt) vs receipt-only-after-validation rule | Rule is enforced in DB | Latest change + retained invariant | Wallet-confirmed event recorded as system validation; DB rule kept | BE-19 | owner approval of system validator | DECISION_REQUIRED |
| 19 | Change L1631–1671; Wallet §10.7; existing percentage platform fee (Plan §51) | File shows customer-added charge, later billed to merchant | Later Wallet §10.7: accrue as merchant billing obligation | As in chapter I; never also apply percentage platform fee to the same online payment unless approved | BE-20 | rate values, bearer options, interaction with existing fee mode | DECISION_REQUIRED |
| 20 | Change L1696 ("configured service-charge refund or adjustment policy") | Policy not defined | — | Policy field with values `retain`, `reverse_proportionally`; default unset blocks activation | BE-20/21 | owner policy; tax treatment | DECISION_REQUIRED |
| 21 | Change L1698–1703 (no multi-stage approval) vs existing step-up on refund finalisation | — | Latest change | Single authorised user; keep one fresh-TOTP confirmation | BE-21 | which roles may refund | DECISION_REQUIRED |
| 22 | Change L1704–1713 ("merchants or branches") | Billing unit unclear | — | Price per branch by payment mode | BE-22 | owner pricing model and values | DECISION_REQUIRED |
| 23 | Change L1728–1795 vs Wallet §10.5, §10.12, §11.7 | Later Wallet text replaces Citrus-to-merchant settlement | Later corrective section | Provider-managed settlement; read model only | BE-23 | provider capability per account | RESOLVED_FOR_PLANNING; activation EXTERNAL_CAPABILITY_DEPENDENCY |
| 24 | Wallet §11.12 (distributions via source-product schedules) vs Servana change file (no schedule editor) and Wallet §10.10; OD16 §4.2 asks for a merchant payout period for real Citrus payables | No Servana payable programme defined | OD16 for the contract; Servana scope for the programme | Generic gated authoring contract specified (SRV-BE-26, SRV-FE-22); no programme invented | BE-26; FE-22 | DEC-30 record | `NOT_ACTIVATABLE` until DEC-30 (was DEFER_BY_LATEST_SCOPE) |
| 25 | Receipt design lists every invoice service under "Services Paid For" on a part payment; sample tax figure is not a consistent rate; design shows a third-party M-PESA mark; general email design carries placeholder contact values | Renders viewed 15 Nov 2026 | Honest documents; no invented tax or contact data | View model shows stored values only; wording for part payments awaits a ruling; third-party marks only with licensed assets; placeholders never shipped | BE-12, FE-12 | owner ruling on part-payment wording; approved contact values; mark licence | `UNRESOLVED_BUSINESS_DECISION` |
| 26 | Receipt PDF writer (`MinimalPdf`, text lines) vs the approved branded designs | Renderer read 15 Nov 2026 | Repository governance on new dependencies | Branded PDF needs a layout-capable renderer; kept behind the template flag until approved (extends DEC-06) | BE-12 | choice of renderer | `UNRESOLVED_BUSINESS_DECISION` |
| 27 | Earlier draft field names for the Wallet contract vs the frozen contract | Frozen OpenAPI read | Wallet Backend plan chapter H | H.2, H.3, H.5 corrected to the existing names | BE-18, BE-19 | — | RESOLVED_FOR_PLANNING |
| 28 | Landing images that show Magic Link wording and dollar amounts vs changes 02 and 12 | Images viewed 15 Nov 2026 | Later change file | Affected images are not used for the sections whose message they contradict until replaced (Frontend plan A.3) | FE-02 | replacement artwork | `UNRESOLVED_BUSINESS_DECISION` |
| 29 | OD16 §2 (Servana Super Administrator chooses FLOW A and FLOW B gateways) vs earlier Wallet text where the Wallet Owner set preferred and fallback routes | Revised Wallet plan A.5.1, F.4.1 (Wallet DEC-28) | OD16 | F.17; Wallet validates and may block, never edits | BE-25; FE-21 | Wallet policy-signing key at onboarding | RESOLVED_FOR_PLANNING |
| 30 | OD16 §4.2 (merchant payout period for Citrus-funded payables) vs no Servana programme defining what Citrus owes merchants | Scope documents read | OD16 + "do not invent" | Contract specified, `NOT_ACTIVATABLE`; programme needs name, legal basis, entitlement rule, currency, fee bearer, tax, cadences and Wallet funding route | BE-26; FE-22 | owner and adviser record; Wallet DEC-33 | OPEN — owner |
| 31 | OD16 §2(2) branch or merchant exceptions to the product-wide FLOW B default | No rule supplied | OD16 ("narrowly justified, governed, audited") | Product default only; exceptions refused until the owner names the allowed cases | BE-25; FE-21 | owner rule; Wallet `application_policy_flags` | OPEN — owner |
| 32 | Permission matrix note "configuration approver should differ from creator" (D.5) vs a solo founder as the only Super Administrator | Matrix note read; enforcement in code `TO_VERIFY_IN_REPOSITORY` | Repository rule where enforced; OD16 asks for step-up and Approval | Single Super Administrator with fresh code and current Approval; if the matrix rule is enforced for `platform.*` configuration, a second approved Super Administrator confirms (`pending_second_approval`) — a product control, not a GitHub review | BE-25 | read the enforced matrix rule | DECISION_REQUIRED |
| 33 | Payout charges, fee bearer and tax for Citrus-funded payables | None defined | — | No programme enabled while unset | BE-26 | owner policy; adviser | OPEN — owner |
| 34 | Development governance: Daybreak and a blanket human GitHub reviewer | OD16 §8 | OD16 | N.3: no Daybreak-triggering command; no blanket reviewer; real controls kept | all | command trace | RESOLVED_FOR_PLANNING |

### N.2 External dependencies
Approval for Citrus contract; Wallet sandbox and production credentials; provider onboarding of each merchant (lead time outside engineering); licensed third-party marks; logo variants; translations. OD16: Wallet's catalogue, gateway-policy and distribution operations published (Wallet H.11) with a policy-signing key for Servana; provider accounts that Wallet marks eligible (no Pay Hero Kenya account exists today); a Citrus payable programme and its funding route (DEC-30, Wallet DEC-33).

### N.3 Release, containment and pilot (future)
Per phase: one branch and PR, CI green, proof file. Additive migrations first; feature flags default off; pilot on one consenting merchant for P04, P05, P07, P10. Online payments: sandbox → one pilot branch with owner-set limits → wider. Containment: `AUTH_LOGIN_MODE`, `MERCHANT_WIDE_ADMIN_ROLES`, per-branch payment state, charge rules inactive, `PRODUCT_GATEWAY_POLICIES`, `CITRUS_PAYABLES`. No deployment is part of this plan.

**Development governance (OD16 §8).** No future test, CI job, hook, scheduled check or agent named here may launch, schedule or trigger ChatGPT Codex Daybreak, and Daybreak settings are not changed. Ordinary testing stays required (Pest, Larastan, Pint, Vitest, Playwright with axe, contract tests against a Wallet fake); a command is recommended only after its workflow, hooks and transitive triggers are traced — otherwise it is `DAYBREAK_TRIGGER_UNVERIFIED` and not run. No independent human GitHub pull-request reviewer is required merely because the founder works alone; real enforced branch protection, required checks, security scans, the repository's own approval step (`CLAUDE.md` stop-and-ask list) and financial and Approval controls stay. An AI check is never recorded as a human review. Ordinary pull-request close-out (non-bypass merge and return to the tracked `origin/main`) only with the owner's authorisation for that phase and every real check green. This plan authorises no Git action.

### N.4 Handoff
Frontend counterparts and their BE dependencies are listed in the Frontend plan chapter H and L. Readiness for each phase = decisions for that phase resolved + test stack available + for P10c–e the Wallet work packages MVP-05, MVP-06, MVP-07 delivered to sandbox; for P10h Wallet `WLT-BE-05.7` and `05.8` in sandbox; for P10i DEC-30 and Wallet MVP-08 with `08.9`.

### N.5 Corrective review record (15 November 2026)

Review checks and where each is answered. They are not work packages.

| Check | Result | Where |
|---|---|---|
| QA-003 interface source-backed (consumer side) | CLOSED | H.2, H.3, H.5; canonical text in the Wallet Backend plan H |
| QA-004 no invented schedule producer | ALREADY_SATISFIED, restated | H.5 last row, DEC-24 |
| QA-005 funds and charge incidence | CLOSED for planning; rates are decisions | F.11.1, F.12.1, DEC-19, 20, 22 |
| QA-006 Approval dependency | CLOSED for planning; external API is a dependency | E.9, DEC-07 |
| QA-009 complete work-package cards | CLOSED | L.2 |
| QA-012 role, action and scope matrix | CLOSED; role-pair policy is a decision | D.5, DEC-09 |
| QA-013 currency inventory and no silent conversion | CLOSED | F.8.1 |
| QA-018 standing of the numbered documents | CLOSED | A.6 |
| QA-020 no orphan requirement, task or test | CLOSED by mechanical check of this file | B, L.2, M, M.2 |

No test, build, migration or Git command was run to produce this file.

### N.6 Corrective review record (16 November 2026, OD16)

| Check (OD16 §9) | Result | Where |
|---|---|---|
| Super Administrator owns two independent gateway preferences from eligible entries only; merchants cannot change a gateway | CLOSED | F.17, D.6, OD.1, OD.2, T-BE-270, T-BE-279 |
| Provider-supported sales-settlement frequency request kept apart from the Citrus-payable payout period | CLOSED | F.15, F.18, OD.5, OD.6 |
| Wallet alone runs provider integrations and payouts; Servana sends recipients, amounts and schedules for a real payable only | CLOSED for planning; `NOT_ACTIVATABLE` until DEC-30 | F.18, H.2, H.5 |
| Pay Hero Kenya shown only when Wallet makes it eligible; no payout support assumed | CLOSED | F.17, T-BE-287 |
| 14 change groups and legacy IDs intact; each new requirement mapped to BE, FE, test and phase | CLOSED | B, L, M.3 |
| Contract names match the revised Wallet plan | CLOSED | H.2, H.3, H.5 |
| No Daybreak-triggering command; no blanket human reviewer; nothing executed | CLOSED | N.3, T-BE-315 |

No test, build, migration, provider call, financial transaction or Git command was run to produce this revision.
