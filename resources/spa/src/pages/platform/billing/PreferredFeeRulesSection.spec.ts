import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const get = vi.fn();
const post = vi.fn();
vi.mock('@/services/apiClient', () => ({
  apiClient: { get: (...a: unknown[]) => get(...a), post: (...a: unknown[]) => post(...a) },
}));

import PreferredFeeRulesSection from '@/pages/platform/billing/PreferredFeeRulesSection.vue';
import { useAuthStore } from '@/stores/authStore';

const activeRule = {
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
  status: 'active',
  version: null,
  predecessor_id: null, comparison_rule_id: null,
  capabilities: { approvable: false, editable: false, supersedable: true, cancellable: false },
  approved_at: '2026-07-10T00:00:00+00:00',
  change_reason: 'launch',
};

const stubs = { SvDialog: { template: '<div v-if="open"><slot /></div>', props: ['open', 'title', 'description'] } };

function mountSection(permissions: string[] = ['platform.preferred_personnel_fee.manage']) {
  const auth = useAuthStore();
  auth.permissions = permissions;
  return mount(PreferredFeeRulesSection, { global: { stubs } });
}

describe('PreferredFeeRulesSection.vue', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    get.mockReset();
    post.mockReset();
    sessionStorage.removeItem('servana:preferred-personnel-fee-pending');
    get.mockResolvedValue({ data: { data: [activeRule] } });
  });

  it('shows an active rule as read-only (no in-place edit; supersede offered)', async () => {
    const wrapper = mountSection();
    await flushPromises();
    expect(wrapper.text()).toContain('Active terms are read-only');
    expect(wrapper.text()).toContain('Propose replacement');
  });

  it('hides all management controls when the manage permission is absent', async () => {
    const wrapper = mountSection([]);
    await flushPromises();
    // No create/approve/supersede/cancel BUTTON renders (text like "Superseded" in the
    // status filter is not a control). Assert on actual buttons.
    const buttonLabels = wrapper.findAll('button').map((b) => b.text());
    expect(buttonLabels).not.toContain('New draft rule');
    expect(buttonLabels).not.toContain('Propose replacement');
    expect(buttonLabels).not.toContain('Review proposal');
    expect(buttonLabels).not.toContain('Cancel');
  });

  it('makes fixed and percentage inputs mutually exclusive', async () => {
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.get('button').trigger('click'); // open "New draft rule"
    await flushPromises();

    // Default type is fixed_amount → fixed amount + currency inputs, no basis-points input.
    expect(wrapper.find('#fee-fixed-amount').exists()).toBe(true);
    expect(wrapper.find('#fee-currency').exists()).toBe(true);
    expect(wrapper.find('#fee-basis-points').exists()).toBe(false);

    // Switch to percentage → basis-points input, no fixed amount/currency inputs.
    await wrapper.get('#fee-calc-type').setValue('percentage');
    expect(wrapper.find('#fee-basis-points').exists()).toBe(true);
    expect(wrapper.find('#fee-fixed-amount').exists()).toBe(false);
    expect(wrapper.find('#fee-currency').exists()).toBe(false);
  });

  it('requires a service only for service scope', async () => {
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.get('button').trigger('click');
    await flushPromises();

    expect(wrapper.find('#fee-service').exists()).toBe(false);
    await wrapper.get('#fee-scope').setValue('service');
    expect(wrapper.find('#fee-service').exists()).toBe(true);
  });

  it('renders an explicit overlap message on a 409 conflict', async () => {
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.get('button').trigger('click');
    await flushPromises();

    post.mockRejectedValueOnce({
      isAxiosError: true,
      apiError: { code: 'preferred_personnel_fee_rule_overlap', message: 'conflict', fields: {}, meta: {} },
      response: { status: 409 },
    });
    // Minimal valid-looking fixed rule.
    await wrapper.get('#fee-fixed-amount').setValue('50');
    await wrapper.get('#fee-from').setValue('2026-08-01');
    await wrapper.get('#fee-reason').setValue('launch default');
    await wrapper.get('form').trigger('submit.prevent');
    await flushPromises();

    expect(wrapper.text()).toContain('overlaps an existing active or scheduled rule');
  });

  it('loads persisted proposal and predecessor details before approving the exact reviewed version', async () => {
    const draft = {
      ...activeRule, id: '01DRAFT', status: 'draft', version: 1, predecessor_id: activeRule.id, comparison_rule_id: activeRule.id,
      fixed_amount_minor: 7000, capabilities: { ...activeRule.capabilities, approvable: true },
    };
    get.mockReset();
    get.mockResolvedValueOnce({ data: { data: [draft], meta: { last_page: 2 } } })
      .mockResolvedValueOnce({ data: { data: { ...draft, version: 2, fixed_amount_minor: 8000 } } })
      .mockResolvedValueOnce({ data: { data: activeRule } });
    post.mockResolvedValueOnce({ data: { data: { ...draft, version: 2, status: 'scheduled' } } });

    const wrapper = mountSection();
    await flushPromises();
    const review = wrapper.findAll('button').find((button) => button.text() === 'Review proposal')!;
    await review.trigger('click');
    await flushPromises();
    expect(get).toHaveBeenCalledWith('/platform/preferred-personnel-fee-rules/01DRAFT');
    expect(get).toHaveBeenCalledWith('/platform/preferred-personnel-fee-rules/01FEE');
    expect(wrapper.text()).toContain('KES 80.00');
    expect(wrapper.text()).toContain('KES 50.00');
    expect(post).not.toHaveBeenCalled();

    await wrapper.get('#fee-approve-reason').setValue('Checked the revised terms.');
    await wrapper.findAll('button').find((button) => button.text() === 'Approve reviewed version')!.trigger('click');
    await flushPromises();
    expect(post).toHaveBeenCalledWith(
      '/platform/preferred-personnel-fee-rules/01DRAFT/approve',
      { expected_version: 2, change_reason: 'Checked the revised terms.' },
      { headers: { 'Idempotency-Key': expect.any(String) } },
    );
  });

  it('keeps approval unavailable if the persisted predecessor cannot be loaded', async () => {
    const draft = {
      ...activeRule, id: '01DRAFT', status: 'draft', version: 1, predecessor_id: activeRule.id, comparison_rule_id: activeRule.id,
      capabilities: { ...activeRule.capabilities, approvable: true },
    };
    get.mockReset();
    get.mockResolvedValueOnce({ data: { data: [draft] } })
      .mockResolvedValueOnce({ data: { data: draft } })
      .mockRejectedValueOnce(new Error('predecessor unavailable'));
    const wrapper = mountSection();
    await flushPromises();
    await wrapper.findAll('button').find((button) => button.text() === 'Review proposal')!.trigger('click');
    await flushPromises();

    expect(wrapper.text()).toContain('Unable to load all terms required for approval.');
    expect(wrapper.find('#fee-approve-reason').exists()).toBe(false);
    expect(post).not.toHaveBeenCalled();
  });
});
