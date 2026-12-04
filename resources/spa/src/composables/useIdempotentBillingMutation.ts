import axios from 'axios';
import { ref } from 'vue';
import { apiClient } from '@/services/apiClient';
import { randomUuid } from '@/utils/uuid';

const RETRY_WINDOW_MS = 71 * 60 * 60 * 1000;

type MutationPayload = Readonly<Record<string, string | number | null | undefined>>;

interface FeeIntent<T> {
  key: string;
  fingerprint: string;
  expiresAt: number;
  request: Promise<T> | null;
}

export class BillingMutationIntentError extends Error {}

function uncertain(error: unknown): boolean {
  if (!axios.isAxiosError(error) || !error.response) return true;
  return error.response.status >= 500
    || [408, 425, 429].includes(error.response.status)
    || error.apiError?.code === 'request_in_progress';
}

/** Preserve a single exact billing request across uncertain responses for the same session. */
export function useIdempotentBillingMutation<T extends { id: string }>(
  pendingMarker: string,
  singular: string,
  plural: string,
  receive: (value: T) => void,
) {
  function marker(pending?: boolean): boolean {
    try {
      if (pending === true) sessionStorage.setItem(pendingMarker, '1');
      if (pending === false) sessionStorage.removeItem(pendingMarker);
      return sessionStorage.getItem(pendingMarker) === '1';
    } catch {
      return false;
    }
  }

  const reconciliationRequired = ref(marker());
  const retryPending = ref(false);
  let pending: FeeIntent<T> | null = null;

  function reset(): void {
    if (pending !== null) reconciliationRequired.value = true;
    pending = null;
    retryPending.value = false;
  }

  function reconcile(): boolean {
    if (pending?.request) return false;
    marker(false);
    pending = null;
    retryPending.value = false;
    reconciliationRequired.value = false;
    return true;
  }

  async function mutate(
    method: 'post' | 'patch',
    path: string,
    payload: MutationPayload,
  ): Promise<T> {
    if (pending && Date.now() >= pending.expiresAt) {
      pending = null;
      retryPending.value = false;
      reconciliationRequired.value = true;
    }
    if (reconciliationRequired.value) {
      throw new BillingMutationIntentError(`Review the current ${plural} and reconcile the previous request before trying again.`);
    }

    const entries = Object.entries(payload).filter(([, value]) => value !== undefined).sort(([a], [b]) => a.localeCompare(b));
    const fingerprint = JSON.stringify([method, path, entries]);
    if (pending && pending.fingerprint !== fingerprint) {
      throw new BillingMutationIntentError('A previous request is unresolved. Use its original terms to retry.');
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
        const { data } = await apiClient[method]<{ data: T }>(
          path, body, { headers: { 'Idempotency-Key': intent.key } },
        );
        if (pending !== intent) throw new BillingMutationIntentError(`The session changed. Review the current ${plural}.`);
        if (!data.data?.id) throw new BillingMutationIntentError(`The request did not return a verifiable ${singular}.`);
        receive(data.data);
        return data.data;
      } catch (error) {
        if (pending === intent) {
          const authorizationDenied = axios.isAxiosError(error) && [401, 403].includes(error.response?.status ?? 0);
          if (retryingUncertainIntent && authorizationDenied) {
            // Authorization runs before replay, so this refusal cannot resolve the original request.
            retryPending.value = true;
          } else if (uncertain(error)) {
            retryPending.value = true;
            throw new BillingMutationIntentError('The result is unknown. Retry this request with the original terms.');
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

  return { reconciliationRequired, retryPending, reconcile, reset, mutate };
}
