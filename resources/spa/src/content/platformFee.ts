import type { PlatformFeeConfiguration } from '@/stores/platformFeeConfigStore';

/**
 * Canonical user-facing copy for the Phase 20E percentage platform-fee surfaces (Plan §51; §14 of the
 * frontend spec). The persisted merchant tier value `split_tier` is NEVER shown — the canonical label is
 * "Shared". Wallet/settlement terminology is never used for Phase 20E.
 */

export const PLATFORM_FEE_TIER_OPTIONS: { value: string; label: string }[] = [
  { value: 'customer_centric', label: 'Customer-centric (client pays the fee)' },
  { value: 'shared', label: 'Shared (split between client and merchant)' },
  { value: 'business_centric', label: 'Business-centric (merchant absorbs the fee)' },
];

export const PLATFORM_FEE_TIER_LABELS: Record<string, string> = {
  customer_centric: 'Customer-centric',
  shared: 'Shared',
  business_centric: 'Business-centric',
};

export const PLATFORM_FEE_BILLING_MODE_OPTIONS: { value: string; label: string }[] = [
  { value: 'percentage_on_merchant_client_invoice', label: 'Percentage on merchant-client invoice' },
  { value: 'fixed_amount_plus_percentage_on_merchant_client_invoice', label: 'Fixed amount plus percentage' },
];

export const PLATFORM_FEE_BASIS_OPTIONS: { value: string; label: string }[] = [
  { value: 'merchant_client_invoice_service_subtotal', label: 'Merchant-client invoice service subtotal' },
  { value: 'merchant_client_invoice_total', label: 'Merchant-client invoice total' },
  { value: 'net_after_discount', label: 'Net after discount' },
  { value: 'invoice_item_subtotal', label: 'Invoice item subtotal' },
  { value: 'validated_paid_amount', label: 'Validated paid amount (customer-centric only)' },
];

export const PLATFORM_FEE_BASIS_LABELS: Record<string, string> = Object.fromEntries(
  PLATFORM_FEE_BASIS_OPTIONS.map((o) => [o.value, o.label]),
);

export const PLATFORM_FEE_STATUS_LABELS: Record<string, string> = {
  draft: 'Draft',
  scheduled: 'Scheduled',
  active: 'Active',
  superseded: 'Superseded',
  cancelled: 'Cancelled',
};

export const PLATFORM_FEE_ENTRY_TYPE_LABELS: Record<string, string> = {
  earned: 'Earned',
  reversal: 'Reversal',
  adjustment: 'Adjustment',
};

export const PLATFORM_FEE_LEDGER_STATUS_LABELS: Record<string, string> = {
  pending: 'Pending',
  aggregated: 'Aggregated',
  invoiced: 'Invoiced',
  reversed: 'Reversed',
  adjusted: 'Adjusted',
};

export const PLATFORM_FEE_DISPUTE_STATUS_LABELS: Record<string, string> = {
  open: 'Open',
  under_review: 'Under review',
  resolved: 'Resolved',
  rejected: 'Rejected',
};

export const PLATFORM_FEE_ENTRY_TYPE_FILTER: { value: string; label: string }[] = [
  { value: '', label: 'All entry types' },
  { value: 'earned', label: 'Earned' },
  { value: 'reversal', label: 'Reversal' },
  { value: 'adjustment', label: 'Adjustment' },
];

export const PLATFORM_FEE_DISPUTE_STATUS_FILTER: { value: string; label: string }[] = [
  { value: '', label: 'All statuses' },
  { value: 'open', label: 'Open' },
  { value: 'under_review', label: 'Under review' },
  { value: 'resolved', label: 'Resolved' },
  { value: 'rejected', label: 'Rejected' },
];

export function tierLabel(tier: string): string {
  return PLATFORM_FEE_TIER_LABELS[tier] ?? tier;
}

