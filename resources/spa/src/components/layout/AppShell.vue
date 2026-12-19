<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import HeaderGroupNavigation from '@/components/navigation/HeaderGroupNavigation.vue';
import SvFixedFooter from '@/components/ui/SvFixedFooter.vue';
import { publicFaqLocation } from '@/router/publicRoutes';
import SvNotificationsControl from '@/components/ui/SvNotificationsControl.vue';
import SvProfileControl from '@/components/ui/SvProfileControl.vue';
import { SvIconClose, SvIconMenu } from '@/design-system/icons';
import { applyExperience, EXPERIENCE_KEY, experienceFor } from '@/design-system/experience';
import { accountTone, PAGE_TONE_KEY } from '@/design-system/pageTone';
import { flattenNavigation, navigationTree } from '@/navigation/navigationFilter';
import { contractForAccount } from '@/navigation/navigationRegistry.generated';
import { useAuthStore } from '@/stores/authStore';
import { useBranchExperienceStore } from '@/stores/branchExperienceStore';
import { useFinanceWorkspaceStore } from '@/stores/financeWorkspaceStore';
import { useFrontOfficeWorkspaceStore } from '@/stores/frontOfficeWorkspaceStore';
import { useHrWorkspaceStore } from '@/stores/hrWorkspaceStore';
import { useMerchantStore } from '@/stores/merchantStore';
import { usePersonnelEarningsStore } from '@/stores/personnelEarningsStore';
import { ROLE_ENTRY, type RoleIdentity } from '@/types/roles';

/**
 * Authenticated role shell (Phase 11, Plan §26–§30). Enforces the mandatory
 * navigation-placement rule in ONE place:
 *  - Super Administrator (navPlacement 'header'): primary navigation lives in
 *    the header, collapsing to an accessible disclosure on narrow widths. No
 *    primary sidebar.
 *  - All merchant roles (navPlacement 'sidebar'): primary navigation lives in a
 *    desktop sidebar/rail and a mobile drawer; the header carries only utility
 *    controls (identity, context, theme, profile/logout, drawer trigger).
 *
 * Provides: skip link, landmarks, current-route indication, a focusable main,
 * 44px targets, light/dark support, and drawer focus management (focus returns
 * to the trigger on close). Visibility is UX only — the API is the boundary.
 *
 * Phase UI-04 additions:
 *  - the identity/theme/logout cluster became SvProfileControl, which also hosts the UI-03
 *    account switch, so ONE control carries the whole identity unit (UI/UX plan §14.3);
 *  - SvFixedFooter renders on every authenticated page and the shell root carries
 *    `sv-footer-reserve`, which allocates exactly the footer's responsive height. ONE token drives
 *    both the footer and the reserved space, so they cannot disagree — two values that drift
 *    apart is how "the footer covers the submit button" defects appear (ADR-024). The class must
 *    stay on the ROOT element, and the template must keep a single root: a leading comment node
 *    makes the component a fragment, which silently moves the class off the mounted element;
 *  - the account label comes from ROLE_ENTRY, so Human Resource presents as itself rather than
 *    under the Branch identity (UI01-NAV-002).
 */
const props = defineProps<{ identity: RoleIdentity }>();

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const merchant = useMerchantStore();
const branchExperience = useBranchExperienceStore();
const financeWorkspace = useFinanceWorkspaceStore();
const frontOfficeWorkspace = useFrontOfficeWorkspaceStore();
const hrWorkspace = useHrWorkspaceStore();
const personnelEarnings = usePersonnelEarningsStore();

const entry = computed(() => ROLE_ENTRY[props.identity]);
provide(PAGE_TONE_KEY, computed(() => accountTone(props.identity)));

/*
 * COR-UI08-UI12-VIS-001: the five corrective accounts render the refined experience; Front Office,
 * Personnel and Audit keep the standard one (see `design-system/experience.ts`). Applied during
 * setup — before the first render — so the shell never paints in the wrong experience first.
 */
