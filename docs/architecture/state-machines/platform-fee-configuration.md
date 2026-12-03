# Platform-Fee Configuration — State Machine (Plan §13.10, §51, §52; Phase 20E)

> Named mandatory state-machine specification (Plan §25.1). One named domain action per legal
> transition; `status` is **never** assigned directly — every change runs through its named action via
> `PlatformFeeConfigurationStateMachine`, and any unlisted pair returns `422 invalid_state_transition`.
> There is **no** generic `PATCH status` route. Money is integer minor units (`Money`); timestamps UTC;
> effective-date business logic is `Africa/Nairobi`; percentage arithmetic is round-half-up to integer
> minor units (ADR-005). Mirrors and reuses the Phase 20A effective-dated platform-configuration
> conventions (see `preferred-personnel-fee-rule.md`, `platform-billing-settings.md`).
>
> **Amended 1 December 2026 — SEC-P00-01 B1/B2** under the owner's approved scope amendment
> (`Servana_SEC-P00-01_Final_Owner_Decisions_and_Codex_Scope_Amendment.md` §§5.1–5.2, SHA-256
> `12765249…`; owner-held, not committed). Supersede now creates an unapproved **proposal**; only the
> creator edits a draft; a distinct checker approves the exact reviewed **version**; the handover happens
> at the approved effective date. Rates, tiers, basis, rounding, currency and the fee formula are
> unchanged. Proof: `docs/proof/sec-p00-01.md` §14 and `docs/proof/sec-p00-01/b1-b2-implementation.md`.

Aggregate: `platform_fee_configurations` (platform-scoped; no `merchant_id`/`branch_id`). Actor: **Super
Administrator** only (`platform.platform_fee.configure`; `platform_mutation`; mandatory MFA; fresh step-up
on create/edit/approve/supersede/cancel; `change_reason` required). All merchant/branch roles (Merchant-Admin,
HR, Finance, Front-Office, Personnel, Branch-Manager, Audit) receive **no** management authority — they only
experience the resolved result. Maker and checker are per-artifact responsibilities under the same
permission, identified by `users.id` (ADR-007); no new role or grant.

## States (mirror the DB CHECK)

```text
draft        unapproved terms; only its creator may revise them (each revision = new version)
scheduled    approved by a distinct checker, future effective_from; participates in overlap exclusion
active       approved and in force; monetary terms IMMUTABLE (change = a successor proposal)
superseded   terminal; replaced by an approved successor at its effective date; retained for history
cancelled    terminal; a draft/scheduled config withdrawn before it ever took effect
```

Columns added by `2026_12_01_000001` (forward-only expand): `version` (reviewed-content version; NULL on
every row that existed before it = legacy), `predecessor_id` (the active configuration a proposal replaces),
`predecessor_prior_effective_to` (the predecessor's window end before this successor's approval bounded it).

## Transition inventory (authoritative arrow set — unchanged)

```text
(none)      → draft            create configuration, or propose a successor of the active version
draft       → draft            creator edits draft terms in place (version + 1)
draft       → scheduled        distinct checker approves the reviewed version; future effective_from
draft       → active           distinct checker approves the reviewed version; effective_from = today
draft       → cancelled        cancel before approval
scheduled   → active           the approved effective_from is reached (handover; no second approval)
scheduled   → cancelled        cancel an approved version before it takes effect
active      → superseded       its approved successor takes effect
```

No unlisted transition is allowed. `superseded`, `cancelled` are terminal. `active` has no `expired`
boundary; an `effective_to` in the past simply makes it non-effective at resolution. Every other pair →
`422 invalid_state_transition`. A `scheduled` version is never approved a second time.

---

