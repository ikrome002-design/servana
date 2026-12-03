import axios from 'axios';
import { defineStore } from 'pinia';
import { ref, watch } from 'vue';
import { apiClient } from '@/services/apiClient';
import { useAuthStore } from '@/stores/authStore';
import type { components } from '@/types/generated/api';
import { randomUuid } from '@/utils/uuid';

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
const PENDING_MARKER = 'servana:platform-fee-pending';
const RETRY_WINDOW_MS = 71 * 60 * 60 * 1000;

type MutationPayload = Readonly<Record<string, string | number | null | undefined>>;

interface FeeIntent {
  key: string;
  fingerprint: string;
  expiresAt: number;
  request: Promise<PlatformFeeConfiguration> | null;
}

export class PlatformFeeIntentError extends Error {}

function marker(pending?: boolean): boolean {
  try {
    if (pending === true) sessionStorage.setItem(PENDING_MARKER, '1');
    if (pending === false) sessionStorage.removeItem(PENDING_MARKER);
    return sessionStorage.getItem(PENDING_MARKER) === '1';
  } catch {
    return false;
  }
}

function uncertain(error: unknown): boolean {
  if (!axios.isAxiosError(error) || !error.response) return true;
  return error.response.status >= 500
    || [408, 425, 429].includes(error.response.status)
    || error.apiError?.code === 'request_in_progress';
}

export const usePlatformFeeConfigStore = defineStore('platformFeeConfig', () => {
  const auth = useAuthStore();
  const configurations = ref<PlatformFeeConfiguration[]>([]);
  const current = ref<PlatformFeeConfiguration | null>(null);
  const loading = ref(false);
  const error = ref<string | null>(null);
  const filterStatus = ref<string>('');
  const reconciliationRequired = ref(marker());
  const reconciliationReviewLoaded = ref(false);
  const retryPending = ref(false);
  let pending: FeeIntent | null = null;

  function $reset(): void {
    if (pending !== null) reconciliationRequired.value = true;
    pending = null;
    reconciliationReviewLoaded.value = false;
    retryPending.value = false;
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
    if (!reconciliationReviewLoaded.value || loading.value || pending?.request) return;
    marker(false);
    pending = null;
    retryPending.value = false;
    reconciliationRequired.value = false;
    reconciliationReviewLoaded.value = false;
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

  async function mutate(
    method: 'post' | 'patch',
    path: string,
    payload: MutationPayload,
  ): Promise<PlatformFeeConfiguration> {
    if (pending && Date.now() >= pending.expiresAt) {
      pending = null;
      retryPending.value = false;
      reconciliationRequired.value = true;
    }
    if (reconciliationRequired.value) {
      throw new PlatformFeeIntentError('Review the current configurations and reconcile the previous request before trying again.');
    }

    const entries = Object.entries(payload).filter(([, value]) => value !== undefined).sort(([a], [b]) => a.localeCompare(b));
    const fingerprint = JSON.stringify([method, path, entries]);
    if (pending && pending.fingerprint !== fingerprint) {
      throw new PlatformFeeIntentError('A previous request is unresolved. Use its original terms to retry.');
    }
    const intent = pending ?? { key: randomUuid(), fingerprint, expiresAt: Date.now() + RETRY_WINDOW_MS, request: null };
    pending = intent;
    if (intent.request) return intent.request;

    marker(true);
    const body = { ...payload };
    const retryingUncertainIntent = retryPending.value;
    retryPending.value = false;
    intent.request = Promise.resolve().then(async () => {
      try {
        const { data } = await apiClient[method]<{ data: PlatformFeeConfiguration }>(
          path, body, { headers: { 'Idempotency-Key': intent.key } },
        );
        if (pending !== intent) throw new PlatformFeeIntentError('The session changed. Review the current configurations.');
        if (!data.data?.id) throw new PlatformFeeIntentError('The request did not return a verifiable configuration.');
        current.value = data.data;
        return data.data;
      } catch (error) {
        if (pending === intent) {
          const authorizationDenied = axios.isAxiosError(error) && [401, 403].includes(error.response?.status ?? 0);
          if (retryingUncertainIntent && authorizationDenied) {
            // Authorization runs before replay, so this refusal cannot resolve the original request.
            retryPending.value = true;
          } else if (uncertain(error)) {
            retryPending.value = true;
            throw new PlatformFeeIntentError('The result is unknown. Retry this request with the original terms.');
          }
        }
        throw error;
      } finally {
        if (pending === intent) {
          intent.request = null;
          if (!retryPending.value) {
            pending = null;
            marker(false);
          }
        }
      }
    });
    return intent.request;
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
