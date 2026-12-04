import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const get = vi.fn();
const post = vi.fn();
vi.mock('@/services/apiClient', () => ({
  apiClient: { get: (...a: unknown[]) => get(...a), post: (...a: unknown[]) => post(...a) },
}));

import {
  isTerminalFeeStatus,
  usePreferredPersonnelFeeStore,
} from '@/stores/preferredPersonnelFeeStore';

const rule = {
  id: '01FEE',
  calculation_type: 'fixed_amount',
  fixed_amount_minor: 5000,
  percentage_basis_points: null,
  currency: 'KES',
  calculation_basis: 'service_item_net_amount',
  scope: 'platform_default',
  service_id: null,
  effective_from: '2026-07-10',
  effective_to: null,
  status: 'draft',
  version: 1,
  predecessor_id: null, comparison_rule_id: null,
  capabilities: { approvable: true, editable: false, supersedable: false, cancellable: true },
  approved_at: null,
  change_reason: 'launch default',
};

describe('preferredPersonnelFeeStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    get.mockReset();
    post.mockReset();
    sessionStorage.removeItem('servana:preferred-personnel-fee-pending');
  });

  it('classifies terminal statuses (no further controls)', () => {
    expect(isTerminalFeeStatus('superseded')).toBe(true);
    expect(isTerminalFeeStatus('expired')).toBe(true);
    expect(isTerminalFeeStatus('cancelled')).toBe(true);
    expect(isTerminalFeeStatus('draft')).toBe(false);
    expect(isTerminalFeeStatus('active')).toBe(false);
  });

  it('lists rules with scope and status filters', async () => {
    get.mockResolvedValueOnce({ data: { data: [rule] } });
    const store = usePreferredPersonnelFeeStore();
    store.filterScope = 'platform_default';
    store.filterStatus = 'draft';
    await store.fetchRules();
    expect(get).toHaveBeenCalledWith('/platform/preferred-personnel-fee-rules', {
      params: { scope: 'platform_default', status: 'draft' },
    });
  });

  it('creates a rule with an idempotency key', async () => {
    post.mockResolvedValueOnce({ data: { data: rule } });
    const store = usePreferredPersonnelFeeStore();
    await store.createRule({
      calculation_type: 'fixed_amount',
      fixed_amount_minor: 5000,
      currency: 'KES',
      percentage_basis_points: null,
      calculation_basis: 'service_item_net_amount',
      scope: 'platform_default',
      service_id: null,
      effective_from: '2026-07-10',
      change_reason: 'launch default',
    });
    expect(post).toHaveBeenCalledWith(
      '/platform/preferred-personnel-fee-rules',
      expect.objectContaining({ calculation_type: 'fixed_amount' }),
      { headers: { 'Idempotency-Key': expect.any(String) } },
    );
  });

  it('supersedes via a named action with an idempotency key (never edits in place)', async () => {
    post.mockResolvedValueOnce({ data: { data: { ...rule, id: '01NEW', predecessor_id: rule.id } } });
    const store = usePreferredPersonnelFeeStore();
    await store.supersedeRule('01FEE', {
      calculation_type: 'percentage',
      percentage_basis_points: 500,
      calculation_basis: 'service_item_net_amount',
      effective_from: '2026-09-01',
      change_reason: 'move to percentage',
    });
    expect(post).toHaveBeenCalledWith(
      '/platform/preferred-personnel-fee-rules/01FEE/supersede',
      expect.objectContaining({ calculation_type: 'percentage', percentage_basis_points: 500 }),
      { headers: { 'Idempotency-Key': expect.any(String) } },
    );
  });

  it('approves and cancels via named actions', async () => {
    post.mockResolvedValue({ data: { data: rule } });
    const store = usePreferredPersonnelFeeStore();
    await store.approveRule(rule, 'Checked the exact version.');
    await store.cancelRule('01FEE', 'Withdraw this proposal.');
    expect(post).toHaveBeenCalledWith(
      '/platform/preferred-personnel-fee-rules/01FEE/approve',
      { expected_version: 1, change_reason: 'Checked the exact version.' },
      { headers: { 'Idempotency-Key': expect.any(String) } },
    );
    expect(post).toHaveBeenCalledWith(
      '/platform/preferred-personnel-fee-rules/01FEE/cancel',
      { change_reason: 'Withdraw this proposal.' },
      { headers: { 'Idempotency-Key': expect.any(String) } },
    );
  });

  it('keeps the same key and reviewed version after an uncertain response', async () => {
    post.mockRejectedValueOnce({ isAxiosError: true, response: { status: 503 } })
      .mockResolvedValueOnce({ data: { data: { ...rule, status: 'active' } } });
    const store = usePreferredPersonnelFeeStore();

    await expect(store.approveRule(rule, 'Review complete.')).rejects.toThrow('The result is unknown');
    await expect(store.approveRule({ ...rule, version: 2 }, 'Review complete.')).rejects.toThrow('unresolved');
    expect(post).toHaveBeenCalledTimes(1);
    await store.approveRule(rule, 'Review complete.');
    expect(post.mock.calls[1]).toEqual(post.mock.calls[0]);
  });
});
