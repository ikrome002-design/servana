# Preferred-personnel fee rule lifecycle

Plan §§13.10, 19.3, 41 and 47. ADR-005 governs integer minor-unit arithmetic and round-half-up. ADR-007 governs independent approval. These rules apply independently of percentage platform billing.

## Authority and terms

The platform routes require a signed-in Super Administrator on the platform host, mandatory MFA, and the existing platform.preferred_personnel_fee.manage permission. Every write also requires fresh billing-configuration step-up, its Form Request and policy, and an atomic Idempotency-Key. The signed-in actor supplies the maker or checker identity. Branch users with preferred_personnel_fee.view_branch_rule retain a separate, masked read of the applicable rule within branch scope.

A rule applies to either platform_default or one actual service. A fixed rule carries the amount in integer minor units and its currency. A percentage rule carries 0–10,000 basis points. Both carry the service item calculation basis and a half-open Africa/Nairobi date window, including its start and excluding its end.

| Operation | Allowed change | Audit event |
| --- | --- | --- |
| Create | Maker saves an unapproved draft at version 1. | preferred_personnel_fee_rule.created |
| Propose replacement | Maker saves a separate draft at version 1 with fixed predecessor and scope. The current window and terms remain effective. | preferred_personnel_fee_rule.proposed |
| Edit a draft | Only the original maker can save terms. The expected version must match and each successful edit advances it. | preferred_personnel_fee_rule.edited |
| Approve | A distinct checker names the exact reviewed version and records a reason. Approval on the proposed date results in active. Approval for a future date results in scheduled. Approval after the proposed date, stale review, and changed predecessor all fail closed. | preferred_personnel_fee_rule.approved |
| Cancel | An authorized administrator can withdraw a draft or an approved schedule before it begins. A scheduled replacement restores the prior end bound atomically. Unverified legacy schedules can be withdrawn. | preferred_personnel_fee_rule.cancelled |
| Promote scheduled | After the approved boundary, bookkeeping can mark the successor active. The resolver already honors its approved window. | preferred_personnel_fee_rule.activated |
| Supersede prior | At the effective boundary, the bounded predecessor becomes superseded. Prior captured dates still resolve through proven adjacent lineage. | preferred_personnel_fee_rule.superseded |
| Expire | Bookkeeping can move a versioned active rule to expired once the end is reached. Older dates still resolve within its approved window. | preferred_personnel_fee_rule.expired |

The shipped lifecycle statuses and PostgreSQL exclusion for active and scheduled windows still apply. Every writer acquires the same PostgreSQL scope lock before locking rule rows. Approval of a replacement bounds the predecessor at the approved successor's start and saves the predecessor's original end for cancellation. A companion window revision invalidates competing proposals even if a cancellation later restores the same visible dates. An approved successor cannot start before the predecessor or leave a gap beyond the predecessor's end. The database checks distinct maker and checker, valid approval metadata, and one approved successor per predecessor.

The resolver evaluates both the matching service scope and the platform default in one SQL statement. The service rule takes precedence while its window contains the captured date. Legacy active entries retain their existing effective behavior, including migrated fixed values. Legacy drafts remain frozen and cancellable. Legacy schedules are ineligible for automatic activation. Legacy superseded entries are eligible for earlier captured dates only when their end matches an independently approved successor in the same scope. There is no scheduler dependency for the applied rule and invoice snapshots remain unchanged.

Append-only audit entries capture the action, reason, before/after terms, review version, scope, windows and relevant lineage. Boundary bookkeeping records system attribution. Production historical review of ambiguous approvals, windows and affected snapshots requires separate authorization.
