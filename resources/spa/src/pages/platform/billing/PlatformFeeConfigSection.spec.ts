import { flushPromises, mount } from '@vue/test-utils';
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

import PlatformFeeConfigSection from '@/pages/platform/billing/PlatformFeeConfigSection.vue';
import { useAuthStore } from '@/stores/authStore';

function config(overrides: Record<string, unknown> = {}) {
  return {
    id: '01CFG',
    billing_mode: 'percentage_on_merchant_client_invoice',
    percentage_basis_points: 250,
    fixed_component_minor: null,
    tier_behavior: 'shared',
    shared_split_basis_points: 5000,
    fee_basis_type: 'merchant_client_invoice_service_subtotal',
    currency: 'KES',
    effective_from: '2026-08-01',
    effective_to: null,
    status: 'active',
    version: 1,
    predecessor_id: null,
    approved_at: '2026-08-01T00:00:00+00:00',
    change_reason: 'Launch',
    capabilities: { editable: false, approvable: false, supersedable: true, cancellable: false },
    ...overrides,
  };
}

const stubs = { SvDialog: { template: '<div v-if="open"><slot /></div>', props: ['open', 'title'] } };

function mountSection(permissions: string[] = ['platform.platform_fee.configure']) {
  const auth = useAuthStore();
  auth.permissions = permissions;
  return mount(PlatformFeeConfigSection, { global: { stubs } });
}