### create — (none) → draft  (`CreatePlatformFeeConfiguration`)
```text
actor: Super Admin | permission: platform.platform_fee.configure | class: platform_mutation | MFA: mandatory | step_up: required | idempotency: required
input_validation: billing_mode; percentage component ⇒ percentage_basis_points (0..10000) required; fixed_amount_plus_percentage ⇒ fixed_component_minor(>=0) present; tier_behavior ∈ {customer_centric,shared,business_centric} required for percentage modes; shared ⇒ shared_split_basis_points (0..10000) present; fee_basis_type ∈ E2 vocabulary; currency char(3) upper; effective_from (date); effective_to nullable (> effective_from); change_reason non-empty. NO merchant_id/branch_id/status/approved_by/created_by/version/predecessor accepted.
writes: configuration(status=draft, created_by=actor, version=1)
audit_event: platform_fee.configuration_created (info; version, effective window)
failure_codes: 422 validation, 403
```

### propose successor — active (unchanged) + (none) → draft  (`SupersedePlatformFeeConfiguration`, route `…/supersede`)
```text
actor: Super Admin | permission: platform.platform_fee.configure | MFA: mandatory | step_up: required | idempotency: required
preconditions: target is the active version (else 422 invalid_state_transition); it has no approved successor (else 409 conflict)
input_validation: terms as create; billing_mode and currency equal the predecessor's; effective_from ≥ today (Africa/Nairobi), > predecessor.effective_from and ≤ predecessor.effective_to when set (else 422 validation_failed)
writes: NEW draft (created_by=actor, version=1, predecessor_id=target). The predecessor is NOT changed: no status, window or term change.
financial effect: none (drafts never resolve)
audit_event: platform_fee.configuration_created (origin=successor_proposal, predecessor_configuration_id) — never a supersede/activation event
```

### edit draft — draft → draft  (`UpdatePlatformFeeConfigurationDraft`)
```text
actor: Super Admin who CREATED the draft | permission: platform.platform_fee.configure | MFA: mandatory | step_up: required | idempotency: required
order (row-locked): status = draft (else 422 platform_fee_configuration_not_editable) → persisted created_by = actor (else 403 permission_denied) → version not NULL (else 409 conflict: legacy, frozen) → successor keeps predecessor scope/start rules (else 422)
writes: revised terms in place; version = version + 1; created_by, predecessor_id, status and approval fields never written
audit_event: platform_fee.configuration_updated (version_before, version, changed_fields, before/after of each changed term)
```

### approve — draft → active | scheduled  (`ApprovePlatformFeeConfiguration`)
```text
actor: Super Admin who is NOT the creator | permission: platform.platform_fee.configure | MFA: mandatory | step_up: required | idempotency: required | severity: critical
input: change_reason, expected_version (required JSON integer ≥ 1; else 422 validation_failed)
lock order: (billing_mode, currency) advisory xact lock → due-handover recovery → row FOR UPDATE → predecessor FOR UPDATE
order: status = draft (else 422 invalid_state_transition) → created_by ≠ actor (else 403 maker_is_checker) → version not NULL and = expected_version (else 409 conflict) → effective_from ≥ today Africa/Nairobi (else 422 validation_failed: late approval fails closed) → predecessor still active, no other approved successor, start still inside its window (else 409 conflict)
writes: predecessor.effective_to = successor.effective_from (successor.predecessor_prior_effective_to = previous value); approved_by=actor; approved_at=now(); status → active (effective_from = today) or scheduled (future); for an immediate successor the predecessor → superseded in the same transaction
database guards: EXCLUDE over active+scheduled windows (409 platform_fee_configuration_overlap); UNIQUE approved successor per predecessor; CHECK versioned approved_by ≠ created_by
audit_event: platform_fee.configuration_approved (version, window, predecessor id, predecessor window before/after); + platform_fee.configuration_superseded for an immediate handover
```

### handover — scheduled → active, predecessor active → superseded  (`PlatformFeeConfigurationHandover::applyDue`)
```text
trigger: the approved effective_from (Africa/Nairobi) is reached. Applied under the scope lock by every approve/supersede/cancel of that scope and by `php artisan billing:apply-platform-fee-handovers` (idempotent; NOT scheduled — scheduling it is an operational decision outside SEC-P00-01)
applies only: scheduled rows with a reviewed version (approved by a distinct checker); never drafts or legacy rows
bookkeeping only: the resolver already selects the version by window, so a late, repeated or missing run cannot open a gap or activate early
audit_event: platform_fee.configuration_activated (no actor; trigger=effective_boundary) + platform_fee.configuration_superseded (no actor) for the predecessor
```

