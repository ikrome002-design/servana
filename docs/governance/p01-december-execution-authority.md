# P01 and P00-AMD-01 execution authority — 18 December 2026

The owner authorized the P01 release and the separate documentary amendment in the
18 December execution brief. ADR-026 and the standing two-agent governance continue to govern
future assignments. This assignment uses Codex's structured technical self-review under the
owner's express exception.

## Release workflow

- Owner authorization of the phase covers ordinary implementation, diagnosis, mandatory tests,
  evidence, exact staging, commit, feature push, PR, hosted CI and normal protected merge. Real
  enforced reviews, signatures and branch rules remain binding.
- Apply each gate at the operation it governs. Missing financial activation, document-source
  or asset approval holds its owning work. Independently eligible work proceeds. A merge-only
  rule permits eligible local review and publication. Hosted CI follows the first eligible push.
- Recover ordinary failures using the Manifesto. Retain failed attempts and classify test failures,
  skips, pending and unavailable checks. Reuse evidence only when relevant source, runtime,
  configuration, test selection and policy inputs match. Run full mandatory gates on stabilized
  inputs; renew invalidated proofs.
- A scoped technical self-review is internal review. Actual independent and human approval
  evidence retains its own provenance. Never fabricate approval, alter permissions or lower a
  security, data, financial or quality gate for release convenience.
- Maintain the single registered development checkout. Stacking requires an authenticated
  external GitHub Actions restriction and the separately authorized immediate dependency,
  plus adequate local acceptance, audit and publication evidence for the parent.
- Trace actual commands and observable downstream event consumers before execution. Keep Daybreak
  and its settings untouched. Describe the scope of observation and hold only operations with a
  concrete or materially unresolved trigger risk.

## Scope and approval boundaries

P01 BE-01 and FE-08 proceed independently of AG-S01 and AG-S02. FE-01 needs usable owner marks
and actual visual approval; FE-03 depends on FE-01 and BE-01. A core P01 PR may be followed by
an asset-dependent companion PR. P00-AMD-01 requires its own exact source inputs and its own
protected documentary PR before the first affected commercial fee implementation. No future
phase implementation, persistent account provisioning, production activation or deployment is
authorized by this record.
