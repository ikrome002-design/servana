<script setup lang="ts">
import axios from 'axios';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import SvButton from '@/components/ui/SvButton.vue';
import SvTextInput from '@/components/ui/SvTextInput.vue';
import SvDialog from '@/components/ui/SvDialog.vue';
import SvSelect from '@/components/ui/SvSelect.vue';
import SvStateBoundary from '@/components/ui/SvStateBoundary.vue';
import SvTextArea from '@/components/ui/SvTextArea.vue';
import { BillingMutationIntentError } from '@/composables/useIdempotentBillingMutation';
import { useAuthStore } from '@/stores/authStore';
import { useCan } from '@/composables/useCan';
import { useNotificationStore } from '@/stores/notificationStore';
import {
  FEE_CALCULATION_BASES,
  FEE_CALCULATION_TYPES,
  FEE_SCOPES,
  FEE_STATUSES,
  isTerminalFeeStatus,
  usePreferredPersonnelFeeStore,
  type FeeRule,
} from '@/stores/preferredPersonnelFeeStore';

const store = usePreferredPersonnelFeeStore();
const notifications = useNotificationStore();
const { can } = useCan();
const auth = useAuthStore();

const canManage = computed(() => can('platform.preferred_personnel_fee.manage'));

type Mode = 'create' | 'supersede' | 'edit';
const modalOpen = ref(false);
const mode = ref<Mode>('create');
const formTarget = ref<FeeRule | null>(null);
const cancelTarget = ref<FeeRule | null>(null);
const actionError = ref<string | null>(null);
const reason = ref('');
const reviewTarget = ref<string | null>(null);
const reviewed = ref<FeeRule | null>(null);
const predecessor = ref<FeeRule | null>(null);
const reviewLoading = ref(false);
let reviewRequest = 0;
const submitting = ref(false);
const actionsLocked = computed(() => store.retryPending || store.reconciliationRequired || submitting.value);
const canClose = computed(() => !store.retryPending && !submitting.value);
const canApprove = computed(() => canManage.value && !reviewLoading.value && reviewed.value?.capabilities.approvable === true
  && (reviewed.value.comparison_rule_id === null || predecessor.value?.id === reviewed.value.comparison_rule_id));
const reviewRows = [
  { key: 'Scope', read: (rule: FeeRule) => rule.scope === 'service' ? 'Service' : 'Platform default' },
  { key: 'Service ID', read: (rule: FeeRule) => rule.service_id ?? 'All services without an applicable service rule' },
  { key: 'Calculation type', read: (rule: FeeRule) => rule.calculation_type === 'fixed_amount' ? 'Fixed amount' : 'Percentage' },
  { key: 'Amount or rate', read: (rule: FeeRule) => terms(rule) },
  { key: 'Basis', read: (rule: FeeRule) => rule.calculation_basis === 'service_item_net_amount' ? 'Service item net amount' : 'Service item gross amount' },
  { key: 'Effective from', read: (rule: FeeRule) => rule.effective_from },
  { key: 'Effective until (exclusive)', read: (rule: FeeRule) => rule.effective_to ?? 'Open-ended' },
  { key: 'Version', read: (rule: FeeRule) => rule.version ?? 'Legacy' },
];

watch(() => [auth.user?.id, auth.membership?.id, canManage.value], () => {
  clearReview();
  cancelTarget.value = null;
  modalOpen.value = false;
}, { flush: 'sync' });

const form = reactive({
  calculation_type: 'fixed_amount',
  fixed_amount_major: '',
  currency: 'KES',
  percentage_basis_points: '',
  calculation_basis: 'service_item_net_amount',
  scope: 'platform_default',
  service_id: '',
  effective_from: '',
  effective_to: '',
  change_reason: '',
});
const errors = reactive<Record<string, string[]>>({});

const isFixed = computed(() => form.calculation_type === 'fixed_amount');
const isServiceScope = computed(() => form.scope === 'service');

const boundaryState = computed<'loading' | 'empty' | 'error' | 'success'>(() => {
  if (store.loading) return 'loading';
  if (store.error) return 'error';
  if (store.rules.length === 0) return 'empty';
  return 'success';
});