### cancel — draft | scheduled → cancelled  (`CancelPlatformFeeConfiguration`)
```text
actor: Super Admin | permission: platform.platform_fee.configure | MFA: mandatory | step_up: required | idempotency: required | severity: critical
preconditions: status ∈ {draft, scheduled not yet in force}. A reviewed scheduled version whose effective_from has been reached is in force and is treated as active → 422 invalid_state_transition. Active is replaced, never cancelled.
writes: status → cancelled; for an approved scheduled successor, its predecessor's previously approved effective_to is restored (409 platform_fee_configuration_overlap if another approved version now occupies that window)
audit_event: platform_fee.configuration_cancelled (version, predecessor id, restored window)
```

## Resolution (read path — `ResolveEffectivePlatformFeeConfiguration`)
```text
given: billing_mode (from platform_billing_settings), currency, an instant or date → its Africa/Nairobi business date
effective config = an approved row whose half-open [effective_from, effective_to) window contains the captured Nairobi date.
Active rows remain eligible. Scheduled rows require a reviewed version. A superseded row requires a bounded window and a matching, distinctly approved versioned successor that completed handover at that bound.
The EXCLUDE constraint keeps live windows disjoint. Resolution refuses more than one eligible result, including overlaps involving historical rows.
percentage mode + no effective config → typed domain error (fail closed).
fixed_amount mode → NO config resolved (engine inert).
drafts, cancelled rows and legacy (unversioned) scheduled rows never resolve; legacy active rows keep resolving (no automatic suspension).
The resolved config is snapshotted onto the invoice at finalization and onto the ledger entry at validation; a later config change NEVER recalculates an issued invoice or entry.
```

## Retry, review and audit

Every create, edit, proposal, approval and cancellation requires an `Idempotency-Key`. Fresh
scope, permission and step-up checks precede replay. One transaction commits the business change,
its audit event and its replay result together. The request fingerprint binds the route and body.
Use the original key and exact terms after an uncertain response. A concurrent retry receives
`request_in_progress` and can retry after the indicated interval. A definitive result retires
the browser intent.

The browser keeps retry terms in memory. A refresh carries only an unresolved-request marker.
If the original intent is unavailable or expired, reconcile it against the current server records
before submitting a new request. Approval loads the proposal and any predecessor from their
detail endpoints and requires a reason. The server binds approval to the displayed version and
rechecks the predecessor under lock.

The lifecycle events capture masked reasons and the relevant terms, versions, windows and lineage
at mutation time. Effective-date bookkeeping records the approved version, effective boundary,
execution timestamp and the corresponding approval event when available.

## Legacy rows (pre-2026_12_01_000001)
- Every row that existed before the expand has `version = NULL`. Its term authorship cannot be
  established (the retained update event named no fields), so a legacy **draft** is frozen: it cannot be
  edited or approved and is replaced by a clean new proposal (cancel remains available). Nothing is
  rewritten or backfilled; `created_by`/`approved_by` are never changed.
- A legacy **scheduled** row is never activated automatically (before B1 no activation path existed);
  its disposition belongs to the B4 historical review. Legacy **active** rows keep governing.
- Historical same-actor approvals are B4 review findings, not repaired here.

## Notes
- Generic `PATCH status` does not exist; one route/action per transition.
- `active` monetary terms are immutable. The only write to an approved row other than its status is the
  predecessor's `effective_to` bound/restore performed by an approved successor's approval or
  cancellation, which the checker reviewed as part of that successor.
- The DB `EXCLUDE USING gist` (over `active`+`scheduled` for the applicability boundary) is the
  authoritative overlap guard; the action pre-checks + advisory lock produce friendly 409s.
- No legacy backfill. See `docs/architecture/data-dictionary/billing-and-wallet.md`.
