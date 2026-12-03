<script setup lang="ts">
import axios from 'axios';
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import SvButton from '@/components/ui/SvButton.vue';
import SvTextInput from '@/components/ui/SvTextInput.vue';
import SvDialog from '@/components/ui/SvDialog.vue';
import SvSelect from '@/components/ui/SvSelect.vue';
import SvStateBoundary from '@/components/ui/SvStateBoundary.vue';
import SvTextArea from '@/components/ui/SvTextArea.vue';
import { useCan } from '@/composables/useCan';
import { useAuthStore } from '@/stores/authStore';
import { useNotificationStore } from '@/stores/notificationStore';
import {
  usePlatformFeeConfigStore,
  PlatformFeeIntentError,
  type PlatformFeeConfigPayload,
  type PlatformFeeConfiguration,
} from '@/stores/platformFeeConfigStore';
import {
  PLATFORM_FEE_BASIS_OPTIONS,
  PLATFORM_FEE_BILLING_MODE_OPTIONS,
  PLATFORM_FEE_STATUS_LABELS,
  PLATFORM_FEE_TIER_OPTIONS,
  hasPlatformFeeReviewTerms,
  platformFeeConfigTermsLabel,
  platformFeeReviewFields,
} from '@/content/platformFee';

// Phase 20E — percentage platform-fee CONFIGURATION governance (Plan §51, §52). Super-Admin only,
// under `platform.platform_fee.configure`; platform scope, MFA + a fresh billing-configuration step-up
// on every mutation (server-enforced — this UI is a UX-only gate). Approved monetary terms are IMMUTABLE:
// a change is a proposed replacement (new version), never an in-place edit. Named transitions only — no
// generic status selector. The `shared` tier is always shown by that canonical label (never the persisted
// `split_tier` value).
//
// SEC-P00-01 B1/B2: only the creator edits a draft; a different administrator reviews the exact terms in
// a review dialog and approves THAT version. If the terms changed after the review the server refuses
// (409) and this surface refreshes and asks for a new review — it never retries with the new version.
// The capability flags come from the server for the signed-in viewer; they are UX hints only.
const store = usePlatformFeeConfigStore();
const auth = useAuthStore();
const notifications = useNotificationStore();
const { can } = useCan();

const canManage = computed(() => can('platform.platform_fee.configure'));

type Mode = 'create' | 'edit' | 'supersede';
const modalOpen = ref(false);
const mode = ref<Mode>('create');
const targetId = ref<string | null>(null);
const cancelTarget = ref<PlatformFeeConfiguration | null>(null);
const reviewId = ref<string | null>(null);
const reviewTarget = ref<PlatformFeeConfiguration | null>(null);
const reviewPredecessor = ref<PlatformFeeConfiguration | null>(null);
const reviewError = ref<string | null>(null);
const reviewStale = ref(false);
const reviewLoading = ref(false);
const approvalReason = ref('');
let reviewSequence = 0;
const approving = ref(false);
const actionError = ref<string | null>(null);
const submitting = ref(false);
const cancelling = ref(false);
/** Billing mode and currency are the predecessor's when proposing or editing a replacement. */
const scopeLocked = ref(false);

const form = reactive({
  billing_mode: 'percentage_on_merchant_client_invoice',
  percentage_basis_points: '',
  fixed_component_major: '',
  tier_behavior: 'customer_centric',
  shared_split_basis_points: '',
  fee_basis_type: 'merchant_client_invoice_service_subtotal',
  currency: 'KES',
  effective_from: '',
  effective_to: '',
  change_reason: '',
});
const errors = reactive<Record<string, string[]>>({});

const isShared = computed(() => form.tier_behavior === 'shared');
const isCustomerCentric = computed(() => form.tier_behavior === 'customer_centric');

const statusFilterOptions = [
  { value: '', label: 'All statuses' },
  { value: 'draft', label: 'Draft' },
  { value: 'scheduled', label: 'Scheduled' },
  { value: 'active', label: 'Active' },
  { value: 'superseded', label: 'Superseded' },
  { value: 'cancelled', label: 'Cancelled' },
];