const scopeFilterOptions = [{ value: '', label: 'All scopes' }, ...FEE_SCOPES];
const statusFilterOptions = [{ value: '', label: 'All statuses' }, ...FEE_STATUSES];

function money(minor: number | null, currency: string | null): string {
  if (minor === null) return '—';
  return `${currency ?? ''} ${(minor / 100).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
}

function terms(rule: FeeRule): string {
  return rule.calculation_type === 'fixed_amount'
    ? money(rule.fixed_amount_minor, rule.currency)
    : `${((rule.percentage_basis_points ?? 0) / 100).toFixed(2)}%`;
}

onMounted(() => store.fetchRules());

async function reload(): Promise<void> {
  await store.fetchRules();
}

function resetForm(): void {
  form.calculation_type = 'fixed_amount';
  form.fixed_amount_major = '';
  form.currency = 'KES';
  form.percentage_basis_points = '';
  form.calculation_basis = 'service_item_net_amount';
  form.scope = 'platform_default';
  form.service_id = '';
  form.effective_from = '';
  form.effective_to = '';
  form.change_reason = '';
  Object.keys(errors).forEach((k) => delete errors[k]);
  actionError.value = null;
}

function openCreate(): void {
  mode.value = 'create';
  formTarget.value = null;
  resetForm();
  modalOpen.value = true;
}

async function openTerms(rule: FeeRule, nextMode: 'supersede' | 'edit'): Promise<void> {
  if (actionsLocked.value) return;
  actionError.value = null;
  try {
    const persisted = await store.fetchRule(rule.id);
    if (!(nextMode === 'edit' ? persisted.capabilities.editable : persisted.capabilities.supersedable)) {
      throw new BillingMutationIntentError('This fee rule has changed. Refresh the list to continue.');
    }
    openTermsForm(persisted, nextMode);
  } catch (error) {
    notifications.addToast({ type: 'error', message: message(error, 'Unable to load fee rule terms.') });
  }
}

function openTermsForm(rule: FeeRule, nextMode: 'supersede' | 'edit'): void {
  mode.value = nextMode;
  formTarget.value = rule;
  resetForm();
  if (nextMode === 'edit') {
    form.effective_from = rule.effective_from;
    form.effective_to = rule.effective_to ?? '';
  }
  form.calculation_type = rule.calculation_type;
  form.calculation_basis = rule.calculation_basis;
  form.scope = rule.scope;
  form.service_id = rule.service_id ?? '';
  if (rule.calculation_type === 'fixed_amount') {
    form.fixed_amount_major = rule.fixed_amount_minor === null ? '' : String(rule.fixed_amount_minor / 100);
    form.currency = rule.currency ?? 'KES';
  } else {
    form.percentage_basis_points = String(rule.percentage_basis_points ?? '');
  }
  modalOpen.value = true;
}

function message(error: unknown, fallback: string): string {
  if (axios.isAxiosError(error) && error.apiError) return error.apiError.message;
  if (error instanceof BillingMutationIntentError) return error.message;
  return fallback;
}

async function submit(): Promise<void> {
  if (submitting.value || !canManage.value || store.reconciliationRequired) return;
  submitting.value = true;
  actionError.value = null;
  Object.keys(errors).forEach((k) => delete errors[k]);

  const fixedMinor = form.fixed_amount_major.trim() === '' ? null : Math.round(Number(form.fixed_amount_major) * 100);
  const bp = form.percentage_basis_points.trim() === '' ? null : Number(form.percentage_basis_points);

  const base = {
    calculation_type: form.calculation_type,
    fixed_amount_minor: isFixed.value ? fixedMinor : null,
    currency: isFixed.value ? form.currency.toUpperCase() : null,
    percentage_basis_points: isFixed.value ? null : bp,
    calculation_basis: form.calculation_basis,
    effective_from: form.effective_from,
    effective_to: form.effective_to === '' ? null : form.effective_to,
    change_reason: form.change_reason,
  };

  try {
    if (mode.value === 'supersede' && formTarget.value !== null) {
      await store.supersedeRule(formTarget.value.id, base);
      notifications.addToast({ type: 'success', message: 'Replacement draft submitted for review.' });
    } else if (mode.value === 'edit' && formTarget.value !== null) {
      await store.updateDraft(formTarget.value, base);
      notifications.addToast({ type: 'success', message: 'Draft saved for a new review.' });
    } else {
      await store.createRule({
        ...base,
        scope: form.scope,
        service_id: isServiceScope.value ? form.service_id : null,
      });
      notifications.addToast({ type: 'success', message: 'Draft fee rule created.' });
    }
    modalOpen.value = false;
    await store.fetchRules();
  } catch (err) {
    if (axios.isAxiosError(err) && err.apiError) {
      Object.assign(errors, err.apiError.fields);
      actionError.value =
        err.apiError.code === 'preferred_personnel_fee_rule_overlap'
          ? 'This rule overlaps an existing active or scheduled rule for the same scope.'
          : err.apiError.message ?? 'The rule could not be saved (a fresh step-up may be required).';
    } else {
      actionError.value = message(err, 'The fee rule could not be saved.');
    }
  } finally {
    submitting.value = false;
  }
}

function clearReview(): void {
  reviewRequest++;
  reviewTarget.value = null;
  reviewed.value = null;
  predecessor.value = null;
  reviewLoading.value = false;
  reason.value = '';
  actionError.value = null;
}

async function openReview(id: string): Promise<void> {
  if (actionsLocked.value || !canManage.value) return;
  clearReview();
  const sequence = reviewRequest;
  reviewTarget.value = id;
  reviewLoading.value = true;
  try {
    const proposal = await store.fetchRule(id);
    if (reviewRequest !== sequence) return;
    const currentRule = proposal.comparison_rule_id === null ? null : await store.fetchRule(proposal.comparison_rule_id);
    if (reviewRequest !== sequence) return;
    reviewed.value = proposal;
    predecessor.value = currentRule;
    if (!proposal.capabilities.approvable || proposal.version === null) {
      actionError.value = 'This proposal can no longer be approved. Refresh to see its current state.';
    }
  } catch (err) {
    if (reviewRequest === sequence) actionError.value = message(err, 'Unable to load all terms required for approval.');
  } finally {
    if (reviewRequest === sequence) reviewLoading.value = false;
  }
}

async function approve(): Promise<void> {
  const proposal = reviewed.value;
  if (submitting.value || !canApprove.value || proposal === null || reason.value.trim().length < 2 || store.reconciliationRequired) return;
  submitting.value = true;
  actionError.value = null;
  try {
    await store.approveRule(proposal, reason.value.trim());
    notifications.addToast({ type: 'success', message: 'Rule approved.' });
    clearReview();
    await store.fetchRules();
  } catch (err) {
    actionError.value = message(err, 'The rule could not be approved.');
    if (axios.isAxiosError(err) && err.response?.status === 409 && !store.retryPending) {
      reviewed.value = null;
      predecessor.value = null;
      reason.value = '';
    }
  } finally {
    submitting.value = false;
  }
}

function startCancel(rule: FeeRule): void {
  cancelTarget.value = rule;
  actionError.value = null;
  reason.value = '';
}

async function confirmCancel(): Promise<void> {
  if (submitting.value || cancelTarget.value === null || reason.value.trim().length < 2
    || !canManage.value || store.reconciliationRequired) return;
  submitting.value = true;
  actionError.value = null;
  try {
    await store.cancelRule(cancelTarget.value.id, reason.value.trim());
    notifications.addToast({ type: 'success', message: 'Rule cancelled.' });
    cancelTarget.value = null;
    await store.fetchRules();
  } catch (err) {
    actionError.value = message(err, 'The rule could not be cancelled.');
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <!--
    COR-UI08-UI12-VIS-001: a fee-rules workspace — the filters and the draft action share the panel
    header; each rule is a fee-tier card whose TERMS are its figure, with scope, basis and the
    effective window as facts and a spine in the rule's lifecycle tone. Active terms still say they
    take effect on their approved Nairobi date.
  -->
  <section
    aria-labelledby="fee-rules-heading"
    class="sv-r-panel"
  >
    <div class="sv-r-panel__head">
      <div class="min-w-0">
        <p class="sv-r-eyebrow sv-r-eyebrow--dot sv-r-tone-warm">
          Effective-dated fee tiers
        </p>
        <h2
          id="fee-rules-heading"
          class="sv-r-title mt-1"
        >
          Preferred-personnel fee rules
        </h2>
        <p class="sv-r-panel__desc">
          Platform-default and service-scoped fee rules. Active terms are immutable — change a
          rule by superseding it with a new version.
        </p>
      </div>
      <SvButton
        v-if="canManage"
        :disabled="actionsLocked"
        @click="openCreate"
      >
        New draft rule
      </SvButton>
    </div>

    <div class="mb-5 grid gap-4 rounded-card bg-sv-surface-subtle p-4 md:grid-cols-2">
      <SvSelect
        id="fee-scope-filter"
        label="Scope"
        :model-value="store.filterScope"
        :options="scopeFilterOptions"
        @update:model-value="(store.filterScope = $event), reload()"
      />
      <SvSelect
        id="fee-status-filter"
        label="Status"
        :model-value="store.filterStatus"
        :options="statusFilterOptions"
        @update:model-value="(store.filterStatus = $event), reload()"
      />
    </div>

    <div
      v-if="store.reconciliationRequired"
      class="space-y-3"
      role="status"
    >
      <p>The result of an earlier request is unknown. Review the current fee rules before submitting another change.</p>
      <SvButton
        variant="secondary"
        :loading="store.loading"
        @click="store.loadForReconciliation"
      >
        Load current fee rules
      </SvButton>
      <SvButton
        v-if="store.reconciliationReviewLoaded"
        variant="secondary"
        @click="store.reconcile"
      >
        Confirm review
      </SvButton>
    </div>

    <SvStateBoundary
      :state="boundaryState"
      :error-message="store.error ?? undefined"
      empty-message="No preferred-personnel fee rules match this filter."
      @retry="store.fetchRules()"
    >
      <ul class="flex flex-col gap-3">
        <li
          v-for="rule in store.rules"
          :key="rule.id"
          data-testid="fee-rule-row"
        >
          <div
            class="sv-r-record sv-r-record--spine pl-6"
            :class="{
              'sv-r-tone-warm': rule.status === 'active',
              'sv-r-tone-sun': rule.status === 'scheduled' || rule.status === 'draft',
              'sv-r-tone-neutral': isTerminalFeeStatus(rule.status),
            }"
          >
            <div class="flex flex-wrap items-center justify-between gap-4">
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="sv-r-chip">
                    {{ rule.scope === 'service' ? 'Service' : 'Platform default' }}
                  </span>
                  <span
                    class="sv-r-chip sv-r-chip--tone sv-r-chip--dot"
                    :class="{
                      'sv-r-tone-warm': rule.status === 'active',
                      'sv-r-tone-sun': rule.status === 'scheduled' || rule.status === 'draft',
                      'sv-r-tone-neutral': isTerminalFeeStatus(rule.status),
                    }"
                  >{{ rule.status }}</span>
                </div>
                <p class="sv-r-figure-md mt-2">
                  {{ terms(rule) }}
                </p>
                <p class="sv-r-muted mt-1">
                  {{ rule.calculation_basis === 'service_item_net_amount' ? 'Net basis' : 'Gross basis' }} ·
                  from {{ rule.effective_from }}<span v-if="rule.effective_to"> to {{ rule.effective_to }}</span>
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-2">
                <SvButton
                  v-if="canManage && rule.capabilities.approvable"
                  variant="secondary"
                  :disabled="actionsLocked"
                  @click="openReview(rule.id)"
                >
                  Review proposal
                </SvButton>
                <SvButton
                  v-if="canManage && rule.capabilities.supersedable"
                  variant="ghost"
                  :disabled="actionsLocked"
                  @click="openTerms(rule, 'supersede')"
                >
                  Propose replacement
                </SvButton>
                <SvButton
                  v-if="canManage && rule.capabilities.cancellable"
                  variant="destructive"
                  :disabled="actionsLocked"
                  @click="startCancel(rule)"
                >
                  Cancel
                </SvButton>
                <SvButton
                  v-if="canManage && rule.capabilities.editable"
                  variant="secondary"
                  :disabled="actionsLocked"
                  @click="openTerms(rule, 'edit')"
                >
                  Edit draft
                </SvButton>
                <span
                  v-if="rule.status === 'active'"
                  class="sv-r-chip"
                >Active terms are read-only</span>
              </div>
            </div>
          </div>
        </li>
      </ul>
    </SvStateBoundary>

    <SvDialog
      :open="modalOpen"
      :title="mode === 'supersede' ? 'Propose replacement' : (mode === 'edit' ? 'Edit draft fee rule' : 'New draft fee rule')"
      @close="canClose && (modalOpen = false)"
    >
      <form
        class="flex flex-col gap-4"
        novalidate
        @submit.prevent="submit"
      >
        <SvSelect
          id="fee-calc-type"
          label="Calculation type"
          :model-value="form.calculation_type"
          :options="[...FEE_CALCULATION_TYPES]"
          :errors="errors.calculation_type"
          required
          @update:model-value="form.calculation_type = $event"
        />

        <div
          v-if="isFixed"
          class="grid gap-4 md:grid-cols-2"
        >
          <SvTextInput
            id="fee-fixed-amount"
            label="Fixed amount (major units)"
            type="number"
            :model-value="form.fixed_amount_major"
            :errors="errors.fixed_amount_minor"
            required
            @update:model-value="form.fixed_amount_major = $event"
          />
          <SvTextInput
            id="fee-currency"
            label="Currency"
            :model-value="form.currency"
            :errors="errors.currency"
            required
            @update:model-value="form.currency = $event"
          />
        </div>
        <SvTextInput
          v-else
          id="fee-basis-points"
          label="Percentage (basis points, 0–10000)"
          type="number"
          :model-value="form.percentage_basis_points"
          :errors="errors.percentage_basis_points"
          help="10000 basis points = 100%."
          required
          @update:model-value="form.percentage_basis_points = $event"
        />

        <SvSelect
          id="fee-basis"
          label="Calculation basis"
          :model-value="form.calculation_basis"
          :options="[...FEE_CALCULATION_BASES]"
          :errors="errors.calculation_basis"
          required
          @update:model-value="form.calculation_basis = $event"
        />

        <template v-if="mode === 'create'">
          <SvSelect
            id="fee-scope"
            label="Scope"
            :model-value="form.scope"
            :options="[...FEE_SCOPES]"
            :errors="errors.scope"
            required
            @update:model-value="form.scope = $event"
          />
          <SvTextInput
            v-if="isServiceScope"
            id="fee-service"
            label="Service (ULID)"
            :model-value="form.service_id"
            :errors="errors.service_id"
            help="The 26-character service identifier this rule overrides."
            required
            @update:model-value="form.service_id = $event"
          />
        </template>

        <div class="grid gap-4 md:grid-cols-2">
          <SvTextInput
            id="fee-from"
            label="Effective from"
            type="date"
            :model-value="form.effective_from"
            :errors="errors.effective_from"
            required
            @update:model-value="form.effective_from = $event"
          />
          <SvTextInput
            id="fee-to"
            label="Effective to (optional)"
            type="date"
            :model-value="form.effective_to"
            :errors="errors.effective_to"
            @update:model-value="form.effective_to = $event"
          />
        </div>

        <SvTextArea
          id="fee-reason"
          label="Change reason"
          :model-value="form.change_reason"
          :errors="errors.change_reason"
          required
          @update:model-value="form.change_reason = $event"
        />

        <p
          v-if="actionError"
          class="text-sm text-error"
          role="alert"
        >
          {{ actionError }}
        </p>

        <div class="flex justify-end gap-2">
          <SvButton
            variant="secondary"
            :disabled="!canClose"
            @click="modalOpen = false"
          >
            Cancel
          </SvButton>
          <SvButton
            type="submit"
            :loading="submitting"
          >
            {{ store.retryPending ? 'Retry request' : mode === 'edit' ? 'Save draft' : 'Create draft' }}
          </SvButton>
        </div>
      </form>
    </SvDialog>

    <nav
      v-if="store.lastPage > 1"
      class="flex items-center gap-2"
      aria-label="Fee rule pages"
    >
      <SvButton
        variant="secondary"
        :disabled="store.page <= 1 || store.loading"
        @click="store.fetchRules(store.page - 1)"
      >
        Previous
      </SvButton>
      <span>Page {{ store.page }} of {{ store.lastPage }}</span>
      <SvButton
        variant="secondary"
        :disabled="store.page >= store.lastPage || store.loading"
        @click="store.fetchRules(store.page + 1)"
      >
        Next
      </SvButton>
    </nav>

    <SvDialog
      :open="reviewTarget !== null"
      title="Review fee rule proposal"
      @close="canClose && clearReview()"
    >
      <div class="flex flex-col gap-4">
        <p
          v-if="reviewLoading"
          role="status"
        >
          Loading persisted terms…
        </p>
        <p
          v-if="actionError"
          class="text-sm text-error"
          role="alert"
        >
          {{ actionError }}
        </p>
        <SvButton
          v-if="!reviewLoading && !reviewed && reviewTarget && !actionsLocked"
          variant="secondary"
          @click="openReview(reviewTarget)"
        >
          Reload terms
        </SvButton>
        <template v-if="reviewed">
          <div class="grid gap-4 md:grid-cols-2">
            <div
              v-for="{ label, rule } in [{ label: 'Current rule', rule: predecessor }, { label: 'Proposed rule', rule: reviewed }]"
              :key="label"
            >
              <h3 class="font-semibold">
                {{ label }}
              </h3>
              <p v-if="!rule">
                No existing rule applies at the proposed start.
              </p>
              <dl
                v-else
                class="mt-2 space-y-2"
              >
                <div
                  v-for="row in reviewRows"
                  :key="row.key"
                >
                  <dt class="sv-r-muted">
                    {{ row.key }}
                  </dt>
                  <dd class="break-all">
                    {{ row.read(rule) }}
                  </dd>
                </div>
              </dl>
            </div>
          </div>
          <p>Proposed change reason: {{ reviewed.change_reason }}</p>
          <p>Effective dates use Africa/Nairobi. An approved service rule takes precedence over the platform default during its effective window.</p>
          <SvTextArea
            id="fee-approve-reason"
            v-model="reason"
            label="Approval reason"
            :disabled="!canApprove || actionsLocked"
            :maxlength="1000"
            required
          />
          <div class="flex justify-end">
            <SvButton
              :disabled="!canApprove || reason.trim().length < 2 || store.reconciliationRequired"
              :loading="submitting"
              @click="approve"
            >
              {{ store.retryPending ? 'Retry approval' : 'Approve reviewed version' }}
            </SvButton>
          </div>
        </template>
      </div>
    </SvDialog>

    <SvDialog
      :open="cancelTarget !== null"
      title="Cancel fee rule?"
      description="Cancelling a scheduled replacement before it takes effect restores the previous rule’s effective window."
      @close="canClose && (cancelTarget = null)"
    >
      <p
        v-if="actionError"
        class="text-sm text-error"
        role="alert"
      >
        {{ actionError }}
      </p>
      <SvTextArea
        id="fee-cancel-reason"
        v-model="reason"
        label="Cancellation reason"
        :disabled="actionsLocked"
        :maxlength="1000"
        required
      />
      <div class="mt-4 flex justify-end gap-2">
        <SvButton
          variant="secondary"
          :disabled="!canClose"
          @click="cancelTarget = null"
        >
          Keep rule
        </SvButton>
        <SvButton
          variant="destructive"
          :disabled="reason.trim().length < 2 || store.reconciliationRequired"
          :loading="submitting"
          @click="confirmCancel"
        >
          {{ store.retryPending ? 'Retry cancellation' : 'Cancel rule' }}
        </SvButton>
      </div>
    </SvDialog>
  </section>
</template>