const experience = computed(() => experienceFor(props.identity));
const isRefined = computed(() => experience.value === 'refined');
provide(EXPERIENCE_KEY, experience);
applyExperience(experience.value);
watch(experience, (value) => applyExperience(value));
onBeforeUnmount(() => applyExperience(null));
const placement = computed(() => entry.value.navPlacement);
const contextLabel = computed(() => {
  if (props.identity === 'merchant_branch') return branchExperience.overview?.branch.name ?? merchant.name;
  if (props.identity === 'merchant_human_resource') return hrWorkspace.overview?.branch.name ?? merchant.name;
  if (props.identity === 'merchant_finance') return financeWorkspace.overview?.branch_context.label ?? merchant.name;
  if (props.identity === 'merchant_front_office') return frontOfficeWorkspace.overview?.branch.name ?? merchant.name;
  return merchant.name;
});

onMounted(() => {
  if (props.identity === 'merchant_branch' && branchExperience.overview === null) {
    void branchExperience.fetchOverview();
  }
  if (props.identity === 'merchant_human_resource' && hrWorkspace.overview === null) {
    void hrWorkspace.fetchOverview();
  }
  if (props.identity === 'merchant_finance' && financeWorkspace.overview === null) {
    void financeWorkspace.fetchOverview();
  }
  if (props.identity === 'merchant_front_office' && frontOfficeWorkspace.overview === null) {
    void frontOfficeWorkspace.fetchOverview();
  }
  if (props.identity === 'merchant_personnel') {
    void personnelEarnings.fetchOverview();
  }
});

/**
 * Phase UI-08: the header account renders the GROUPED navigation tree rather than the flat list.
 * `navigationTree()` is the same filtered value the drawer renders, so the two surfaces cannot
 * disagree about what a user may see. UI-09 moves sidebar accounts onto the same grouped tree;
 * placement still differs, and this remains discoverability rather than authorization.
 */
const contextualHiddenKeys = computed(() => {
  if (props.identity !== 'merchant_personnel') return [];
  const visibility = personnelEarnings.overview.tab_visibility;
  // Hide a model-specific page only once the server has POSITIVELY reported a current plan that
  // excludes it. Unknown (not yet loaded, failed, or no plan) keeps the contract entry; the page
  // itself then renders its truthful non-applicable state.
  if (!visibility.has_current_plan || visibility.conflicting) return [];
  const hidden: string[] = [];
  if (!visibility.commission_tab) hidden.push('merchant_personnel.earnings-commission');
  if (!visibility.salary_tab) hidden.push('merchant_personnel.earnings-salary');
  return hidden;
});
const navigationNodes = computed(() =>
  navigationTree(props.identity, { permissions: auth.permissions, hiddenKeys: contextualHiddenKeys.value }),
);

// Current page title from the active live nav entry, falling back to the role.
const pageTitle = computed(() => {
  const fromTree = flattenNavigation(navigationNodes.value).find((n) => n.routeName === route.name);
  if (fromTree) return fromTree.label;

  // UI16-NAV-004: a detail route (merchant, invoice, staff record) is a contract page that is
  // deliberately not a navigation link, so the header used to fall back to the ACCOUNT name
  // ("Super Administrator") on it. The canonical contract still names the page.
  const fromContract = contractForAccount(props.identity).find((page) => page.routeName === route.name);
  if (fromContract) return fromContract.label;

  return entry.value.label;
});

// Mobile drawer (sidebar roles) / header disclosure (super admin).
const navOpen = ref(false);
const triggerRef = ref<HTMLButtonElement | null>(null);
const panelRef = ref<HTMLElement | null>(null);
const railExpanded = ref(false);

