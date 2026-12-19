import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';
import { apiClient, primeCsrfCookie } from '@/services/apiClient';
import { useMerchantStore } from '@/stores/merchantStore';
import { useThemeStore } from '@/stores/themeStore';
import type {
  AuthenticatedUser,
  BootstrapPayload,
  MerchantMembership,
  MfaState,
  SetupState,
} from '@/types/models';

type SessionState = 'unresolved' | 'bootstrapping' | 'anonymous' | 'authenticated' | 'invalidated' | 'error';

function isUnauthenticated(error: unknown): boolean {
  return axios.isAxiosError(error) && error.response?.status === 401;
}

/**
 * Authentication state + Magic Link flow (Plan §6.2, §8.1, §9.1).
 *
 * Phase 6 bootstrap carries the resolved tenant context: the user, their
 * merchant (held in merchantStore), their membership, and first-time setup
 * state. The API is the security boundary — this state is UX only.
 */
export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthenticatedUser | null>(null);
  const membership = ref<MerchantMembership | null>(null);
  const memberships = ref<MerchantMembership[]>([]);
  const permissions = ref<string[]>([]);
  const branchIds = ref<string[]>([]);
  /**
   * The account experiences this user may enter, as reported by `/me` (Phase UI-03).
   *
   * Server-derived, never computed here. The frontend deliberately holds NO role→account mapping:
   * one would be a second authority that could disagree with the database.
   */
  const accountKeys = ref<string[]>([]);
  const setup = ref<SetupState | null>(null);
  const mfa = ref<MfaState | null>(null);
  const loading = ref(false);
  const bootstrapped = ref(false);
  const sessionState = ref<SessionState>('unresolved');
  // A navigation interrupted by the existing MFA guard belongs to this session only.
  let pendingReturnPath: string | null = null;

  function rememberReturnPath(path: string | null): void {
    pendingReturnPath = path;
  }

  function takeReturnPath(): string | null {
    const path = pendingReturnPath;
    pendingReturnPath = null;
    return path;
  }

  const isAuthenticated = (): boolean => user.value !== null;

  /** A mandatory-MFA user who must finish enrollment before privileged routes. */
  const mfaEnrollmentRequired = (): boolean => mfa.value?.enrollment_required === true;

  /** A confirmed mandatory-MFA user who must challenge this session. */
  const mfaChallengeRequired = (): boolean => mfa.value?.challenge_required === true;

  // Retained alias for router-guard compatibility (Phase 4 guards).
  const activeMembership = membership;

  /** True when the signed-in owner still needs to complete first-time setup. */
  const setupRequired = (): boolean => setup.value?.required === true;

  function applyPayload(payload: BootstrapPayload): void {
    if (user.value?.id !== payload.user.id || membership.value?.id !== payload.membership?.id) {
      pendingReturnPath = null;
    }
    user.value = payload.user;
    membership.value = payload.membership;
    memberships.value = payload.memberships ?? [];
    permissions.value = payload.permissions ?? [];
    branchIds.value = payload.branch_ids ?? [];
    accountKeys.value = payload.account_keys ?? [];
    setup.value = payload.setup;
    mfa.value = payload.mfa ?? null;
    useMerchantStore().setMerchant(payload.merchant);

    // Phase UI-04 (ADR-021 §3): adopt the server's theme answer for this user.
    //
    // Every authenticated page and every account switch runs this bootstrap, so a preference set
    // on one account host is applied on the next host's bootstrap — cross-host synchronisation
    // with no cross-host storage, and with the theme never travelling in a cookie or a URL.
    useThemeStore().adoptServerPreference(
      payload.user.theme_preference ?? null,
      payload.user.resolved_theme ?? 'light',
    );
    sessionState.value = 'authenticated';
    bootstrapped.value = true;
  }

  function clear(): void {
    pendingReturnPath = null;
    user.value = null;
    membership.value = null;
    memberships.value = [];
    permissions.value = [];
    branchIds.value = [];
    accountKeys.value = [];
    setup.value = null;
    mfa.value = null;
    useMerchantStore().$reset();

    // Drop the SERVER-derived theme so one user's stored preference can never be inherited by
    // the next person to use this browser. A deliberate anonymous per-browser choice survives,
    // which is what ADR-021 §3 asks for.
    useThemeStore().forgetUserPreference();
  }

  /** Whether the signed-in member is a merchant admin (UX gating only). */
  const isMerchantAdmin = (): boolean => membership.value?.role === 'merchant_admin';

  /**
   * Whether the server says this user may enter an account experience (Phase UI-03).
   *
   * A membership check against the server's own list — not a role comparison, and not a mapping.
   * Used by the account-entry route guard to refuse a wrong-account surface before it mounts.
   */
  const holdsAccount = (accountKey: string): boolean => accountKeys.value.includes(accountKey);

  function $reset(): void {
    invalidatePending();
    clear();
    sessionState.value = 'unresolved';
    bootstrapped.value = false;
  }

  /**
   * The bootstrap request currently in flight, shared by concurrent callers (Phase UI-17,
   * UI17-PERF-004). The router guard awaits `bootstrap()` while App.vue's mount fallback checks
   * `bootstrapped` — which only flips when the request ENDS — so every cold load sent `/me` twice.
   * Concurrent callers now share one request; a call made after it settles fetches again, which is
   * what the onboarding refresh relies on.
   */
  let inflight: Promise<void> | null = null;
  let generation = 0;
  let changingSession = false;

  function invalidatePending(): void {
    generation += 1;
    inflight = null;
    changingSession = false;
    loading.value = false;
  }

  /** An authoritative new session supersedes any previously requested context. */
  function applyBootstrap(payload: BootstrapPayload): void {
    invalidatePending();
    applyPayload(payload);
  }

  /** A protected request received an authoritative 401. */
  function invalidateSession(): void {
    invalidatePending();
    clear();
    sessionState.value = 'invalidated';
    bootstrapped.value = true;
  }

  /** Resolve the current session on app start. 401 is expected (logged out). */
  function bootstrap(): Promise<void> {
    if (changingSession) return Promise.resolve();
    const requestedGeneration = generation;
    inflight ??= (async () => {
      loading.value = true;
      if (!isAuthenticated()) sessionState.value = 'bootstrapping';
      try {
        const { data } = await apiClient.get<{ data: BootstrapPayload }>('/me');
        if (requestedGeneration === generation) applyPayload(data.data);
      } catch (error: unknown) {
        if (requestedGeneration === generation) {
          clear();
          sessionState.value = isUnauthenticated(error) ? 'anonymous' : 'error';
        }
      } finally {
        if (requestedGeneration === generation) {
          bootstrapped.value = true;
          loading.value = false;
          inflight = null;
        }
      }
    })();

    return inflight;
  }

  /** Request a Magic Link. Always resolves (server returns a uniform 202). */
  async function requestMagicLink(email: string, redirect?: string | null): Promise<void> {
    await primeCsrfCookie();
    await apiClient.post('/auth/magic-link', { email, ...(redirect ? { redirect } : {}) });
  }

  /** Consume a token from the verify link; on success the user is logged in. */
  async function verifyMagicLink(token: string): Promise<string | null> {
    invalidatePending();
    const requestedGeneration = generation;
    changingSession = true;
    clear();
    sessionState.value = 'bootstrapping';
    bootstrapped.value = true;
    try {
      await primeCsrfCookie();
      const { data } = await apiClient.post<{ data: BootstrapPayload; meta?: { redirect_path?: string } }>(
        '/auth/magic-link/verify',
        { token },
      );
      if (requestedGeneration !== generation) throw new Error('Session changed during sign-in.');
      applyPayload(data.data);
      return data.meta?.redirect_path ?? null;
    } catch (error: unknown) {
      if (requestedGeneration === generation) {
        sessionState.value = isUnauthenticated(error) ? 'anonymous' : 'error';
      }
      throw error;
    } finally {
      if (requestedGeneration === generation) changingSession = false;
    }
  }

  /** Refresh just the MFA state (Plan §18) — e.g. after a step-up re-challenge. */
  async function fetchMfaStatus(): Promise<void> {
    const { data } = await apiClient.get<{ data: { mfa: MfaState } }>('/auth/mfa');
    mfa.value = data.data.mfa;
  }

  /** Start TOTP enrollment; returns the secret + otpauth URI to display once. */
  async function startMfaEnrollment(): Promise<{ secret: string; otpauth_uri: string }> {
    const { data } = await apiClient.post<{
      data: { secret: string; otpauth_uri: string; mfa: MfaState };
    }>('/auth/mfa/enroll');
    mfa.value = data.data.mfa;
    return { secret: data.data.secret, otpauth_uri: data.data.otpauth_uri };
  }

  /** Confirm enrollment with a TOTP code; returns the one-time recovery codes. */
  async function confirmMfaEnrollment(code: string): Promise<string[]> {
    const { data } = await apiClient.post<{
      data: { recovery_codes: string[]; mfa: MfaState };
    }>('/auth/mfa/confirm', { code });
    mfa.value = data.data.mfa;
    return data.data.recovery_codes;
  }

  /** Challenge the session with a TOTP code; applies the refreshed bootstrap. */
  async function mfaChallenge(code: string): Promise<void> {
    const requestedGeneration = generation;
    const { data } = await apiClient.post<{ data: BootstrapPayload }>(
      '/auth/mfa/challenge',
      { code },
    );
    if (requestedGeneration === generation) applyBootstrap(data.data);
  }

  /** Challenge the session with a recovery code (same contract as TOTP). */
  async function mfaRecoveryChallenge(code: string): Promise<void> {
    const requestedGeneration = generation;
    const { data } = await apiClient.post<{ data: BootstrapPayload }>(
      '/auth/mfa/recovery-challenge',
      { code },
    );
    if (requestedGeneration === generation) applyBootstrap(data.data);
  }

  /**
   * Replace this user's recovery codes, returning the new set once (Phase UI-08 §5.4.22).
   *
   * Own-scope only: the route carries no user identifier, so there is nothing to point at another
   * account. The server requires a confirmed credential AND a fresh `recovery_code_regeneration`
   * step-up; a missing one is a 403 the caller surfaces rather than a silent no-op. The previous
   * codes stop working the moment this succeeds, which is why the page states it before asking.
   */
  async function regenerateRecoveryCodes(): Promise<string[]> {
    const { data } = await apiClient.post<{
      data: { recovery_codes: string[]; mfa: MfaState };
    }>('/auth/mfa/recovery-codes');
    mfa.value = data.data.mfa;
    return data.data.recovery_codes;
  }

  async function logout(): Promise<void> {
    invalidatePending();
    const requestedGeneration = generation;
    changingSession = true;
    clear();
    sessionState.value = 'bootstrapping';
    bootstrapped.value = true;
    try {
      await apiClient.post('/auth/logout');
      if (requestedGeneration === generation) sessionState.value = 'anonymous';
    } catch (error: unknown) {
      if (requestedGeneration === generation) {
        sessionState.value = isUnauthenticated(error) ? 'anonymous' : 'error';
      }
    } finally {
      if (requestedGeneration === generation) changingSession = false;
    }
  }

  return {
    user,
    membership,
    memberships,
    activeMembership,
    permissions,
    branchIds,
    accountKeys,
    setup,
    mfa,
    loading,
    bootstrapped,
    sessionState,
    rememberReturnPath,
    takeReturnPath,
    isAuthenticated,
    isMerchantAdmin,
    holdsAccount,
    setupRequired,
    mfaEnrollmentRequired,
    mfaChallengeRequired,
    applyBootstrap,
    invalidateSession,
    bootstrap,
    requestMagicLink,
    verifyMagicLink,
    fetchMfaStatus,
    startMfaEnrollment,
    confirmMfaEnrollment,
    mfaChallenge,
    mfaRecoveryChallenge,
    regenerateRecoveryCodes,
    logout,
    $reset,
  };
});