const boundaryState = computed<'loading' | 'empty' | 'error' | 'success'>(() => {
  if (store.loading) return 'loading';
  if (store.error) return 'error';
  if (store.configurations.length === 0) return 'empty';
  return 'success';
});

const modalTitle = computed(() =>
  mode.value === 'create' ? 'New draft configuration' : mode.value === 'edit' ? 'Edit draft configuration' : 'Propose a replacement',
);

function statusLabel(status: string): string {
  return PLATFORM_FEE_STATUS_LABELS[status] ?? status;
}

/** The configuration a replacement proposal replaces, when it is in the loaded list. */
function predecessorOf(config: PlatformFeeConfiguration): PlatformFeeConfiguration | null {
  if (config.predecessor_id === null) return null;
  return store.configurations.find((c) => c.id === config.predecessor_id) ?? null;
}

/** Short description of the configuration a replacement proposal replaces. */
function predecessorLabel(config: PlatformFeeConfiguration): string {
  const predecessor = predecessorOf(config);
  if (predecessor === null) return 'the configuration in force';
  return `${platformFeeConfigTermsLabel(predecessor)}, in force from ${predecessor.effective_from}`;
}

/** Why a draft offers no edit or approve control to this viewer (UX hint; the server decides). */
function draftNote(config: PlatformFeeConfiguration): string | null {
  if (config.status !== 'draft') return null;
  if (config.version === null) {
    return 'Created before reviewed-version tracking: it cannot be edited or approved. Cancel it and create a new proposal.';
  }
  if (config.capabilities.editable) return 'You created this draft. A different administrator must review and approve it.';
  return null;
}

onMounted(() => store.fetchConfigurations());
onUnmounted(() => { ++reviewSequence; });
watch(() => [auth.user?.id, auth.membership?.id, canManage.value], closeReview);

async function reload(): Promise<void> {
  await store.fetchConfigurations();
}

function resetForm(): void {
  form.billing_mode = 'percentage_on_merchant_client_invoice';
  form.percentage_basis_points = '';
  form.fixed_component_major = '';
  form.tier_behavior = 'customer_centric';
  form.shared_split_basis_points = '';
  form.fee_basis_type = 'merchant_client_invoice_service_subtotal';
  form.currency = 'KES';
  form.effective_from = '';
  form.effective_to = '';
  form.change_reason = '';
  Object.keys(errors).forEach((k) => delete errors[k]);
  actionError.value = null;
}

function prefill(config: PlatformFeeConfiguration): void {
  form.billing_mode = config.billing_mode;
  form.percentage_basis_points = config.percentage_basis_points === null ? '' : String(config.percentage_basis_points);
  form.fixed_component_major = config.fixed_component_minor === null ? '' : String(config.fixed_component_minor / 100);
  // A legacy configuration can carry a null tier/basis. Prefill blank rather than the
  // create-time default so editing it cannot silently propose a different fee behaviour —
  // the admin must re-select, and the Form Request rejects a blank.
  form.tier_behavior = config.tier_behavior ?? '';
  form.shared_split_basis_points = config.shared_split_basis_points === null ? '' : String(config.shared_split_basis_points);
  form.fee_basis_type = config.fee_basis_type ?? '';
  form.currency = config.currency;
  form.effective_from = config.effective_from;
  form.effective_to = config.effective_to ?? '';
  form.change_reason = '';
}

function openCreate(): void {
  mode.value = 'create';
  targetId.value = null;
  scopeLocked.value = false;
  resetForm();
  modalOpen.value = true;
}

function openEdit(config: PlatformFeeConfiguration): void {
  mode.value = 'edit';
  targetId.value = config.id;
  scopeLocked.value = config.predecessor_id !== null;
  resetForm();
  prefill(config);
  modalOpen.value = true;
}

function openSupersede(config: PlatformFeeConfiguration): void {
  mode.value = 'supersede';
  targetId.value = config.id;
  scopeLocked.value = true;
  resetForm();
  prefill(config);
  // A replacement starts after the version in force; the administrator chooses the date explicitly.
  form.effective_from = '';
  form.effective_to = '';
  modalOpen.value = true;
}

