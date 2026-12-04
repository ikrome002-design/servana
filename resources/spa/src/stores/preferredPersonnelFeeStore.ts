import { defineStore } from 'pinia';
import { ref, watch } from 'vue';
import { useIdempotentBillingMutation } from '@/composables/useIdempotentBillingMutation';
import { apiClient } from '@/services/apiClient';
import type { components } from '@/types/generated/api';
import { useAuthStore } from '@/stores/authStore';

/**
 * Preferred-personnel fee rules — platform administration (Plan §13.10, §47; ADR-011;
 * Phase 20A). UX state only — PreferredPersonnelFeeRulePolicy is authoritative. Management
 * is Super-Admin only, platform-scoped, MFA-gated; create/supersede/approve/cancel require
 * a fresh step-up (server-enforced).
 *
 * A replacement starts as a draft and requires independent approval of its exact version. Fixed and percentage terms are mutually exclusive; basis points are 0..10000;
 * platform_default forbids a service while service scope requires one. Overlaps are
 * rejected by PostgreSQL (409). Only draft/scheduled rules may be cancelled.
 */
export type FeeRule = components['schemas']['PreferredPersonnelFeeRuleResource'];

export const FEE_CALCULATION_TYPES: ReadonlyArray<{ value: string; label: string }> = [
  { value: 'fixed_amount', label: 'Fixed amount' },
  { value: 'percentage', label: 'Percentage' },
];

export const FEE_CALCULATION_BASES: ReadonlyArray<{ value: string; label: string }> = [
  { value: 'service_item_net_amount', label: 'Service item net amount' },
  { value: 'service_item_gross_amount', label: 'Service item gross amount' },
];

export const FEE_SCOPES: ReadonlyArray<{ value: string; label: string }> = [
  { value: 'platform_default', label: 'Platform default' },
  { value: 'service', label: 'Service' },
];

export const FEE_STATUSES: ReadonlyArray<{ value: string; label: string }> = [
  { value: 'draft', label: 'Draft' },
  { value: 'scheduled', label: 'Scheduled' },
  { value: 'active', label: 'Active' },
  { value: 'superseded', label: 'Superseded' },
  { value: 'expired', label: 'Expired' },
  { value: 'cancelled', label: 'Cancelled' },
];

/** Terminal states have no further controls. */
export function isTerminalFeeStatus(status: string): boolean {
  return status === 'superseded' || status === 'expired' || status === 'cancelled';
}

export interface CreateFeeRulePayload {
  calculation_type: string;
  fixed_amount_minor?: number | null;
  currency?: string | null;
  percentage_basis_points?: number | null;
  calculation_basis: string;
  scope: string;
  service_id?: string | null;
  effective_from: string;
  effective_to?: string | null;
  change_reason: string;
}

export interface SupersedeFeeRulePayload {
  calculation_type: string;
  fixed_amount_minor?: number | null;
  currency?: string | null;
  percentage_basis_points?: number | null;
  calculation_basis: string;
  effective_from: string;
  effective_to?: string | null;
  change_reason: string;
}

const BASE = '/platform/preferred-personnel-fee-rules';