describe('PlatformFeeConfigSection.vue', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    sessionStorage.clear();
    get.mockReset();
    post.mockReset();
    patch.mockReset();
    get.mockResolvedValue({ data: { data: [config()] } });
  });

  it('renders the canonical "Shared" tier label, never the persisted split_tier value', async () => {
    const wrapper = mountSection();
    await flushPromises();
    expect(wrapper.text()).toContain('Shared');
    expect(wrapper.text()).not.toContain('split_tier');
  });

  it('offers a replacement proposal for an active (immutable) configuration but not an edit control', async () => {
    const wrapper = mountSection();
    await flushPromises();
    const labels = wrapper.findAll('button').map((b) => b.text());
    expect(labels).toContain('Propose replacement');
    expect(labels).not.toContain('Edit draft');
  });

  it('offers review-and-approve and cancel — not edit — to a checker on another administrator\'s draft', async () => {
    get.mockResolvedValue({
      data: { data: [config({ status: 'draft', capabilities: { editable: false, approvable: true, supersedable: false, cancellable: true } })] },
    });
    const wrapper = mountSection();
    await flushPromises();
    const labels = wrapper.findAll('button').map((b) => b.text());
    expect(labels).toContain('Review and approve');
    expect(labels).toContain('Cancel');
    expect(labels).not.toContain('Edit draft');
  });

  it('offers edit — not approve — to the creator, and says a different administrator must approve', async () => {
    get.mockResolvedValue({
      data: { data: [config({ status: 'draft', capabilities: { editable: true, approvable: false, supersedable: false, cancellable: true } })] },
    });
    const wrapper = mountSection();
    await flushPromises();
    const labels = wrapper.findAll('button').map((b) => b.text());
    expect(labels).toContain('Edit draft');
    expect(labels).not.toContain('Review and approve');
    expect(wrapper.get('[data-testid="platform-fee-draft-note"]').text()).toContain('A different administrator must review and approve it');
  });

  it('explains a legacy draft without a reviewable version and offers no edit or approve', async () => {
    get.mockResolvedValue({
      data: { data: [config({ status: 'draft', version: null, capabilities: { editable: false, approvable: false, supersedable: false, cancellable: true } })] },
    });
    const wrapper = mountSection();
    await flushPromises();
    const labels = wrapper.findAll('button').map((b) => b.text());
    expect(labels).not.toContain('Edit draft');
    expect(labels).not.toContain('Review and approve');
    expect(wrapper.get('[data-testid="platform-fee-draft-note"]').text()).toContain('cannot be edited or approved');
  });

  it('shows the exact terms, version and the configuration being replaced, then approves THAT version', async () => {
    const current = config({ id: '01PRED' });
    const proposal = config({
      id: '01SUCC', status: 'draft', version: 4, predecessor_id: '01PRED', percentage_basis_points: 300,
      tier_behavior: 'customer_centric', shared_split_basis_points: null, effective_from: '2026-09-01', approved_at: null,
      change_reason: 'Rate review',
      capabilities: { editable: false, approvable: true, supersedable: false, cancellable: true },
    });
    get.mockResolvedValue({ data: { data: [proposal] } })
      .mockResolvedValueOnce({ data: { data: [proposal] } })
      .mockResolvedValueOnce({ data: { data: proposal } })
      .mockResolvedValueOnce({ data: { data: current } });
    post.mockResolvedValueOnce({ data: { data: { ...proposal, status: 'scheduled' } } });
    const wrapper = mountSection();
    await flushPromises();

    await wrapper.findAll('button').find((b) => b.text() === 'Review and approve')!.trigger('click');
    await flushPromises();
    const review = wrapper.get('[data-testid="platform-fee-review"]');
    expect(review.text()).toContain('3.00%');
    expect(review.text()).toContain('From 2026-09-01');
    expect(review.text()).toContain('Rate review');
    expect(wrapper.get('[data-testid="platform-fee-review-version"]').text()).toBe('4');
    expect(wrapper.get('[data-testid="platform-fee-review-replaces"]').text()).toContain('2.50%');
    expect(wrapper.get('[data-testid="platform-fee-review-replaces"]').text()).toContain('5000 basis points');
    expect(wrapper.get('[data-testid="platform-fee-review-replaces"]').text()).toContain('Merchant-client invoice service subtotal');
    expect(post).not.toHaveBeenCalled(); // opening the review never approves

    await wrapper.get('#pf-approval-reason').setValue('Reviewed the persisted terms');
    await wrapper.get('[data-testid="platform-fee-confirm-approve"]').trigger('click');
    await flushPromises();
    expect(post).toHaveBeenCalledTimes(1);
    expect(post).toHaveBeenCalledWith(
      '/platform/billing/platform-fee-configurations/01SUCC/approve',
      expect.objectContaining({ expected_version: 4 }),
      expect.objectContaining({ headers: expect.objectContaining({ 'Idempotency-Key': expect.any(String) }) }),
    );
    expect(wrapper.find('[data-testid="platform-fee-review"]').exists()).toBe(false);
  });

  it('on a stale review, refreshes and requires a new review — never retries with the newer version', async () => {
    const proposal = config({
      id: '01SUCC', status: 'draft', version: 1, approved_at: null,
      capabilities: { editable: false, approvable: true, supersedable: false, cancellable: true },
    });
    get.mockResolvedValue({ data: { data: [proposal] } })
      .mockResolvedValueOnce({ data: { data: [proposal] } })
      .mockResolvedValueOnce({ data: { data: proposal } });
    post.mockRejectedValueOnce(
      Object.assign(new Error('409'), { isAxiosError: true, response: { status: 409 }, apiError: { code: 'conflict', message: 'changed', fields: {}, meta: {} } }),
    );
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.findAll('button').find((b) => b.text() === 'Review and approve')!.trigger('click');
    await flushPromises();
    get.mockResolvedValue({ data: { data: [{ ...proposal, version: 2, percentage_basis_points: 900 }] } });
    const listCallsBefore = get.mock.calls.length;

    await wrapper.get('#pf-approval-reason').setValue('Reviewed the persisted terms');
    await wrapper.get('[data-testid="platform-fee-confirm-approve"]').trigger('click');
    await flushPromises();

    const alert = wrapper.get('[data-testid="platform-fee-review"] [role="alert"]');
    expect(alert.text()).toContain('changed after you reviewed it');
    expect(get.mock.calls.length).toBe(listCallsBefore + 1); // refreshed
    expect(post).toHaveBeenCalledTimes(1); // no automatic retry
    expect(wrapper.find('[data-testid="platform-fee-confirm-approve"]').exists()).toBe(false);
  });

  it('keeps approval unavailable when the persisted predecessor cannot be read', async () => {
    const proposal = config({
      id: '01SUCC', status: 'draft', approved_at: null, predecessor_id: '01PRED', effective_from: '2026-09-01',
      capabilities: { editable: false, approvable: true, supersedable: false, cancellable: true },
    });
    get.mockResolvedValueOnce({ data: { data: [proposal] } })
      .mockResolvedValueOnce({ data: { data: proposal } })
      .mockRejectedValueOnce(new Error('predecessor unavailable'));
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.findAll('button').find((button) => button.text() === 'Review and approve')!.trigger('click');
    await flushPromises();
    expect(wrapper.get('[data-testid="platform-fee-review"] [role="alert"]').text()).toContain('full terms');
    expect(wrapper.find('[data-testid="platform-fee-confirm-approve"]').exists()).toBe(false);
    expect(post).not.toHaveBeenCalled();
  });

  it('keeps the billing mode and currency of the configuration being replaced and sends an idempotent proposal', async () => {
    post.mockResolvedValueOnce({ data: { data: config({ status: 'draft' }) } });
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.findAll('button').find((b) => b.text() === 'Propose replacement')!.trigger('click');
    await flushPromises();
    expect(wrapper.get('#pf-billing-mode').attributes('disabled')).toBeDefined();
    expect(wrapper.get('#pf-currency').attributes('readonly')).toBeDefined();
    expect((wrapper.get('#pf-eff-from').element as HTMLInputElement).value).toBe('');

    await wrapper.get('#pf-eff-from').setValue('2026-09-01');
    await wrapper.get('#pf-reason').setValue('Rate review');
    await wrapper.get('form').trigger('submit.prevent');
    await flushPromises();
    expect(post).toHaveBeenCalledWith(
      '/platform/billing/platform-fee-configurations/01CFG/supersede',
      expect.objectContaining({ billing_mode: 'percentage_on_merchant_client_invoice', currency: 'KES', effective_from: '2026-09-01' }),
      expect.objectContaining({ headers: expect.objectContaining({ 'Idempotency-Key': expect.any(String) }) }),
    );
  });

  it('hides every management control without the configure permission', async () => {
    const wrapper = mountSection([]);
    await flushPromises();
    const labels = wrapper.findAll('button').map((b) => b.text());
    expect(labels).not.toContain('New draft configuration');
    expect(labels).not.toContain('Propose replacement');
    expect(labels).not.toContain('Review and approve');
  });

  it('blocks submit and shows an error when a shared tier has no split (no API call)', async () => {
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.get('button').trigger('click'); // "New draft configuration"
    await flushPromises();
    await wrapper.get('#pf-tier').setValue('shared');
    await wrapper.get('#pf-bps').setValue('250');
    await wrapper.get('#pf-eff-from').setValue('2026-09-01');
    await wrapper.get('#pf-reason').setValue('New split');
    // shared split intentionally left blank
    await wrapper.get('form').trigger('submit.prevent');
    await flushPromises();
    expect(post).not.toHaveBeenCalled();
    expect(wrapper.text()).toContain('A shared split (basis points) is required');
  });

  it('rejects the validated-paid-amount basis outside the customer-centric tier', async () => {
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.get('button').trigger('click');
    await flushPromises();
    await wrapper.get('#pf-tier').setValue('business_centric');
    await wrapper.get('#pf-basis').setValue('validated_paid_amount');
    await wrapper.get('#pf-eff-from').setValue('2026-09-01');
    await wrapper.get('#pf-reason').setValue('Bad basis');
    await wrapper.get('form').trigger('submit.prevent');
    await flushPromises();
    expect(post).not.toHaveBeenCalled();
    expect(wrapper.text()).toContain('only available for the customer-centric tier');
  });
});