/** Client-side coherence mirrors the server rules; the backend remains authoritative. */
function validate(): boolean {
  Object.keys(errors).forEach((k) => delete errors[k]);
  const bp = form.percentage_basis_points.trim();
  if (bp !== '' && !/^\d+$/.test(bp)) errors.percentage_basis_points = ['Enter whole basis points (0–10000).'];
  if (bp !== '' && Number(bp) > 10000) errors.percentage_basis_points = ['Basis points cannot exceed 10000 (100%).'];
  if (isShared.value) {
    const split = form.shared_split_basis_points.trim();
    if (split === '' || !/^\d+$/.test(split)) errors.shared_split_basis_points = ['A shared split (basis points) is required for the shared tier.'];
    else if (Number(split) > 10000) errors.shared_split_basis_points = ['Shared split cannot exceed 10000.'];
  }
  if (form.fee_basis_type === 'validated_paid_amount' && !isCustomerCentric.value) {
    errors.fee_basis_type = ['The validated-paid-amount basis is only available for the customer-centric tier.'];
  }
  if (form.effective_to !== '' && form.effective_from !== '' && form.effective_to <= form.effective_from) {
    errors.effective_to = ['The end date must be after the start date.'];
  }
  if (form.change_reason.trim().length < 2) errors.change_reason = ['A change reason is required.'];
  return Object.keys(errors).length === 0;
}

function buildPayload(): PlatformFeeConfigPayload {
  const fixedMinor = form.fixed_component_major.trim() === '' ? null : Math.round(Number(form.fixed_component_major) * 100);
  return {
    billing_mode: form.billing_mode,
    percentage_basis_points: form.percentage_basis_points.trim() === '' ? null : Number(form.percentage_basis_points),
    fixed_component_minor: fixedMinor,
    tier_behavior: form.tier_behavior,
    shared_split_basis_points: isShared.value ? Number(form.shared_split_basis_points) : null,
    fee_basis_type: form.fee_basis_type,
    currency: form.currency.toUpperCase(),
    effective_from: form.effective_from,
    effective_to: form.effective_to === '' ? null : form.effective_to,
    change_reason: form.change_reason.trim(),
  };
}

function mapError(err: unknown): void {
  if (err instanceof PlatformFeeIntentError) {
    actionError.value = err.message;
    return;
  }
  if (axios.isAxiosError(err) && err.apiError) {
    Object.assign(errors, err.apiError.fields);
    actionError.value =
      err.apiError.code === 'platform_fee_configuration_overlap'
        ? 'This configuration overlaps an existing approved configuration for the same currency and window.'
        : err.apiError.code === 'permission_denied'
          ? 'Only the administrator who created this draft can change its terms.'
          : err.apiError.message ?? 'The configuration could not be saved (a fresh step-up may be required).';
  } else {
    actionError.value = 'Something went wrong.';
  }
}

async function submit(): Promise<void> {
  if (submitting.value || !canManage.value || !validate()) return;
  submitting.value = true;
  actionError.value = null;
  const payload = buildPayload();
  try {
    if (mode.value === 'edit' && targetId.value !== null) {
      await store.updateDraft(targetId.value, payload);
      notifications.addToast({ type: 'success', message: 'Draft configuration updated.' });
    } else if (mode.value === 'supersede' && targetId.value !== null) {
      await store.proposeReplacement(targetId.value, payload);
      notifications.addToast({
        type: 'success',
        message: 'Replacement proposed. The current configuration stays in force until a different administrator approves it.',
      });
    } else {
      await store.createConfiguration(payload);
      notifications.addToast({ type: 'success', message: 'Draft configuration created.' });
    }
    modalOpen.value = false;
    await store.fetchConfigurations();
  } catch (err) {
    mapError(err);
  } finally {
    submitting.value = false;
  }
}