export const usePreferredPersonnelFeeStore = defineStore('preferredPersonnelFee', () => {
  const auth = useAuthStore();
  const rules = ref<FeeRule[]>([]);
  const current = ref<FeeRule | null>(null);
  const loading = ref(false);
  const error = ref<string | null>(null);
  const filterScope = ref('');
  const filterStatus = ref('');
  const page = ref(1);
  const lastPage = ref(1);
  const reconciliationReviewLoaded = ref(false);
  let sessionGeneration = 0;
  let listGeneration = 0;
  const intent = useIdempotentBillingMutation<FeeRule>(
    'servana:preferred-personnel-fee-pending', 'fee rule', 'fee rules', (value) => { current.value = value; },
  );
  const { reconciliationRequired, retryPending, mutate } = intent;

  function $reset(): void {
    sessionGeneration++;
    listGeneration++;
    intent.reset();
    rules.value = [];
    current.value = null;
    loading.value = false;
    error.value = null;
    filterScope.value = '';
    filterStatus.value = '';
    page.value = 1;
    lastPage.value = 1;
    reconciliationReviewLoaded.value = false;
  }

  watch(() => [
    auth.user?.id,
    auth.membership?.id,
    auth.permissions.includes('platform.preferred_personnel_fee.manage'),
  ], $reset, { flush: 'sync' });

  async function fetchRules(requestedPage = 1): Promise<boolean> {
    const request = ++listGeneration;
    loading.value = true;
    error.value = null;
    try {
      const params: Record<string, string | number> = {};
      if (filterScope.value !== '') params.scope = filterScope.value;
      if (filterStatus.value !== '') params.status = filterStatus.value;
      if (requestedPage > 1) params.page = requestedPage;
      const { data } = await apiClient.get<{ data: FeeRule[]; meta?: { last_page: number } }>(BASE, { params });
      if (request !== listGeneration) return false;
      if (!Array.isArray(data.data)) throw new Error('Invalid fee rule list.');
      rules.value = data.data;
      lastPage.value = data.meta?.last_page ?? 1;
      page.value = requestedPage;
      return true;
    } catch {
      if (request === listGeneration) error.value = 'Unable to load preferred-personnel fee rules.';
      return false;
    } finally {
      if (request === listGeneration) loading.value = false;
    }
  }

  async function loadForReconciliation(): Promise<void> {
    filterScope.value = '';
    filterStatus.value = '';
    reconciliationReviewLoaded.value = await fetchRules();
  }

  function reconcile(): void {
    if (reconciliationReviewLoaded.value && !loading.value && intent.reconcile()) {
      reconciliationReviewLoaded.value = false;
    }
  }

  async function fetchRule(id: string): Promise<FeeRule> {
    const generation = sessionGeneration;
    const { data } = await apiClient.get<{ data: FeeRule }>(BASE + '/' + id);
    if (generation !== sessionGeneration || data.data?.id !== id) {
      throw new Error('Unable to verify the requested fee rule.');
    }
    current.value = data.data;
    return data.data;
  }

  function createRule(payload: CreateFeeRulePayload): Promise<FeeRule> {
    return mutate('post', BASE, { ...payload });
  }

  function approveRule(reviewed: FeeRule, reason: string): Promise<FeeRule> {
    if (reviewed.version === null || !reviewed.capabilities.approvable) {
      throw new Error('This fee rule cannot be approved.');
    }
    return mutate('post', BASE + '/' + reviewed.id + '/approve', {
      expected_version: reviewed.version,
      change_reason: reason,
    });
  }

  function updateDraft(reviewed: FeeRule, payload: SupersedeFeeRulePayload): Promise<FeeRule> {
    if (reviewed.version === null || !reviewed.capabilities.editable) {
      throw new Error('This fee rule cannot be edited.');
    }
    return mutate('patch', BASE + '/' + reviewed.id, { ...payload, expected_version: reviewed.version });
  }

  function supersedeRule(id: string, payload: SupersedeFeeRulePayload): Promise<FeeRule> {
    return mutate('post', BASE + '/' + id + '/supersede', { ...payload });
  }

  function cancelRule(id: string, reason: string): Promise<FeeRule> {
    return mutate('post', BASE + '/' + id + '/cancel', { change_reason: reason });
  }

  return {
    rules,
    current,
    loading,
    error,
    filterScope,
    filterStatus,
    page,
    lastPage,
    reconciliationReviewLoaded,
    reconciliationRequired,
    retryPending,
    $reset,
    reconcile,
    loadForReconciliation,
    fetchRules,
    fetchRule,
    createRule,
    approveRule,
    updateDraft,
    supersedeRule,
    cancelRule,
  };
});
