import { defineStore } from 'pinia';
import { ref, watch } from 'vue';
import { apiClient } from '@/services/apiClient';
import { useAuthStore } from '@/stores/authStore';
import type { components } from '@/types/generated/api';
import { BillingMutationIntentError, useIdempotentBillingMutation } from '@/composables/useIdempotentBillingMutation';

export { BillingMutationIntentError as PlatformFeeIntentError };

/**
 * Percentage platform-fee CONFIGURATION management (Plan §51, §52; Phase 20E). UX state only —
 * `PlatformFeeConfigurationPolicy` is authoritative and every mutation is Super-Admin-only, platform-
 * scoped, MFA-gated and requires a fresh billing-configuration step-up (server-enforced). Approved
 * monetary terms are immutable: a change is a proposed replacement (new version), never an in-place edit.
 * The backend never validates payments, fabricates ledger rows, or settles liabilities through these routes.
 *
 * SEC-P00-01 B1/B2: only the creator edits a draft; a different administrator approves the exact version
 * they reviewed (`expected_version`). An uncertain response preserves the key and exact request
 * in memory. A definitive result retires the intent.
 */
export type PlatformFeeConfiguration = components['schemas']['PlatformFeeConfigurationResource'];

export interface PlatformFeeConfigPayload {
  billing_mode: string;
  percentage_basis_points?: number | null;
  fixed_component_minor?: number | null;
  tier_behavior?: string | null;
  shared_split_basis_points?: number | null;
  fee_basis_type?: string | null;
  currency: string;
  effective_from: string;
  effective_to?: string | null;
  change_reason: string;
}

const BASE = '/platform/billing/platform-fee-configurations';
export const usePlatformFeeConfigStore = defineStore('platformFeeConfig', () => {
  const auth = useAuthStore();
  const configurations = ref<PlatformFeeConfiguration[]>([]);
  const current = ref<PlatformFeeConfiguration | null>(null);
  const loading = ref(false);
  const error = ref<string | null>(null);
  const filterStatus = ref<string>('');
  const reconciliationReviewLoaded = ref(false);
  const intent = useIdempotentBillingMutation<PlatformFeeConfiguration>(
    'servana:platform-fee-pending', 'configuration', 'configurations', (value) => { current.value = value; },
  );
  const { reconciliationRequired, retryPending, mutate } = intent;

  function $reset(): void {
    intent.reset();
    reconciliationReviewLoaded.value = false;
    configurations.value = [];
    current.value = null;
    loading.value = false;
    error.value = null;
    filterStatus.value = '';
  }

  watch(() => [
    auth.user?.id,
    auth.membership?.id,
    auth.permissions.includes('platform.platform_fee.configure'),
  ], $reset, { flush: 'sync' });

  function reconcile(): void {
    if (reconciliationReviewLoaded.value && !loading.value && intent.reconcile()) {
      reconciliationReviewLoaded.value = false;
    }
  }

  async function fetchConfigurations(): Promise<boolean> {
    loading.value = true;
    error.value = null;
    try {
      const params: Record<string, string> = {};
      if (filterStatus.value !== '') params.status = filterStatus.value;
      const { data } = await apiClient.get<{ data: PlatformFeeConfiguration[] }>(BASE, { params });
      if (!Array.isArray(data.data)) throw new Error('Unexpected configuration list');
      configurations.value = data.data;
      return true;
    } catch {
      error.value = 'Unable to load platform-fee configurations.';
      return false;
    } finally {
      loading.value = false;
    }
  }

  async function loadForReconciliation(): Promise<void> {
    filterStatus.value = '';
    reconciliationReviewLoaded.value = await fetchConfigurations();
  }

  async function fetchConfiguration(id: string): Promise<PlatformFeeConfiguration> {
    const { data } = await apiClient.get<{ data: PlatformFeeConfiguration }>(`${BASE}/${id}`);
    current.value = data.data;
    return data.data;
  }

  function createConfiguration(payload: PlatformFeeConfigPayload): Promise<PlatformFeeConfiguration> {
    return mutate('post', BASE, { ...payload });
  }

  function updateDraft(id: string, payload: PlatformFeeConfigPayload): Promise<PlatformFeeConfiguration> {
    return mutate('patch', `${BASE}/${id}`, { ...payload });
  }

  /**
   * Approve EXACTLY the version the checker reviewed. The version comes from the reviewed record, never
   * from a refetch, so a change made after the review is refused by the server (409) instead of approved.
   */
  async function approve(reviewed: PlatformFeeConfiguration, changeReason: string): Promise<PlatformFeeConfiguration> {
    if (reviewed.version === null) {
      throw new Error('This configuration has no reviewable version and cannot be approved.');
    }
    return mutate(
      'post',
      `${BASE}/${reviewed.id}/approve`,
      { change_reason: changeReason, expected_version: reviewed.version },
    );
  }

  /** Propose a replacement for the version in force; creates an unapproved draft. */
  function proposeReplacement(id: string, payload: PlatformFeeConfigPayload): Promise<PlatformFeeConfiguration> {
    return mutate('post', `${BASE}/${id}/supersede`, { ...payload });
  }

  function cancel(id: string, changeReason: string): Promise<PlatformFeeConfiguration> {
    return mutate(
      'post',
      `${BASE}/${id}/cancel`,
      { change_reason: changeReason },
    );
  }

  return {
    configurations,
    current,
    loading,
    error,
    filterStatus,
    reconciliationRequired,
    reconciliationReviewLoaded,
    retryPending,
    $reset,
    reconcile,
    loadForReconciliation,
    fetchConfigurations,
    fetchConfiguration,
    createConfiguration,
    updateDraft,
    approve,
    proposeReplacement,
    cancel,
  };
});