async function openNav(): Promise<void> {
  navOpen.value = true;
  await nextTick();
  panelRef.value?.querySelector<HTMLElement>('a, button')?.focus();
}
function closeNav(): void {
  navOpen.value = false;
  // Return focus to the trigger that opened the panel (keyboard a11y).
  triggerRef.value?.focus();
}
function toggleNav(): void {
  if (navOpen.value) closeNav();
  else void openNav();
}
function onNavigate(): void {
  if (navOpen.value) closeNav();
}
function onPanelKeydown(e: KeyboardEvent): void {
  if (e.key === 'Escape') {
    e.preventDefault();
    closeNav();
    return;
  }

  if (e.key !== 'Tab') return;

  const focusable = Array.from(
    panelRef.value?.querySelectorAll<HTMLElement>(
      'a[href], button:not([disabled]), [tabindex="0"]',
    ) ?? [],
  ).filter((element) => !element.hasAttribute('disabled'));
  if (focusable.length === 0) return;

  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  if (e.shiftKey && document.activeElement === first) {
    e.preventDefault();
    last.focus();
  } else if (!e.shiftKey && document.activeElement === last) {
    e.preventDefault();
    first.focus();
  }
}

// Close the drawer/disclosure on route change.
watch(
  () => route.fullPath,
  () => {
    navOpen.value = false;
  },
);

async function logout(): Promise<void> {
  await auth.logout();
  await router.push({ name: 'auth.login' });
}

const isHeaderNav = computed(() => placement.value === 'header');
</script>