/** Human-readable terms for a configuration row, e.g. "2.50% · Customer-centric". */
export function platformFeeConfigTermsLabel(config: PlatformFeeConfiguration): string {
  const parts: string[] = [];
  if (config.percentage_basis_points !== null) parts.push(`${(config.percentage_basis_points / 100).toFixed(2)}%`);
  if (config.fixed_component_minor !== null && config.fixed_component_minor > 0) {
    parts.push(`+ ${config.currency} ${(config.fixed_component_minor / 100).toLocaleString(undefined, { minimumFractionDigits: 2 })}`);
  }
  if (config.tier_behavior !== null) parts.push(tierLabel(config.tier_behavior));
  return parts.join(' · ');
}

function validDate(value: unknown): value is string {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
  const time = Date.parse(value);
  return Number.isFinite(time) && new Date(time).toISOString().slice(0, 10) === value;
}

function integerInRange(value: unknown, max = Number.MAX_SAFE_INTEGER): value is number {
  return typeof value === 'number' && Number.isSafeInteger(value) && value >= 0 && value <= max;
}

export function hasPlatformFeeReviewTerms(
  config: PlatformFeeConfiguration | null | undefined,
  id: string,
): config is PlatformFeeConfiguration {
  if (!config || config.id !== id || !/^[A-Z]{3}$/.test(config.currency)
    || !Object.prototype.hasOwnProperty.call(PLATFORM_FEE_STATUS_LABELS, config.status)
    || !validDate(config.effective_from)
    || (config.effective_to !== null && (!validDate(config.effective_to) || config.effective_to <= config.effective_from))
    || typeof config.change_reason !== 'string' || config.change_reason.trim() === ''
    || (config.version !== null && (!integerInRange(config.version) || config.version === 0))
    || (config.predecessor_id !== null && (typeof config.predecessor_id !== 'string' || !config.predecessor_id || config.predecessor_id === id))) return false;

  if (config.billing_mode === 'fixed_amount') {
    return config.percentage_basis_points === null && config.fixed_component_minor === null
      && config.tier_behavior === null && config.fee_basis_type === null && config.shared_split_basis_points === null;
  }

  if (!PLATFORM_FEE_BILLING_MODE_OPTIONS.some((option) => option.value === config.billing_mode)
    || !integerInRange(config.percentage_basis_points, 10000)
    || !PLATFORM_FEE_TIER_OPTIONS.some((option) => option.value === config.tier_behavior)
    || !PLATFORM_FEE_BASIS_OPTIONS.some((option) => option.value === config.fee_basis_type)) return false;

  const fixedIsValid = config.billing_mode === 'fixed_amount_plus_percentage_on_merchant_client_invoice'
    ? integerInRange(config.fixed_component_minor)
    : config.fixed_component_minor === null;

  return fixedIsValid && (config.tier_behavior === 'shared'
    ? integerInRange(config.shared_split_basis_points, 10000)
    : config.shared_split_basis_points === null);
}

export function platformFeeReviewFields(config: PlatformFeeConfiguration): [string, string][] {
  const billingMode = PLATFORM_FEE_BILLING_MODE_OPTIONS.find((option) => option.value === config.billing_mode)?.label;
  return [
    ['Billing mode', billingMode ?? 'Fixed amount'],
    ['Currency', config.currency],
    ['Percentage rate', config.percentage_basis_points === null ? 'Not applicable' : `${(config.percentage_basis_points / 100).toFixed(2)}%`],
    ['Fixed component', config.fixed_component_minor === null ? 'Not applicable' : `${config.fixed_component_minor} ${config.currency} minor units`],
    ['Fee basis', config.fee_basis_type === null ? 'Not applicable' : PLATFORM_FEE_BASIS_LABELS[config.fee_basis_type]],
    ['Fee bearer', PLATFORM_FEE_TIER_OPTIONS.find((option) => option.value === config.tier_behavior)?.label ?? 'Not applicable'],
    ['Shared split', config.shared_split_basis_points === null ? 'Not applicable' : `${config.shared_split_basis_points} basis points`],
    ['Effective window', `From ${config.effective_from}${config.effective_to ? ` until ${config.effective_to} (exclusive)` : ' with no end date'}`],
    ['Status', PLATFORM_FEE_STATUS_LABELS[config.status]],
    ['Recorded reason', config.change_reason],
  ];
}