async function openReview(id: string): Promise<void> {
  const sequence = ++reviewSequence;
  reviewId.value = id;
  reviewTarget.value = null;
  reviewPredecessor.value = null;
  reviewError.value = null;
  reviewStale.value = false;
  reviewLoading.value = true;
  approvalReason.value = '';
  try {
    const proposal = await store.fetchConfiguration(id);
    if (sequence !== reviewSequence) return;
    if (!hasPlatformFeeReviewTerms(proposal, id) || proposal.status !== 'draft'
      || !proposal.capabilities?.approvable || !proposal.version || proposal.approved_at !== null) {
      throw new Error('Incomplete or unreviewable proposal');
    }

    let predecessor: PlatformFeeConfiguration | null = null;
    if (proposal.predecessor_id !== null) {
      predecessor = await store.fetchConfiguration(proposal.predecessor_id);
      if (sequence !== reviewSequence) return;
      if (!hasPlatformFeeReviewTerms(predecessor, proposal.predecessor_id) || predecessor.status !== 'active'
        || typeof predecessor.approved_at !== 'string' || !Number.isFinite(Date.parse(predecessor.approved_at))
        || predecessor.billing_mode !== proposal.billing_mode || predecessor.currency !== proposal.currency
        || predecessor.effective_from >= proposal.effective_from
        || (predecessor.effective_to !== null && predecessor.effective_to < proposal.effective_from)) {
        throw new Error('Incomplete or incompatible predecessor');
      }
    }

    reviewTarget.value = proposal;
    reviewPredecessor.value = predecessor;
  } catch {
    if (sequence === reviewSequence) reviewError.value = 'The full terms could not be verified. Retry loading them before approving.';
  } finally {
    if (sequence === reviewSequence) reviewLoading.value = false;
  }
}

function closeReview(): void {
  ++reviewSequence;
  reviewId.value = null;
  reviewTarget.value = null;
  reviewPredecessor.value = null;
  reviewError.value = null;
  reviewStale.value = false;
  reviewLoading.value = false;
  approvalReason.value = '';
}

/** Approve exactly the reviewed version. A refusal never triggers an automatic retry. */
async function confirmApprove(): Promise<void> {
  const reviewed = reviewTarget.value;
  const reason = approvalReason.value.trim();
  if (reviewed === null || approving.value || reviewStale.value || !canManage.value || reason.length < 2) return;
  const sequence = reviewSequence;
  approving.value = true;
  reviewError.value = null;
  try {
    await store.approve(reviewed, reason);
    if (sequence !== reviewSequence) return;
    notifications.addToast({ type: 'success', message: 'Configuration approved.' });
    closeReview();
    await store.fetchConfigurations();
  } catch (err) {
    if (sequence !== reviewSequence) return;
    const code = axios.isAxiosError(err) && err.apiError ? err.apiError.code : null;
    if (code === 'conflict') {
      // The terms (or the configuration they replace) changed after this review. Show the current
      // state; the administrator must open a NEW review of the current version to approve.
      reviewStale.value = true;
      reviewError.value = 'This configuration changed after you reviewed it. The list has been refreshed — review the current terms again before approving.';
      await store.fetchConfigurations();
    } else if (code === 'maker_is_checker') {
      reviewError.value = 'You created this configuration. A different administrator must approve it.';
    } else {
      reviewError.value = err instanceof PlatformFeeIntentError
        ? err.message
        : (axios.isAxiosError(err) && err.apiError ? err.apiError.message : 'The configuration could not be approved.');
    }
  } finally {
    approving.value = false;
  }
}

async function confirmCancel(): Promise<void> {
  if (cancelTarget.value === null || cancelling.value || !canManage.value) return;
  cancelling.value = true;
  actionError.value = null;
  try {
    await store.cancel(cancelTarget.value.id, 'Cancelled from the configuration surface.');
    notifications.addToast({ type: 'success', message: 'Configuration cancelled.' });
    cancelTarget.value = null;
    await store.fetchConfigurations();
  } catch (err) {
    mapError(err);
  } finally {
    cancelling.value = false;
  }
}
</script>