<template>
  <div
    class="sv-footer-reserve sv-shell flex min-h-screen flex-col bg-bg text-text"
    :class="isRefined ? 'sv-shell--refined' : ''"
    :data-shell-placement="isHeaderNav ? 'header' : 'sidebar'"
  >
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:ring-2 focus:ring-primary"
    >
      Skip to main content
    </a>

    <header
      class="sv-shell-header border-b border-border"
      :class="isHeaderNav ? 'sv-shell-header--platform bg-brand-deep text-white' : 'bg-surface'"
    >
      <div class="flex items-center justify-between gap-3 px-4 py-3 md:px-6">
        <div class="flex min-w-0 items-center gap-3">
          <!-- Sidebar roles: mobile drawer trigger (hidden on desktop). -->
          <button
            v-if="!isHeaderNav"
            ref="triggerRef"
            type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-control text-text hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary md:hidden"
            :aria-expanded="navOpen"
            aria-controls="role-nav-drawer"
            aria-label="Open navigation menu"
            data-testid="nav-drawer-trigger"
            @click="toggleNav"
          >
            <SvIconMenu
              aria-hidden="true"
              class="h-6 w-6"
            />
          </button>
          <img
            :src="'/assets/brand/Logo.png'"
            alt="Servana by Citrus"
            class="sv-shell-header__logo h-8 w-auto"
          >
          <span
            class="sv-shell-header__divider hidden h-6 w-px shrink-0 md:block"
            :class="isHeaderNav ? 'bg-white/20' : 'bg-sv-border'"
            aria-hidden="true"
          />
          <!--
            Refined experience: the title reads as a location — account, then page — the way the
            reference workspaces anchor the top bar. The account segment is chrome, not a heading.
          -->
          <span
            v-if="isRefined"
            class="sv-shell-header__account hidden shrink-0 text-sm font-medium md:inline"
            aria-hidden="true"
          >{{ entry.label }}</span>
          <span
            v-if="isRefined"
            class="sv-shell-header__crumb hidden md:inline"
            aria-hidden="true"
          >/</span>
          <span
            class="sv-shell-header__title truncate text-sm font-semibold"
            :class="isHeaderNav ? 'text-white' : 'text-sv-text-heading'"
          >{{ pageTitle }}</span>
        </div>

        <div class="flex items-center gap-1">
          <!-- Merchant/branch context for sidebar roles. -->
          <span
            v-if="!isHeaderNav && contextLabel"
            class="mr-2 hidden max-w-[16rem] truncate rounded-pill border border-sv-border bg-sv-surface-subtle px-3 py-1 text-xs font-medium text-sv-text-secondary md:inline"
            :data-testid="identity === 'merchant_branch' || identity === 'merchant_human_resource' || identity === 'merchant_finance' || identity === 'merchant_front_office' ? 'branch-context' : 'merchant-context'"
          >{{ contextLabel }}</span>

          <SvNotificationsControl />

          <!--
            `get-started-to` is what makes the setup companion reopenable after dismissal: the
            dismissed page cannot offer its own way back, so the account menu carries the route
            (UI/UX plan §5.4.2). Only the header account passes it today; each sidebar account's
            owner phase supplies its own.
          -->
          <SvProfileControl
            v-if="auth.user"
            :name="auth.user.name"
            :account-label="entry.label"
            :context-label="contextLabel ?? null"
            :get-started-to="{ name: entry.getStartedRouteName }"
            @logout="logout"
          />

          <!-- Super Admin: header-nav disclosure on mobile. -->
          <button
            v-if="isHeaderNav"
            ref="triggerRef"
            type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-control text-white hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary md:hidden"
            :aria-expanded="navOpen"
            aria-controls="role-nav-drawer"
            aria-label="Open navigation menu"
            data-testid="nav-drawer-trigger"
            @click="toggleNav"
          >
            <SvIconMenu
              aria-hidden="true"
              class="h-6 w-6"
            />
          </button>
        </div>
      </div>

      <!--
        Super Admin: primary navigation in the header, from tablet up (ADR-018). Grouped
        disclosures with a CSS-declared overflow — never a desktop left rail.

        UI16-NAV-002: the eight groups used to share the title bar with the logo, page title and
        profile, so at 1440px they wrapped onto a second, ragged row under the brand. They now own a
        full-width strip of the same header — still the header, still primary navigation — so the
        groups read as one row at every desktop width the strip can hold.
      -->
      <div
        v-if="isHeaderNav"
        class="sv-shell-header__strip hidden px-4 py-1.5 md:block md:px-6"
      >
        <HeaderGroupNavigation :nodes="navigationNodes" />
      </div>
    </header>

    <div class="sv-shell-body flex flex-1">
      <!--
        Sidebar roles: desktop persistent primary navigation.

        UI16-NAV-003: the sidebar used to grow with the page, so on a long page the navigation
        scrolled away and on a short one it ran under the fixed footer. It is now pinned beside the
        content and scrolls INTERNALLY within the space the footer leaves free.
      -->
      <div
        v-if="!isHeaderNav"
        class="sv-shell-sidebar hidden w-64 shrink-0 border-r border-border bg-surface px-3 py-4 lg:block"
        data-testid="sidebar-primary-nav"
      >
        <!--
          Refined experience: the floating sidebar carries the brand and the account it serves, so
          the navigation reads as one product panel rather than a list glued to the window edge.
          The account label is presentation; it grants nothing.
        -->
        <div
          v-if="isRefined"
          class="sv-shell-brand"
          data-testid="sv-shell-brand"
        >
          <img
            :src="'/assets/brand/Logo.png'"
            alt=""
            aria-hidden="true"
            class="sv-shell-brand__logo"
          >
          <span class="min-w-0">
            <span class="sv-shell-brand__name">Servana</span>
            <span class="sv-shell-brand__account">{{ entry.label }}</span>
          </span>
        </div>
        <HeaderGroupNavigation
          :nodes="navigationNodes"
          variant="stacked"
        />
      </div>

      <!-- Tablet-only collapsible rail. It is layout-driven by CSS, never device detection. -->
      <aside
        v-if="!isHeaderNav"
        class="hidden shrink-0 flex-col border-r border-border bg-surface md:flex lg:hidden"
        :class="railExpanded ? 'w-64' : 'w-[4.5rem]'"
        data-testid="tablet-navigation-rail"
      >
        <button
          type="button"
          class="sv-focus-ring m-3 inline-flex min-h-sv-touch items-center justify-center rounded-control border border-border px-2 text-sm font-semibold text-heading"
          :aria-expanded="railExpanded"
          aria-controls="tablet-navigation-content"
          :aria-label="railExpanded ? 'Collapse navigation rail' : 'Expand navigation rail'"
          data-testid="tablet-navigation-toggle"
          @click="railExpanded = !railExpanded"
        >
          <SvIconClose
            v-if="railExpanded"
            aria-hidden="true"
            class="h-5 w-5"
          />
          <SvIconMenu
            v-else
            aria-hidden="true"
            class="h-5 w-5"
          />
          <span
            v-if="railExpanded"
            class="ml-2"
          >Collapse</span>
        </button>
        <div
          v-show="railExpanded"
          id="tablet-navigation-content"
          class="min-h-0 flex-1 overflow-y-auto p-3 pt-0"
        >
          <HeaderGroupNavigation
            :nodes="navigationNodes"
            variant="stacked"
          />
        </div>
      </aside>

      <!--
        `min-w-0` is load-bearing (Plan §28). As a flex item, `main` defaults to
        `min-width: auto`, so it cannot shrink below its content's min-content width — one wide
        child (an unbreakable machine token, an intrinsically sized control, a table) then widens
        the WHOLE document instead of being contained here. Without it, page-level horizontal
        overflow is reachable from any screen.
      -->
      <main
        id="main-content"
        tabindex="-1"
        class="sv-shell-main min-w-0 flex-1 p-4 focus:outline-none md:p-6"
      >
        <slot />
      </main>
    </div>

    <SvFixedFooter
      :legal-role="identity"
      :faq-to="publicFaqLocation()"
    />

    <!-- Off-canvas drawer (mobile sidebar roles / mobile super-admin disclosure). -->
    <Teleport to="body">
      <div
        v-if="navOpen"
        class="fixed inset-0 z-50"
        :class="'md:hidden'"
      >
        <div
          class="absolute inset-0 bg-black/50"
          aria-hidden="true"
          @click="closeNav"
        />
        <div
          id="role-nav-drawer"
          ref="panelRef"
          role="dialog"
          aria-modal="true"
          aria-label="Navigation"
          class="absolute inset-y-0 left-0 w-72 max-w-[85%] overflow-y-auto bg-surface p-4 shadow-xl"
          @keydown="onPanelKeydown"
        >
          <div class="mb-3 flex items-center justify-between">
            <span class="font-display text-sm font-semibold text-heading">{{ entry.label }}</span>
            <button
              type="button"
              class="inline-flex h-11 w-11 items-center justify-center rounded-control text-text hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
              aria-label="Close navigation menu"
              data-testid="nav-drawer-close"
              @click="closeNav"
            >
              <SvIconClose
                aria-hidden="true"
                class="h-5 w-5"
              />
            </button>
          </div>
          <!--
            The drawer renders the SAME filtered tree the header does, as always-open labelled
            sections. Two different sources here is exactly how "an item is missing on mobile"
            defects appear.
          -->
          <HeaderGroupNavigation
            :nodes="navigationNodes"
            variant="stacked"
            @navigate="onNavigate"
          />
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
/*
 * UI16-A11Y-002: on the Deep Earth Brown platform header the shared ghost icon button kept its
 * light-surface Charcoal glyph (#1F2933 on #4A2208, about 1.3:1 — WCAG 1.4.11 needs 3:1), so the
 * notifications control was effectively invisible on all seventeen Super Administrator pages.
 * The header owns its surface, so it sets the glyph colour for controls placed on it.
 */
.sv-shell-header--platform :deep([data-testid='sv-notifications-trigger']) {
  /* `white`, like the header's own `text-white`: the brown header is the same in BOTH themes,
     whereas `--sv-color-text-inverse` flips to Charcoal in dark mode. */
  color: white;
}
.sv-shell-header--platform :deep([data-testid='sv-notifications-trigger']:hover) {
  background-color: color-mix(in srgb, white 12%, transparent);
}

/* UI16-NAV-002: the platform navigation strip is a quieter band of the same header. */
.sv-shell-header__strip {
  border-block-start: var(--sv-border-width-hairline) solid color-mix(in srgb, white 12%, transparent);
  background: color-mix(in srgb, black 14%, transparent);
}

/*
 * UI16-NAV-003: the desktop sidebar stays beside the content and scrolls internally within the
 * space the fixed footer leaves free (ADR-024 — one footer token, so the two cannot disagree).
 */
@media (min-width: 1025px) {
  .sv-shell-sidebar {
    position: sticky;
    inset-block-start: 0;
    align-self: flex-start;
    max-block-size: calc(100dvh - var(--sv-footer-height-desktop) - var(--sv-safe-area-bottom));
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-width: thin;
  }
}
</style>
