import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const get = vi.fn();
const post = vi.fn();
const patch = vi.fn();
vi.mock('@/services/apiClient', () => ({
  apiClient: {
    get: (...a: unknown[]) => get(...a),
    post: (...a: unknown[]) => post(...a),
    patch: (...a: unknown[]) => patch(...a),
  },
}));

import { usePlatformFeeConfigStore, type PlatformFeeConfigPayload } from '@/stores/platformFeeConfigStore';

const config = {
  id: '01CFG',
  billing_mode: 'percentage_on_merchant_client_invoice',
  percentage_basis_points: 250,
  fixed_component_minor: null,
  tier_behavior: 'customer_centric',
  shared_split_basis_points: null,
  fee_basis_type: 'merchant_client_invoice_service_subtotal',
  currency: 'KES',
  effective_from: '2026-08-01',
  effective_to: null,
  status: 'draft',
  version: 1,
  predecessor_id: null,
  approved_at: null,
  change_reason: 'Launch',
  capabilities: { editable: true, approvable: true, supersedable: false, cancellable: true },
};

const payload: PlatformFeeConfigPayload = {
  billing_mode: 'percentage_on_merchant_client_invoice',
  percentage_basis_points: 250,
  tier_behavior: 'customer_centric',
  fee_basis_type: 'merchant_client_invoice_service_subtotal',
  currency: 'KES',
  effective_from: '2026-08-01',
  change_reason: 'Launch',
};

describe('platformFeeConfigStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    sessionStorage.clear();
    get.mockReset();
    post.mockReset();
    patch.mockReset();
  });

  it('lists configurations and applies the status filter', async () => {
    get.mockResolvedValueOnce({ data: { data: [config] } });
    const store = usePlatformFeeConfigStore();
    store.filterStatus = 'active';
    await store.fetchConfigurations();
    expect(get).toHaveBeenCalledWith('/platform/billing/platform-fee-configurations', { params: { status: 'active' } });
    expect(store.configurations).toHaveLength(1);
    expect(store.loading).toBe(false);
  });

  it('surfaces a friendly error and does not leak internals when the list fails', async () => {
    get.mockRejectedValueOnce(new Error('SQLSTATE 23505'));
    const store = usePlatformFeeConfigStore();
    await store.fetchConfigurations();
    expect(store.error).toBe('Unable to load platform-fee configurations.');
    expect(store.error).not.toContain('SQLSTATE');
  });

  it('creates a draft configuration', async () => {
    post.mockResolvedValueOnce({ data: { data: config } });
    const store = usePlatformFeeConfigStore();
    const created = await store.createConfiguration(payload);
    expect(post).toHaveBeenCalledWith('/platform/billing/platform-fee-configurations', payload, expect.objectContaining({ headers: expect.any(Object) }));
    expect(created.status).toBe('draft');
  });

  it('updates a draft', async () => {
    patch.mockResolvedValueOnce({ data: { data: config } });
    const store = usePlatformFeeConfigStore();
    await store.updateDraft('01CFG', payload);
    expect(patch).toHaveBeenCalledWith(
      '/platform/billing/platform-fee-configurations/01CFG',
      payload,
      expect.objectContaining({ headers: { 'Idempotency-Key': expect.any(String) } }),
    );
  });

  it('preserves the key after an uncertain result and retires it after replay succeeds', async () => {
    post.mockRejectedValueOnce(new Error('response interrupted'));
    post.mockResolvedValue({ data: { data: config } });
    const store = usePlatformFeeConfigStore();

    await expect(store.createConfiguration(payload)).rejects.toThrow('Retry this request with the original terms');
    const original = post.mock.calls[0];
    await expect(store.createConfiguration({ ...payload, percentage_basis_points: 900 })).rejects.toThrow('original terms');
    expect(post).toHaveBeenCalledTimes(1);

    await Promise.all([store.createConfiguration(payload), store.createConfiguration(payload)]);
    expect(post).toHaveBeenCalledTimes(2);
    expect(post.mock.calls[1]).toEqual(original);
    await store.createConfiguration(payload);
    expect(post.mock.calls[2][2]).not.toEqual(original[2]);
  });

  it('keeps the original intent when an uncertain retry is denied before replay', async () => {
    const stepUpRequired = Object.assign(new Error('Fresh step-up required'), {
      isAxiosError: true,
      response: { status: 403 },
    });
    post.mockRejectedValueOnce(new Error('response interrupted'))
      .mockRejectedValueOnce(stepUpRequired)
      .mockResolvedValueOnce({ data: { data: config } });
    const store = usePlatformFeeConfigStore();

    await expect(store.createConfiguration(payload)).rejects.toThrow('Retry this request with the original terms');
    await expect(store.createConfiguration(payload)).rejects.toBe(stepUpRequired);
    expect(store.retryPending).toBe(true);
    await expect(store.createConfiguration({ ...payload, percentage_basis_points: 900 })).rejects.toThrow('original terms');
    await expect(store.createConfiguration(payload)).resolves.toEqual(config);
    expect(post).toHaveBeenCalledTimes(3);
    expect(post.mock.calls[1]).toEqual(post.mock.calls[0]);
    expect(post.mock.calls[2]).toEqual(post.mock.calls[0]);
    expect(store.retryPending).toBe(false);
  });

  it('drives named transitions (approve/propose/cancel) with a fresh Idempotency-Key — never a generic status setter', async () => {
    post.mockResolvedValue({ data: { data: { ...config, status: 'active' } } });
    const store = usePlatformFeeConfigStore();
    const idem = expect.objectContaining({ headers: { 'Idempotency-Key': expect.stringMatching(/^[0-9a-f-]{36}$/) } });

    await store.approve({ ...config, version: 3 }, 'ok');
    expect(post).toHaveBeenLastCalledWith(
      '/platform/billing/platform-fee-configurations/01CFG/approve',
      { change_reason: 'ok', expected_version: 3 },
      idem,
    );
    await store.proposeReplacement('01CFG', payload);
    expect(post).toHaveBeenLastCalledWith('/platform/billing/platform-fee-configurations/01CFG/supersede', payload, idem);
    await store.cancel('01CFG', 'stop');
    expect(post).toHaveBeenLastCalledWith('/platform/billing/platform-fee-configurations/01CFG/cancel', { change_reason: 'stop' }, idem);
    await store.createConfiguration(payload);
    expect(post).toHaveBeenLastCalledWith('/platform/billing/platform-fee-configurations', payload, idem);

    const keys = post.mock.calls.map((call) => (call[2] as { headers: Record<string, string> }).headers['Idempotency-Key']);
    expect(new Set(keys).size).toBe(keys.length);
  });

  it('approves only the reviewed version and sends nothing for a record without one', async () => {
    const store = usePlatformFeeConfigStore();
    await expect(store.approve({ ...config, version: null }, 'ok')).rejects.toThrow('no reviewable version');
    expect(post).not.toHaveBeenCalled();
  });

  it('resets tenant/context state', async () => {
    get.mockResolvedValueOnce({ data: { data: [config] } });
    const store = usePlatformFeeConfigStore();
    await store.fetchConfigurations();
    store.$reset();
    expect(store.configurations).toHaveLength(0);
    expect(store.current).toBeNull();
    expect(store.filterStatus).toBe('');
  });
});