<template>
  <!--
    COR-UI08-UI12-VIS-001: one panel — header with the status filter and the draft action on the
    same row — whose records carry a lifecycle spine (active in growth green, every other state
    neutral) and state their terms, currency, effective window and reason as separate facts.
  -->
  <section
    aria-labelledby="platform-fee-config-heading"
    class="sv-r-panel"
  >
    <div
      v-if="store.reconciliationRequired || store.retryPending"
      class="sv-r-panel__body space-y-2"
    >
      <p
        class="text-sm"
        role="status"
      >
        A previous request has an unknown result. Retry with the original terms if available, or verify the
        current records before clearing the request.
      </p>
      <div class="flex flex-wrap gap-2">
        <SvButton
          variant="secondary"
          :loading="store.loading"
          @click="store.loadForReconciliation"
        >
          Load current records
        </SvButton>
        <SvButton
          v-if="store.reconciliationReviewLoaded"
          variant="secondary"
          @click="store.reconcile"
        >
          I verified the previous result
        </SvButton>
      </div>
    </div>
    <div class="sv-r-panel__head">
      <div class="min-w-0">
        <p class="sv-r-eyebrow sv-r-eyebrow--dot sv-r-tone-green">
          Versioned, immutable once approved
        </p>
        <h2
          id="platform-fee-config-heading"
          class="sv-r-title mt-1"
        >
          Percentage platform-fee configuration
        </h2>
        <p class="sv-r-panel__desc">
          The percentage fee Servana charges merchants on validated merchant-client activity. Approved terms
          are immutable — change a configuration by proposing a replacement, which a different administrator
          reviews and approves. Every change requires a fresh step-up.
        </p>
      </div>
      <div class="flex flex-wrap items-end gap-3">
        <div class="w-44">
          <SvSelect
            id="platform-fee-status-filter"
            label="Status"
            :model-value="store.filterStatus"
            :options="statusFilterOptions"
            @update:model-value="(store.filterStatus = $event), reload()"
          />
        </div>
        <SvButton
          v-if="canManage"
          @click="openCreate"
        >
          New draft configuration
        </SvButton>
      </div>
    </div>

    <SvStateBoundary
      :state="boundaryState"
      :error-message="store.error ?? undefined"
      empty-message="No platform-fee configurations match this filter."
      @retry="store.fetchConfigurations()"
    >
      <ul class="flex flex-col gap-3">
        <li
          v-for="config in store.configurations"
          :key="config.id"
          data-testid="platform-fee-config-row"
        >
          <div
            class="sv-r-record sv-r-record--spine pl-6"
            :class="config.status === 'active' ? 'sv-r-tone-green' : 'sv-r-tone-neutral'"
          >
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div class="min-w-0">
                <p class="sv-r-title">
                  {{ platformFeeConfigTermsLabel(config) }}
                </p>
                <div class="mt-2 flex flex-wrap gap-2">
                  <span class="sv-r-chip">{{ config.currency }}</span>
                  <span
                    class="sv-r-chip sv-r-chip--tone sv-r-chip--dot"
                    :class="config.status === 'active' ? 'sv-r-tone-green' : 'sv-r-tone-neutral'"
                  >
                    {{ statusLabel(config.status) }}
                  </span>
                </div>
                <p class="sv-r-muted mt-2">
                  Effective {{ config.effective_from }}<span v-if="config.effective_to"> – {{ config.effective_to }}</span>
                  · {{ config.change_reason }}
                </p>
                <p
                  v-if="config.approved_at"
                  class="sv-r-muted mt-0.5"
                >
                  Approved {{ config.approved_at }}
                </p>
                <p
                  v-if="config.predecessor_id"
                  class="sv-r-muted mt-0.5"
                >
                  Replaces {{ predecessorLabel(config) }}
                </p>
                <p
                  v-if="draftNote(config)"
                  class="sv-r-muted mt-0.5"
                  data-testid="platform-fee-draft-note"
                >
                  {{ draftNote(config) }}
                </p>
              </div>
              <div
                v-if="canManage"
                class="flex flex-wrap gap-2"
              >
                <SvButton
                  v-if="config.capabilities.editable"
                  variant="secondary"
                  @click="openEdit(config)"
                >
                  Edit draft
                </SvButton>
                <SvButton
                  v-if="config.capabilities.approvable"
                  @click="openReview(config.id)"
                >
                  Review and approve
                </SvButton>
                <SvButton
                  v-if="config.capabilities.supersedable"
                  variant="secondary"
                  @click="openSupersede(config)"
                >
                  Propose replacement
                </SvButton>
                <SvButton
                  v-if="config.capabilities.cancellable"
                  variant="destructive"
                  @click="cancelTarget = config"
                >
                  Cancel
                </SvButton>
              </div>
            </div>
          </div>
        </li>
      </ul>
    </SvStateBoundary>

    <!-- Create / edit / supersede modal -->
    <SvDialog
      :open="modalOpen"
      :title="modalTitle"
      @close="modalOpen = false"
    >
      <form
        class="flex flex-col gap-4"
        @submit.prevent="submit"
      >
        <p
          v-if="actionError"
          class="rounded-control bg-red-50 px-3 py-2 text-sm text-error dark:bg-red-900/20"
          role="alert"
        >
          {{ actionError }}
        </p>

        <p
          v-if="mode === 'supersede'"
          class="sv-r-muted"
        >
          The current configuration stays in force until a different administrator approves this proposal and its
          start date arrives. The start date must be today or later.
        </p>
        <SvSelect
          id="pf-billing-mode"
          label="Applies to billing mode"
          :model-value="form.billing_mode"
          :options="PLATFORM_FEE_BILLING_MODE_OPTIONS"
          :errors="errors.billing_mode"
          :disabled="scopeLocked"
          @update:model-value="form.billing_mode = $event"
        />
        <SvSelect
          id="pf-tier"
          label="Tier behaviour"
          :model-value="form.tier_behavior"
          :options="PLATFORM_FEE_TIER_OPTIONS"
          :errors="errors.tier_behavior"
          @update:model-value="form.tier_behavior = $event"
        />
        <SvTextInput
          id="pf-bps"
          label="Percentage (basis points, 0–10000)"
          type="number"
          :model-value="form.percentage_basis_points"
          :errors="errors.percentage_basis_points"
          @update:model-value="form.percentage_basis_points = $event"
        />
        <SvTextInput
          v-if="isShared"
          id="pf-split"
          label="Shared split (basis points)"
          type="number"
          required
          :model-value="form.shared_split_basis_points"
          :errors="errors.shared_split_basis_points"
          @update:model-value="form.shared_split_basis_points = $event"
        />
        <SvTextInput
          id="pf-fixed"
          label="Fixed component (optional)"
          type="number"
          :model-value="form.fixed_component_major"
          :errors="errors.fixed_component_minor"
          @update:model-value="form.fixed_component_major = $event"
        />
        <SvSelect
          id="pf-basis"
          label="Fee basis"
          :model-value="form.fee_basis_type"
          :options="PLATFORM_FEE_BASIS_OPTIONS"
          :errors="errors.fee_basis_type"
          @update:model-value="form.fee_basis_type = $event"
        />
        <SvTextInput
          id="pf-currency"
          label="Currency"
          :model-value="form.currency"
          :errors="errors.currency"
          :readonly="scopeLocked"
          @update:model-value="form.currency = $event"
        />
        <div class="grid gap-4 md:grid-cols-2">
          <SvTextInput
            id="pf-eff-from"
            label="Effective from"
            type="date"
            required
            :model-value="form.effective_from"
            :errors="errors.effective_from"
            @update:model-value="form.effective_from = $event"
          />
          <SvTextInput
            id="pf-eff-to"
            label="Effective to (optional)"
            type="date"
            :model-value="form.effective_to"
            :errors="errors.effective_to"
            @update:model-value="form.effective_to = $event"
          />
        </div>
        <SvTextArea
          id="pf-reason"
          label="Change reason"
          required
          :model-value="form.change_reason"
          :errors="errors.change_reason"
          @update:model-value="form.change_reason = $event"
        />

        <div class="flex justify-end gap-3">
          <SvButton
            variant="secondary"
            type="button"
            @click="modalOpen = false"
          >
            Cancel
          </SvButton>
          <SvButton
            type="submit"
            :loading="submitting"
          >
            Save
          </SvButton>
        </div>
      </form>
    </SvDialog>

    <SvDialog
      :open="reviewId !== null"
      title="Review configuration"
      @close="closeReview"
    >
      <div
        class="flex flex-col gap-4"
        data-testid="platform-fee-review"
      >
        <p
          v-if="reviewLoading"
          role="status"
        >
          Loading the persisted terms…
        </p>
        <template v-if="reviewTarget">
          <div class="grid gap-4 md:grid-cols-2">
            <section
              v-if="reviewPredecessor"
              data-testid="platform-fee-review-replaces"
            >
              <h3 class="font-semibold">
                Current configuration
              </h3>
              <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                <template
                  v-for="[field, value] in platformFeeReviewFields(reviewPredecessor)"
                  :key="field"
                >
                  <dt class="sv-r-muted">
                    {{ field }}
                  </dt>
                  <dd>{{ value }}</dd>
                </template>
                <dt class="sv-r-muted">
                  Version
                </dt>
                <dd>{{ reviewPredecessor.version ?? 'Before version tracking' }}</dd>
              </dl>
            </section>
            <section>
              <h3 class="font-semibold">
                Proposed configuration
              </h3>
              <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                <template
                  v-for="[field, value] in platformFeeReviewFields(reviewTarget)"
                  :key="field"
                >
                  <dt class="sv-r-muted">
                    {{ field }}
                  </dt>
                  <dd>{{ value }}</dd>
                </template>
                <dt class="sv-r-muted">
                  Version
                </dt>
                <dd data-testid="platform-fee-review-version">
                  {{ reviewTarget.version }}
                </dd>
              </dl>
            </section>
          </div>
          <p
            v-if="!reviewPredecessor"
            class="sv-r-muted"
          >
            This proposal has no predecessor.
          </p>
          <p
            v-else
            class="sv-r-muted"
          >
            On approval, the current terms end when the proposed terms take effect.
          </p>
          <SvTextArea
            v-if="!reviewStale"
            id="pf-approval-reason"
            v-model="approvalReason"
            label="Approval reason"
            :maxlength="1000"
            :disabled="approving"
          />
        </template>
        <p
          v-if="reviewError"
          class="rounded-control bg-red-50 px-3 py-2 text-sm text-error dark:bg-red-900/20"
          role="alert"
        >
          {{ reviewError }}
        </p>
        <div class="flex justify-end gap-3">
          <SvButton
            variant="secondary"
            @click="closeReview"
          >
            {{ reviewStale ? 'Close' : 'Not now' }}
          </SvButton>
          <SvButton
            v-if="reviewId && !reviewTarget && reviewError && !reviewLoading"
            @click="openReview(reviewId)"
          >
            Reload terms
          </SvButton>
          <SvButton
            v-if="reviewTarget && !reviewStale"
            :disabled="approvalReason.trim().length < 2 || !canManage || store.reconciliationRequired"
            :loading="approving"
            data-testid="platform-fee-confirm-approve"
            @click="confirmApprove"
          >
            {{ store.retryPending ? 'Retry approval' : `Approve version ${reviewTarget.version}` }}
          </SvButton>
        </div>
      </div>
    </SvDialog>

    <!-- Cancel confirmation -->
    <SvDialog
      :open="cancelTarget !== null"
      title="Cancel configuration"
      @close="cancelTarget = null"
    >
      <p class="text-sm text-text">
        Cancel this draft/scheduled configuration? This cannot be undone. Approved active configurations are
        superseded, not cancelled.
      </p>
      <p
        v-if="actionError"
        class="mt-3 text-sm text-error"
        role="alert"
      >
        {{ actionError }}
      </p>
      <div class="mt-4 flex justify-end gap-3">
        <SvButton
          variant="secondary"
          @click="cancelTarget = null"
        >
          Keep
        </SvButton>
        <SvButton
          variant="destructive"
          @click="confirmCancel"
        >
          Cancel configuration
        </SvButton>
      </div>
    </SvDialog>
  </section>
</template>
